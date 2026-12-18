<?php

namespace App\Services;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * System Admin > Settings > Permissions: turn an action on or off for a role.
 * Everything starts on. The Head (OSCA) and the System Admin are never limited here.
 * A turned-off action is blocked on the server (the routes below) and its buttons are hidden.
 */
class RolePermissions
{
    public const ROLES = [
        'encoder' => 'Encoder',
        'federation_president' => 'Federation President',
        'barangay_admin' => 'Barangay',
    ];

    /** action => label, description, and per role: what it means there and the routes it covers. */
    public const ACTIONS = [
        'post_announcements' => [
            'label' => 'Post announcements',
            'description' => 'Write announcements for seniors, or broadcasts to the barangays.',
            'roles' => [
                'encoder' => ['Announcements', ['admin.encoder.announcements.store', 'admin.encoder.announcements.archive']],
                'federation_president' => ['Broadcasts to barangays', ['admin.federation.broadcasts.store']],
            ],
        ],
        'create_events' => [
            'label' => 'Create events',
            'description' => 'Add or remove events, or forward events to the barangays.',
            'roles' => [
                'encoder' => ['Add and remove events', ['admin.encoder.events.store', 'admin.encoder.events.delete']],
                'federation_president' => ['Forward events to barangays', ['admin.federation.events.forward']],
            ],
        ],
        'approve_registrations' => [
            'label' => 'Approve registrations',
            'description' => 'Change the status of a registration (interview, approve, reject).',
            'roles' => [
                'barangay_admin' => ['Registration status and interviews', ['barangay.seniors.status', 'barangay.seniors.bulk_interview']],
            ],
        ],
        'approve_profile_changes' => [
            'label' => 'Approve profile changes',
            'description' => 'Approve or reject the changes seniors ask for in their profile.',
            'roles' => [
                'encoder' => ['Profile change requests', ['admin.encoder.profile_changes.approve', 'admin.encoder.profile_changes.reject']],
            ],
        ],
        'print_reports' => [
            'label' => 'Print reports',
            'description' => 'Open and print report papers (registration lists, payout lists, senior forms).',
            'roles' => [
                'encoder' => ['Report papers and record lists', ['admin.encoder.reports.print', 'admin.encoder.senior_management.search.records.print']],
                'barangay_admin' => ['Payout lists, no-show report, senior forms', ['barangay.allowances.payout_list', 'barangay.allowances.no_show_report', 'barangay.seniors.print']],
            ],
        ],
    ];

    public static function key(string $role, string $action): string
    {
        return "permission.{$role}.{$action}";
    }

    /** Can this role (default: the signed-in one) do the action? */
    public static function allows(string $action, ?string $role = null): bool
    {
        $role ??= (string) session('role');
        if (!isset(self::ACTIONS[$action]['roles'][$role])) {
            return true;
        }

        return SystemSettingsService::get(self::key($role, $action), '1') !== '0';
    }

    /** The action a route belongs to for this role, if it is one that can be turned off. */
    public static function actionFor(?string $routeName, string $role): ?string
    {
        if (!$routeName) {
            return null;
        }
        foreach (self::ACTIONS as $action => $definition) {
            if (\in_array($routeName, $definition['roles'][$role][1] ?? [], true)) {
                return $action;
            }
        }

        return null;
    }

    /** A response when the signed-in role may not use this route; null when it may. */
    public static function deny(Request $request): ?Response
    {
        $role = (string) session('role');
        $action = self::actionFor($request->route()?->getName(), $role);
        if (!$action || self::allows($action, $role)) {
            return null;
        }

        $message = '"' . self::ACTIONS[$action]['label'] . '" is turned off for your account by the System Admin.';
        if ($request->isMethod('GET') || $request->expectsJson()) {
            return $request->expectsJson()
                ? response()->json(['message' => $message], 403)
                : response()->view('errors.permission_off', ['message' => $message], 403);
        }

        return back()->with('error', $message);
    }
}
