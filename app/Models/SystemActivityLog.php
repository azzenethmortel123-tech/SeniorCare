<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'actor_admin_id',
        'actor_name',
        'action',
        'target_type',
        'target_id',
        'target_name',
        'description',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /** Login and access events the System Admin should keep an eye on. */
    public const SECURITY_ACTIONS = ['login_failed', 'account_locked', 'account_unlocked', 'senior_unlock_request_approved', 'senior_unlock_request_rejected'];

    /** Actions offered in the activity log filter. */
    public const FILTER_ACTIONS = [
        'admin_signed_in', 'login_failed', 'account_locked', 'account_unlocked', 'senior_unlock_request_approved', 'senior_unlock_request_rejected',
        'created_account', 'updated_account', 'activated_account', 'deactivated_account', 'reset_password',
        'updated_settings', 'updated_smtp_settings', 'tested_smtp_settings', 'updated_notification_settings',
        'updated_security_settings', 'created_database_backup',
    ];

    public function isSecurityEvent(): bool
    {
        return in_array($this->action, self::SECURITY_ACTIONS, true);
    }

    /** Older entries were written in Tagalog: shown in English on the admin pages. */
    public static function english(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return $text;
        }
        $text = strtr($text, [
            'Maling password.' => 'Wrong password.',
            'Na-unlock ang account sa pamamagitan ng System Admin.' => 'Account unlocked by the System Admin.',
            'Na-update ang SMTP configuration.' => 'SMTP configuration updated.',
            'Nagpadala ng SMTP test email.' => 'Sent an SMTP test email.',
            'Na-update ang notification channels.' => 'Notification channels updated.',
            'Na-update ang account lockout policy.' => 'Account lockout policy updated.',
            'Na-update ang awtomatikong backup settings.' => 'Automatic backup settings updated.',
            'Gumawa ng database backup.' => 'Created a database backup.',
            'Inaprubahan ang senior account unlock request.' => 'Senior account unlock request approved.',
            'Ni-reject ang senior account unlock request.' => 'Senior account unlock request rejected.',
            'Na-update ang detalye: ' => 'Details updated: ',
            'Na-update ang account details para sa Barangay ID ' => 'Account details updated for Barangay ID ',
            'Nagdagdag ng miyembro sa ' => 'Added a member to ',
            'Bagong account: ' => 'New account: ',
        ]);
        $text = preg_replace('/^Bagong (.+) account\.$/u', 'New $1 account.', $text);

        return preg_replace('/^Na-lock ang account nang (\d+) oras matapos ang (\d+) maling attempts\.$/u', 'Account locked for $1 hour(s) after $2 failed attempts.', $text);
    }

    /**
     * Human-readable label for the `action` code, used in the System
     * Activity table so entries read like a sentence rather than a code.
     */
    public function actionLabel(): string
    {
        return match ($this->action) {
            'created_account'      => 'Created an account',
            'updated_account'      => 'Updated an account',
            'activated_account'    => 'Activated an account',
            'deactivated_account'  => 'Deactivated an account',
            'reset_password'       => 'Reset a password',
            'updated_settings'     => 'Updated settings',
            'updated_smtp_settings' => 'Updated SMTP settings',
            'tested_smtp_settings' => 'Tested SMTP',
            'updated_notification_settings' => 'Updated notification settings',
            'updated_security_settings' => 'Updated security settings',
            'created_database_backup' => 'Created a database backup',
            'submitted_masterlist' => 'Submitted a masterlist to the LGU',
            'login_failed'         => 'Failed login attempt',
            'admin_signed_in'      => 'Signed in',
            'admin_after_hours_use' => 'Used the system after office hours',
            'account_locked'       => 'Account locked',
            'account_unlocked'     => 'Account unlocked',
            'senior_unlock_request_approved' => 'Approved an unlock request',
            'senior_unlock_request_rejected' => 'Rejected an unlock request',
            default                => ucwords(str_replace('_', ' ', $this->action)),
        };
    }
}
