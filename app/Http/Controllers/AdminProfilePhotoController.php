<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Each admin uploads (or removes) their own photo from the profile box at the upper right.
 * Photos are kept on the private disk and shown only to signed-in admins.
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
        $old = DB::table($table)->where('id', $id)->value('photo_path');
        $path = $request->file('photo')->store(self::FOLDER, self::DISK);
        DB::table($table)->where('id', $id)->update(['photo_path' => $path]);
        if ($old) {
            Storage::disk(self::DISK)->delete($old);
        }

        $url = self::urlFor($table, $id, $path);

        return $request->expectsJson()
            ? response()->json(['url' => $url])
            : back()->with('success', 'Your photo was updated.');
    }

    public function destroy(Request $request)
    {
        [$table, $id] = self::account();
        abort_unless($id && Schema::hasColumn($table, 'photo_path'), 409);
        $old = DB::table($table)->where('id', $id)->value('photo_path');
        DB::table($table)->where('id', $id)->update(['photo_path' => null]);
        if ($old) {
            Storage::disk(self::DISK)->delete($old);
        }

        return $request->expectsJson() ? response()->json(['url' => null]) : back()->with('success', 'Your photo was removed.');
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
