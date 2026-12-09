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

use local_delegateaccount\manager;
use local_delegateaccount\session_capabilities;

/**
 * Removes what the plugin keeps about one person: on core's deletion of the account and on a privacy erasure alike.
 *
 * Both paths have the same effect, so they call this one function: the delegations the person is a party to, as
 * authorised user or as delegated account, are deleted with their permission overrides and their open sessions, and
 * the person's identifier is set to zero where they created, changed or revoked a delegation of other people or
 * changed an override, so those records stay as history without naming them.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class user_cleanup {
    /**
     * Deletes the delegations of a person and anonymises the records they acted on.
     *
     * @param int $userid User identifier.
     */
    public static function delete_user_data(int $userid): void {
        global $DB;

        $select = 'realuserid = :realuserid OR delegateduserid = :delegateduserid';
        $params = ['realuserid' => $userid, 'delegateduserid' => $userid];
        $delegationids = array_map('intval', $DB->get_fieldset_select('local_delegateaccount', 'id', $select, $params));

        $transaction = $DB->start_delegated_transaction();
        foreach (array_chunk($delegationids, 1000) as $chunk) {
            $DB->delete_records_list('local_delegateaccount_caps', 'delegationid', $chunk);
        }
        $DB->delete_records_select('local_delegateaccount', $select, $params);
        $DB->set_field('local_delegateaccount_caps', 'usermodified', 0, ['usermodified' => $userid]);
        $DB->set_field('local_delegateaccount', 'usercreated', 0, ['usercreated' => $userid]);
        $DB->set_field('local_delegateaccount', 'usermodified', 0, ['usermodified' => $userid]);
        $DB->set_field('local_delegateaccount', 'userrevoked', 0, ['userrevoked' => $userid]);
        $transaction->allow_commit();

        // Only once the rows are gone for every node: before the commit, another node could cache them again.
        session_capabilities::forget($delegationids);

        // A session opened through one of them has nothing left to be checked against; it ends now, on every node.
        manager::end_sessions($delegationids);
    }
}
