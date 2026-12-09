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

namespace local_delegateaccount\local;

use local_delegateaccount\output\exporter;

/**
 * How the pages of one delegation show a person whose account core has deleted.
 *
 * Core keeps the row of a deleted account, names included, so a page that prints it as it is would show the person as
 * if they still had an account. The history of a delegation stays readable instead, with the person shown as deleted.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class deleted_user {
    /**
     * The name shown for a person: their full name, or "Deleted user".
     *
     * @param \stdClass $user User record with the name fields and deleted.
     * @return string Name, plain text.
     */
    public static function name(\stdClass $user): string {
        return empty($user->deleted) ? fullname($user) : get_string('delegation_unknown_user', 'local_delegateaccount');
    }

    /**
     * A person as {@see exporter::user()} describes them, with nothing of a deleted account but its identifier.
     *
     * @param \stdClass $user User record.
     * @return array The person.
     */
    public static function export(\stdClass $user): array {
        $person = exporter::user($user);
        if (empty($user->deleted)) {
            return $person;
        }

        return array_merge($person, [
            'fullname' => self::name($user),
            'email' => '',
            'hasimage' => false,
            'imageurl' => '',
            'initials' => '',
            'profileurl' => '',
            'url' => '',
            'linklabel' => '',
        ]);
    }
}
