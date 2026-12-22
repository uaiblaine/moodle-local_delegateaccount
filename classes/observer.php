<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_delegateaccount;

use local_delegateaccount\local\user_cleanup;

/**
 * Observers of core events.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * Applies the overrides of a delegated session again after a change of roles or permissions in the same request.
     *
     * Core marks the access data dirty on these changes and rebuilds it, without the overrides, at the next capability
     * check; the observer is internal so it runs at once, before that check. Outside a delegated session it does nothing.
     *
     * @param \core\event\base $event A role assignment, unassignment, deletion or change of a role's permissions.
     */
    public static function access_changed(\core\event\base $event): void {
        session_capabilities::refresh();
    }

    /**
     * Revokes what is still open of a deleted account's delegations.
     *
     * Core dispatches before_user_deleted, where the plugin revokes them first, before it marks the account deleted; a
     * delegation created in between is revoked here. From now on a creation that names the account reads it as deleted
     * under its lock and is refused. The observer is external, so it runs once a transaction around the deletion is
     * committed and the mark is visible to every other request.
     *
     * @param \core\event\user_deleted $event Event triggered by delete_user().
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        // On disk but not installed the plugin has no tables. An upgrade in progress is no reason to skip: nothing else
        // would revoke them.
        if (!environment::has_tables()) {
            return;
        }
        $userid = (int)$event->objectid;
        try {
            user_cleanup::revoke_user_delegations($userid);
        } catch (\moodle_exception $exception) {
            if ($exception->errorcode !== 'error_locktimeout') {
                throw $exception;
            }
            // Core's event manager only logs what an observer throws, so the sweep is handed to a task that core retries.
            $task = new \local_delegateaccount\task\revoke_deleted_user_delegations();
            $task->set_custom_data(['userid' => $userid]);
            \core\task\manager::queue_adhoc_task($task, true);
        }
    }
}
