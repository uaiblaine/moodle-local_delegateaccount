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
     * Takes back a role that a restore just gave to the person behind a delegated session.
     *
     * A restore from the recycle bin runs in the session with the permissions of an administrator and is not stopped by
     * {@see \local_delegateaccount\hook\after_user_enrolled}, so it assigns the roles of the backup after the enrolment was
     * taken back; some let a person into the course without one. Outside a restore the session cannot assign roles
     * (moodle/role:assign is prohibited).
     *
     * @param \core\event\role_assigned $event Event triggered by role_assign(), only for a new assignment.
     */
    public static function role_assigned(\core\event\role_assigned $event): void {
        $userid = (int)$event->relateduserid;
        if (!session_capabilities::is_restoring() || !session_capabilities::is_real_person($userid)) {
            return;
        }
        role_unassign($event->objectid, $userid, $event->contextid, $event->other['component'], $event->other['itemid']);
    }

    /**
     * Takes back an enrolment the person behind a delegated session was just given.
     *
     * Core has no hook before it writes an enrolment, and dispatches after_user_enrolled for one that was already there too,
     * so the row is removed here, where it is known to be new, and the request is refused by
     * {@see \local_delegateaccount\hook\after_user_enrolled}. Only the new row goes: enrol_plugin::unenrol_user() would also
     * clean up the roles, groups and grades the person has in the course from before. Core's event for the removal follows,
     * so whoever acted on the enrolment undoes it and the log tells both.
     *
     * @param \core\event\user_enrolment_created $event Event triggered by enrol_plugin::enrol_user().
     */
    public static function user_enrolled(\core\event\user_enrolment_created $event): void {
        global $DB;

        $userid = (int)$event->relateduserid;
        if (!session_capabilities::is_real_person($userid)) {
            return;
        }
        $enrolment = $DB->get_record('user_enrolments', ['id' => $event->objectid]);
        if (!$enrolment) {
            return;
        }
        $DB->delete_records('user_enrolments', ['id' => $enrolment->id]);

        $enrolment->courseid = (int)$event->courseid;
        $enrolment->enrol = $event->other['enrol'];
        $enrolment->lastenrol = !$DB->record_exists_sql(
            'SELECT 1
               FROM {user_enrolments} ue
               JOIN {enrol} e ON e.id = ue.enrolid
              WHERE ue.userid = :userid AND e.courseid = :courseid',
            ['userid' => $userid, 'courseid' => $enrolment->courseid]
        );
        \core\event\user_enrolment_deleted::create([
            'courseid' => $enrolment->courseid,
            'context' => $event->get_context(),
            'relateduserid' => $userid,
            'objectid' => $enrolment->id,
            'other' => ['userenrolment' => (array)$enrolment, 'enrol' => $enrolment->enrol],
        ])->trigger();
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
