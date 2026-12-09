<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * One photo per person (App\Services\AdminPhoto): the photo of an account is the photo of its OSCA member.
 * 1. Office accounts made before the link get the member with the same name, when only one member has it.
 * 2. Photos uploaded from the profile box move to the member when the member has none yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('osca_members') || !Schema::hasColumn('admins', 'osca_member_id')) {
            return;
        }
        $normal = fn (?string $name) => preg_replace('/\s+/', ' ', strtolower(trim((string) $name)));

        $members = DB::table('osca_members')->whereNull('archived_at')->where('group_key', '!=', 'barangay')->get(['id', 'member_name']);
        $taken = DB::table('admins')->whereNotNull('osca_member_id')->pluck('osca_member_id')->map(fn ($id) => (int) $id)->all();
        DB::table('admins')->whereNull('osca_member_id')->get(['id', 'full_name'])->each(function ($admin) use ($members, $normal, &$taken) {
            $same = $members->filter(fn ($member) => $normal($member->member_name) !== '' && $normal($member->member_name) === $normal($admin->full_name));
            if ($same->count() === 1 && !in_array((int) $same->first()->id, $taken, true)) {
                DB::table('admins')->where('id', $admin->id)->update(['osca_member_id' => $same->first()->id]);
                $taken[] = (int) $same->first()->id;
            }
        });

        if (Schema::hasColumn('admins', 'photo_path')) {
            DB::table('admins')->whereNotNull('photo_path')->whereNotNull('osca_member_id')->get(['id', 'photo_path', 'osca_member_id'])
                ->each(fn ($admin) => $this->move('admins', $admin, DB::table('osca_members')->where('id', $admin->osca_member_id)->first()));
        }
        if (Schema::hasColumn('barangay_admin_accounts', 'photo_path')) {
            DB::table('barangay_admin_accounts')->whereNotNull('photo_path')->where('status', 'Active')->whereNull('archived_at')
                ->get(['id', 'photo_path', 'barangay_id'])
                ->each(fn ($account) => $this->move('barangay_admin_accounts', $account, DB::table('osca_members')
                    ->where('group_key', 'barangay')->where('barangay_id', $account->barangay_id)
                    ->orderByRaw('archived_at is not null')->orderBy('id')->first()));
        }
    }

    private function move(string $table, object $account, ?object $member): void
    {
        if (!$member || $member->photo_path) {
            return;
        }
        try {
            $private = Storage::disk('local');
            if (!$private->exists($account->photo_path)) {
                return;
            }
            $path = 'osca/members/' . basename($account->photo_path);
            Storage::disk('public')->put($path, $private->get($account->photo_path));
            DB::table('osca_members')->where('id', $member->id)->update(['photo_path' => $path, 'updated_at' => now()]);
            DB::table($table)->where('id', $account->id)->update(['photo_path' => null]);
            $private->delete($account->photo_path);
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    public function down(): void
    {
        // The links and moved photos stay.
    }
};
