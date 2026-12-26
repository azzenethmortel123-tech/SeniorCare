<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;
use App\Models\SystemActivityLog;
use App\Services\AdminRoles;
use App\Services\BarangayAdminAppointment;
use App\Services\AuthLockoutService;
use App\Services\DatabaseBackupService;
use App\Services\EmailTemplates;
use App\Services\OscaPositions;
use App\Services\SystemHealthService;
use App\Services\SystemSettingsService;

class SystemAdminController extends Controller
{
    private const OSCA_MEMBER_GROUPS = [
        'executive' => 'Local Chief Executive',
        'office_leader' => 'Office Leadership',
        'office_staff' => 'Office Staff',
    ];

    private const SOURCE_TABLES = [
        'admin'          => 'admins',
        'barangay_admin' => 'barangay_admin_accounts',
        'senior'         => 'seniors',
    ];

    // ==========================================================
    // DASHBOARD
    // ==========================================================
    public function dashboard(SystemHealthService $health)
    {
        $snapshot = $health->snapshot();
        $afterHours = \App\Services\OfficeHours::summary();

        return view('admin.system.dashboard', compact('snapshot', 'afterHours'));
    }

    public function health(SystemHealthService $health)
    {
        $overview = $health->overview();
        $snapshot = $overview['snapshot'];

        return view('admin.system.health', compact('overview', 'snapshot'));
    }

    /** Error Log: the application log with level filter, search, and repeated lines grouped. */
    public function errorLog(Request $request, SystemHealthService $health)
    {
        $log = $health->logEntries();
        $level = in_array($request->query('level'), ['error', 'warning', 'info', 'all'], true) ? $request->query('level') : 'all';
        $search = trim((string) $request->query('q', ''));
        $entries = collect($log['entries'])
            ->when($level !== 'all', fn ($rows) => $rows->where('group', $level))
            ->when($search !== '', fn ($rows) => $rows->filter(fn ($row) => stripos($row['message'], $search) !== false))
            ->values();

        return view('admin.system.errors', compact('log', 'entries', 'level', 'search'));
    }

    /**
     * Clears the log. The old log is kept once as laravel.previous.log (replacing the older copy),
     * so the developer can still read it, and the page starts empty.
     */
    public function clearErrorLog()
    {
        $file = storage_path('logs/laravel.log');
        $size = \Illuminate\Support\Facades\File::exists($file) ? \Illuminate\Support\Facades\File::size($file) : 0;
        if ($size > 0) {
            \Illuminate\Support\Facades\File::copy($file, storage_path('logs/laravel.previous.log'));
            \Illuminate\Support\Facades\File::put($file, '');
        }
        $this->logActivity('cleared_error_log', null, null, null, 'Error log cleared (' . number_format($size / 1024, 1) . ' KB). The old log is kept as storage/logs/laravel.previous.log.');

        return redirect()->route('admin.system.errors')->with('success', 'The error log was cleared. New errors will show here.');
    }

    /** Sections of the About OSCA Members page: one per account position, then older entries without one. */
    private function memberSections(): array
    {
        $sections = [];
        foreach (OscaPositions::POSITIONS as $key => [$label]) {
            $sections[$key] = $label;
        }
        $sections['other'] = 'Not eligible for an account';

        return $sections;
    }

    /** Members grouped by position, each with the office account linked to it. */
    private function membersBySection(bool $archived)
    {
        $members = DB::table('osca_members')
            ->whereIn('group_key', array_keys(self::OSCA_MEMBER_GROUPS))
            ->when($archived, fn ($query) => $query->whereNotNull('archived_at')->orderByDesc('archived_at'))
            ->when(!$archived, fn ($query) => $query->whereNull('archived_at')->orderBy('sort_order')->orderBy('id'))
            ->get();

        $accounts = OscaPositions::ready()
            ? DB::table('admins')->whereIn('osca_member_id', $members->pluck('id'))->get(['id', 'osca_member_id', 'role', 'active', 'username'])->keyBy('osca_member_id')
            : collect();

        return $members->map(function ($member) use ($accounts) {
            $member->position_key = in_array($member->position_key ?? null, OscaPositions::keys(), true) ? $member->position_key : null;
            $member->account = $accounts->get($member->id);

            return $member;
        })->groupBy(fn ($member) => $member->position_key ?? 'other');
    }

    public function oscaMembers()
    {
        $officeMembers = $this->membersBySection(false);

        $barangays = DB::table('barangays')
            ->leftJoin('barangay_admin_accounts', function ($join) {
                $join->on('barangays.id', '=', 'barangay_admin_accounts.barangay_id')
                    ->where('barangay_admin_accounts.status', '=', 'Active')
                    ->whereNull('barangay_admin_accounts.archived_at');
            })
            ->leftJoin('osca_members', function ($join) {
                $join->on('barangays.id', '=', 'osca_members.barangay_id')
                    ->where('osca_members.group_key', '=', 'barangay')
                    ->whereNull('osca_members.archived_at');
            })
            ->select(
                'barangays.id',
                'barangays.name',
                'barangay_admin_accounts.id as account_id',
                'barangay_admin_accounts.brgy_staff_name as member_name',
                'barangay_admin_accounts.username',
                'barangay_admin_accounts.status as account_status',
                'osca_members.photo_path'
            )
            ->orderBy('barangays.name')
            ->get();

        return view('admin.system.osca-members', [
            'officeMembers' => $officeMembers,
            'barangays' => $barangays,
            'memberGroups' => $this->memberSections(),
            'showArchived' => false,
        ]);
    }

    public function archivedOscaMembers()
    {
        $officeMembers = $this->membersBySection(true);

        return view('admin.system.osca-members', [
            'officeMembers' => $officeMembers,
            'barangays' => collect(),
            'memberGroups' => $this->memberSections(),
            'showArchived' => true,
        ]);
    }

    public function storeOscaMember(Request $request)
    {
        $validated = $request->validate([
            'position_key' => ['required', Rule::in(OscaPositions::keys())],
            'member_name' => 'required|string|max:150',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ], [
            'position_key.required' => 'Choose the position of this member.',
            'position_key.in' => 'Only an OSCA Head, Federation President, Assistant Secretary, or Job Order can be added.',
        ]);
        $key = $validated['position_key'];
        if ($error = $this->singlePositionTaken($key)) {
            return back()->withErrors(['position_key' => $error])->withInput();
        }

        $group = OscaPositions::group($key);
        $photoPath = $request->file('photo')?->store('osca/members', 'public');
        $id = DB::table('osca_members')->insertGetId([
            'group_key' => $group,
            'position' => OscaPositions::label($key),
            'position_key' => $key,
            'member_name' => trim($validated['member_name']),
            'photo_path' => $photoPath,
            'barangay_id' => null,
            'sort_order' => (int) DB::table('osca_members')->where('group_key', $group)->max('sort_order') + 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->logActivity(
            'created_osca_member',
            'osca_member',
            $id,
            $validated['member_name'],
            'Added as ' . OscaPositions::label($key) . '.'
        );

        return redirect()->route('admin.system.osca_members')->with('success', 'Member added to About OSCA.');
    }

    public function updateOscaMember(Request $request, $id)
    {
        $member = DB::table('osca_members')->whereNull('archived_at')->where('id', $id)->first();
        abort_if(!$member || $member->group_key === 'barangay', 404);

        $oldKey = in_array($member->position_key ?? null, OscaPositions::keys(), true) ? $member->position_key : null;
        $validated = $request->validate([
            // Older entries may keep no position (to archive them); a member with a position keeps one.
            'position_key' => [$oldKey ? 'required' : 'nullable', Rule::in(OscaPositions::keys())],
            'member_name' => 'required|string|max:150',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'remove_photo' => 'nullable|boolean',
        ], [
            'position_key.in' => 'Only an OSCA Head, Federation President, Assistant Secretary, or Job Order can be listed.',
        ]);
        $key = $validated['position_key'] ?? null;
        $name = trim($validated['member_name']);

        if ($key && $key !== $oldKey && ($error = $this->singlePositionTaken($key, (int) $id))) {
            return back()->withErrors(['position_key' => $error]);
        }

        // The linked account follows the member: its name, and a role the new position allows.
        $account = OscaPositions::accountOf((int) $id);
        $accountRole = $account->role ?? null;
        $switchRole = $account->switch_role ?? null;
        if ($account && $key) {
            if (!OscaPositions::allows($key, $accountRole)) {
                $accountRole = OscaPositions::roles($key)[0];
            }
            if ($switchRole && (!OscaPositions::allows($key, $switchRole) || $switchRole === $accountRole)) {
                $switchRole = null;
            }
            if ((int) $account->id === (int) session('admin_id') && !in_array(session('role'), array_filter([$accountRole, $switchRole]), true)) {
                return back()->withErrors(['position_key' => 'This is your own account. Its position must still allow the role you are using now (' . AdminRoles::label(session('role')) . ').']);
            }
        }

        $oldPhotoPath = $member->photo_path;
        $newPhotoPath = $request->file('photo')?->store('osca/members', 'public');
        $photoPath = $newPhotoPath ?: ($request->boolean('remove_photo') ? null : $oldPhotoPath);

        DB::transaction(function () use ($id, $key, $name, $photoPath, $account, $accountRole, $switchRole) {
            $row = ['member_name' => $name, 'photo_path' => $photoPath, 'updated_at' => now()];
            if ($key) {
                $row += ['position_key' => $key, 'position' => OscaPositions::label($key), 'group_key' => OscaPositions::group($key)];
            }
            DB::table('osca_members')->where('id', $id)->update($row);

            if ($account) {
                $accountRow = ['full_name' => $name, 'role' => $accountRole];
                if (Schema::hasColumn('admins', 'switch_role')) {
                    $accountRow['switch_role'] = $switchRole;
                }
                if ($key && Schema::hasColumn('admins', 'position')) {
                    $accountRow['position'] = OscaPositions::label($key);
                }
                DB::table('admins')->where('id', $account->id)->update($accountRow);
            }
        });

        if ($oldPhotoPath && $photoPath !== $oldPhotoPath) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        $this->logActivity('updated_osca_member', 'osca_member', $id, $name);
        $message = 'Member updated.';
        if ($account && $accountRole !== $account->role) {
            $message .= ' Their account role is now ' . AdminRoles::label($accountRole) . ' to match the new position.';
            $this->logActivity('updated_account', 'admin', $account->id, $name, 'Role changed to ' . AdminRoles::label($accountRole) . ' with the new OSCA position.');
        }

        return redirect()->route('admin.system.osca_members')->with('success', $message);
    }

    public function updateBarangayOscaMember(Request $request, $barangayId)
    {
        $request->validate([
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'remove_photo' => 'nullable|boolean',
        ]);

        $barangay = DB::table('barangays')->where('id', $barangayId)->first();
        abort_if(!$barangay, 404);

        $member = DB::table('osca_members')
            ->where('group_key', 'barangay')
            ->where('barangay_id', $barangayId)
            ->first();
        $oldPhotoPath = $member->photo_path ?? null;
        $newPhotoPath = $request->file('photo')?->store('osca/members', 'public');
        $photoPath = $newPhotoPath ?: ($request->boolean('remove_photo') ? null : $oldPhotoPath);

        if ($member) {
            DB::table('osca_members')->where('id', $member->id)->update([
                'photo_path' => $photoPath,
                'updated_at' => now(),
            ]);
            $memberId = $member->id;
        } else {
            $accountName = DB::table('barangay_admin_accounts')
                ->where('barangay_id', $barangayId)
                ->where('status', 'Active')
                ->whereNull('archived_at')
                ->value('brgy_staff_name');
            $memberId = DB::table('osca_members')->insertGetId([
                'group_key' => 'barangay',
                'position' => 'Barangay President',
                'member_name' => $accountName ?? '',
                'photo_path' => $photoPath,
                'barangay_id' => $barangayId,
                'sort_order' => (int) $barangayId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if ($oldPhotoPath && $photoPath !== $oldPhotoPath) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        $this->logActivity('updated_barangay_osca_photo', 'osca_member', $memberId, $barangay->name);

        return redirect()->route('admin.system.osca_members')->with('success', 'Barangay representative photo updated.');
    }

    public function archiveOscaMember($id)
    {
        $member = DB::table('osca_members')->whereNull('archived_at')->where('id', $id)->first();
        abort_if(!$member || $member->group_key === 'barangay', 404);

        $account = OscaPositions::accountOf((int) $id);
        if ($account && (int) $account->active === 1) {
            return redirect()->route('admin.system.osca_members')
                ->with('error', $member->member_name . ' still has an active account (' . $account->username . '). Deactivate it in Manage Accounts first.');
        }

        DB::table('osca_members')->where('id', $id)->update([
            'archived_at' => now(),
            'updated_at' => now(),
        ]);
        $this->logActivity('archived_osca_member', 'osca_member', $id, $member->member_name);

        return redirect()->route('admin.system.osca_members')->with('success', 'Member archived from About OSCA.');
    }

    public function restoreOscaMember($id)
    {
        $member = DB::table('osca_members')->whereNotNull('archived_at')->where('id', $id)->first();
        abort_if(!$member || $member->group_key === 'barangay', 404);

        $key = $member->position_key ?? null;
        if ($key && OscaPositions::label($key) && ($error = $this->singlePositionTaken($key, (int) $id))) {
            return redirect()->route('admin.system.osca_members.archived')->with('error', $error);
        }

        DB::table('osca_members')->where('id', $id)->update([
            'archived_at' => null,
            'updated_at' => now(),
        ]);
        $this->logActivity('restored_osca_member', 'osca_member', $id, $member->member_name);

        return redirect()->route('admin.system.osca_members.archived')->with('success', 'Member restored to About OSCA.');
    }

    /** An OSCA Head or Federation President is one person at a time. */
    private function singlePositionTaken(string $key, ?int $exceptId = null): ?string
    {
        if (!OscaPositions::isSingle($key)) {
            return null;
        }
        $holder = DB::table('osca_members')
            ->whereNull('archived_at')
            ->where('position_key', $key)
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->value('member_name');

        return $holder
            ? OscaPositions::label($key) . ' is already held by ' . $holder . '. Archive or change that member first.'
            : null;
    }
    // 1. MANAGE ACCOUNTS
    // ==========================================================
    public function accountsIndex(Request $request)
    {
        $roleSummary = $this->roleSummary();

        $accounts = $this->unifiedAccountsQuery()->orderByDesc('created_at')->get();
        $totalAccounts = $accounts->count();
        $positions = Schema::hasColumn('admins', 'position') ? DB::table('admins')->pluck('position', 'id') : collect();
        // The second role an account may switch to (an Encoder who is also the System Admin).
        $switches = Schema::hasColumn('admins', 'switch_role')
            ? DB::table('admins')->whereNotNull('switch_role')->pluck('switch_role', 'id')
            : collect();
        $accounts->each(function ($account) use ($switches, $positions) {
            $account->switch_role = $account->source_key === 'admin' ? ($switches[$account->id] ?? null) : null;
            $account->position = $account->source_key === 'admin' ? AdminRoles::designation($positions[$account->id] ?? null) : null;
        });

        $roleTab = (string) $request->input('role', 'all');
        if ($roleTab !== 'all') {
            $accounts = $accounts->filter(fn ($a) => $a->role === $roleTab || $a->switch_role === $roleTab)->values();
        }
        $search = strtolower(trim((string) $request->input('q', '')));
        if ($search !== '') {
            // Name, username, role or position, and every word typed must match.
            $words = preg_split('/\s+/', $search);
            $accounts = $accounts->filter(function ($a) use ($words) {
                $haystack = strtolower(implode(' ', array_filter([
                    $a->display_name, $a->username, $a->position,
                    $a->role === 'senior' ? 'Senior' : AdminRoles::label($a->role),
                    $a->switch_role ? AdminRoles::label($a->switch_role) : null,
                ])));
                foreach ($words as $word) {
                    if (!str_contains($haystack, $word)) {
                        return false;
                    }
                }

                return true;
            })->values();
        }

        // Active accounts first; inactive ones get their own table below.
        [$activeAccounts, $inactiveAccounts] = $accounts->partition(fn ($a) => (int) $a->active === 1);
        $activeAccounts = $activeAccounts->values();
        $inactiveAccounts = $inactiveAccounts->values();

        return view('admin.system.accounts.index', compact('activeAccounts', 'inactiveAccounts', 'roleSummary', 'roleTab', 'totalAccounts', 'search'));
    }

    public function createAccountForm()
    {
        return view('admin.system.accounts.create');
    }

    /** Contact details of an admin, shown in their profile box. */
    private const CONTACT_RULES = [
        'contact_number' => 'nullable|string|max:50',
        'email' => 'nullable|email|max:255',
        'address' => 'nullable|string|max:255',
    ];

    private function contactDetails(Request $request): array
    {
        $row = [];
        foreach (array_keys(self::CONTACT_RULES) as $column) {
            if (Schema::hasColumn('admins', $column)) {
                $row[$column] = trim((string) $request->input($column)) ?: null;
            }
        }

        return $row;
    }

    /**
     * The OSCA member chosen for an office account, or the reason it cannot be used. The member must hold an
     * account position, have no other account, and the role must fit the position.
     */
    private function memberForAccount(Request $request, string $role, ?int $currentMemberId = null): object|string
    {
        $member = OscaPositions::membersForAccounts($currentMemberId)->firstWhere('id', (int) $request->input('osca_member_id'));
        if (!$member) {
            return 'Choose a current OSCA member who has no account yet. Add the person in About OSCA Members first.';
        }
        if (!OscaPositions::allows($member->position_key, $role)) {
            $allowed = implode(' or ', array_map([AdminRoles::class, 'label'], $member->roles));

            return 'A ' . $member->position_label . ' can only have the ' . $allowed . ' role.';
        }

        return $member;
    }

    /** The second role ticked on the form, if the role and the member's position allow it. */
    private function switchRoleFor(Request $request, string $role, ?object $member): ?string
    {
        $other = AdminRoles::switchTarget($role);
        if (!$other || !$request->boolean('can_switch') || !Schema::hasColumn('admins', 'switch_role')) {
            return null;
        }
        if ($member && !OscaPositions::allows($member->position_key, $other)) {
            return null;
        }

        return $other;
    }

    public function storeAccount(Request $request)
    {
        $linked = OscaPositions::ready();
        $request->validate([
            // Office accounts take the name of the OSCA member; only a Barangay Admin's name is typed.
            'full_name' => [$linked ? 'required_if:role,barangay_admin' : 'required', 'nullable', 'string', 'max:150'],
            'username'  => ['required', 'string', 'max:100', 'unique:admins,username', 'unique:barangay_admin_accounts,username'],
            'password'  => 'required|string|min:6|confirmed',
            'role'      => ['required', Rule::in(AdminRoles::all())],
            'osca_member_id' => $linked ? ['nullable', 'required_unless:role,barangay_admin', 'integer'] : ['nullable'],
            'barangay_id' => ['nullable', 'required_if:role,barangay_admin', 'exists:barangays,id'],
        ] + self::CONTACT_RULES, [
            'role.required' => 'Choose the role of this account.',
            'full_name.required_if' => 'Enter the name of this Barangay Admin.',
            'osca_member_id.required_unless' => 'Choose the OSCA member who will use this account.',
            'barangay_id.required_if' => 'Choose the barangay of this Barangay Admin.',
        ]);
        $role = $request->role;

        // A Barangay Admin lives in its own table; one per barangay.
        if ($role === 'barangay_admin') {
            $request->validate(['email' => 'nullable|email|max:255|unique:barangay_admin_accounts,email']);
            $current = DB::table('barangay_admin_accounts')->where('barangay_id', $request->barangay_id)
                ->where('role', 'barangay_admin')->where('status', 'Active')->whereNull('archived_at')->value('username');
            if ($current) {
                return back()->withErrors(['barangay_id' => 'This barangay already has a Barangay Admin account (' . $current . '). Deactivate it first to make a new one.'])->withInput();
            }
            $id = BarangayAdminAppointment::appoint((int) $request->barangay_id, [
                'name' => $request->full_name,
                'username' => $request->username,
                'password' => $request->password,
                'email' => trim((string) $request->email) ?: null,
                'phone' => trim((string) $request->contact_number) ?: null,
                'address' => trim((string) $request->address) ?: null,
            ]);
            $barangay = DB::table('barangays')->where('id', $request->barangay_id)->value('name');
            $this->logActivity('created_account', 'barangay_admin', $id, $request->full_name, 'New account: Barangay Admin of ' . $barangay . '.');

            return redirect()->route('admin.system.accounts')
                ->with('success', 'New account created: Barangay Admin of ' . $barangay . '.');
        }

        $fullName = trim((string) $request->full_name);
        $position = null;
        $memberId = null;
        $member = null;
        if ($linked) {
            $member = $this->memberForAccount($request, $role);
            if (is_string($member)) {
                return back()->withErrors(['osca_member_id' => $member])->withInput();
            }
            $fullName = $member->member_name;
            $position = $member->position_label;
            $memberId = $member->id;
        }

        $row = [
            'full_name'  => $fullName,
            'username'   => $request->username,
            'password'   => Hash::make($request->password),
            'role'       => $role,
            'active'     => 1,
            'created_at' => now(),
        ];
        if (Schema::hasColumn('admins', 'position')) {
            $row['position'] = $position;
        }
        if ($linked) {
            $row['osca_member_id'] = $memberId;
        }
        if (Schema::hasColumn('admins', 'switch_role')) {
            $row['switch_role'] = $this->switchRoleFor($request, $role, $member);
        }
        $row += $this->contactDetails($request);
        $id = DB::table('admins')->insertGetId($row);

        $roleLabel = AdminRoles::label($role);
        $this->logActivity('created_account', 'admin', $id, $fullName, 'New account: ' . $roleLabel . '.');

        return redirect()->route('admin.system.accounts')
            ->with('success', 'New account created: ' . $fullName . ' (' . $roleLabel . '). They sign in under ' . AdminRoles::GROUPS[AdminRoles::groupOf($role)][0] . '.');
    }

    public function editAccountForm($id)
    {
        $account = DB::table('admins')->find($id);
        abort_if(!$account, 404);
        $account->position = AdminRoles::designation($account->position ?? null);
        $account->osca_member_id = $account->osca_member_id ?? null;

        return view('admin.system.accounts.edit', compact('account'));
    }

    public function updateAccount(Request $request, $id)
    {
        $account = DB::table('admins')->find($id);
        abort_if(!$account, 404);

        $linked = OscaPositions::ready();
        $request->validate([
            'full_name' => [$linked ? 'nullable' : 'required', 'string', 'max:150'],
            'username'  => [
                'required',
                'string',
                'max:100',
                Rule::unique('admins', 'username')->ignore($id),
                'unique:barangay_admin_accounts,username',
            ],
            'role'      => ['required', Rule::in(AdminRoles::officeRoles())],
            'osca_member_id' => $linked ? ['required', 'integer'] : ['nullable'],
        ] + self::CONTACT_RULES, [
            'role.required' => 'Choose the role of this account.',
            'osca_member_id.required' => 'Choose the OSCA member who uses this account.',
        ]);
        $role = $request->role;

        $fullName = trim((string) $request->full_name);
        $member = null;
        $row = [
            'full_name' => $fullName,
            'username'  => $request->username,
            'role'      => $role,
        ];
        if ($linked) {
            $member = $this->memberForAccount($request, $role, $account->osca_member_id ? (int) $account->osca_member_id : null);
            if (is_string($member)) {
                return back()->withErrors(['osca_member_id' => $member])->withInput();
            }
            $fullName = $member->member_name;
            $row['full_name'] = $fullName;
            $row['osca_member_id'] = $member->id;
            if (Schema::hasColumn('admins', 'position')) {
                $row['position'] = $member->position_label;
            }
        }
        if (Schema::hasColumn('admins', 'switch_role')) {
            $row['switch_role'] = $this->switchRoleFor($request, $role, $member);
        }

        // Your own account must keep the role you are signed in as.
        if ((int) $account->id === (int) session('admin_id')
            && !in_array(session('role'), array_filter([$role, $row['switch_role'] ?? null]), true)) {
            return redirect()->back()
                ->with('error', 'You cannot take away the role you are using now (' . AdminRoles::label(session('role')) . ').')
                ->withInput();
        }

        $row += $this->contactDetails($request);
        DB::table('admins')->where('id', $id)->update($row);

        $this->logActivity('updated_account', 'admin', $id, $fullName,
            'Details updated: ' . AdminRoles::label($role) . '.');

        return redirect()->route('admin.system.accounts')->with('success', 'Account updated.');
    }

    public function editBarangayAdminAccount($id)
    {
        $account = DB::table('barangay_admin_accounts')
            ->join('barangays', 'barangay_admin_accounts.barangay_id', '=', 'barangays.id')
            ->select('barangay_admin_accounts.*', 'barangays.name as barangay_name')
            ->where('barangay_admin_accounts.id', $id)
            ->where('barangay_admin_accounts.role', 'barangay_admin')
            ->whereNull('barangay_admin_accounts.archived_at')
            ->first();

        abort_if(!$account, 404);

        return view('admin.system.accounts.edit-barangay-admin', compact('account'));
    }

    public function updateBarangayAdminAccount(Request $request, $id)
    {
        $account = DB::table('barangay_admin_accounts')
            ->where('role', 'barangay_admin')
            ->whereNull('archived_at')
            ->where('id', $id)
            ->first();
        abort_if(!$account, 404);

        $validated = $request->validate([
            'brgy_staff_name' => 'required|string|max:100',
            'username' => [
                'required',
                'string',
                'max:50',
                Rule::unique('barangay_admin_accounts', 'username')->ignore($id),
                'unique:admins,username',
            ],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('barangay_admin_accounts', 'email')->ignore($id)],
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
        ]);
        if (!Schema::hasColumn('barangay_admin_accounts', 'address')) {
            unset($validated['address']);
        }

        DB::table('barangay_admin_accounts')->where('id', $id)->update([
            ...$validated,
        ]);

        $this->logActivity(
            'updated_barangay_admin_account',
            'barangay_admin',
            $id,
            $validated['brgy_staff_name'],
            'Account details updated for Barangay ID ' . $account->barangay_id . '.'
        );

        $message = 'Barangay Admin account and About OSCA name updated.';
        // Saved from the pop-up: the page reloads itself and shows the message.
        if ($request->expectsJson()) {
            session()->flash('success', $message);

            return response()->json(['ok' => true, 'message' => $message]);
        }

        return redirect()->route('admin.system.accounts')->with('success', $message);
    }

    public function toggleAccountStatus($id)
    {
        $account = DB::table('admins')->find($id);
        if (!$account) {
            return redirect()->route('admin.system.accounts')->with('error', 'Account not found.');
        }

        if ($account->id == session('admin_id') && $account->active) {
            return redirect()->route('admin.system.accounts')
                ->with('error', 'You cannot deactivate your own account.');
        }

        DB::table('admins')->where('id', $id)->update(['active' => $account->active ? 0 : 1]);

        $this->logActivity($account->active ? 'deactivated_account' : 'activated_account',
            'admin', $id, $account->full_name ?? $account->username);

        return redirect()->back()
            ->with('success', $account->active ? 'Account deactivated.' : 'Account reactivated.');
    }

    public function unlockAccount(string $source, $id)
    {
        $table = self::SOURCE_TABLES[$source] ?? null;
        if (!$table) {
            abort(404);
        }

        $updates = [
            'failed_login_attempts' => 0,
            'login_locked_until' => null,
        ];

        if (Schema::hasColumn($table, 'updated_at')) {
            $updates['updated_at'] = now();
        }

        DB::table($table)->where('id', $id)->update($updates);

        $this->logActivity('account_unlocked', $source, $id, null, 'Account unlocked by the System Admin.');

        return redirect()->back()->with('success', 'Account unlocked.');
    }

    public function unlockRequests()
    {
        $requests = DB::table('senior_unlock_requests as r')
            ->join('seniors as s', 's.id', '=', 'r.senior_id')
            ->select(
                'r.*',
                's.first_name',
                's.last_name',
                's.username',
                's.email',
                's.failed_login_attempts',
                's.login_locked_until'
            )
            ->orderByRaw("CASE WHEN r.status = 'Pending' THEN 0 ELSE 1 END")
            ->orderByDesc('r.requested_at')
            ->get();

        return view('admin.system.unlock_requests', compact('requests'));
    }

    public function approveUnlockRequest($id, AuthLockoutService $lockout)
    {
        $unlockRequest = DB::table('senior_unlock_requests')
            ->where('id', $id)
            ->where('status', 'Pending')
            ->first();

        abort_if(!$unlockRequest, 404);

        DB::transaction(function () use ($unlockRequest, $id, $lockout) {
            $lockout->resetAttempts('seniors', $unlockRequest->senior_id);

            DB::table('senior_unlock_requests')->where('id', $id)->update([
                'status' => 'Approved',
                'reviewed_by' => session('admin_id'),
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $senior = DB::table('seniors')->find($unlockRequest->senior_id);
        $this->logActivity(
            'senior_unlock_request_approved',
            'senior',
            $unlockRequest->senior_id,
            $senior ? "{$senior->last_name}, {$senior->first_name}" : null,
            'Senior account unlock request approved.'
        );

        return back()->with('success', 'Senior account unlocked.');
    }

    public function rejectUnlockRequest(Request $request, $id)
    {
        $request->validate([
            'reviewer_note' => 'nullable|string|max:500',
        ]);

        $updated = DB::table('senior_unlock_requests')
            ->where('id', $id)
            ->where('status', 'Pending')
            ->update([
                'status' => 'Rejected',
                'reviewed_by' => session('admin_id'),
                'reviewer_note' => $request->reviewer_note,
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);

        abort_if(!$updated, 404);

        $unlockRequest = DB::table('senior_unlock_requests')->find($id);
        $this->logActivity(
            'senior_unlock_request_rejected',
            'senior',
            $unlockRequest->senior_id,
            null,
            'Senior account unlock request rejected.'
        );

        return back()->with('success', 'Unlock request rejected.');
    }

    public function activateBarangayAdmin($id)
    {
        $account = DB::table('barangay_admin_accounts')->whereNull('archived_at')->find($id);
        abort_if(!$account, 404);
        DB::table('barangay_admin_accounts')->where('id', $id)->update(['status' => 'Active']);
        $this->logActivity('activated_account', 'barangay_admin', $id, $account->brgy_staff_name ?? null);

        return redirect()->back()->with('success', 'Account activated.');
    }

    public function deactivateBarangayAdmin($id)
    {
        $account = DB::table('barangay_admin_accounts')->whereNull('archived_at')->find($id);
        abort_if(!$account, 404);
        DB::table('barangay_admin_accounts')->where('id', $id)->update(['status' => 'Inactive']);
        $this->logActivity('deactivated_account', 'barangay_admin', $id, $account->brgy_staff_name ?? null);

        return redirect()->back()->with('success', 'Account deactivated.');
    }

    // ==========================================================
    // 2. RESET PASSWORD
    // ==========================================================
    public function resetPasswordIndex(Request $request)
    {
        // Only accounts that can sign in (a senior imported without an account has no username and no
        // password to reset). The search and the paging run in the database, 25 accounts per page.
        $search = trim((string) $request->query('q', ''));
        $accounts = DB::query()->fromSub($this->unifiedAccountsQuery(), 'accounts')
            ->whereNotNull('username')->where('username', '<>', '')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('display_name', 'like', '%' . $search . '%')
                ->orWhere('username', 'like', '%' . $search . '%')))
            ->orderBy('display_name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.system.reset_password.index', compact('accounts'));
    }

    public function resetPassword(Request $request, string $source, $id)
    {
        abort_unless(array_key_exists($source, self::SOURCE_TABLES), 404);
        $table = self::SOURCE_TABLES[$source];

        // A senior's new password follows the senior rules (8+, capital, number, special character).
        $request->validate(
            ['password' => $source === 'senior' ? \App\Services\SeniorPassword::rules() : 'required|string|min:6|confirmed'],
            $source === 'senior' ? \App\Services\SeniorPassword::messages() : []
        );

        $record = DB::table($table)->find($id);
        abort_if(!$record, 404);

        DB::table($table)->where('id', $id)->update(['password' => Hash::make($request->password)]);
        // A forgotten admin PIN is cleared with the password: the admin sets a new one on the next sign-in.
        \App\Services\AdminPin::clear($table, (int) $id);

        $name = match ($source) {
            'admin'          => $record->full_name ?? $record->username,
            'barangay_admin' => $record->brgy_staff_name ?? $record->username,
            'senior'         => "{$record->last_name}, {$record->first_name}",
        };

        $this->logActivity('reset_password', $source, $id, $name);

        return redirect()->route('admin.system.reset_password')
            ->with('success', "Password reset for {$name}." . ($source !== 'senior' && \App\Services\AdminPin::enabled() ? ' Their PIN was cleared; they set a new one on the next sign-in.' : ''));
    }

    // ==========================================================
    // 3. SYSTEM ACTIVITY
    // ==========================================================
    public function activityIndex(Request $request)
    {
        // Outside office hours (8 AM to 5 PM, Monday to Friday): sign-ins, failed sign-ins and actions.
        if (in_array($request->input('action'), ['after_hours', 'late_night'], true)) {
            $entries = \App\Services\OfficeHours::entries($request->input('from'), $request->input('to'), $request->input('action') === 'late_night');
            $page = max(1, (int) $request->input('page', 1));
            $logs = new \Illuminate\Pagination\LengthAwarePaginator($entries->forPage($page, 25)->values(), $entries->count(), 25, $page,
                ['path' => $request->url(), 'query' => $request->query()]);
            $afterHours = true;

            return view('admin.system.activity.index', compact('logs', 'afterHours'));
        }

        $query = SystemActivityLog::query()->orderByDesc('created_at');

        if ($request->input('action') === 'security') {
            $query->whereIn('action', SystemActivityLog::SECURITY_ACTIONS);
        } elseif ($request->filled('action')) {
            $query->where('action', $request->action);
        }
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }

        $logs = $query->paginate(25)->withQueryString();

        return view('admin.system.activity.index', compact('logs'));
    }

    /** Data Privacy Act: who opened which senior's documents, and when. */
    public function documentAccess(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'role' => 'nullable|string|max:40',
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);
        $ready = \App\Services\DocumentAccessLog::ready();
        $logs = $ready
            ? DB::table('document_access_logs')
                ->leftJoin('seniors', 'seniors.id', '=', 'document_access_logs.senior_id')
                ->when($filters['q'] ?? null, function ($query, $q) {
                    $term = '%' . $q . '%';
                    $query->where(fn ($w) => $w->where('seniors.first_name', 'like', $term)->orWhere('seniors.last_name', 'like', $term)
                        ->orWhere('seniors.osca_id_no', 'like', $term)->orWhere('document_access_logs.viewer_name', 'like', $term));
                })
                ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('document_access_logs.viewer_role', $role))
                ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('document_access_logs.viewed_at', '>=', $from))
                ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('document_access_logs.viewed_at', '<=', $to))
                ->orderByDesc('document_access_logs.viewed_at')->orderByDesc('document_access_logs.id')
                ->select('document_access_logs.*', 'seniors.first_name', 'seniors.last_name', 'seniors.osca_id_no')
                ->paginate(30)->withQueryString()
            : null;

        return view('admin.system.document_access', compact('logs', 'ready'));
    }

    // ==========================================================
    // 4. SETTINGS & MAINTENANCE
    // ==========================================================
    public function settingsIndex(Request $request)
    {
        $allowedSections = ['smtp', 'sms', 'messages', 'links', 'notifications', 'security', 'backup', 'general'];
        // Old link: Email Templates now sit in Messages together with the SMS wording and the site link.
        $requested = $request->query('section', 'general') === 'emails' ? 'messages' : $request->query('section', 'general');
        $section = in_array($requested, $allowedSections, true) ? $requested : 'general';

        // A button link saved earlier in the email layout becomes the one site link (once).
        $oldEmailLink = trim((string) SystemSettingsService::get('email_tpl.footer.link'));
        if ($oldEmailLink !== '') {
            if (trim((string) SystemSettingsService::get('public_site_url')) === '') {
                SystemSettingsService::set('public_site_url', $oldEmailLink);
            }
            SystemSettingsService::set('email_tpl.footer.link', null);
        }

        $settings = [
            'site_name'           => SystemSettingsService::get('site_name'),
            'public_site_url'     => SystemSettingsService::get('public_site_url'),
            'maintenance_mode'    => SystemSettingsService::get('maintenance_mode'),
            'maintenance_message' => SystemSettingsService::get('maintenance_message'),
            'office_address'      => SystemSettingsService::get('office_address'),
            'office_hours'        => SystemSettingsService::get('office_hours'),
            'office_phone'        => SystemSettingsService::get('office_phone'),
            'office_email'        => SystemSettingsService::get('office_email'),
            'office_vision'       => SystemSettingsService::get('office_vision'),
            'office_mission'      => SystemSettingsService::get('office_mission'),
            'landing_hero_image'  => SystemSettingsService::get('landing_hero_image'),
            'smtp_enabled'        => SystemSettingsService::get('smtp_enabled', '0'),
            'smtp_host'           => SystemSettingsService::get('smtp_host', ''),
            'smtp_port'           => SystemSettingsService::get('smtp_port', '587'),
            'smtp_encryption'     => SystemSettingsService::get('smtp_encryption', 'tls'),
            'smtp_username'       => SystemSettingsService::get('smtp_username', ''),
            'smtp_from_address'   => SystemSettingsService::get('smtp_from_address', ''),
            'smtp_from_name'      => SystemSettingsService::get('smtp_from_name', 'OSCA SeniorCare'),
            'smtp_password_set'   => (bool) SystemSettingsService::get('smtp_password'),
        ];

        $notifications = [
            'email' => SystemSettingsService::get('notifications_email_enabled', '1'),
            'in_app' => SystemSettingsService::get('notifications_in_app_enabled', '1'),
        ];

        $security = [
            'lockout_attempts' => SystemSettingsService::get('security_lockout_attempts', '3'),
            'lockout_hours' => SystemSettingsService::get('security_lockout_hours', '24'),
            'form_lock_attempts' => (string) \App\Services\LoginFormLock::tries(),
            'form_lock_seconds' => \App\Services\LoginFormLock::seconds(),
            'otp' => collect(\App\Services\Otp::SETTINGS)->map(fn ($key) => SystemSettingsService::get($key, '1') === '1')->all(),
            'pin' => SystemSettingsService::get(\App\Services\AdminPin::SETTING, '1') === '1',
            'pin_ready' => \App\Services\AdminPin::ready(),
            'idle_minutes' => (int) SystemSettingsService::get(\App\Services\AdminPin::IDLE_SETTING, (string) \App\Services\AdminPin::DEFAULT_IDLE_MINUTES),
            'otp_ready' => \App\Services\Otp::ready(),
            'otp_email' => \App\Services\Otp::emailAvailable(),
            'otp_sms' => \App\Services\Otp::smsAvailable(),
        ];

        $systemInfo = [
            'laravel_version' => app()->version(),
            'php_version'     => phpversion(),
            'db_connection'   => config('database.default'),
            'environment'     => app()->environment(),
        ];

        $backups = $this->backupFiles();
        $backupAvailable = app(DatabaseBackupService::class)->isAvailable();
        // When each kind was last downloaded (kept off the server), and which files were.
        $backupReminder = $section === 'backup' ? app(\App\Services\BackupDownloadReminder::class) : null;
        $backupDownloads = $backupReminder?->status() ?? [];
        $downloadedBackups = $backupReminder?->downloadedFiles() ?? [];
        $automation = [
            'backup_enabled' => SystemSettingsService::get('automation_backup_enabled', '1') === '1',
            'backup_keep' => (int) SystemSettingsService::get('automation_backup_keep', '14'),
            'last_run_at' => SystemSettingsService::get('automation_last_run_at'),
            'last_results' => json_decode((string) SystemSettingsService::get('automation_last_results'), true) ?: [],
        ];

        $sms = $section === 'sms' ? [
            'enabled' => SystemSettingsService::get('sms_enabled', '0') === '1',
            'token_set' => \App\Services\SmsService::token() !== '',
            'provider' => \App\Services\SmsService::provider(),
            'credits' => \App\Services\SmsService::credits(),
            // How far each recent SMS got at IPROG (pending, completed...).
            'recent' => \App\Services\SmsService::refreshStatuses(),
        ] : null;

        return view('admin.system.settings.index', compact(
            'sms',
            'settings',
            'notifications',
            'security',
            'systemInfo',
            'backups',
            'backupAvailable',
            'backupDownloads',
            'downloadedBackups',
            'automation',
            'section'
        ));
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'site_name'           => 'required|string|max:150',
            'public_site_url'     => ['nullable', 'string', 'max:150', 'regex:/^(https?:\/\/)?[a-z0-9.-]+\.[a-z]{2,}(\/\S*)?$/i'],
            'maintenance_mode'    => 'required|in:0,1',
            'maintenance_message' => 'nullable|string|max:500',
            'office_address'      => 'nullable|string|max:200',
            'office_hours'        => 'nullable|string|max:150',
            'office_phone'        => 'nullable|string|max:60',
            'office_email'        => 'nullable|email|max:150',
            'office_vision'       => 'nullable|string|max:1000',
            'office_mission'      => 'nullable|string|max:1500',
            'landing_hero_image'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:6144',
            'landing_hero_reset'  => 'nullable|in:1',
        ], [
            'landing_hero_image.image' => 'The home page photo must be a JPG, PNG or WEBP image.',
            'landing_hero_image.max' => 'The home page photo can be up to 6 MB.',
        ]);
        // Home page photo: a new upload replaces the old one; "Use the default photo" removes it.
        $oldHero = (string) SystemSettingsService::get('landing_hero_image');
        if ($request->hasFile('landing_hero_image')) {
            SystemSettingsService::set('landing_hero_image', $request->file('landing_hero_image')->store('site', 'public'));
        } elseif ($request->input('landing_hero_reset') === '1') {
            SystemSettingsService::set('landing_hero_image', '');
        }
        $newHero = (string) SystemSettingsService::get('landing_hero_image');
        if ($oldHero !== '' && $oldHero !== $newHero) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($oldHero);
        }
        foreach (['office_address', 'office_hours', 'office_phone', 'office_email', 'office_vision', 'office_mission'] as $officeKey) {
            if ($request->has($officeKey)) {
                SystemSettingsService::set($officeKey, trim((string) $request->input($officeKey)));
            }
        }

        SystemSettingsService::set('site_name', trim($request->site_name));
        if ($request->has('public_site_url')) {
            SystemSettingsService::set('public_site_url', trim((string) $request->public_site_url) ?: SystemSettingsService::DEFAULTS['public_site_url']);
        }
        SystemSettingsService::set('maintenance_mode', $request->maintenance_mode);
        SystemSettingsService::set('maintenance_message', $request->maintenance_message);

        $this->logActivity('updated_settings', null, null, null,
            'Maintenance mode: ' . ($request->maintenance_mode === '1' ? 'ON' : 'OFF'));

        return redirect()->route('admin.system.settings')->with('success', 'Settings saved.');
    }

    public function updateMailSettings(Request $request)
    {
        $data = $request->validate([
            'smtp_enabled' => ['required', Rule::in(['0', '1'])],
            'smtp_host' => ['nullable', 'required_if:smtp_enabled,1', 'string', 'max:255'],
            'smtp_port' => ['nullable', 'required_if:smtp_enabled,1', 'integer', 'min:1', 'max:65535'],
            'smtp_encryption' => ['required', Rule::in(['none', 'tls', 'ssl'])],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:1024'],
            'clear_smtp_password' => ['nullable', 'boolean'],
            'smtp_from_address' => ['nullable', 'required_if:smtp_enabled,1', 'email', 'max:255'],
            'smtp_from_name' => ['nullable', 'required_if:smtp_enabled,1', 'string', 'max:255'],
        ]);

        foreach (['smtp_enabled', 'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_from_address', 'smtp_from_name'] as $key) {
            SystemSettingsService::set($key, trim((string) ($data[$key] ?? '')));
        }

        if ($request->boolean('clear_smtp_password')) {
            SystemSettingsService::set('smtp_password', null);
        } elseif (!empty($data['smtp_password'])) {
            SystemSettingsService::set('smtp_password', Crypt::encryptString($data['smtp_password']));
        }

        SystemSettingsService::applyMailConfig();
        $this->logActivity('updated_smtp_settings', null, null, null, 'SMTP configuration updated.');

        return redirect()->route('admin.system.settings', ['section' => 'smtp']);
    }

    public function testMailSettings(Request $request)
    {
        $data = $request->validate([
            'test_email' => ['required', 'email', 'max:255'],
        ]);

        if (SystemSettingsService::get('smtp_enabled', '0') !== '1') {
            return redirect()->route('admin.system.settings', ['section' => 'smtp'])
                ->with('error', 'Enable SMTP before sending a test email.');
        }

        try {
            SystemSettingsService::applyMailConfig();
            Mail::mailer('smtp')->raw('SMTP test from the OSCA SeniorCare System Admin was successful.', function ($message) use ($data) {
                $message->to($data['test_email'])->subject('OSCA SeniorCare SMTP Test');
            });
        } catch (Throwable $exception) {
            report($exception);
            return redirect()->route('admin.system.settings', ['section' => 'smtp'])
                ->with('error', 'The test email could not be sent. Check the SMTP host, port, encryption and credentials.');
        }

        $this->logActivity('tested_smtp_settings', null, null, null, 'Sent an SMTP test email.');

        return redirect()->route('admin.system.settings', ['section' => 'smtp'])
            ->with('success', 'SMTP test email sent to ' . $data['test_email'] . '.');
    }

    public function updateNotificationSettings(Request $request)
    {
        $data = $request->validate([
            'notifications_email_enabled' => ['required', Rule::in(['0', '1'])],
            'notifications_in_app_enabled' => ['required', Rule::in(['0', '1'])],
        ]);

        foreach ($data as $key => $value) {
            SystemSettingsService::set($key, $value);
        }

        $this->logActivity('updated_notification_settings', null, null, null, 'Notification channels updated.');

        return redirect()->route('admin.system.settings', ['section' => 'notifications'])
            ->with('success', 'Notification settings saved.');
    }

    public function updateSecuritySettings(Request $request)
    {
        $data = $request->validate([
            'security_lockout_attempts' => ['required', 'integer', 'min:2', 'max:10'],
            'security_lockout_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'security_form_lock_attempts' => ['sometimes', 'required', 'integer', 'min:1', 'max:10'],
            'form_lock_amount' => ['sometimes', 'required', 'integer', 'min:0', 'max:3600'],
            'form_lock_unit' => ['required_with:form_lock_amount', Rule::in(['seconds', 'minutes'])],
            'security_otp_admin_login' => ['sometimes', Rule::in(['0', '1'])],
            'security_idle_lock_minutes' => ['sometimes', 'required', 'integer', 'min:0', 'max:120'],
            'security_otp_contact_change' => ['sometimes', Rule::in(['0', '1'])],
            'security_otp_registration' => ['sometimes', Rule::in(['0', '1'])],
        ]);
        // The form lock time is kept in seconds; up to one hour.
        if (isset($data['form_lock_amount'])) {
            $seconds = (int) $data['form_lock_amount'] * ($data['form_lock_unit'] === 'minutes' ? 60 : 1);
            if ($seconds > \App\Services\LoginFormLock::MAX_SECONDS) {
                return back()->withInput()->withErrors(['form_lock_amount' => 'The login form lock can be up to 60 minutes (3600 seconds).']);
            }
            $data['security_form_lock_seconds'] = $seconds;
        }
        unset($data['form_lock_amount'], $data['form_lock_unit']);

        foreach ($data as $key => $value) {
            SystemSettingsService::set($key, (string) $value);
        }

        $this->logActivity('updated_security_settings', null, null, null, 'Login lockout policy updated.');

        return redirect()->route('admin.system.settings', ['section' => 'security'])
            ->with('success', 'Security settings saved.');
    }

    public function updateAutomationSettings(Request $request)
    {
        $data = $request->validate([
            'automation_backup_enabled' => ['required', Rule::in(['0', '1'])],
            'automation_backup_keep' => ['required', 'integer', 'min:3', 'max:90'],
        ]);

        SystemSettingsService::set('automation_backup_enabled', $data['automation_backup_enabled']);
        SystemSettingsService::set('automation_backup_keep', (string) $data['automation_backup_keep']);
        $this->logActivity('updated_automation_settings', null, null, null, 'Automatic backup settings updated.');

        return redirect()->route('admin.system.settings', ['section' => 'backup'])
            ->with('success', 'Automation settings saved.');
    }

    public function updateSmsSettings(Request $request)
    {
        $data = $request->validate([
            'sms_enabled' => ['required', Rule::in(['0', '1'])],
            'sms_api_token' => ['nullable', 'string', 'max:255'],
            'clear_sms_api_token' => ['nullable', 'boolean'],
            'sms_provider' => ['required', Rule::in(['0', '1', '2'])],
        ]);

        if ($request->boolean('clear_sms_api_token')) {
            SystemSettingsService::set('sms_api_token', null);
        } elseif (filled($data['sms_api_token'] ?? null)) {
            SystemSettingsService::set('sms_api_token', Crypt::encryptString(trim($data['sms_api_token'])));
        }
        if ($data['sms_enabled'] === '1' && \App\Services\SmsService::token() === '') {
            return redirect()->route('admin.system.settings', ['section' => 'sms'])
                ->withInput()->with('error', 'Enter the IPROG API token before turning SMS on.');
        }
        SystemSettingsService::set('sms_enabled', $data['sms_enabled']);
        SystemSettingsService::set('sms_provider', $data['sms_provider']);
        $this->logActivity('updated_sms_settings', null, null, null, 'SMS settings updated (' . ($data['sms_enabled'] === '1' ? 'on' : 'off') . ').');

        return redirect()->route('admin.system.settings', ['section' => 'sms'])->with('success', 'SMS settings saved.');
    }

    public function testSmsSettings(Request $request)
    {
        $data = $request->validate(['test_phone' => ['required', 'string', 'max:20']]);
        $phone = \App\Services\SmsService::normalize($data['test_phone']);
        if (!$phone) {
            return redirect()->route('admin.system.settings', ['section' => 'sms'])->withInput()
                ->with('error', 'Enter a Philippine mobile number, for example 09171234567.');
        }
        if (\App\Services\SmsService::token() === '') {
            return redirect()->route('admin.system.settings', ['section' => 'sms'])->with('error', 'Save the IPROG API token first.');
        }

        $ok = \App\Services\SmsService::send($phone, 'OSCA SeniorCare: Test SMS mula sa System Admin. Gumagana ang SMS.', 'test');
        $this->logActivity('tested_sms_settings', null, null, null, 'Sent a test SMS.');

        return redirect()->route('admin.system.settings', ['section' => 'sms'])
            ->with($ok ? 'success' : 'error', $ok ? 'Test SMS sent. It may take a minute to arrive.' : 'The test SMS was not sent. See "Recent SMS" below for the reason.');
    }

    public function updateSmsTemplates(Request $request)
    {
        $keys = array_keys(\App\Services\SmsTemplates::DEFAULTS);
        if ($request->input('action') === 'reset') {
            \App\Services\SmsTemplates::resetAll();
            $message = 'SMS messages reset to the default text.';
        } else {
            $rules = [];
            foreach ($keys as $key) {
                $rules["text.{$key}"] = ['nullable', 'string', 'max:480'];
            }
            $data = $request->validate($rules);
            foreach ($keys as $key) {
                \App\Services\SmsTemplates::save($key, $data['text'][$key] ?? null, $request->boolean("on.{$key}"));
            }
            $message = 'SMS messages saved.';
        }
        $this->logActivity('updated_sms_templates', null, null, null, $message);

        return redirect()->route('admin.system.settings', ['section' => 'messages'])->with('success', $message);
    }

    public function updateEmailTemplate(Request $request, string $key)
    {
        abort_unless(array_key_exists($key, EmailTemplates::DEFAULTS), 404);

        $rules = [];
        foreach (EmailTemplates::fieldsOf($key) as $field) {
            $rules[$field] = in_array($field, EmailTemplates::LINK_FIELDS, true)
                ? ['nullable', 'string', 'max:300', 'regex:/^(https?:\/\/)?[a-z0-9.-]+\.[a-z]{2,}(:\d+)?(\/\S*)?$/i']
                : ['nullable', 'string', EmailTemplates::isShort($field) ? 'max:200' : 'max:3000'];
        }
        $data = $request->validate($rules, ['link.regex' => 'Enter a valid web link, for example https://example.com/page.']);

        if ($request->input('action') === 'reset') {
            EmailTemplates::reset($key);
            $message = 'Email template reset to the default text.';
        } else {
            EmailTemplates::save($key, $data);
            $message = 'Email template saved.';
        }
        $label = EmailTemplates::DEFAULTS[$key]['label'];
        $this->logActivity('updated_email_template', 'email_template', null, $key, "Updated email template: {$label}.");

        return redirect()->route('admin.system.settings', ['section' => 'messages'])->with('success', $message);
    }

    /** "Helpful Links" on the home page (DSWD, PhilHealth, …). */
    public function updatePublicLinks(Request $request)
    {
        if ($request->input('action') === 'reset') {
            \App\Services\PublicLinks::reset();
            $this->logActivity('updated_settings', null, null, null, 'Reset the Helpful Links on the home page.');

            return redirect()->route('admin.system.settings', ['section' => 'links'])->with('success', 'Helpful links reset to the default list.');
        }

        $request->validate([
            'links' => ['nullable', 'array', 'max:' . \App\Services\PublicLinks::MAX],
            'links.*.title' => ['nullable', 'string', 'max:80', 'required_with:links.*.url'],
            'links.*.url' => ['nullable', 'string', 'max:300', 'required_with:links.*.title', \App\Services\PublicLinks::URL_RULE],
            'links.*.description' => ['nullable', 'string', 'max:200'],
        ], [
            'links.*.title.required_with' => 'Type a name for this link.',
            'links.*.url.required_with' => 'Type the link (web address).',
            'links.*.url.regex' => 'Enter a valid web link, for example www.dswd.gov.ph.',
            'links.max' => 'Up to ' . \App\Services\PublicLinks::MAX . ' links only.',
        ]);
        $count = \App\Services\PublicLinks::save((array) $request->input('links', []));
        $this->logActivity('updated_settings', null, null, null, "Saved {$count} helpful link(s) on the home page.");

        return redirect()->route('admin.system.settings', ['section' => 'links'])
            ->with('success', $count ? "Helpful links saved ({$count}). They are shown on the home page." : 'All links removed. The Helpful Links section is hidden on the home page.');
    }

    /** The one site link used by every email button and by {link} in the SMS messages. */
    public function updateSiteLink(Request $request)
    {
        $request->validate(
            ['public_site_url' => ['nullable', 'string', 'max:150', 'regex:/^(https?:\/\/)?[a-z0-9.-]+\.[a-z]{2,}(:\d+)?(\/\S*)?$/i']],
            ['public_site_url.regex' => 'Enter a valid web link, for example ' . preg_replace('#^https?://#', '', url('/')) . '.']
        );
        $link = trim((string) $request->input('public_site_url'));
        SystemSettingsService::set('public_site_url', $link === '' ? null : EmailTemplates::normalizeLink($link));
        $this->logActivity('updated_settings', null, null, null, 'Changed the site link in emails and SMS to ' . SystemSettingsService::siteUrl() . '.');

        return redirect()->route('admin.system.settings', ['section' => 'messages'])->with('success', 'Site link saved. Emails and SMS now use ' . SystemSettingsService::siteUrl() . '.');
    }

    /** Sample of one email with the current wording, shown in the settings preview pop-up. */
    public function previewEmailTemplate(string $key)
    {
        abort_unless(array_key_exists($key, EmailTemplates::DEFAULTS), 404);

        $sample = new \App\Models\Senior();
        $sample->first_name = EmailTemplates::SAMPLE['name'];

        $mail = match ($key) {
            'registration_welcome' => new \App\Mail\SeniorRegistrationWelcomeMail($sample),
            'status_interview' => new \App\Mail\SeniorStatusChangedMail($sample, 'Interview'),
            'status_approved' => new \App\Mail\SeniorStatusChangedMail($sample, 'Approved'),
            'status_returned' => new \App\Mail\SeniorStatusChangedMail($sample, 'Returned', 'Kulang ang birth certificate.'),
            'status_rejected' => new \App\Mail\SeniorStatusChangedMail($sample, 'Rejected', 'Hindi tugma ang petsa ng kapanganakan sa valid ID.'),
            'temporary_password' => new \App\Mail\SeniorTemporaryPasswordMail($sample, 'Temp-4821'),
            'claim_code' => new \App\Mail\SeniorClaimVerificationCodeMail($sample, '482913'),
            'otp_code' => new \App\Mail\OtpCodeMail('482913', \App\Services\Otp::PURPOSES['password_reset'], EmailTemplates::SAMPLE['name']),
            'information' => new \App\Mail\SeniorInformationMail(
                EmailTemplates::SAMPLE['name'], 'Pulong ng mga Senior Citizen',
                'May pulong sa Barangay Hall sa Lunes. Inaanyayahan ang lahat ng senior citizen.',
                ['Petsa' => 'Lunes, 9:00 AM', 'Lugar' => 'Barangay Hall']
            ),
            default => new \App\Mail\ServiceApplicationUpdateMail(
                EmailTemplates::SAMPLE['name'], EmailTemplates::SAMPLE['service'], 'OSCA Office',
                ['Affidavit of Loss', 'Barangay Certificate'], 'Pending', 'Natanggap ang iyong application.'
            ),
        };

        return response($mail->render())->header('X-Frame-Options', 'SAMEORIGIN');
    }

    public function secureOldUploads()
    {
        $moved = \App\Services\SeniorFiles::moveOldFiles();
        $this->logActivity('secured_old_uploads', null, null, null, "Moved {$moved} old upload(s) to private storage.");

        return redirect()->route('admin.system.settings', ['section' => 'backup'])
            ->with('success', "{$moved} old upload(s) moved to private storage.");
    }

    /** Removes uploaded senior files that no record points to any more (see UnusedUploads). */
    public function deleteUnusedUploads()
    {
        [$count, $bytes] = \App\Services\UnusedUploads::delete();
        $size = \App\Services\UnusedUploads::humanSize($bytes);
        $this->logActivity('deleted_unused_uploads', 'files', null, null, "Deleted {$count} unused upload(s) ({$size}).");

        return redirect()->route('admin.system.settings', ['section' => 'backup'])
            ->with('success', $count ? "{$count} unused file(s) deleted ({$size} freed)." : 'No unused files were found.');
    }

    public function createDatabaseBackup()
    {
        try {
            $filename = app(DatabaseBackupService::class)->create();
        } catch (\RuntimeException $exception) {
            return redirect()->route('admin.system.settings', ['section' => 'backup'])
                ->with('error', $exception->getMessage());
        }

        $this->logActivity('created_database_backup', 'database', null, $filename, 'Created a database backup.');

        return redirect()->route('admin.system.settings', ['section' => 'backup'])
            ->with('success', 'Database backup created.');
    }

    /** A ZIP of every uploaded file (IDs, documents, photos), next to the database backups. */
    public function createFilesBackup(\App\Services\FileBackupService $files)
    {
        try {
            $filename = $files->create();
        } catch (\RuntimeException $exception) {
            return redirect()->route('admin.system.settings', ['section' => 'backup'])
                ->with('error', $exception->getMessage());
        }
        $removed = $files->prune();

        $this->logActivity('created_files_backup', 'files', null, $filename, 'Created a backup of the uploaded files' . ($removed ? "; removed {$removed} old one(s)." : '.'));

        return redirect()->route('admin.system.settings', ['section' => 'backup'])
            ->with('success', 'Files backup created. Download it and keep a copy outside the server too.');
    }

    public function downloadDatabaseBackup(string $filename)
    {
        $isFiles = (bool) preg_match(\App\Services\FileBackupService::FILENAME_PATTERN, $filename);
        abort_unless($isFiles || preg_match(DatabaseBackupService::FILENAME_PATTERN, $filename), 404);

        $path = ($isFiles ? app(\App\Services\FileBackupService::class) : app(DatabaseBackupService::class))->directory() . DIRECTORY_SEPARATOR . $filename;
        abort_unless(File::isFile($path), 404);
        $this->logActivity('downloaded_backup', $isFiles ? 'files' : 'database', null, $filename, 'Downloaded a backup.');

        return response()->download($path, $filename, ['Content-Type' => $isFiles ? 'application/zip' : 'application/sql']);
    }

    /** Database dumps and files ZIPs, newest first. */
    private function backupFiles(): array
    {
        return app(DatabaseBackupService::class)->files()
            ->concat(app(\App\Services\FileBackupService::class)->files())
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->take(20)
            ->map(fn ($file) => [
                'filename' => $file->getFilename(),
                'kind' => str_starts_with($file->getFilename(), 'osca-files-') ? 'Files' : 'Database',
                'size' => $file->getSize(),
                'created_at' => \Illuminate\Support\Carbon::createFromTimestamp($file->getMTime()),
            ])
            ->values()
            ->all();
    }

    // ==========================================================
    // Shared helpers
    // ==========================================================
    private function logActivity(string $action, ?string $targetType, $targetId, ?string $targetName, ?string $description = null): void
    {
        SystemActivityLog::create([
            'actor_admin_id' => session('account_source') === 'barangay_admin' ? null : session('admin_id'),
            'actor_name'     => session('full_name') ?? session('username'),
            'action'         => $action,
            'target_type'    => $targetType,
            'target_id'      => $targetId,
            'target_name'    => $targetName,
            'description'    => $description,
            'created_at'     => now(),
        ]);
    }

    private function roleSummary(): array
    {
        $admins = DB::table('admins')->select('role', DB::raw('COUNT(*) as total'))->groupBy('role')->pluck('total', 'role');
        $switches = Schema::hasColumn('admins', 'switch_role')
            ? DB::table('admins')->whereNotNull('switch_role')->select('switch_role', DB::raw('COUNT(*) as total'))->groupBy('switch_role')->pluck('total', 'switch_role')
            : collect();
        $summary = [];
        foreach (AdminRoles::officeRoles() as $role) {
            // Accounts that can switch to a role count under it too.
            $summary[$role] = (int) ($admins[$role] ?? 0) + (int) ($switches[$role] ?? 0);
        }
        $summary['barangay_admin'] = DB::table('barangay_admin_accounts')->where('role', 'barangay_admin')->whereNull('archived_at')->count();
        $summary['senior'] = DB::table('seniors')->count();

        return $summary;
    }

        private function unifiedAccountsQuery()
    {
        $col = 'utf8mb4_general_ci'; // must match your database collation

        $adminsQuery = DB::table('admins')->select(
            'id',
            DB::raw("CONVERT(username USING utf8mb4) COLLATE {$col} as username"),
            DB::raw("CONVERT(COALESCE(full_name, username) USING utf8mb4) COLLATE {$col} as display_name"),
            DB::raw("CONVERT(role USING utf8mb4) COLLATE {$col} as role"),
            DB::raw("COALESCE(active, 1) as active"),
            'failed_login_attempts',
            'login_locked_until',
            'created_at',
            DB::raw("'admins' as source_table"),
            DB::raw("'admin' as source_key")
        );

        $barangayQuery = DB::table('barangay_admin_accounts')->whereNull('archived_at')->select(
            'id',
            DB::raw("CONVERT(username USING utf8mb4) COLLATE {$col} as username"),
            DB::raw("CONVERT(brgy_staff_name USING utf8mb4) COLLATE {$col} as display_name"),
            DB::raw("CONVERT(role USING utf8mb4) COLLATE {$col} as role"),
            DB::raw("CASE WHEN status = 'Active' THEN 1 ELSE 0 END as active"),
            'failed_login_attempts',
            'login_locked_until',
            'created_at',
            DB::raw("'barangay_admin_accounts' as source_table"),
            DB::raw("'barangay_admin' as source_key")
        );

        $seniorQuery = DB::table('seniors')->select(
            'id',
            DB::raw("CONVERT(username USING utf8mb4) COLLATE {$col} as username"),
            DB::raw("CONVERT(CONCAT(last_name, ', ', first_name) USING utf8mb4) COLLATE {$col} as display_name"),
            DB::raw("'senior' as role"),
            'active',
            'failed_login_attempts',
            'login_locked_until',
            'created_at',
            DB::raw("'seniors' as source_table"),
            DB::raw("'senior' as source_key")
        );

        return $adminsQuery->unionAll($barangayQuery)->unionAll($seniorQuery);
    }
}
