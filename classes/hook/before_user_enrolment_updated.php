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
 * Refuses a change of the enrolment of the person behind a delegated session, before core writes it.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class before_user_enrolment_updated {
    /**
     * Stops the update: reactivated or extended, the enrolment would let the person in after the delegation.
     *
     * @param \core_enrol\hook\before_user_enrolment_updated $hook Hook dispatched by enrol_plugin::update_user_enrol().
     */
    public static function execute(\core_enrol\hook\before_user_enrolment_updated $hook): void {
        session_capabilities::require_not_real_person((int)$hook->userenrolmentinstance->userid);
    }
}
