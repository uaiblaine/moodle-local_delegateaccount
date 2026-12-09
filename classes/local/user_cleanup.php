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
 * What the plugin does with the records of one person: when core deletes the account, and on a privacy erasure.
 *
 * Core's deletion keeps the delegations as history: those still open are revoked, and the person's identifier is set
 * to zero where they created, changed or revoked a delegation of other people or changed an override. A privacy
 * erasure deletes the delegations the person is a party to, as authorised user or as delegated account, with their
 * overrides and their open sessions, and anonymises the rest the same way.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class user_cleanup {
    /** Times the erasure reads the delegations and locks the people it found, as the sweep of a deleted account does. */
    private const ATTEMPTS = 3;

    /**
     * Revokes the open delegations of a person whose account core deletes and anonymises the records they acted on.
     *
     * Called from the hook before core marks the account deleted and again from the observer of user_deleted after,
     * so a delegation created between the two is revoked too: {@see manager::revoke_delegations_of_deleted_user()}.
     *
     * @param int $userid User identifier.
     * @throws \moodle_exception error_locktimeout when the locks of the revocation cannot be taken.
     */
    public static function revoke_user_delegations(int $userid): void {
        manager::revoke_delegations_of_deleted_user($userid);
        self::anonymise_actor($userid);
    }

    /**
     * Deletes the delegations of a person and anonymises the records they acted on: the privacy erasure only.
     *
     * @param int $userid User identifier.
     */
    public static function delete_user_data(int $userid): void {
        global $DB;

        $select = 'realuserid = :realuserid OR delegateduserid = :delegateduserid';
        $params = ['realuserid' => $userid, 'delegateduserid' => $userid];
        $delegationids = [];
        // The permission writes take the lock of each delegation's authorised user and read the delegation as open under it,
        // so the erasure holds the same locks: a write that saw a delegation open lands first and is erased with it, and
        // none lands after. The delegations are read again under the locks, since one may have been created meanwhile.
        for ($attempt = 1; $attempt <= self::ATTEMPTS; $attempt++) {
            $realuserids = array_map(
                'intval',
                $DB->get_fieldset_select('local_delegateaccount', 'DISTINCT realuserid', $select, $params)
            );
            $lockedids = array_merge([$userid], $realuserids);
            $erase = function () use ($DB, $select, $params, $lockedids, $attempt, $userid): ?array {
                $ids = array_map('intval', $DB->get_fieldset_select('local_delegateaccount', 'id', $select, $params));
                $unlocked = $DB->count_records_select(
                    'local_delegateaccount',
                    "($select) AND realuserid NOT IN (" . implode(',', array_map('intval', $lockedids)) . ')',
                    $params
                );
                if ($unlocked && $attempt < self::ATTEMPTS) {
                    return null;
                }
                $transaction = $DB->start_delegated_transaction();
                foreach (array_chunk($ids, 1000) as $chunk) {
                    $DB->delete_records_list('local_delegateaccount_caps', 'delegationid', $chunk);
                }
                $DB->delete_records_select('local_delegateaccount', $select, $params);
                self::anonymise_actor($userid);
                $transaction->allow_commit();

                return $ids;
            };
            $done = manager::with_people_locked($lockedids, $erase);
            if ($done !== null) {
                $delegationids = $done;
                break;
            }
        }

        // Only once the rows are gone for every node: before the commit, another node could cache them again.
        session_capabilities::forget($delegationids);

        // A session opened through one of them has nothing left to be checked against; it ends now, on every node.
        manager::end_sessions($delegationids);
    }

    /**
     * Sets the person's identifier to zero where they created, changed or revoked a delegation or changed an override.
     *
     * @param int $userid User identifier.
     */
    private static function anonymise_actor(int $userid): void {
        global $DB;

        $DB->set_field('local_delegateaccount_caps', 'usermodified', 0, ['usermodified' => $userid]);
        $DB->set_field('local_delegateaccount', 'usercreated', 0, ['usercreated' => $userid]);
        $DB->set_field('local_delegateaccount', 'usermodified', 0, ['usermodified' => $userid]);
        $DB->set_field('local_delegateaccount', 'userrevoked', 0, ['userrevoked' => $userid]);
    }
}
