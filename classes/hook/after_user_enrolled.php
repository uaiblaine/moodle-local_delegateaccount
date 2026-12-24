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

use local_delegateaccount\session_capabilities;

/**
 * Refuses the enrolment of the person behind a delegated session, once it has been taken back.
 *
 * Core offers no hook before it writes an enrolment. {@see \local_delegateaccount\observer::user_enrolled()} has already
 * removed the row; what is thrown here stops the caller before it assigns a role and tells the person why. An operation of
 * core that enrols people on its way is not stopped, since it would be left half done.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class after_user_enrolled {
    /**
     * Ends the request when the enrolment is not there any more.
     *
     * Core dispatches the hook also when the person was already enrolled and nothing changed: that enrolment stays.
     *
     * Nothing is thrown inside a restore (the recycle bin runs one at once, as an administrator) nor for the category method,
     * whose enrolments core writes while it creates, moves or restores a course: the course would stay without its later steps.
     * The row is gone all the same, and {@see \local_delegateaccount\observer::role_assigned()} takes back the roles a restore
     * goes on to assign.
     *
     * @param \core_enrol\hook\after_user_enrolled $hook Hook dispatched by enrol_plugin::enrol_user().
     */
    public static function execute(\core_enrol\hook\after_user_enrolled $hook): void {
        global $DB;

        if (session_capabilities::is_restoring() || $hook->enrolinstance->enrol === 'category') {
            return;
        }
        $enrolment = $hook->userenrolmentinstance;
        if (
            session_capabilities::is_real_person((int)$enrolment->userid)
            && !$DB->record_exists('user_enrolments', ['id' => $enrolment->id])
        ) {
            session_capabilities::require_not_real_person((int)$enrolment->userid);
        }
    }
}
