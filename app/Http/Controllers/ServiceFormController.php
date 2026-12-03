<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/** The downloadable form of a service: for signed-in seniors and admins. */
class ServiceFormController extends Controller
{
    public const DISK = 'local';
    public const FOLDER = 'service-forms';

    public function download(Request $request, int $id)
    {
        abort_unless(session('senior_id') || session('role'), 403);
        abort_unless(Schema::hasTable('osca_services') && Schema::hasColumn('osca_services', 'form_path'), 404);

        $service = DB::table('osca_services')->where('id', $id)->first(['form_path', 'form_name', 'title']);
        abort_unless($service && $service->form_path && Storage::disk(self::DISK)->exists($service->form_path), 404);

        $extension = pathinfo($service->form_path, PATHINFO_EXTENSION);
        $name = $service->form_name ?: ($service->title . ' form');
        if ($extension && !str_ends_with(strtolower($name), '.' . strtolower($extension))) {
            $name .= '.' . $extension;
        }

        // ?inline=1 opens a PDF or picture in the browser, ready to print (Forms Library).
        if ($request->boolean('inline') && FormsLibraryController::printable($name)) {
            return Storage::disk(self::DISK)->response($service->form_path, $name, ['X-Content-Type-Options' => 'nosniff']);
        }

        return Storage::disk(self::DISK)->download($service->form_path, $name, ['X-Content-Type-Options' => 'nosniff']);
    }
}
