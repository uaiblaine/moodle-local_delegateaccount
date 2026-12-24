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

/**
 * Manager class for handling delegated accounts business logic.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** Active delegation status. */
    public const STATUS_ACTIVE = 'active';

    /** Scheduled delegation status. */
    public const STATUS_SCHEDULED = 'scheduled';

    /** Expired delegation status. */
    public const STATUS_EXPIRED = 'expired';

    /** Revoked delegation status. */
    public const STATUS_REVOKED = 'revoked';

    /** Use the site notification policy. */
    public const NOTIFICATION_SITE = 'site';

    /** Always notify the affected users. */
    public const NOTIFICATION_ALWAYS = 'always';

    /** Do not notify the affected users. */
    public const NOTIFICATION_NEVER = 'never';

    /** Allow the person creating a delegation to choose whether to notify. */
    public const NOTIFICATION_OPTIONAL = 'optional';

    /** Seconds a write waits for the lock of an authorised user before it is refused. */
    public const LOCK_TIMEOUT = 10;

    /** Times the sweep of a deleted account reads its delegations and locks the people it found. */
    private const SWEEP_ATTEMPTS = 3;

    /** Characters of the search of an activity list that are read. */
    private const ACTIVITY_SEARCH_LENGTH = 200;

    /** Distinct words of the search of an activity list that are read. */
    private const ACTIVITY_SEARCH_WORDS = 10;

    /** The latest time a delegation may start or end: the largest value of the INT(10) time columns on every database. */
    public const MAX_TIME = 2147483647;

    /** Table that keeps the sessions open through each delegation. */
    public const SESSIONS_TABLE = 'local_delegateaccount_sess';

    /**
     * Returns active users who currently have permission to use delegated accounts.
     *
     * Active site administrators count as authorised. A search with no limit returns the first 500 matches, by name.
     *
     * @param string $search Optional search query.
     * @param int $limit Maximum number of users to return (0 means no limit).
     * @return array<int, string> User IDs mapped to display names.
     */
    public static function get_authorised_users(string $search = '', int $limit = 0): array {
        global $DB;
        $context = \context_system::instance();

        $fields = 'u.id, u.firstname, u.lastname, u.middlename, u.alternatename, u.firstnamephonetic, '
                . 'u.lastnamephonetic, u.deleted, u.suspended';

        $authorisedusers = [];

        if ($search !== '') {
            // One query: active people who hold the use capability or are site administrators, and match the search.
            [$authorisedsql, $params] = self::get_authorised_users_condition('u.id');
            [$searchsql, $searchparams] = self::get_user_search_condition(['u'], $search);
            $sql = "SELECT $fields
                      FROM {user} u
                     WHERE u.deleted = 0 AND u.suspended = 0 AND $authorisedsql
                       AND $searchsql
                  ORDER BY " . self::get_name_order('u') . ', u.id ASC';
            foreach ($DB->get_records_sql($sql, $params + $searchparams, 0, $limit > 0 ? $limit : 500) as $user) {
                $authorisedusers[(int)$user->id] = fullname($user);
            }

            return $authorisedusers;
        }

        $limitnum = $limit > 0 ? $limit : '';
        $users = \get_users_by_capability(
            $context,
            'local/delegateaccount:use',
            $fields,
            self::get_name_order('u'),
            '',
            $limitnum
        );

        foreach ($users as $user) {
            if ((int)$user->deleted === 0 && (int)$user->suspended === 0) {
                $authorisedusers[(int)$user->id] = fullname($user);
            }
        }

        foreach (get_admins() as $administrator) {
            if ((int)$administrator->suspended === 0) {
                $authorisedusers[(int)$administrator->id] = fullname($administrator);
            }
        }

        asort($authorisedusers, SORT_NATURAL | SORT_FLAG_CASE);

        if ($limit > 0) {
            $authorisedusers = array_slice($authorisedusers, 0, $limit, true);
        }

        return $authorisedusers;
    }
    /**
     * Tells whether the role setup guidance is needed, which is until a role grants the use capability.
     *
     * Without such a role only site administrators can be chosen as authorised users.
     * The guidance is only needed by users who can define roles.
     *
     * @return bool True when the current user should be pointed to the role pages.
     */
    public static function needs_role_setup(): bool {
        $context = \context_system::instance();
        if (!has_capability('moodle/role:manage', $context)) {
            return false;
        }

        return !\get_users_by_capability($context, 'local/delegateaccount:use', 'u.id', '', 0, 1);
    }

    /**
     * Returns the help icon that explains how to give people the permission to use delegated accounts.
     *
     * @return string HTML of the help icon, or an empty string when no guidance is needed.
     */
    public static function get_role_setup_help_icon(): string {
        global $OUTPUT;

        if (!self::needs_role_setup()) {
            return '';
        }

        return $OUTPUT->help_icon('manage_authorised_users_roles', 'local_delegateaccount', '', (object)[
            'defineroles' => (new \moodle_url('/admin/roles/manage.php'))->out(false),
            'assignroles' => (new \moodle_url('/admin/roles/assign.php', ['contextid' => \context_system::instance()->id]))
                ->out(false),
        ]);
    }

    /**
     * Returns active accounts that can be offered as delegation targets.
     *
     * Excludes the guest account, protected site administrators and, for one authorised
     * user, that user and the accounts they hold a delegation to that has not expired.
     *
     * @param int $realuserid Authorised user the targets are for, or zero.
     * @param string $search Optional fragment of the name or of an identity field the current user may see.
     * @param int $limit Maximum number of options, or zero for no limit.
     * @return array<int, string> Full names indexed by user ID.
     */
    public static function get_delegated_account_options(int $realuserid = 0, string $search = '', int $limit = 0): array {
        global $DB;

        // The condition the access check reads, so an option is never an account that could not be opened.
        [$wheresql, $params] = self::get_eligible_target_condition('u');
        if ($search !== '') {
            [$searchsql, $searchparams] = self::get_user_search_condition(['u'], $search);
            $wheresql .= " AND $searchsql";
            $params += $searchparams;
        }
        if ($realuserid > 0) {
            // The authorised user, and the accounts they hold a current delegation to that has not expired: an expired one is
            // renewed by a new delegation (create_delegation_pairs()).
            $wheresql .= ' AND u.id <> :realuserid AND NOT EXISTS (
                               SELECT 1
                                 FROM {local_delegateaccount} da
                                WHERE da.realuserid = :darealuserid AND da.delegateduserid = u.id AND da.activekey = 0
                                      AND (da.timeend = 0 OR da.timeend > :now))';
            $params += ['realuserid' => $realuserid, 'darealuserid' => $realuserid, 'now' => time()];
        }

        $users = $DB->get_records_sql(
            "SELECT u.id, u.firstname, u.lastname, u.middlename, u.alternatename, u.firstnamephonetic, u.lastnamephonetic
               FROM {user} u
              WHERE $wheresql
           ORDER BY " . self::get_name_order('u') . ', u.id ASC',
            $params,
            0,
            max(0, $limit)
        );

        $options = [];
        foreach ($users as $user) {
            $options[(int)$user->id] = fullname($user);
        }

        return $options;
    }

    /**
     * The order of a list of people: by their name as the site shows it, so that the first letters on the screen are in order.
     *
     * @param string $alias Alias of the user table.
     * @param string $direction ASC or DESC.
     * @param bool $hidedeleted Whether deleted people, whose name core keeps but no list shows, go after the others in both
     *                          directions and give nothing of their name to the order.
     * @return string SQL for ORDER BY.
     */
    public static function get_name_order(string $alias, string $direction = 'ASC', bool $hidedeleted = false): string {
        $fields = order_in_string(\core_user\fields::get_name_fields(), \core_user::get_dummy_fullname());
        $order = array_map(
            static fn(string $field): string => $hidedeleted
                ? "CASE WHEN $alias.deleted = 0 THEN $alias.$field ELSE '' END $direction"
                : "$alias.$field $direction",
            $fields ?: ['firstname', 'lastname']
        );
        if ($hidedeleted) {
            array_unshift($order, "CASE WHEN $alias.deleted = 0 THEN 0 ELSE 1 END");
        }

        return implode(', ', $order);
    }

    /**
     * Returns an SQL condition matching users who hold the use capability or are site administrators.
     *
     * The capability part is Moodle's own get_with_capability_sql() subquery, so the condition
     * stays a single bounded query however many users hold the capability.
     *
     * @param string $useridcolumn Column holding the user identifier, for example 'u.id'.
     * @return array The SQL condition and its named parameters.
     */
    public static function get_authorised_users_condition(string $useridcolumn): array {
        global $CFG, $DB;

        [$capabilitysql, $params] = get_with_capability_sql(\context_system::instance(), 'local/delegateaccount:use');
        $condition = "$useridcolumn IN ($capabilitysql)";

        $adminids = array_filter(array_map('intval', explode(',', (string)$CFG->siteadmins)));
        if ($adminids) {
            [$adminsql, $adminparams] = $DB->get_in_or_equal($adminids, SQL_PARAMS_NAMED, 'siteadmin');
            $condition = "($condition OR $useridcolumn $adminsql)";
            $params += $adminparams;
        }

        return [$condition, $params];
    }

    /**
     * Determines whether a user can currently use an account delegation.
     *
     * @param int $userid User identifier.
     * @return bool Whether the user is active and has the use capability.
     */
    public static function can_use_delegated_accounts(int $userid): bool {
        global $DB;

        $user = $DB->get_record('user', ['id' => $userid], 'id, deleted, suspended');
        if (!$user || (int)$user->deleted !== 0 || (int)$user->suspended !== 0) {
            return false;
        }

        return is_siteadmin($userid) || has_capability(
            'local/delegateaccount:use',
            \context_system::instance(),
            $userid
        );
    }

    /**
     * Returns why an authorised user cannot currently open a delegated account.
     *
     * Every condition is evaluated when access is requested, so a target that
     * became a site administrator, or was suspended, after the delegation was
     * created cannot be opened.
     *
     * @param int $realuserid Authorised user identifier.
     * @param int $targetuserid Target account identifier.
     * @return string|null Language string identifier describing the problem, or null when access is allowed.
     */
    public static function get_delegated_access_error(int $realuserid, int $targetuserid): ?string {
        global $DB;

        if (!self::can_use_delegated_accounts($realuserid) || !self::delegation_exists($realuserid, $targetuserid)) {
            return 'error_unauthorised';
        }

        if (self::is_eligible_target($targetuserid)) {
            return null;
        }

        // Only the message depends on which part refused: an account that would pass but for the protection of
        // administrators gets the message about that protection.
        return self::is_eligible_target($targetuserid, false) ? 'error_privilegedtarget' : 'error_targetunavailable';
    }

    /**
     * Returns the SQL condition an account must meet to be opened through a delegation, now.
     *
     * Not deleted, not suspended, not the guest account and, while administrators are protected, not a site
     * administrator. The access check of every page and the lists of the accounts a person may open both read this
     * condition, so a list never offers an account the check would refuse.
     *
     * @param string $alias Alias of the user table in the query.
     * @param bool $withprivileged Whether the protection of site administrators is part of the condition.
     * @param string $prefix Prefix of the parameter names, for a query that reads the condition more than once.
     * @return array The SQL condition and its named parameters.
     */
    public static function get_eligible_target_condition(
        string $alias,
        bool $withprivileged = true,
        string $prefix = 'eligible'
    ): array {
        global $CFG, $DB;

        $condition = "$alias.deleted = 0 AND $alias.suspended = 0 AND $alias.id <> :{$prefix}guestid";
        $params = ["{$prefix}guestid" => (int)($CFG->siteguest ?? 0)];
        if ($withprivileged && self::protect_privileged_targets()) {
            $adminids = array_filter(array_map('intval', explode(',', (string)$CFG->siteadmins)));
            if ($adminids) {
                [$adminsql, $adminparams] = $DB->get_in_or_equal($adminids, SQL_PARAMS_NAMED, "{$prefix}admin", false);
                $condition .= " AND $alias.id $adminsql";
                $params += $adminparams;
            }
        }

        return [$condition, $params];
    }

    /**
     * Whether an account meets get_eligible_target_condition() now.
     *
     * @param int $userid Account identifier.
     * @param bool $withprivileged Whether the protection of site administrators is part of the condition.
     * @return bool Whether the account may be opened through a delegation.
     */
    private static function is_eligible_target(int $userid, bool $withprivileged = true): bool {
        global $DB;

        [$condition, $params] = self::get_eligible_target_condition('u', $withprivileged);

        return $DB->record_exists_sql(
            "SELECT 1 FROM {user} u WHERE u.id = :eligibleuserid AND $condition",
            $params + ['eligibleuserid' => $userid]
        );
    }

    /**
     * Starts a delegated session for the current user and marks it for later verification.
     *
     * @param int $targetuserid Target account identifier, already checked with get_delegated_access_error().
     */
    public static function start_delegated_session(int $targetuserid): void {
        global $USER;

        $delegationid = self::get_current_delegation_id((int)$USER->id, $targetuserid);
        // Revoked between the check of the page and this read: nothing is opened. Every later request is checked against the
        // delegation row too, but a session that never needed to exist is not started.
        if ($delegationid <= 0) {
            throw new \moodle_exception('error_unauthorised', 'local_delegateaccount');
        }
        \core\session\manager::loginas($targetuserid, \context_system::instance());
        // The marker lives on the login-as $USER, like core's loginascontext, so it exists only inside the delegated session.
        // A session cache cannot hold it: session cache entries belong to the user they were set for, and loginas() changes
        // the user. Its value is the delegation whose permission overrides session_capabilities::apply() uses.
        $USER->local_delegateaccount_delegated = $delegationid;
        self::remember_session($delegationid, session_id());
        $USER->local_delegateaccount_sid = session_id();
        // Load the permissions of the delegated account now, so that the very first page is already restricted.
        load_all_capabilities();
        session_capabilities::apply();
        self::record_use();
    }

    /**
     * Keeps when the account of the current delegated session was last used, at most once a minute.
     */
    public static function record_use(): void {
        global $DB, $USER;

        $now = time();
        if (empty($USER->local_delegateaccount_delegated) || $now - ($USER->local_delegateaccount_used ?? 0) < MINSECS) {
            return;
        }
        $delegationid = session_capabilities::get_session_delegation_id();
        // While an upgrade of the plugin is pending the table may not have the field yet.
        if ($delegationid > 0 && environment::ready()) {
            $DB->set_field('local_delegateaccount', 'timelastused', $now, ['id' => $delegationid]);
            $USER->local_delegateaccount_used = $now;
        }
    }

    /**
     * Remembers that a session is open through a delegation, and forgets the ones of the delegation that have ended.
     *
     * @param int $delegationid Delegation identifier.
     * @param string $sid Identifier of the session.
     */
    public static function remember_session(int $delegationid, string $sid): void {
        global $DB;

        $DB->delete_records(self::SESSIONS_TABLE, ['sid' => $sid]);
        foreach ($DB->get_records(self::SESSIONS_TABLE, ['delegationid' => $delegationid], '', 'id, sid') as $record) {
            if (!\core\session\manager::session_exists($record->sid)) {
                $DB->delete_records(self::SESSIONS_TABLE, ['id' => $record->id]);
            }
        }
        $DB->insert_record(self::SESSIONS_TABLE, (object)[
            'delegationid' => $delegationid,
            'sid' => $sid,
            'timecreated' => time(),
        ]);
    }

    /**
     * Ends the sessions that are open through some delegations.
     *
     * A session that was not remembered still ends at its next request, because every request is checked.
     *
     * @param int[] $delegationids Delegation identifiers.
     */
    public static function end_sessions(array $delegationids): void {
        global $DB;

        $delegationids = array_values(array_unique(array_filter(array_map('intval', $delegationids))));
        foreach (array_chunk($delegationids, 500) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'delegation');
            foreach ($DB->get_fieldset_select(self::SESSIONS_TABLE, 'sid', "delegationid $insql", $params) as $sid) {
                if ((string)$sid !== session_id()) {
                    \core\session\manager::destroy((string)$sid);
                }
            }
            $DB->delete_records_select(self::SESSIONS_TABLE, "delegationid $insql", $params);
        }
    }

    /**
     * Ends every session that is open through a delegation, as when the plugin is uninstalled.
     */
    public static function end_all_sessions(): void {
        global $DB;

        foreach ($DB->get_fieldset_select(self::SESSIONS_TABLE, 'sid', '1 = 1') as $sid) {
            if ((string)$sid !== session_id()) {
                \core\session\manager::destroy((string)$sid);
            }
        }
        $DB->delete_records(self::SESSIONS_TABLE);
    }

    /**
     * Logs out a delegated session whose delegation is no longer usable.
     *
     * A session is bound to the delegation it was opened under, not to the pair of people: once that delegation is
     * revoked, a later delegation between the same people does not keep it open, even when the list of remembered
     * sessions that end_sessions() reads was lost. A marker of true (no delegation id was known when the session
     * started) keeps the check by pair.
     *
     * @return bool Whether the current session was ended.
     */
    public static function end_invalid_delegated_session(): bool {
        global $DB, $SESSION, $USER;

        if (empty($USER->local_delegateaccount_delegated)) {
            // Before the mark moved to the user, it was kept in $SESSION. Such a session has no overrides and no check of its
            // own, so it would go on as a plain Log in as session: it ends here.
            if (!empty($SESSION->local_delegateaccount_delegated)) {
                unset($SESSION->local_delegateaccount_delegated);
                if (\core\session\manager::is_loggedinas()) {
                    $DB->delete_records(self::SESSIONS_TABLE, ['sid' => session_id()]);
                    require_logout();
                    return true;
                }
            }
            return false;
        }
        if (!\core\session\manager::is_loggedinas()) {
            unset($USER->local_delegateaccount_delegated);
            return false;
        }

        $realuserid = (int)\core\session\manager::get_realuser()->id;
        $marker = $USER->local_delegateaccount_delegated;
        $samedelegation = !is_int($marker) || $marker <= 0
            || $marker === self::get_current_delegation_id($realuserid, (int)$USER->id);
        if ($samedelegation && self::get_delegated_access_error($realuserid, (int)$USER->id) === null) {
            // A session opened before the sessions were kept in a table, or whose identifier changed since, is remembered
            // once, so that a revocation or the uninstallation can end it on any node.
            if (($USER->local_delegateaccount_sid ?? '') !== session_id()) {
                $delegationid = session_capabilities::get_session_delegation_id();
                if ($delegationid > 0) {
                    self::remember_session($delegationid, session_id());
                }
                $USER->local_delegateaccount_sid = session_id();
            }
            return false;
        }

        $DB->delete_records(self::SESSIONS_TABLE, ['sid' => session_id()]);
        require_logout();
        return true;
    }

    /**
     * Determines whether site administrator accounts are protected as delegation targets.
     *
     * @return bool Whether privileged target protection is enabled.
     */
    public static function protect_privileged_targets(): bool {
        return self::get_config_bool('protectprivilegedtargets', true);
    }

    /**
     * Creates delegations between multiple real users and multiple delegated accounts.
     *
     * @param array $realuserids Array of real user IDs.
     * @param array $delegateduserids Array of delegated account user IDs.
     * @param array $options Delegation period and notification options.
     * @return int Number of successfully created delegations.
     * @throws \moodle_exception When the request breaks a rule of the site or the lock cannot be taken.
     */
    public static function create_delegations(
        array $realuserids,
        array $delegateduserids,
        array $options = []
    ): int {
        return count(self::create_delegation_pairs($realuserids, $delegateduserids, $options));
    }

    /**
     * Creates delegations between multiple real users and multiple delegated accounts, and says which ones it created.
     *
     * The whole request is bounded before anything is built from it: the number of pairs asked for, not the number
     * left after the existing ones, is held against the bulk limit. The per-person limit and the pairs that already
     * exist are read again under the lock of every person involved, so two requests at once can neither pass the limit
     * together nor both insert one pair; a pair that exists by then is left as it is. The people are checked under the
     * same locks, so an account core deletes meanwhile is refused.
     *
     * @param array $realuserids Array of real user IDs.
     * @param array $delegateduserids Array of delegated account user IDs.
     * @param array $options Delegation period and notification options.
     * @return array<string, int> Identifiers of the delegations this call created, by "realuserid:delegateduserid".
     * @throws \moodle_exception When the request breaks a rule of the site or the lock cannot be taken.
     */
    public static function create_delegation_pairs(
        array $realuserids,
        array $delegateduserids,
        array $options = []
    ): array {
        global $DB, $USER;

        if (empty($realuserids) || empty($delegateduserids)) {
            return [];
        }

        $now = time();
        $timestart = (int)($options['timestart'] ?? $now);
        $timeend = (int)($options['timeend'] ?? 0);
        $notificationmode = self::resolve_notification_mode(
            (string) ($options['notificationmode'] ?? self::NOTIFICATION_SITE)
        );
        self::validate_period($timestart, $timeend);
        self::validate_notification_mode($notificationmode);

        $realuserids = array_values(array_unique(array_map('intval', $realuserids)));
        $delegateduserids = array_values(array_unique(array_map('intval', $delegateduserids)));
        self::validate_bulk_operation_count(count($realuserids) * count($delegateduserids));

        $createddelegations = [];
        // Both sides are locked: the sweep of an account core deletes takes the lock of that account, so a creation
        // that names it either commits before the sweep reads its delegations or reads the account as deleted here.
        $locks = self::lock_people(array_merge($realuserids, $delegateduserids));
        try {
            self::validate_users($realuserids, $delegateduserids);
            $candidates = self::get_new_pairs($realuserids, $delegateduserids, $now);
            self::validate_delegation_limit(array_count_values(array_column($candidates, 'realuserid')));

            $transaction = $DB->start_delegated_transaction();
            $renewed = [];
            foreach ($candidates as $candidate) {
                if ($candidate->renews > 0) {
                    // Out of the current ones: the expired delegation keeps its dates and stays expired.
                    $DB->set_field('local_delegateaccount', 'activekey', $candidate->renews, ['id' => $candidate->renews]);
                }
                $record = new \stdClass();
                $record->realuserid = $candidate->realuserid;
                $record->delegateduserid = $candidate->delegateduserid;
                $record->timecreated = $now;
                $record->usercreated = (int) $USER->id;
                $record->timestart = $timestart;
                $record->timeend = $timeend;
                $record->timemodified = $now;
                $record->usermodified = (int) $USER->id;
                $record->timerevoked = 0;
                $record->userrevoked = 0;
                $record->activekey = 0;
                $record->notificationmode = $notificationmode;
                $record->timenotified = 0;

                $record->id = (int) $DB->insert_record('local_delegateaccount', $record);
                if ($candidate->renews > 0) {
                    $renewed[$candidate->renews] = $record->id;
                }
                self::trigger_event('delegation_created', $record, (int) $USER->id);
                $createddelegations[$record->realuserid . ':' . $record->delegateduserid] = $record;
            }
            foreach ($renewed as $sourceid => $delegationid) {
                session_capabilities::carry_over($sourceid, $delegationid);
            }
            $transaction->allow_commit();
            if ($renewed) {
                // Once committed, so no node can cache the renewed delegations' overrides as they were before.
                session_capabilities::forget(array_values($renewed));
            }
        } finally {
            self::release_locks($locks);
        }

        foreach ($createddelegations as $delegation) {
            notification_manager::notify(
                $delegation,
                notification_manager::ACTION_CREATED,
                (int) $USER->id
            );
        }

        return array_map(fn(\stdClass $delegation): int => (int)$delegation->id, $createddelegations);
    }

    /**
     * The delegations a request would create: every pair but a person with themselves and the ones already in force.
     *
     * A current delegation that has expired is kept as history and renewed: a new one takes its place, with its overrides
     * (session_capabilities::carry_over()). Any other current delegation is left as it is.
     *
     * @param int[] $realuserids Authorised user identifiers, without duplicates.
     * @param int[] $delegateduserids Target account identifiers, without duplicates.
     * @param int $now Current time.
     * @return \stdClass[] realuserid, delegateduserid and renews: the expired delegation the new one replaces, or zero.
     */
    private static function get_new_pairs(array $realuserids, array $delegateduserids, int $now): array {
        $expired = self::get_expired_delegation_ids($realuserids, $delegateduserids, $now);
        $existingmap = array_diff_key(self::get_current_delegation_ids($realuserids, $delegateduserids), $expired);

        $pairs = [];
        foreach ($realuserids as $realid) {
            foreach ($delegateduserids as $delid) {
                if ($realid === $delid || isset($existingmap[$realid . ':' . $delid])) {
                    continue;
                }

                $pairs[] = (object) [
                    'realuserid' => $realid,
                    'delegateduserid' => $delid,
                    'renews' => $expired[$realid . ':' . $delid] ?? 0,
                ];
            }
        }

        return $pairs;
    }

    /**
     * Why the limit of accounts per person refuses a request to create delegations, or null.
     *
     * Counts the delegations create_delegation_pairs() would create, which checks again under its locks. The caller bounds
     * the number of pairs first, with get_bulk_operation_error().
     *
     * @param array $realuserids Authorised user identifiers.
     * @param array $delegateduserids Target account identifiers.
     * @return string|null Localised error, or null when the request fits.
     */
    public static function get_creation_limit_error(array $realuserids, array $delegateduserids): ?string {
        $pairs = self::get_new_pairs(
            array_values(array_unique(array_map('intval', $realuserids))),
            array_values(array_unique(array_map('intval', $delegateduserids))),
            time()
        );

        return self::get_delegation_limit_error(array_count_values(array_column($pairs, 'realuserid')));
    }

    /**
     * Takes the lock of every person a write changes the delegations of.
     *
     * Every write locks the authorised users of the delegations it changes; a creation and the sweep of a deleted
     * account also lock the delegated accounts. A person has one lock whichever side they are on. The locks are taken
     * in the order of the identifiers, so two writes that share people wait for each other instead of each holding a
     * lock the other needs.
     *
     * @param int[] $userids User identifiers.
     * @return \core\lock\lock[] The locks taken, to give to release_locks().
     * @throws \moodle_exception error_locktimeout when one of them cannot be taken within LOCK_TIMEOUT seconds.
     */
    private static function lock_people(array $userids): array {
        $userids = array_values(array_unique(array_map('intval', $userids)));
        sort($userids);
        $factory = \core\lock\lock_config::get_lock_factory('local_delegateaccount');
        $locks = [];
        foreach ($userids as $userid) {
            $lock = $factory->get_lock('realuser_' . $userid, self::LOCK_TIMEOUT);
            if (!$lock) {
                self::release_locks($locks);
                throw new \moodle_exception('error_locktimeout', 'local_delegateaccount');
            }
            $locks[] = $lock;
        }

        return $locks;
    }

    /**
     * Runs a function while the locks of some people are held: the ones every write of their delegations takes.
     *
     * The key and the timeout are those of every other write and of the revocation of a deleted account, so a caller
     * that reads under them reads what no concurrent write is changing.
     *
     * @param int[] $userids Authorised users (or other people) whose delegations the function reads or writes.
     * @param callable $function Runs once the locks are held; its result is returned.
     * @return mixed What the function returned.
     * @throws \moodle_exception error_locktimeout when a lock cannot be taken within LOCK_TIMEOUT seconds.
     */
    public static function with_people_locked(array $userids, callable $function): mixed {
        $locks = self::lock_people($userids);
        try {
            return $function();
        } finally {
            self::release_locks($locks);
        }
    }

    /**
     * Releases the locks lock_people() took.
     *
     * @param \core\lock\lock[] $locks Locks.
     */
    private static function release_locks(array $locks): void {
        foreach (array_reverse($locks) as $lock) {
            $lock->release();
        }
    }

    /**
     * Checks if a specific delegation already exists.
     *
     * @param int $realuserid The real user ID.
     * @param int $delegateduserid The delegated user ID.
     * @return bool True if the delegation exists.
     */
    public static function delegation_exists(int $realuserid, int $delegateduserid): bool {
        global $DB;
        $delegation = $DB->get_record('local_delegateaccount', [
            'realuserid' => $realuserid,
            'delegateduserid' => $delegateduserid,
            'activekey' => 0,
        ]);

        return $delegation !== false && self::get_delegation_status($delegation) === self::STATUS_ACTIVE;
    }

    /**
     * Revokes the selected active delegations while preserving their audit history.
     *
     * @param array $delegationids Array of primary key IDs from the local_delegateaccount table.
     * @return int Number of delegations revoked.
     */
    public static function revoke_delegations(array $delegationids): int {
        global $DB, $USER;

        if (empty($delegationids)) {
            return 0;
        }

        $delegationids = array_values(array_unique(array_map('intval', $delegationids)));
        self::validate_bulk_operation_count(count($delegationids));
        [$inorsql, $params] = $DB->get_in_or_equal($delegationids, SQL_PARAMS_NAMED, 'delegation');
        $select = "id $inorsql AND activekey = 0";
        $realuserids = $DB->get_fieldset_select('local_delegateaccount', 'DISTINCT realuserid', $select, $params);
        if (empty($realuserids)) {
            return 0;
        }

        // Under the locks the updates take, and read again inside them: an update that read a row before the revocation
        // would otherwise write it back whole, undoing the revocation.
        $locks = self::lock_people($realuserids);
        try {
            $records = $DB->get_records_select('local_delegateaccount', $select, $params);
            $transaction = $DB->start_delegated_transaction();
            $revokeddelegations = self::write_revocations($records, (int)$USER->id);
            $transaction->allow_commit();
        } finally {
            self::release_locks($locks);
        }
        if (empty($revokeddelegations)) {
            return 0;
        }

        // The sessions that are open through them end now, not at their next request.
        self::end_sessions(array_map(fn(\stdClass $delegation): int => (int)$delegation->id, $revokeddelegations));

        foreach ($revokeddelegations as $delegation) {
            notification_manager::notify(
                $delegation,
                notification_manager::ACTION_REVOKED,
                (int) $USER->id
            );
        }

        return count($revokeddelegations);
    }

    /**
     * Revokes every delegation still open that names a person whose account core deletes, and keeps the rows.
     *
     * Core calls it twice for one deletion: from the hook before the account is marked deleted, and from the observer
     * of user_deleted after, for a delegation created between the two. The revocation is written as
     * revoke_delegations() writes it, by the user who deletes the account, with delegation_revoked for each; the
     * overrides of those delegations go, every node reads the overrides again and the sessions open through them end.
     * Nobody is notified: one of the two people no longer has an account. A delegation revoked before is left as it is.
     *
     * The person's own lock is taken with those of the authorised users of their delegations: every creation that
     * names the person takes that lock too, so the delegations read under it are all of them. A row whose authorised
     * user was not locked (created between the first read and the locks) is read again with that lock as well.
     *
     * @param int $userid The person whose account is deleted.
     * @return int Number of delegations revoked.
     * @throws \moodle_exception error_locktimeout when a lock cannot be taken within LOCK_TIMEOUT seconds.
     */
    public static function revoke_delegations_of_deleted_user(int $userid): int {
        global $DB, $USER;

        $select = 'activekey = 0 AND (realuserid = :realuserid OR delegateduserid = :delegateduserid)';
        $params = ['realuserid' => $userid, 'delegateduserid' => $userid];
        $revokeddelegations = [];
        for ($attempt = 1; $attempt <= self::SWEEP_ATTEMPTS; $attempt++) {
            $realuserids = $DB->get_fieldset_select('local_delegateaccount', 'DISTINCT realuserid', $select, $params);
            $lockedids = array_map('intval', array_merge([$userid], $realuserids));
            $locks = self::lock_people($lockedids);
            try {
                $records = $DB->get_records_select('local_delegateaccount', $select, $params);
                $unlocked = array_filter(
                    $records,
                    fn(\stdClass $record): bool => !in_array((int)$record->realuserid, $lockedids, true)
                );
                if ($unlocked && $attempt < self::SWEEP_ATTEMPTS) {
                    continue;
                }
                // What is still unlocked after the last attempt stays open: no access check admits a deleted account.
                $records = array_diff_key($records, $unlocked);
                if ($records) {
                    $transaction = $DB->start_delegated_transaction();
                    $revokeddelegations = self::write_revocations($records, (int)$USER->id);
                    foreach (array_chunk(array_keys($records), 1000) as $chunk) {
                        $DB->delete_records_list('local_delegateaccount_caps', 'delegationid', $chunk);
                    }
                    $transaction->allow_commit();
                }
            } finally {
                self::release_locks($locks);
            }
            break;
        }
        if (!$revokeddelegations) {
            return 0;
        }

        $delegationids = array_map(fn(\stdClass $delegation): int => (int)$delegation->id, $revokeddelegations);
        // Only once the revocation is committed: before, another node could cache the overrides again.
        session_capabilities::forget($delegationids);
        self::end_sessions($delegationids);

        return count($revokeddelegations);
    }

    /**
     * Writes the revocation of open delegations, inside the caller's transaction and under its locks.
     *
     * @param \stdClass[] $records Delegation records read under the locks, all open.
     * @param int $actorid User who revokes them.
     * @return \stdClass[] The records as revoked.
     */
    private static function write_revocations(array $records, int $actorid): array {
        global $DB;

        $now = time();
        $revokeddelegations = [];
        foreach ($records as $record) {
            $record->timerevoked = $now;
            $record->userrevoked = $actorid;
            $record->timemodified = $now;
            $record->usermodified = $actorid;
            $record->activekey = (int)$record->id;
            $DB->update_record('local_delegateaccount', $record);
            self::trigger_event('delegation_revoked', $record, $actorid);
            $revokeddelegations[] = $record;
        }

        return $revokeddelegations;
    }

    /**
     * Updates an active delegation period and notification decision.
     *
     * @param int $delegationid Delegation identifier.
     * @param int $timestart Unix timestamp when access starts.
     * @param int $timeend Unix timestamp when access ends, or zero for no end date.
     * @param string $notificationmode Site, always, or never.
     * @return bool Whether an active delegation was updated.
     * @throws \moodle_exception When the change breaks a rule of the site or the lock cannot be taken.
     */
    public static function update_delegation(
        int $delegationid,
        int $timestart,
        int $timeend,
        string $notificationmode
    ): bool {
        global $DB, $USER;

        self::validate_period($timestart, $timeend);
        $notificationmode = self::resolve_notification_mode($notificationmode);
        $realuserid = $DB->get_field('local_delegateaccount', 'realuserid', ['id' => $delegationid, 'activekey' => 0]);
        if ($realuserid === false) {
            return false;
        }

        $locks = self::lock_people([(int)$realuserid]);
        try {
            // Read again under the lock: the delegation may have been revoked, and the limit counted, meanwhile.
            $record = $DB->get_record('local_delegateaccount', ['id' => $delegationid, 'activekey' => 0]);
            if ($record === false) {
                return false;
            }
            self::validate_update([$record], $timeend);

            self::keep_past_period($record, time());
            $record->timestart = $timestart;
            $record->timeend = $timeend;
            $record->notificationmode = $notificationmode;
            $record->timemodified = time();
            $record->usermodified = (int)$USER->id;
            $DB->update_record('local_delegateaccount', $record);
            self::trigger_event('delegation_updated', $record, (int)$USER->id);
        } finally {
            self::release_locks($locks);
        }
        // Only once the change is committed; a period that no longer lets the account be opened ends the open sessions.
        if (self::get_delegation_status($record) !== self::STATUS_ACTIVE) {
            self::end_sessions([(int)$record->id]);
        }

        return true;
    }

    /**
     * Applies one lifecycle configuration to several active delegations atomically.
     *
     * @param int[] $delegationids Delegation identifiers selected by an administrator.
     * @param int $realuserid Authorised user that must own every selected delegation, or zero for any.
     * @param int $timestart Unix timestamp when access starts.
     * @param int $timeend Unix timestamp when access ends, or zero for no end date.
     * @param string $notificationmode Site, always, or never.
     * @return int Number of updated delegations.
     * @throws \moodle_exception When the change breaks a rule of the site or the lock cannot be taken.
     */
    public static function update_delegations(
        array $delegationids,
        int $realuserid,
        int $timestart,
        int $timeend,
        string $notificationmode
    ): int {
        global $DB, $USER;

        $delegationids = array_values(array_unique(array_map('intval', $delegationids)));
        if (!$delegationids) {
            return 0;
        }

        self::validate_bulk_operation_count(count($delegationids));
        self::validate_period($timestart, $timeend);
        $notificationmode = self::resolve_notification_mode($notificationmode);
        [$insql, $params] = $DB->get_in_or_equal($delegationids, SQL_PARAMS_NAMED, 'bulkupdate');
        $select = "id $insql AND activekey = 0";
        // Zero changes delegations of any authorised user, as chosen in the list of every delegation.
        if ($realuserid > 0) {
            $select .= ' AND realuserid = :realuserid';
            $params['realuserid'] = $realuserid;
        }
        $realuserids = $DB->get_fieldset_select('local_delegateaccount', 'realuserid', $select, $params);
        if (count($realuserids) !== count($delegationids)) {
            throw new \moodle_exception('error_invaliddelegations', 'local_delegateaccount');
        }

        $locks = self::lock_people($realuserids);
        try {
            // Read again under the locks: a delegation may have been revoked, and the limit counted, meanwhile.
            $records = $DB->get_records_select('local_delegateaccount', $select, $params);
            if (count($records) !== count($delegationids)) {
                throw new \moodle_exception('error_invaliddelegations', 'local_delegateaccount');
            }
            self::validate_update($records, $timeend);

            $now = time();
            $transaction = $DB->start_delegated_transaction();
            $notinuse = [];
            foreach ($records as $record) {
                self::keep_past_period($record, $now);
                $record->timestart = $timestart;
                $record->timeend = $timeend;
                $record->notificationmode = $notificationmode;
                $record->timemodified = $now;
                $record->usermodified = (int)$USER->id;
                $DB->update_record('local_delegateaccount', $record);
                self::trigger_event('delegation_updated', $record, (int)$USER->id);
                if (self::get_delegation_status($record) !== self::STATUS_ACTIVE) {
                    $notinuse[] = (int)$record->id;
                }
            }
            $transaction->allow_commit();
        } finally {
            self::release_locks($locks);
        }
        // Only once the change is committed; a period that no longer lets the account be opened ends the open sessions.
        if ($notinuse) {
            self::end_sessions($notinuse);
        }

        return count($records);
    }

    /**
     * Keeps, in a record whose period is about to change, when the account could be opened under the periods it has had.
     *
     * The dates are overwritten, and the activity report still has to find what was done under the old ones. A period that has
     * not begun let nobody in, so it leaves nothing behind.
     *
     * @param \stdClass $record Delegation record read under the lock, with the dates it has now.
     * @param int $now Time of the change.
     */
    private static function keep_past_period(\stdClass $record, int $now): void {
        $timestart = (int)$record->timestart;
        if ($timestart >= $now) {
            return;
        }
        $timeend = (int)$record->timeend;
        $paststart = (int)$record->paststart;
        $record->paststart = $paststart > 0 ? min($paststart, $timestart) : $timestart;
        $record->pastend = max((int)$record->pastend, $timeend > 0 ? min($timeend, $now) : $now);
    }

    /**
     * Whether a delegation is still the one in force between its two people, so that it can be edited and revoked.
     *
     * One that expired is, until it is created again: the new delegation takes its place and it stays, as history, expired.
     *
     * @param \stdClass $delegation Delegation database record.
     * @return bool
     */
    public static function is_open(\stdClass $delegation): bool {
        return (int)$delegation->activekey === 0 && (int)$delegation->timerevoked === 0;
    }

    /**
     * Returns the derived lifecycle status of a delegation.
     *
     * @param \stdClass $delegation Delegation database record.
     * @param int|null $time Time used to evaluate the period, or the current time.
     * @return string One of the STATUS_* constants.
     */
    public static function get_delegation_status(\stdClass $delegation, ?int $time = null): string {
        $time = $time ?? time();

        if ((int)$delegation->timerevoked > 0) {
            return self::STATUS_REVOKED;
        }
        // A delegation that expired and was renewed is no longer current, and stays expired.
        if ((int)$delegation->timeend > 0 && (int)$delegation->timeend <= $time) {
            return self::STATUS_EXPIRED;
        }
        if ((int)$delegation->activekey !== 0) {
            return self::STATUS_REVOKED;
        }
        if ((int)$delegation->timestart > $time) {
            return self::STATUS_SCHEDULED;
        }

        return self::STATUS_ACTIVE;
    }

    /**
     * Returns the instant when access through a delegation actually stopped.
     *
     * A configured end date and a later logical revocation can both exist on a
     * historical record. The earlier positive timestamp is the true access
     * boundary of the current period; activity reports read get_activity_period().
     *
     * @param \stdClass $delegation Delegation database record.
     * @return int Effective end timestamp, or zero for continuing access.
     */
    public static function get_delegation_access_end(\stdClass $delegation): int {
        $ends = array_filter([
            (int)$delegation->timeend,
            (int)$delegation->timerevoked,
        ]);

        return empty($ends) ? 0 : min($ends);
    }

    /**
     * Returns the period an activity report covers: the current one, widened to the ones the delegation had before an edit.
     *
     * @param \stdClass $delegation Delegation database record.
     * @return int[] Start, and effective end or zero for continuing access.
     */
    public static function get_activity_period(\stdClass $delegation): array {
        $timestart = (int)$delegation->timestart;
        $timeend = self::get_delegation_access_end($delegation);
        $paststart = (int)$delegation->paststart;
        if ($paststart > 0) {
            $timestart = min($timestart, $paststart);
            $timeend = $timeend > 0 ? max($timeend, (int)$delegation->pastend) : 0;
        }

        return [$timestart, $timeend];
    }

    /**
     * Returns the end timestamp that administrators expect in lifecycle views.
     *
     * Revocation is an explicit administrative end and therefore takes
     * precedence over the originally configured end date when displayed.
     *
     * @param \stdClass $delegation Delegation database record.
     * @return int Display end timestamp, or zero for an open-ended delegation.
     */
    public static function get_delegation_display_end(\stdClass $delegation): int {
        return (int)$delegation->timerevoked > 0
            ? (int)$delegation->timerevoked
            : (int)$delegation->timeend;
    }

    /**
     * Retrieves the target accounts a specific real user has been delegated to and may open now.
     *
     * The accounts meet get_eligible_target_condition(), the condition get_delegated_access_error() applies when one
     * is opened.
     *
     * @param int $realuserid The real user ID.
     * @param int $limit Maximum number of accounts to return, or zero for all accounts.
     * @return array List of target user accounts they can log into.
     */
    public static function get_delegated_accounts_for_user(int $realuserid, int $limit = 0): array {
        global $DB;

        $userfields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        [$eligiblesql, $params] = self::get_eligible_target_condition('u');

        $sql = "SELECT da.id, da.delegateduserid, $userfields
                  FROM {local_delegateaccount} da
                  JOIN {user} u ON u.id = da.delegateduserid
                 WHERE da.realuserid = :realuserid
                   AND da.activekey = 0
                   AND da.timestart <= :timestartnow
                   AND (da.timeend = 0 OR da.timeend > :timeendnow)
                   AND $eligiblesql
              ORDER BY " . self::get_name_order('u') . ', u.id';

        $now = time();
        return $DB->get_records_sql($sql, $params + [
            'realuserid' => $realuserid,
            'timestartnow' => $now,
            'timeendnow' => $now,
        ], 0, max(0, $limit));
    }

    /**
     * Retrieves the authorised users who may open each of some accounts now, grouped by account.
     *
     * A pair counts when get_delegated_access_error() would let it in: an active delegation, an authorised user who is
     * active and holds the use capability (or is a site administrator), and an account that meets
     * get_eligible_target_condition().
     *
     * @param int[] $delegateduserids Target delegated account user IDs.
     * @return array<int, array<int, \stdClass>> Map of delegateduserid => [realuserid => user record].
     */
    public static function get_real_users_for_delegated_accounts(array $delegateduserids): array {
        global $DB;

        $delegateduserids = array_values(array_unique(array_filter(
            array_map('intval', $delegateduserids),
            static fn(int $id): bool => $id > 0
        )));
        if (empty($delegateduserids)) {
            return [];
        }

        [$delinsql, $delparams] = $DB->get_in_or_equal($delegateduserids, SQL_PARAMS_NAMED, 'del');
        [$authorisedsql, $authorisedparams] = self::get_authorised_users_condition('u.id');
        [$eligiblesql, $eligibleparams] = self::get_eligible_target_condition('u2');
        $userfields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $now = time();

        $sql = "SELECT da.id AS delegationid,
                       da.delegateduserid,
                       da.timestart,
                       da.timeend,
                       da.timerevoked,
                       da.activekey,
                       u.id,
                       $userfields
                  FROM {local_delegateaccount} da
                  JOIN {user} u ON u.id = da.realuserid
                  JOIN {user} u2 ON u2.id = da.delegateduserid
                 WHERE da.delegateduserid $delinsql
                   AND da.realuserid <> da.delegateduserid
                   AND da.activekey = 0
                   AND da.timerevoked = 0
                   AND da.timestart <= :timestartnow
                   AND (da.timeend = 0 OR da.timeend > :timeendnow)
                   AND u.deleted = 0
                   AND u.suspended = 0
                   AND $authorisedsql
                   AND $eligiblesql
              ORDER BY " . self::get_name_order('u') . ', u.id ASC';

        $records = $DB->get_records_sql($sql, $delparams + $authorisedparams + $eligibleparams + [
            'timestartnow' => $now,
            'timeendnow' => $now,
        ]);
        if (empty($records)) {
            return [];
        }

        $result = [];
        foreach ($records as $record) {
            if (self::get_delegation_status($record, $now) !== self::STATUS_ACTIVE) {
                continue;
            }

            $realuserid = (int)$record->id;
            $delegateduserid = (int)$record->delegateduserid;
            $result[$delegateduserid][$realuserid] = (object)[
                'id' => $realuserid,
                'firstname' => $record->firstname,
                'lastname' => $record->lastname,
                'middlename' => $record->middlename,
                'alternatename' => $record->alternatename,
                'firstnamephonetic' => $record->firstnamephonetic,
                'lastnamephonetic' => $record->lastnamephonetic,
            ];
        }

        return $result;
    }

    /**
     * Returns one stable page of delegation records for component and external consumers.
     *
     * @param int $page Zero-based page number.
     * @param int $perpage Number of records per page.
     * @param int $realuserid Optional authorised-user filter.
     * @param string $status Optional lifecycle status filter.
     * @param string $search Optional identity search.
     * @return array{total: int, delegations: array} Page data and total count.
     */
    public static function get_delegations_page(
        int $page,
        int $perpage,
        int $realuserid = 0,
        string $status = '',
        string $search = ''
    ): array {
        global $DB;

        // The delegations of a deleted person stay listed as history; the search never matches what is stored of them.
        $where = ['1 = 1'];
        $params = [];
        if ($realuserid > 0) {
            $where[] = 'da.realuserid = :realuserid';
            $params['realuserid'] = $realuserid;
        }
        if ($search !== '') {
            [$searchsql, $searchparams] = self::get_user_search_condition(['u1', 'u2'], $search);
            $where[] = $searchsql;
            $params += $searchparams;
        }

        $now = time();
        if ($status === self::STATUS_ACTIVE) {
            $where[] = 'da.activekey = 0 AND da.timestart <= :activestart
                        AND (da.timeend = 0 OR da.timeend > :activeend)';
            $params['activestart'] = $now;
            $params['activeend'] = $now;
        } else if ($status === self::STATUS_SCHEDULED) {
            $where[] = 'da.activekey = 0 AND da.timestart > :scheduledstart';
            $params['scheduledstart'] = $now;
        } else if ($status === self::STATUS_EXPIRED) {
            $where[] = 'da.timerevoked = 0 AND da.timeend > 0 AND da.timeend <= :expiredend';
            $params['expiredend'] = $now;
        } else if ($status === self::STATUS_REVOKED) {
            $where[] = '(da.timerevoked > 0 OR (da.activekey <> 0 AND (da.timeend = 0 OR da.timeend > :revokedend)))';
            $params['revokedend'] = $now;
        } else if ($status !== '') {
            throw new \invalid_parameter_exception('Unsupported delegation status.');
        }

        $from = '{local_delegateaccount} da
                 JOIN {user} u1 ON u1.id = da.realuserid
                 JOIN {user} u2 ON u2.id = da.delegateduserid';
        $wheresql = implode(' AND ', $where);
        $total = $DB->count_records_sql(sprintf('SELECT COUNT(da.id) FROM %s WHERE %s', $from, $wheresql), $params);
        $records = $DB->get_records_sql(
            sprintf('SELECT da.* FROM %s WHERE %s ORDER BY da.id DESC', $from, $wheresql),
            $params,
            $page * $perpage,
            $perpage
        );

        $userids = [];
        foreach ($records as $record) {
            $userids[] = (int)$record->realuserid;
            $userids[] = (int)$record->delegateduserid;
        }
        $users = empty($userids) ? [] : $DB->get_records_list(
            'user',
            'id',
            array_values(array_unique($userids)),
            '',
            'id, deleted, firstname, lastname, firstnamephonetic, lastnamephonetic, middlename, alternatename'
        );
        foreach ($records as $record) {
            $record->realuserfullname = local\deleted_user::name($users[(int)$record->realuserid]);
            $record->delegateduserfullname = local\deleted_user::name($users[(int)$record->delegateduserid]);
            $record->status = self::get_delegation_status($record);
        }

        return ['total' => $total, 'delegations' => array_values($records)];
    }

    /**
     * Returns the SQL condition of a search for people: their full name, or an identity field the current user may see.
     *
     * Which identity fields count is decided by {@see local\identity::search_fields()}, as core decides which ones a
     * list shows, so a search never tells apart people by a field the searcher could not read.
     *
     * @param string[] $aliases Aliases of the user tables searched; a row matches when any of them matches.
     * @param string $search Text searched for, anywhere in a field.
     * @return array The SQL condition, in parentheses, and its named parameters.
     */
    public static function get_user_search_condition(array $aliases, string $search): array {
        global $DB;

        $fields = local\identity::search_fields(\context_system::instance());
        $value = '%' . $DB->sql_like_escape($search) . '%';
        $parts = [];
        $params = [];
        foreach (array_values($aliases) as $index => $alias) {
            $columns = [$DB->sql_fullname("$alias.firstname", "$alias.lastname")];
            foreach ($fields as $field) {
                $columns[] = "$alias.$field";
            }
            $likes = [];
            foreach ($columns as $position => $column) {
                $name = "usersearch{$index}_{$position}";
                $likes[] = $DB->sql_like($column, ':' . $name, false, false);
                $params[$name] = $value;
            }
            // What is stored of a deleted person is never matched.
            $parts[] = "($alias.deleted = 0 AND (" . implode(' OR ', $likes) . '))';
        }

        return ['(' . implode(' OR ', $parts) . ')', $params];
    }

    /**
     * Returns the current non-revoked delegation identifier for a user pair.
     *
     * @param int $realuserid Authorised user identifier.
     * @param int $delegateduserid Target account identifier.
     * @return int Delegation identifier, or zero when no current record exists.
     */
    public static function get_current_delegation_id(int $realuserid, int $delegateduserid): int {
        global $DB;

        return (int)$DB->get_field('local_delegateaccount', 'id', [
            'realuserid' => $realuserid,
            'delegateduserid' => $delegateduserid,
            'activekey' => 0,
        ]);
    }

    /**
     * Returns the current non-revoked delegation identifiers for every pair of the given users.
     *
     * @param int[] $realuserids Authorised user identifiers.
     * @param int[] $delegateduserids Target account identifiers.
     * @return array<string, int> Delegation identifiers indexed by "realuserid:delegateduserid".
     */
    public static function get_current_delegation_ids(array $realuserids, array $delegateduserids): array {
        global $DB;

        if (empty($realuserids) || empty($delegateduserids)) {
            return [];
        }

        [$realsql, $params] = $DB->get_in_or_equal($realuserids, SQL_PARAMS_NAMED, 'real');
        [$delegatedsql, $delegatedparams] = $DB->get_in_or_equal($delegateduserids, SQL_PARAMS_NAMED, 'delegated');
        $records = $DB->get_records_select(
            'local_delegateaccount',
            "realuserid $realsql AND delegateduserid $delegatedsql AND activekey = 0",
            $params + $delegatedparams,
            'id ASC',
            'id, realuserid, delegateduserid'
        );

        $ids = [];
        foreach ($records as $record) {
            $ids[$record->realuserid . ':' . $record->delegateduserid] = (int)$record->id;
        }

        return $ids;
    }

    /**
     * Returns the current delegations of some pairs of people that have expired, which a new delegation replaces.
     *
     * @param int[] $realuserids Authorised user identifiers.
     * @param int[] $delegateduserids Target account identifiers.
     * @param int $now Current time.
     * @return int[] Delegation identifiers keyed by "realuserid:delegateduserid".
     */
    public static function get_expired_delegation_ids(array $realuserids, array $delegateduserids, int $now): array {
        global $DB;

        if (empty($realuserids) || empty($delegateduserids)) {
            return [];
        }

        [$realsql, $params] = $DB->get_in_or_equal($realuserids, SQL_PARAMS_NAMED, 'real');
        [$delegatedsql, $delegatedparams] = $DB->get_in_or_equal($delegateduserids, SQL_PARAMS_NAMED, 'delegated');
        $records = $DB->get_records_select(
            'local_delegateaccount',
            "realuserid $realsql AND delegateduserid $delegatedsql AND activekey = 0 AND timerevoked = 0
             AND timeend > 0 AND timeend <= :now",
            $params + $delegatedparams + ['now' => $now],
            'id ASC',
            'id, realuserid, delegateduserid'
        );

        $ids = [];
        foreach ($records as $record) {
            $ids[$record->realuserid . ':' . $record->delegateduserid] = (int)$record->id;
        }

        return $ids;
    }

    /**
     * Returns the log store reader used for delegated activity, or null when no SQL reader is enabled.
     *
     * @return \core\log\sql_reader|null Log reader.
     */
    public static function get_log_reader(): ?\core\log\sql_reader {
        $readers = get_log_manager()->get_readers(\core\log\sql_reader::class);
        $reader = reset($readers);

        return $reader ?: null;
    }

    /**
     * Builds the log selector for everything done through one delegation, whatever periods it has had.
     *
     * Anonymous events are left out unless the current user may view them, as in Moodle's log report.
     *
     * @param \stdClass $delegation Delegation database record.
     * @return array The selector and its named parameters.
     */
    public static function get_delegation_log_selector(\stdClass $delegation): array {
        [$timestart, $accessend] = self::get_activity_period($delegation);
        $where = [
            'userid = :delegateduserid',
            'realuserid = :realuserid',
            'timecreated >= :delegationstart',
        ];
        $params = [
            'delegateduserid' => (int)$delegation->delegateduserid,
            'realuserid' => (int)$delegation->realuserid,
            'delegationstart' => $timestart,
        ];
        if ($accessend > 0) {
            $where[] = 'timecreated < :delegationend';
            $params['delegationend'] = $accessend;
        }
        if (!has_capability('moodle/site:viewanonymousevents', \context_system::instance())) {
            $where[] = 'anonymous = 0';
        }

        return [implode(' AND ', $where), $params];
    }

    /**
     * Returns one stable page of activity attributed to a delegation.
     *
     * @param int $delegationid Delegation identifier.
     * @param int $page Zero-based page number.
     * @param int $perpage Number of records per page.
     * @param int $timefrom Optional inclusive timestamp filter.
     * @param int $timeuntil Optional exclusive timestamp filter.
     * @param string $component Optional component fragment.
     * @param string $action Optional action fragment.
     * @param string $search Optional words, each found in the component, the action or the name of the event.
     * @return array{total: int, events: array} Activity page and total count.
     */
    public static function get_delegation_activity_page(
        int $delegationid,
        int $page,
        int $perpage,
        int $timefrom = 0,
        int $timeuntil = 0,
        string $component = '',
        string $action = '',
        string $search = ''
    ): array {
        global $DB;

        $delegation = $DB->get_record('local_delegateaccount', ['id' => $delegationid], '*', MUST_EXIST);
        $reader = self::get_log_reader();
        if (!$reader) {
            return ['total' => 0, 'events' => []];
        }

        [$where, $params] = self::get_delegation_log_selector($delegation);
        if ($timefrom > 0) {
            $where .= ' AND timecreated >= :timefrom';
            $params['timefrom'] = $timefrom;
        }
        if ($timeuntil > 0) {
            $where .= ' AND timecreated < :timeuntil';
            $params['timeuntil'] = $timeuntil;
        }
        if ($component !== '') {
            $where .= ' AND ' . $DB->sql_like('component', ':component', false);
            $params['component'] = '%' . $DB->sql_like_escape($component) . '%';
        }
        if ($action !== '') {
            $where .= ' AND ' . $DB->sql_like('action', ':action', false);
            $params['action'] = '%' . $DB->sql_like_escape($action) . '%';
        }
        // Every word of the search is in the component, the action or the name of the event; each word costs three conditions,
        // so only the first ACTIVITY_SEARCH_WORDS distinct words of the first ACTIVITY_SEARCH_LENGTH characters are read.
        $text = trim(\core_text::substr($search, 0, self::ACTIVITY_SEARCH_LENGTH));
        $words = array_unique(array_filter(preg_split('/\s+/', $text)));
        foreach (array_slice(array_values($words), 0, self::ACTIVITY_SEARCH_WORDS) as $index => $word) {
            $like = '%' . $DB->sql_like_escape($word) . '%';
            $where .= ' AND (' . $DB->sql_like('component', ":searchc{$index}", false) . ' OR '
                . $DB->sql_like('action', ":searcha{$index}", false) . ' OR '
                . $DB->sql_like('eventname', ":searche{$index}", false) . ')';
            $params["searchc{$index}"] = $like;
            $params["searcha{$index}"] = $like;
            $params["searche{$index}"] = $like;
        }

        $total = $reader->get_events_select_count($where, $params);
        $events = $reader->get_events_select($where, $params, 'timecreated DESC, id DESC', $page * $perpage, $perpage);

        $records = [];
        foreach ($events as $logid => $event) {
            $record = (object)($event->get_data() + $event->get_logextra());
            $record->id = (int)$logid;
            $record->event = $event;
            $records[] = $record;
        }

        return ['total' => $total, 'events' => $records];
    }

    /**
     * Returns why a delegation period is not allowed, as a language string identifier and its parameter.
     *
     * @param int $timestart Unix timestamp when access starts.
     * @param int $timeend Unix timestamp when access ends, or zero for no end date.
     * @return array|null The string identifier and its parameter, or null when the period is allowed.
     */
    private static function get_period_problem(int $timestart, int $timeend): ?array {
        // Every status test and every SQL filter reads timeend as zero (no end) or a positive time: a negative end would
        // read as current here and as not current in every list, past the limits below. A time past MAX_TIME does not fit
        // the columns: PostgreSQL refuses it and MariaDB without strict mode stores the largest value, an end never reached.
        if ($timestart <= 0 || $timeend < 0 || $timestart > self::MAX_TIME || $timeend > self::MAX_TIME) {
            return ['error_invalidtime', null];
        }
        if ($timeend > 0 && $timeend <= $timestart) {
            return ['error_invalidperiod', null];
        }
        if ($timeend === 0 && !self::get_config_bool('allowopenended', true)) {
            return ['error_openendednotallowed', null];
        }
        // The maximum duration only applies when every delegation must have an end date.
        $maximumdurationdays = self::get_config_bool('allowopenended', true)
            ? 0
            : self::get_config_int('maximumdurationdays', 0);
        if ($maximumdurationdays > 0 && $timeend > self::get_latest_end($timestart, $maximumdurationdays)) {
            return ['error_maximumduration', $maximumdurationdays];
        }

        return null;
    }

    /**
     * The latest end of a period of some days: the same time of day that many days later for the current user, or that many
     * times 24 hours, whichever is later. They differ by the hour the clocks change, and each is what somebody means by days.
     *
     * @param int $timestart Unix timestamp when access starts.
     * @param int $days Maximum number of days.
     * @return int Unix timestamp.
     */
    private static function get_latest_end(int $timestart, int $days): int {
        // No end is later than MAX_TIME, so more days than fit before it change nothing but the size of the numbers.
        $days = min($days, intdiv(self::MAX_TIME, DAYSECS) + 1);
        $calendar = (new \DateTimeImmutable('@' . $timestart))
            ->setTimezone(\core_date::get_user_timezone_object())
            ->modify("+{$days} days");

        return max($timestart + $days * DAYSECS, $calendar->getTimestamp());
    }

    /**
     * Returns why a delegation period is not allowed by the site settings.
     *
     * @param int $timestart Unix timestamp when access starts.
     * @param int $timeend Unix timestamp when access ends, or zero for no end date.
     * @return string|null Localised error, or null when the period is allowed.
     */
    public static function get_period_error(int $timestart, int $timeend): ?string {
        $problem = self::get_period_problem($timestart, $timeend);

        return $problem === null ? null : get_string($problem[0], 'local_delegateaccount', $problem[1]);
    }

    /**
     * Validates a delegation period.
     *
     * @param int $timestart Unix timestamp when access starts.
     * @param int $timeend Unix timestamp when access ends, or zero for no end date.
     * @throws \moodle_exception When the period is not allowed.
     */
    private static function validate_period(int $timestart, int $timeend): void {
        if ($problem = self::get_period_problem($timestart, $timeend)) {
            throw new \moodle_exception($problem[0], 'local_delegateaccount', '', $problem[1]);
        }
    }

    /**
     * Validates a per-delegation notification mode.
     *
     * @param string $notificationmode Site, always, or never.
     */
    private static function validate_notification_mode(string $notificationmode): void {
        if (
            !in_array(
                $notificationmode,
                [
                    self::NOTIFICATION_SITE,
                    self::NOTIFICATION_ALWAYS,
                    self::NOTIFICATION_NEVER,
                ],
                true
            )
        ) {
            throw new \coding_exception('Invalid delegation notification mode.');
        }
    }

    /**
     * Resolves a requested notification decision against the site policy.
     *
     * The stored decision is always 'always' or 'never'. A request for the site
     * decision ('site') under the policy that lets the creator choose sends the
     * notification, matching the default of the creation form.
     *
     * @param string $notificationmode Requested notification mode: site, always or never.
     * @return string Effective notification mode: always or never.
     */
    private static function resolve_notification_mode(string $notificationmode): string {
        self::validate_notification_mode($notificationmode);

        $policy = get_config('local_delegateaccount', 'notificationpolicy');
        if ($policy === self::NOTIFICATION_ALWAYS || $policy === self::NOTIFICATION_NEVER) {
            return $policy;
        }

        return $notificationmode === self::NOTIFICATION_SITE ? self::NOTIFICATION_ALWAYS : $notificationmode;
    }

    /**
     * Validates that requested users can participate in a delegation.
     *
     * @param array $realuserids Authorised user identifiers.
     * @param array $delegateduserids Target user identifiers.
     */
    private static function validate_users(array $realuserids, array $delegateduserids): void {
        global $DB;

        $alluserids = array_values(array_unique(array_merge($realuserids, $delegateduserids)));
        if (empty($alluserids) || min($alluserids) <= 0) {
            throw new \moodle_exception('error_invaliduser', 'local_delegateaccount');
        }

        $users = $DB->get_records_list('user', 'id', $alluserids, '', 'id, deleted, suspended');
        if (count($users) !== count($alluserids)) {
            throw new \moodle_exception('error_invaliduser', 'local_delegateaccount');
        }

        foreach ($users as $user) {
            if ((int) $user->deleted !== 0 || (int) $user->suspended !== 0 || isguestuser($user)) {
                throw new \moodle_exception('error_ineligibleuser', 'local_delegateaccount');
            }
        }

        // The site administrators are read once; has_capability() is still checked per authorised user.
        $syscontext = \context_system::instance();
        $adminmap = [];
        foreach (get_admins() as $admin) {
            $adminmap[(int)$admin->id] = true;
        }

        foreach ($realuserids as $realuserid) {
            if (!isset($adminmap[$realuserid]) && !has_capability('local/delegateaccount:use', $syscontext, $realuserid)) {
                throw new \moodle_exception('error_unauthorised_realuser', 'local_delegateaccount');
            }
        }

        if (self::protect_privileged_targets()) {
            foreach ($delegateduserids as $delegateduserid) {
                if (isset($adminmap[$delegateduserid])) {
                    throw new \moodle_exception('error_privilegedtarget', 'local_delegateaccount');
                }
            }
        }
    }

    /**
     * Applies the creation rules to delegations whose lifecycle is being changed.
     *
     * The users must still be eligible, and a delegation that becomes current or
     * scheduled again counts towards the authorised user's limit.
     *
     * @param \stdClass[] $records Delegation records before the change.
     * @param int $timeend Requested end timestamp, or zero for no end date.
     */
    private static function validate_update(array $records, int $timeend): void {
        $now = time();
        $realuserids = [];
        $delegateduserids = [];
        $newcounts = [];
        foreach ($records as $record) {
            $realuserid = (int)$record->realuserid;
            $realuserids[$realuserid] = $realuserid;
            $delegateduserids[(int)$record->delegateduserid] = (int)$record->delegateduserid;

            $wascounted = (int)$record->timeend === 0 || (int)$record->timeend > $now;
            $willcount = $timeend === 0 || $timeend > $now;
            if ($willcount && !$wascounted) {
                $newcounts[$realuserid] = ($newcounts[$realuserid] ?? 0) + 1;
            }
        }

        self::validate_users(array_values($realuserids), array_values($delegateduserids));
        self::validate_delegation_limit($newcounts);
    }

    /**
     * Checks if the proposed delegation operations exceed the user limits.
     *
     * @param array $newcounts Number of requested assignments keyed by real user ID.
     * @return string|null Localized error message if any limit is exceeded, null otherwise.
     */
    public static function get_delegation_limit_error(array $newcounts): ?string {
        global $DB;

        $maximum = self::get_config_int('maxdelegationsperuser', 10);
        if ($maximum === 0 || empty($newcounts)) {
            return null;
        }

        [$inorsql, $params] = $DB->get_in_or_equal(array_keys($newcounts), SQL_PARAMS_NAMED, 'realuser');
        $params['timeendnow'] = time();
        // A delegation to a deleted account no longer counts, whether or not its row was removed with the account.
        $existingcounts = $DB->get_records_sql_menu(
            "SELECT da.realuserid, COUNT(1)
               FROM {local_delegateaccount} da
               JOIN {user} u ON u.id = da.delegateduserid AND u.deleted = 0
              WHERE da.realuserid $inorsql
                AND da.activekey = 0
                AND (da.timeend = 0 OR da.timeend > :timeendnow)
           GROUP BY da.realuserid",
            $params
        );

        foreach ($newcounts as $realuserid => $newcount) {
            $existingcount = (int) ($existingcounts[$realuserid] ?? 0);
            if ($existingcount + $newcount > $maximum) {
                return get_string('error_maxdelegations', 'local_delegateaccount', $maximum);
            }
        }

        return null;
    }

    /**
     * Enforces the configured limit of current or scheduled accounts per user.
     *
     * @param array $newcounts Number of candidate delegations indexed by authorised user ID.
     */
    private static function validate_delegation_limit(array $newcounts): void {
        if ($error = self::get_delegation_limit_error($newcounts)) {
            $maximum = self::get_config_int('maxdelegationsperuser', 10);
            throw new \moodle_exception('error_maxdelegations', 'local_delegateaccount', '', $maximum);
        }
    }

    /**
     * Checks if a bulk operation exceeds the configured limit.
     *
     * @param int $count Number of delegation records affected by the action.
     * @return string|null Localized error message if exceeded, null otherwise.
     */
    public static function get_bulk_operation_error(int $count): ?string {
        $maximum = self::get_config_int('maxbulkoperations', 100);
        if ($maximum > 0 && $count > $maximum) {
            return get_string('error_maxbulkoperations', 'local_delegateaccount', $maximum);
        }
        return null;
    }

    /**
     * Throw an exception when a bulk operation exceeds the configured maximum.
     *
     * @param int $count Number of delegation records affected by the action.
     * @throws \moodle_exception If the configured maximum is exceeded.
     */
    private static function validate_bulk_operation_count(int $count): void {
        if ($error = self::get_bulk_operation_error($count)) {
            $maximum = self::get_config_int('maxbulkoperations', 100);
            throw new \moodle_exception('error_maxbulkoperations', 'local_delegateaccount', '', $maximum);
        }
    }

    /**
     * Reads an integer plugin configuration value.
     *
     * @param string $name Configuration name.
     * @param int $default Default value when the setting is absent.
     * @return int Configured integer value.
     */
    private static function get_config_int(string $name, int $default): int {
        $value = get_config('local_delegateaccount', $name);
        // A negative number, as an import or a hand-edited configuration can leave, reads as zero: no limit.
        return $value === false ? $default : max(0, (int) $value);
    }

    /**
     * Reads a boolean plugin configuration value.
     *
     * Only the value a checkbox stores for the other state changes the default: a setting that is on by default is off
     * only for an explicit '0', and one that is off by default is on only for '1'. An empty or unexpected value, as an
     * import or a hand-edited configuration can leave, keeps the default.
     *
     * @param string $name Configuration name.
     * @param bool $default Default value when the setting is absent.
     * @return bool Configured boolean value.
     */
    public static function get_config_bool(string $name, bool $default): bool {
        $value = get_config('local_delegateaccount', $name);
        if ($value === false) {
            return $default;
        }

        return $default ? (string)$value !== '0' : (string)$value === '1';
    }

    /**
     * Emits a Moodle event for a delegation state change.
     *
     * @param string $eventname Event class short name.
     * @param \stdClass $delegation Delegation database record.
     * @param int $actorid User who performed the action.
     */
    private static function trigger_event(string $eventname, \stdClass $delegation, int $actorid): void {
        $classname = '\\local_delegateaccount\\event\\' . $eventname;
        $event = $classname::create([
            'context' => \context_system::instance(),
            'objectid' => (int)$delegation->id,
            'relateduserid' => (int)$delegation->realuserid,
            'userid' => $actorid,
            'other' => [
                'delegateduserid' => (int)$delegation->delegateduserid,
                'timestart' => (int)$delegation->timestart,
                'timeend' => (int)$delegation->timeend,
                'notificationmode' => $delegation->notificationmode,
            ],
        ]);
        $event->trigger();
    }
}
