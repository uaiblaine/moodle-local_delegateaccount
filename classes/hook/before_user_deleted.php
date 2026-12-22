<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_delegateaccount\hook;

use local_delegateaccount\environment;
use local_delegateaccount\local\user_cleanup;

/**
 * Revokes the delegations of a person when core starts deleting their account.
 *
 * The rows stay as the history of the delegations: {@see user_cleanup::revoke_user_delegations()}. Core dispatches the
 * hook before it marks the account deleted, so {@see \local_delegateaccount\observer::user_deleted()} sweeps again
 * afterwards.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class before_user_deleted {
    /**
     * Revokes the person's open delegations and anonymises the records they acted on.
     *
     * A lock that cannot be taken does not stop core's deletion, which goes on for every other plugin: the observer
     * of user_deleted revokes what is left.
     *
     * @param \core_user\hook\before_user_deleted $hook Hook dispatched by delete_user().
     */
    public static function execute(\core_user\hook\before_user_deleted $hook): void {
        // On disk but not installed the plugin has no tables, and what is thrown here would stop core's deletion.
        if (!environment::has_tables()) {
            return;
        }
        try {
            user_cleanup::revoke_user_delegations((int)$hook->user->id);
        } catch (\moodle_exception $exception) {
            if ($exception->errorcode !== 'error_locktimeout') {
                throw $exception;
            }
            debugging('local_delegateaccount: the delegations of user ' . (int)$hook->user->id
                . ' are revoked once the account is deleted: ' . $exception->getMessage(), DEBUG_DEVELOPER);
        }
    }
}
