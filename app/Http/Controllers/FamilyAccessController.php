<?php

namespace App\Http\Controllers;

use App\Services\LoginFormLock;
use App\Services\SeniorDeviceSessions;
use App\Services\SeniorFamilyAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Family access ("Kapamilya"): the request form and sign-in of the family member,
 * the Barangay's approval page, and the senior's "remove access".
 */
class FamilyAccessController extends Controller
{
    private const FAILS_BEFORE_WAIT = 5;

    // ---- Family member (public) ----

    public function create()
    {
        abort_unless(SeniorFamilyAccess::ready(), 404);

        return view('family.register', ['relations' => SeniorFamilyAccess::relations()]);
    }

    public function store(Request $request)
    {
        abort_unless(SeniorFamilyAccess::ready(), 404);

        $data = $request->validate([
            'osca_id_no' => 'required|string|max:40',
            'birthdate' => 'required|date|before:today',
            'full_name' => 'required|string|max:150',
            'relation' => ['required', Rule::in(SeniorFamilyAccess::relations())],
            'phone' => ['required', 'string', 'max:20', 'regex:/^(\+?63|0)9\d{9}$/'],
            'username' => ['required', 'string', 'min:4', 'max:60', 'regex:/^[A-Za-z0-9._-]+$/'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'consent' => 'accepted',
        ], [
            'phone.regex' => 'Ilagay ang mobile number, hal. 09171234567.',
            'username.regex' => 'Letra, numero, tuldok, gitling o underscore lamang ang puwede sa username.',
            'consent.accepted' => 'Kailangang sumang-ayon sa paggamit ng impormasyon ng senior.',
        ]);

        // Many wrong OSCA ID / birthdate tries from one device: wait a while.
        $failKey = 'family-register-fails:' . sha1($request->ip() . '|' . $request->userAgent());
        if ((int) Cache::get($failKey, 0) >= self::FAILS_BEFORE_WAIT) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['osca_id_no' => 'Maraming maling subok. Subukan ulit pagkalipas ng 30 minuto.']);
        }

        $senior = SeniorFamilyAccess::findSenior($data['osca_id_no'], $data['birthdate']);
        if (!$senior) {
            Cache::put($failKey, (int) Cache::get($failKey, 0) + 1, now()->addMinutes(30));

            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['osca_id_no' => 'Hindi tugma ang OSCA ID at kaarawan sa isang aprubadong senior. Suriin ang OSCA ID card ng senior.']);
        }
        if (SeniorFamilyAccess::current((int) $senior->id)) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['osca_id_no' => 'May kapamilya nang naka-link o naghihintay ng approval para sa senior na ito. Isang kapamilya lamang ang puwede. Makipag-ugnayan sa inyong barangay kung kailangang palitan.']);
        }
        if (SeniorFamilyAccess::usernameTaken($data['username'])) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['username' => 'May gumagamit na ng username na ito. Pumili ng iba.']);
        }

        SeniorFamilyAccess::request($senior, $data);
        Cache::forget($failKey);

        return redirect()->route('family.login.form')->with('status',
            'Naipadala ang iyong hiling. Susuriin ito ng barangay ng senior. Makakapag-sign in ka kapag naaprubahan na.');
    }

    public function showLogin(Request $request)
    {
        abort_unless(SeniorFamilyAccess::ready(), 404);

        return view('family.login', ['formLockSeconds' => LoginFormLock::secondsLeft('family', $request)]);
    }

    public function login(Request $request)
    {
        abort_unless(SeniorFamilyAccess::ready(), 404);
        $request->validate(['username' => 'required|string|max:60', 'password' => 'required|string']);

        if (LoginFormLock::secondsLeft('family', $request) > 0) {
            return back()->withErrors(['login' => 'Maraming maling subok. Hintayin munang bumukas muli ang login form.']);
        }

        $account = DB::table('senior_family_accounts')
            ->whereRaw('LOWER(username) = ?', [mb_strtolower(trim($request->username))])
            ->orderByRaw("CASE status WHEN 'approved' THEN 0 WHEN 'pending' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->first();

        if (!$account || !Hash::check($request->password, $account->password)) {
            LoginFormLock::failed('family', $request);

            return back()->withInput($request->only('username'))->withErrors(['login' => 'Maling username o password.']);
        }

        if ($account->status !== 'approved') {
            $message = match ($account->status) {
                'pending' => 'Hinihintay pa ang approval ng barangay ng senior. Makakapag-sign in ka kapag naaprubahan na.',
                'rejected' => 'Hindi inaprubahan ng barangay ang iyong hiling.' . ($account->review_note ? ' Dahilan: ' . $account->review_note : ''),
                default => 'Inalis na ang iyong access bilang kapamilya.',
            };

            return back()->withInput($request->only('username'))->withErrors(['login' => $message]);
        }

        $senior = DB::table('seniors')->where('id', $account->senior_id)->where('active', 1)->where('status', 'Approved')->first();
        if (!$senior) {
            return back()->withInput($request->only('username'))->withErrors(['login' => 'Hindi na aktibo ang record ng senior. Makipag-ugnayan sa inyong barangay.']);
        }

        LoginFormLock::clear('family', $request);
        $request->session()->regenerate();

        $middle = !empty($senior->middle_name) ? $senior->middle_name . ' ' : '';
        session([
            'senior_id' => (int) $senior->id,
            'senior_name' => $senior->first_name . ' ' . $middle . $senior->last_name,
            'senior_limited_access' => false,
            SeniorFamilyAccess::SESSION_KEY => (int) $account->id,
            'family_name' => $account->full_name,
            'family_label' => SeniorFamilyAccess::label($account),
        ]);
        SeniorDeviceSessions::register($request, (int) $senior->id);
        DB::table('senior_family_accounts')->where('id', $account->id)->update(['last_login_at' => now()]);

        return redirect()->route('senior.dashboard')
            ->with('welcome', "Naka-sign in ka para kay {$senior->first_name} {$senior->last_name}.");
    }

    // ---- Barangay ----

    public function barangayIndex(Request $request)
    {
        abort_unless(SeniorFamilyAccess::ready(), 404);
        [$barangayId, $barangayName] = $this->barangayContext();

        $status = $request->query('status', 'pending');
        if (!in_array($status, ['pending', 'approved', 'all'], true)) {
            $status = 'pending';
        }

        $query = DB::table('senior_family_accounts as f')
            ->join('seniors as s', 's.id', '=', 'f.senior_id')
            ->where('s.barangay_id', $barangayId)
            ->select('f.*', 's.first_name', 's.middle_name', 's.last_name', 's.osca_id_no', 's.birthdate',
                's.phone as senior_phone', 's.username as senior_username', 's.account_claim_status');
        if ($status !== 'all') {
            $query->where('f.status', $status);
        }
        $requests = $query->orderByRaw("CASE f.status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('f.created_at')
            ->paginate(20)
            ->withQueryString();

        $counts = DB::table('senior_family_accounts as f')
            ->join('seniors as s', 's.id', '=', 'f.senior_id')
            ->where('s.barangay_id', $barangayId)
            ->selectRaw('f.status, COUNT(*) as total')
            ->groupBy('f.status')
            ->pluck('total', 'status');

        return view('barangay.family_access', [
            'requests' => $requests,
            'counts' => $counts,
            'status' => $status,
            'barangayName' => $barangayName,
            'focus' => (int) $request->query('focus', 0),
        ]);
    }

    public function barangayReview(Request $request, int $id)
    {
        abort_unless(SeniorFamilyAccess::ready(), 404);
        [$barangayId] = $this->barangayContext();

        $data = $request->validate([
            'decision' => 'required|in:approve,reject,revoke',
            'note' => 'nullable|string|max:255|required_if:decision,reject',
        ], ['note.required_if' => 'Write the reason so the family member knows what to fix.']);

        $account = DB::table('senior_family_accounts as f')
            ->join('seniors as s', 's.id', '=', 'f.senior_id')
            ->where('f.id', $id)
            ->where('s.barangay_id', $barangayId)
            ->select('f.*')
            ->first();
        abort_unless($account, 404);

        $byName = (string) (session('full_name') ?? session('username') ?? 'Barangay');
        if (!SeniorFamilyAccess::decide($account, $data['decision'], $data['note'] ?? null, $byName, (int) session('admin_id'))) {
            return back()->with('error', 'This request was already decided, or the senior already has an approved family member.');
        }

        return back()->with('success', [
            'approve' => "{$account->full_name} can now sign in for the senior.",
            'reject' => 'The request was not approved. The senior was told.',
            'revoke' => "{$account->full_name} can no longer sign in for the senior.",
        ][$data['decision']]);
    }

    // ---- Senior ----

    /** Account Settings: the senior removes their family member's access. */
    public function revokeOwn(Request $request)
    {
        $seniorId = (int) session('senior_id');
        $account = SeniorFamilyAccess::current($seniorId);
        if (!$account) {
            return back()->withErrors(['family' => __('No family member is linked to your account.')]);
        }

        SeniorFamilyAccess::decide($account, 'revoke', 'Inalis ng senior', (string) session('senior_name', 'Senior'));

        return back()->with('status', __('Your family member can no longer sign in for you.'));
    }

    private function barangayContext(): array
    {
        $account = DB::table('barangay_admin_accounts')
            ->where('id', session('admin_id'))
            ->where('role', 'barangay_admin')
            ->where('status', 'Active')
            ->whereNull('archived_at')
            ->first(['barangay_id']);
        abort_if(!$account || !$account->barangay_id, 403, 'This account is not linked to a Barangay.');

        $barangayId = (int) $account->barangay_id;

        return [$barangayId, DB::table('barangays')->where('id', $barangayId)->value('name') ?: 'Barangay'];
    }
}
