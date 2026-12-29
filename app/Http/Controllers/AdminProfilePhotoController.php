<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Each admin uploads (or removes) their own photo from the profile box at the upper right. It is saved as the
 * photo of their OSCA member (AdminPhoto), so it shows everywhere; an account without a member keeps a private one.
 */
class AdminProfilePhotoController extends Controller
{
    public const DISK = 'local';
    public const FOLDER = 'admin-photos';

    /** [table, id] of the signed-in admin. */
    private static function account(): array
    {
        $isBarangay = session('account_source') === 'barangay_admin' || session('role') === 'barangay_admin';

        return [$isBarangay ? 'barangay_admin_accounts' : 'admins', (int) session('admin_id')];
    }

    public static function urlFor(string $table, int $id, ?string $photoPath): ?string
    {
        return $photoPath ? route('admin.profile.photo.show', ['source' => $table === 'barangay_admin_accounts' ? 'barangay' : 'admin', 'id' => $id, 'v' => substr(md5($photoPath), 0, 8)], false) : null;
    }

    public function store(Request $request)
    {
        [$table, $id] = self::account();
        abort_unless($id && Schema::hasColumn($table, 'photo_path'), 409, 'Run the admin contact details SQL first.');
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072']], [
            'photo.required' => 'Choose a photo.',
            'photo.image' => 'The photo must be a picture (JPG, PNG or WEBP).',
            'photo.max' => 'The photo can be up to 3 MB.',
        ]);
        $account = DB::table($table)->where('id', $id)->first();
        abort_unless($account, 404);
        // The photo of the OSCA member, so it shows on every page with this person.
        $url = \App\Services\AdminPhoto::save($table, $account, $request->file('photo'));

        return $request->expectsJson()
            ? response()->json(['url' => $url])
            : back()->with('success', 'Your photo was updated.');
    }

    public function destroy(Request $request)
    {
        [$table, $id] = self::account();
        abort_unless($id && Schema::hasColumn($table, 'photo_path'), 409);
        $account = DB::table($table)->where('id', $id)->first();
        abort_unless($account, 404);
        \App\Services\AdminPhoto::remove($table, $account);

        return $request->expectsJson() ? response()->json(['url' => null]) : back()->with('success', 'Your photo was removed.');
    }

    /** The admin sets their own birthday; from 60 the profile box shows them their senior record. */
    public function birthdate(Request $request)
    {
        [$table, $id] = self::account();
        abort_unless($id && Schema::hasColumn($table, 'birthdate'), 409);
        $data = $request->validate([
            'birthdate' => 'required|date|before:' . now()->subYears(18)->toDateString() . '|after:' . now()->subYears(120)->toDateString(),
        ], ['birthdate.before' => 'Check the birthday.', 'birthdate.after' => 'Check the birthday.']);
        $account = DB::table($table)->where('id', $id)->first();
        abort_unless($account, 404);
        DB::table($table)->where('id', $id)->update(['birthdate' => $data['birthdate']]);

        $name = $table === 'barangay_admin_accounts' ? ($account->brgy_staff_name ?: $account->username) : ($account->full_name ?: $account->username);
        $card = \App\Services\AdminProfileCard::birthday($name, $data['birthdate']);

        return $request->expectsJson() ? response()->json($card) : back()->with('success', 'Your birthday was saved.');
    }

    public function show(string $source, int $id)
    {
        $table = $source === 'barangay' ? 'barangay_admin_accounts' : 'admins';
        abort_unless(Schema::hasColumn($table, 'photo_path'), 404);
        $path = DB::table($table)->where('id', $id)->value('photo_path');
        abort_unless($path && Storage::disk(self::DISK)->exists($path), 404);

        return Storage::disk(self::DISK)->response($path, null, ['Cache-Control' => 'private, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }
}
