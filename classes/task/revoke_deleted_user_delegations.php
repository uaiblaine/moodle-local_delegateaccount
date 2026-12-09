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

namespace local_delegateaccount\task;

use local_delegateaccount\local\user_cleanup;

/**
 * Revokes the open delegations of an account core deleted when the observer could not take its lock.
 *
 * A lock timeout is not caught: the task fails and core retries it with a growing delay. It is idempotent, since only
 * open rows are revoked, and does nothing when none is open.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class revoke_deleted_user_delegations extends \core\task\adhoc_task {
    /**
     * Revokes what is still open of the deleted account's delegations.
     */
    public function execute(): void {
        $data = $this->get_custom_data();
        user_cleanup::revoke_user_delegations((int)($data->userid ?? 0));
    }
}
