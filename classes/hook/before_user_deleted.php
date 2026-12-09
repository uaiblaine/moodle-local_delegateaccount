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

use local_delegateaccount\local\user_cleanup;

/**
 * Removes the delegations of a person when core deletes their account.
 *
 * Core keeps the user row (with deleted = 1) but nothing else of the person, so their delegations go with it, as a
 * privacy erasure removes them: {@see user_cleanup::delete_user_data()}.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class before_user_deleted {
    /**
     * Deletes the person's delegations and anonymises the records they acted on.
     *
     * @param \core_user\hook\before_user_deleted $hook Hook dispatched by delete_user().
     */
    public static function execute(\core_user\hook\before_user_deleted $hook): void {
        user_cleanup::delete_user_data((int)$hook->user->id);
    }
}
