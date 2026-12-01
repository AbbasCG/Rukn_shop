<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;

/**
 * Who sees the "report a problem" button: a group chosen by the owner, plus
 * anyone whose account has the per-user switch on.
 */
class IssueReporting
{
    public const SETTING = 'issue_reports.audience';

    /** off: nobody (except switched-on users); staff: owner and staff; users: anyone signed in; everyone: guests too. */
    public const AUDIENCES = ['off', 'staff', 'users', 'everyone'];

    public static function audience(): string
    {
        $audience = Setting::get(self::SETTING, 'off');

        return in_array($audience, self::AUDIENCES, true) ? $audience : 'off';
    }

    public static function setAudience(string $audience): void
    {
        Setting::put(self::SETTING, $audience);
    }

    public static function allows(?User $user): bool
    {
        if ($user?->can_report_issues) {
            return true;
        }

        return match (self::audience()) {
            'everyone' => true,
            'users' => $user !== null,
            'staff' => (bool) $user?->canAccessAdmin(),
            default => false,
        };
    }
}
