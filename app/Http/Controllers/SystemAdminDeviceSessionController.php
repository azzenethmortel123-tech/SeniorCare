<?php

namespace App\Http\Controllers;

use App\Services\AdminDeviceSessions;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SystemAdminDeviceSessionController extends Controller
{
    public function index(AdminDeviceSessions $devices): View
    {
        $adminId = (int) session('admin_id');
        $currentDeviceId = (int) session('admin_device_session_id', 0);

        return view('admin.system.devices', [
            'trackingAvailable' => $devices->ready(),
            'devices' => $devices->forAdmin($adminId, $currentDeviceId),
        ]);
    }

    public function signOutOthers(AdminDeviceSessions $devices): RedirectResponse
    {
        abort_unless($devices->ready(), 503, 'Device session tracking is not available.');

        $count = $devices->signOutOtherDevices(
            (int) session('admin_id'),
            (int) session('admin_device_session_id', 0)
        );

        return back()->with('success', $count > 0
            ? "Signed out {$count} other device(s)."
            : 'There were no other active devices to sign out.');
    }
}
