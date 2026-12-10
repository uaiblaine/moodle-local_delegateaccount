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

/**
 * Uninstallation steps for the local_delegateaccount plugin.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Ends the delegated sessions that are open, before the plugin and its tables go.
 *
 * Without the plugin nothing would check or restrict them any more: they would go on as plain "Log in as" sessions.
 *
 * @return bool True when the uninstallation can go on.
 */
function xmldb_local_delegateaccount_uninstall(): bool {
    try {
        \local_delegateaccount\manager::end_all_sessions();
    } catch (\Throwable $exception) {
        debugging('Delegated sessions could not be ended: ' . $exception->getMessage(), DEBUG_DEVELOPER);
    }

    return true;
}
