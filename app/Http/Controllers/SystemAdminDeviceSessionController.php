<?php

namespace App\Http\Controllers;

use App\Models\SystemActivityLog;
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
            // Every other admin account (OSCA office and Barangay) signed in somewhere.
            'otherDevices' => $devices->othersFor('admins', $adminId),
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

    /** Signs out one device of another admin account (a lost phone, a shared computer left signed in). */
    public function revoke(AdminDeviceSessions $devices, int $deviceId): RedirectResponse
    {
        abort_unless($devices->ready(), 503, 'Device session tracking is not available.');
        abort_if($deviceId === (int) session('admin_device_session_id', 0), 422, 'Use Sign Out for this device.');

        $other = collect($devices->othersFor('admins', (int) session('admin_id')))->firstWhere('id', $deviceId);
        abort_unless($other, 404);
        $devices->revoke($deviceId);

        SystemActivityLog::create([
            'actor_admin_id' => (int) session('admin_id'),
            'actor_name' => session('full_name') ?? session('admin'),
            'action' => 'admin_device_signed_out',
            'target_type' => 'admin_device_session',
            'target_id' => $deviceId,
            'target_name' => $other->person,
            'description' => "Signed out {$other->person} ({$other->role}) on {$other->name}.",
            'created_at' => now(),
        ]);

        return back()->with('success', "{$other->person} was signed out on {$other->name}.");
    }
}
