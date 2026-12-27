<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use tool_mfa\plugininfo\factor;

/**
 * The second step at login for the people who see other people's data or money.
 *
 * Moodle's own tool does the work: a code from an authenticator app. Students log in with the password only.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class second_step {
    /** @var string[] Roles that need the second step, besides the site administrators. */
    public const ROLES = ['manager', 'schoolmanager', 'schoolowner', 'coursecreator', 'editingteacher', 'teacher'];

    /** @var int How long after the first login the app can still be missing, in seconds. */
    public const GRACE = HOURSECS;

    /**
     * Switches the second step on.
     */
    public static function enable(): void {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal(self::ROLES);
        $roles = $DB->get_fieldset_select('role', 'id', "shortname $insql", $params);
        set_config('roles', implode(',', ['admin', ...$roles]), 'factor_role');
        set_config('forcesetup', 1, 'factor_grace');
        set_config('graceperiod', self::GRACE, 'factor_grace');
        // Every other way is off: a code by email needs working mail and is no better than the mailbox password.
        $names = ['role', 'totp', 'grace'];
        foreach (factor::get_enabled_factors() as $factor) {
            if (!in_array($factor->name, $names)) {
                factor::enable_plugin($factor->name, 0);
            }
        }
        foreach ($names as $name) {
            set_config('weight', 100, "factor_$name");
            factor::enable_plugin($name, 1);
        }
        set_config('enabled', 1, 'tool_mfa');
    }

    /**
     * Forgets the app of a person who has lost the phone and ends their sessions. They set up a new one at the next login.
     *
     * @param int $userid
     * @return int how many apps were forgotten
     */
    public static function reset(int $userid): int {
        global $DB;
        $count = $DB->count_records('tool_mfa', ['userid' => $userid, 'factor' => 'totp']);
        $DB->delete_records('tool_mfa', ['userid' => $userid]);
        \core\session\manager::destroy_user_sessions($userid);
        return $count;
    }
}
