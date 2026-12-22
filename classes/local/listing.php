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

namespace local_delegateaccount\local;

use local_delegateaccount\manager;

/**
 * The queries behind the lists of the plugin: one page of rows, the total, and the counts of each filter chip.
 *
 * Every list is filtered, sorted and paged in the database, never in PHP, and the counts of all the chips come from one query.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class listing {
    /** Statuses a delegation can be filtered by. */
    public const STATUSES = [
        manager::STATUS_ACTIVE,
        manager::STATUS_SCHEDULED,
        manager::STATUS_EXPIRED,
        manager::STATUS_REVOKED,
    ];

    /** People who may use delegations now. */
    public const SCOPE_AUTHORISED = 'authorised';

    /** People who keep delegations but may not use them any more. */
    public const SCOPE_HISTORICAL = 'historical';

    /** The next change of a person with nothing planned: later than any date, so it sorts last. */
    public const NO_CHANGE = 9999999999;

    /** Fields of a user that a row needs to show a name and a picture. */
    private const USER_FIELDS = ['id', 'firstname', 'lastname', 'middlename', 'alternatename', 'firstnamephonetic',
        'lastnamephonetic', 'email', 'picture', 'imagealt', 'deleted'];

    /**
     * One page of the people of the management page: those who may use delegations, with or without any, or (historical)
     * those who keep delegations but may not use them any more.
     *
     * @param string $scope self::SCOPE_AUTHORISED or self::SCOPE_HISTORICAL.
     * @param string $search Fragment of the name, or of an identity field the current user may search.
     * @param string $status Statuses of self::STATUSES or 'none' for people without delegations, separated by commas, or '' for
     *                       everyone; a person matches when one of them does.
     * @param string $sort name, email, accounts (or active), scheduled or next.
     * @param string $direction asc or desc.
     * @param int $page Zero-based page.
     * @param int $perpage Rows per page, 0 for all.
     * @return array{total: int, counts: int[], rows: \stdClass[]} Page, total and the count of each status.
     */
    public static function users(
        string $scope,
        string $search,
        string $status,
        string $sort,
        string $direction,
        int $page,
        int $perpage
    ): array {
        global $DB;

        $now = time();
        [$basewhere, $baseparams] = self::user_scope_sql($scope, $search);
        $conditions = [];
        foreach (array_merge(self::STATUSES, ['none']) as $chip) {
            $conditions[$chip] = self::user_status_sql($chip, $now);
        }
        $counts = self::counts('{user} u', $basewhere, $baseparams, $conditions);

        $statussql = '1 = 1';
        $statusparams = [];
        $statuses = array_values(array_unique(array_filter(explode(',', $status))));
        if ($statuses) {
            $parts = [];
            foreach ($statuses as $one) {
                [$onesql, $oneparams] = self::user_status_sql($one, $now);
                $parts[] = $onesql;
                $statusparams += $oneparams;
            }
            $statussql = '(' . implode(' OR ', $parts) . ')';
        }
        $where = "$basewhere AND $statussql";
        $params = $baseparams + $statusparams;
        $total = $DB->count_records_sql("SELECT COUNT(1) FROM {user} u WHERE $where", $params);

        // Sorting by a hidden field would tell its order, so email sorts only for a viewer who sees it.
        $emailvisible = in_array('email', identity::visible_fields(\context_system::instance()), true);
        $order = match ($sort) {
            'email' => $emailvisible ? 'u.email' : null,
            'active', 'accounts' => 'activecount',
            'scheduled' => 'scheduledcount',
            'next' => 'nexttime',
            default => null,
        };
        $direction = $direction === 'desc' ? 'DESC' : 'ASC';
        $order = ($order === null ? manager::get_name_order('u', $direction) : "$order $direction") . ', u.id ASC';
        $fields = 'u.' . implode(', u.', self::USER_FIELDS);
        $rows = $DB->get_records_sql(
            "SELECT $fields,
                    (SELECT COUNT(1) FROM {local_delegateaccount} da
                      WHERE da.realuserid = u.id AND da.activekey = 0 AND da.timestart <= :activefrom
                        AND (da.timeend = 0 OR da.timeend > :activeto)) AS activecount,
                    (SELECT COUNT(1) FROM {local_delegateaccount} da
                      WHERE da.realuserid = u.id AND da.activekey = 0 AND da.timestart > :scheduledfrom) AS scheduledcount,
                    (SELECT MIN(da.timestart) FROM {local_delegateaccount} da
                      WHERE da.realuserid = u.id AND da.activekey = 0 AND da.timestart > :nextstartfrom) AS nextstart,
                    COALESCE((SELECT MIN(CASE WHEN da.timestart > :nextcase THEN da.timestart ELSE da.timeend END)
                                FROM {local_delegateaccount} da
                               WHERE da.realuserid = u.id AND da.activekey = 0
                                 AND (da.timestart > :nextscheduled OR da.timeend > :nextend)), :nextnone) AS nexttime
               FROM {user} u
              WHERE $where
           ORDER BY $order",
            $params + ['activefrom' => $now, 'activeto' => $now, 'scheduledfrom' => $now, 'nextstartfrom' => $now,
                'nextcase' => $now, 'nextscheduled' => $now, 'nextend' => $now, 'nextnone' => self::NO_CHANGE],
            $page * $perpage,
            $perpage
        );

        // The accounts each person is using now, in one query for the whole page.
        foreach ($rows as $row) {
            $row->accounts = [];
        }
        if ($rows) {
            [$insql, $inparams] = $DB->get_in_or_equal(array_keys($rows), SQL_PARAMS_NAMED, 'accountsof');
            $fields = [];
            foreach (self::USER_FIELDS as $field) {
                $fields[] = "du.$field AS delegated_$field";
            }
            [$eligiblesql, $eligibleparams] = manager::get_eligible_target_condition('du', true, 'accounts');
            $accounts = $DB->get_records_sql(
                "SELECT da.id, da.realuserid, " . implode(', ', $fields) . "
                   FROM {local_delegateaccount} da
                   JOIN {user} du ON du.id = da.delegateduserid
                  WHERE da.realuserid $insql AND da.activekey = 0 AND da.timestart <= :accountsfrom
                    AND (da.timeend = 0 OR da.timeend > :accountsto) AND $eligiblesql
               ORDER BY " . manager::get_name_order('du') . ', da.id',
                $inparams + ['accountsfrom' => $now, 'accountsto' => $now] + $eligibleparams
            );
            foreach ($accounts as $account) {
                $rows[$account->realuserid]->accounts[] = self::user_from_row($account, 'delegated');
            }
        }

        return ['total' => $total, 'counts' => $counts, 'rows' => array_values($rows)];
    }

    /**
     * One page of delegations, of one authorised user or of everyone.
     *
     * @param array $filters realuserid (0 for everyone), status ('' for any) and search.
     * @param string $sort account, user, start, end or lastused.
     * @param string $direction asc or desc.
     * @param int $page Zero-based page.
     * @param int $perpage Rows per page, 0 for all.
     * @return array{total: int, counts: int[], rows: \stdClass[]} Page, total and the count of each status.
     */
    public static function delegations(array $filters, string $sort, string $direction, int $page, int $perpage): array {
        global $DB;

        $now = time();
        $base = ['status' => ''] + $filters;
        [$from, $where, $params] = self::delegation_sql($base, $now);
        $conditions = [];
        foreach (self::STATUSES as $status) {
            $conditions[$status] = self::status_sql('da', $status, $now, 'count' . $status);
        }
        $counts = self::counts($from, $where, $params, $conditions);

        [$from, $where, $params] = self::delegation_sql($filters, $now);
        $total = $DB->count_records_sql("SELECT COUNT(1) FROM $from WHERE $where", $params);
        $direction = $direction === 'desc' ? 'DESC' : 'ASC';
        // A deleted person is shown as "Deleted user" while core keeps their name: a name sort reads nothing of one. Deleted
        // people group after the live ones in both directions, in no order among themselves but the final tiebreak.
        $name = fn(string $alias, string $dir): string => manager::get_name_order($alias, $dir, true);
        $order = match ($sort) {
            'user' => $name('u1', $direction) . ', ' . $name('u2', 'ASC'),
            'start' => "da.timestart $direction",
            'end' => "CASE WHEN da.timeend = 0 THEN 1 ELSE 0 END $direction, da.timeend $direction",
            'lastused' => "da.timelastused $direction",
            default => $name('u2', $direction) . ', ' . $name('u1', 'ASC'),
        };
        $userfields = [];
        foreach (['u1' => 'real', 'u2' => 'delegated'] as $alias => $prefix) {
            foreach (self::USER_FIELDS as $field) {
                $userfields[] = "$alias.$field AS {$prefix}_$field";
            }
        }
        $rows = $DB->get_records_sql(
            "SELECT da.*, " . implode(', ', $userfields) . "
               FROM $from
              WHERE $where
           ORDER BY $order, da.id DESC",
            $params,
            $page * $perpage,
            $perpage
        );

        return ['total' => $total, 'counts' => $counts, 'rows' => array_values($rows)];
    }

    /**
     * How many rows match each condition, in one query: all the rows of the list and, for each condition, the ones that meet it.
     *
     * @param string $from FROM clause.
     * @param string $where Condition every row meets.
     * @param array $params Parameters of the condition.
     * @param array $conditions SQL condition and its parameters, by the name it is counted under.
     * @return int[] Count of all the rows (key all) and of each condition.
     */
    private static function counts(string $from, string $where, array $params, array $conditions): array {
        global $DB;

        $columns = ['COUNT(1) AS countall'];
        $names = [];
        foreach (array_keys($conditions) as $index => $name) {
            [$sql, $conditionparams] = $conditions[$name];
            $columns[] = "SUM(CASE WHEN $sql THEN 1 ELSE 0 END) AS count$index";
            $names[$index] = $name;
            $params += $conditionparams;
        }
        $row = $DB->get_record_sql("SELECT " . implode(', ', $columns) . " FROM $from WHERE $where", $params);
        $counts = ['all' => (int)$row->countall];
        foreach ($names as $index => $name) {
            $counts[$name] = (int)$row->{"count$index"};
        }

        return $counts;
    }

    /**
     * Every delegation that matches the filters of a list, for an action on "all of them".
     *
     * @param array $filters realuserid (0 for everyone), status ('' for any) and search.
     * @return int[] Delegation identifiers.
     */
    public static function delegation_ids(array $filters): array {
        global $DB;

        [$from, $where, $params] = self::delegation_sql($filters, time());

        return array_map('intval', $DB->get_fieldset_sql("SELECT da.id FROM $from WHERE $where ORDER BY da.id", $params));
    }

    /**
     * One page of the accounts a person may open now.
     *
     * @param int $userid The authorised user.
     * @param string $search Fragment of the name, or of an identity field the current user may search.
     * @param int $page Zero-based page.
     * @param int $perpage Rows per page, 0 for all.
     * @return array{total: int, rows: \stdClass[]} Page and total.
     */
    public static function my_accounts(int $userid, string $search, int $page, int $perpage): array {
        global $DB;

        $now = time();
        [$eligiblesql, $eligibleparams] = manager::get_eligible_target_condition('u', true, 'mine');
        $where = "da.realuserid = :realuserid AND da.activekey = 0 AND da.timestart <= :startnow
                  AND (da.timeend = 0 OR da.timeend > :endnow) AND $eligiblesql";
        $params = ['realuserid' => $userid, 'startnow' => $now, 'endnow' => $now] + $eligibleparams;
        if ($search !== '') {
            [$searchsql, $searchparams] = self::search_sql('u', $search, 'mine');
            $where .= " AND $searchsql";
            $params += $searchparams;
        }
        $from = '{local_delegateaccount} da JOIN {user} u ON u.id = da.delegateduserid';
        $total = $DB->count_records_sql("SELECT COUNT(1) FROM $from WHERE $where", $params);
        $fields = 'u.' . implode(', u.', array_diff(self::USER_FIELDS, ['id']));
        $rows = $DB->get_records_sql(
            "SELECT da.id, da.delegateduserid, da.timestart, da.timeend, $fields, u.id AS userid
               FROM $from
              WHERE $where
           ORDER BY " . manager::get_name_order('u') . ', u.id',
            $params,
            $page * $perpage,
            $perpage
        );
        // The rows come keyed by delegation; the id of each becomes the account's, as the user functions of Moodle expect.
        $records = [];
        foreach ($rows as $delegationid => $row) {
            $row->delegationid = (int)$delegationid;
            $row->id = (int)$row->userid;
            $records[] = $row;
        }

        return ['total' => $total, 'rows' => $records];
    }

    /**
     * Picks the fields of one of the two users of a delegation row.
     *
     * @param \stdClass $row Row of self::delegations().
     * @param string $prefix real or delegated.
     * @return \stdClass The user.
     */
    public static function user_from_row(\stdClass $row, string $prefix): \stdClass {
        $user = new \stdClass();
        foreach (self::USER_FIELDS as $field) {
            $user->{$field} = $row->{$prefix . '_' . $field};
        }

        return $user;
    }

    /**
     * The status the list of delegations opens with: the active ones, or every status for a person who has none active, whose
     * list would look empty.
     *
     * @param int $realuserid The authorised user, or zero for everyone.
     * @return string A status of self::STATUSES, or '' for any.
     */
    public static function initial_status(int $realuserid): string {
        global $DB;

        if ($realuserid === 0) {
            return manager::STATUS_ACTIVE;
        }
        [$from, $where, $params] = self::delegation_sql([
            'realuserid' => $realuserid,
            'status' => manager::STATUS_ACTIVE,
        ], time());

        return $DB->record_exists_sql("SELECT da.id FROM $from WHERE $where", $params) ? manager::STATUS_ACTIVE : '';
    }

    /**
     * The people of one scope of the management page.
     *
     * @param string $scope self::SCOPE_AUTHORISED or self::SCOPE_HISTORICAL.
     * @param string $search Identity fragment.
     * @return array SQL condition on the alias u and its parameters.
     */
    private static function user_scope_sql(string $scope, string $search): array {
        [$authorisedsql, $params] = manager::get_authorised_users_condition('u.id');
        if ($scope === self::SCOPE_HISTORICAL) {
            $where = "u.deleted = 0 AND EXISTS (SELECT 1 FROM {local_delegateaccount} hda WHERE hda.realuserid = u.id)
                      AND NOT (u.suspended = 0 AND $authorisedsql)";
        } else {
            $where = "u.deleted = 0 AND u.suspended = 0 AND $authorisedsql";
        }
        if ($search !== '') {
            [$searchsql, $searchparams] = self::search_sql('u', $search, 'user');
            $where .= " AND $searchsql";
            $params += $searchparams;
        }

        return [$where, $params];
    }

    /**
     * People with at least one delegation in a status, or with none.
     *
     * @param string $status A status of self::STATUSES, or 'none'.
     * @param int $now Current time.
     * @return array SQL condition on the alias u and its parameters.
     */
    private static function user_status_sql(string $status, int $now): array {
        if ($status === 'none') {
            return ['NOT EXISTS (SELECT 1 FROM {local_delegateaccount} sda WHERE sda.realuserid = u.id)', []];
        }
        [$statussql, $params] = self::status_sql('sda', $status, $now, 'user' . $status);

        return ["EXISTS (SELECT 1 FROM {local_delegateaccount} sda WHERE sda.realuserid = u.id AND $statussql)", $params];
    }

    /**
     * Delegations that match the filters of a list.
     *
     * @param array $filters realuserid, status and search.
     * @param int $now Current time.
     * @return array FROM clause, WHERE clause and parameters.
     */
    private static function delegation_sql(array $filters, int $now): array {
        $from = '{local_delegateaccount} da
                 JOIN {user} u1 ON u1.id = da.realuserid
                 JOIN {user} u2 ON u2.id = da.delegateduserid';
        // A deleted person's delegations stay listed as history, named as deleted: no filter on deleted here, and the search
        // below never reads what is stored of a deleted person.
        $where = '1 = 1';
        $params = [];
        if (!empty($filters['realuserid'])) {
            $where .= ' AND da.realuserid = :filterrealuserid';
            $params['filterrealuserid'] = (int)$filters['realuserid'];
        }
        if (!empty($filters['delegationids'])) {
            global $DB;
            [$insql, $inparams] = $DB->get_in_or_equal(array_map('intval', $filters['delegationids']), SQL_PARAMS_NAMED, 'only');
            $where .= " AND da.id $insql";
            $params += $inparams;
        }
        $statuses = array_values(array_unique(array_filter(explode(',', (string)($filters['status'] ?? '')))));
        if ($statuses) {
            $parts = [];
            foreach ($statuses as $one) {
                [$onesql, $oneparams] = self::status_sql('da', $one, $now, 'list' . $one);
                $parts[] = "($onesql)";
                $params += $oneparams;
            }
            $where .= ' AND (' . implode(' OR ', $parts) . ')';
        }
        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            // On the page of one person only the accounts are searched; on the list of everyone, both people.
            [$delegatedsql, $delegatedparams] = self::search_sql('u2', $search, 'delegated');
            if (empty($filters['realuserid'])) {
                [$realsql, $realparams] = self::search_sql('u1', $search, 'real');
                $where .= " AND ($delegatedsql OR $realsql)";
                $params += $delegatedparams + $realparams;
            } else {
                $where .= " AND $delegatedsql";
                $params += $delegatedparams;
            }
        }

        return [$from, $where, $params];
    }

    /**
     * Delegations in one status.
     *
     * @param string $alias Alias of the delegation table.
     * @param string $status A status of self::STATUSES.
     * @param int $now Current time.
     * @param string $prefix Prefix of the parameter names.
     * @return array SQL condition and its parameters.
     */
    private static function status_sql(string $alias, string $status, int $now, string $prefix): array {
        return match ($status) {
            manager::STATUS_ACTIVE => [
                "$alias.activekey = 0 AND $alias.timestart <= :{$prefix}start
                 AND ($alias.timeend = 0 OR $alias.timeend > :{$prefix}end)",
                ["{$prefix}start" => $now, "{$prefix}end" => $now],
            ],
            manager::STATUS_SCHEDULED => [
                "$alias.activekey = 0 AND $alias.timestart > :{$prefix}start",
                ["{$prefix}start" => $now],
            ],
            // A delegation that expired is still expired once a new one replaced it.
            manager::STATUS_EXPIRED => [
                "$alias.timerevoked = 0 AND $alias.timeend > 0 AND $alias.timeend <= :{$prefix}end",
                ["{$prefix}end" => $now],
            ],
            manager::STATUS_REVOKED => [
                "($alias.timerevoked > 0 OR ($alias.activekey <> 0 AND ($alias.timeend = 0 OR $alias.timeend > :{$prefix}end)))",
                ["{$prefix}end" => $now],
            ],
            default => throw new \invalid_parameter_exception('Unsupported delegation status.'),
        };
    }

    /**
     * Users whose name, or an identity field the current user may search, contains a text.
     *
     * @param string $alias Alias of the user table.
     * @param string $search Text to find.
     * @param string $prefix Prefix of the parameter names.
     * @return array SQL condition and its parameters.
     */
    private static function search_sql(string $alias, string $search, string $prefix): array {
        global $DB;

        $like = '%' . $DB->sql_like_escape($search) . '%';
        $conditions = [];
        $params = [];
        foreach (array_merge(['fullname'], identity::search_fields(\context_system::instance())) as $field) {
            $column = $field === 'fullname' ? $DB->sql_fullname("$alias.firstname", "$alias.lastname") : "$alias.$field";
            $conditions[] = $DB->sql_like($column, ":{$prefix}{$field}", false, false);
            $params["{$prefix}{$field}"] = $like;
        }

        return ["($alias.deleted = 0 AND (" . implode(' OR ', $conditions) . '))', $params];
    }
}
