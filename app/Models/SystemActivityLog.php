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
        'login_failed', 'account_locked', 'account_unlocked', 'senior_unlock_request_approved', 'senior_unlock_request_rejected',
        'created_account', 'updated_account', 'activated_account', 'deactivated_account', 'reset_password',
        'updated_settings', 'updated_smtp_settings', 'tested_smtp_settings', 'updated_notification_settings',
        'updated_security_settings', 'created_database_backup',
    ];

    public function isSecurityEvent(): bool
    {
        return in_array($this->action, self::SECURITY_ACTIONS, true);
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
            'login_failed'         => 'Maling login attempt',
            'account_locked'       => 'Account locked',
            'account_unlocked'     => 'Account unlocked',
            'senior_unlock_request_approved' => 'Approved an unlock request',
            'senior_unlock_request_rejected' => 'Rejected an unlock request',
            default                => ucwords(str_replace('_', ' ', $this->action)),
        };
    }
}
