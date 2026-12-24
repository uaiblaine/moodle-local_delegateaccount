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
 * The permission overrides of delegated sessions: stored, combined and applied.
 *
 * An override changes the permission of one capability while someone works in an account through "Log in as" opened by a
 * delegation. Overrides exist for the whole site (delegation 0) and for each delegation; the override of a delegation wins
 * over the one of the site except over a site Prohibit, and a capability with no override keeps the permission the account
 * has. Nothing is stored in a role and no role is created: the access data of the session is rewritten on every request.
 * The capabilities of ALWAYS_PROHIBITED are prohibited in every delegated session, whatever the overrides say.
 *
 * - Allow and Prohibit are given by a role that exists only in the access data of the request, as if it were assigned in the
 *   system context. A prohibit wins over everything, and an allow over every role that does not prohibit.
 * - Prevent is set on the definition of every role the account has in the request: at site level, which is what Prevent means
 *   in "Define role", and also in every course or activity where the role is overridden, so no override gives it back.
 *
 * Moodle also lets the person behind a "Log in as" session into a course only when that person is enrolled in it, can view it
 * or is a site administrator. Unless the site turns it off, the authorised user is given moodle/course:view in the system
 * context, only in the access data of the request, so a delegated account enters the courses that the account itself can.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class session_capabilities {
    /** Delegation identifier that holds the overrides of the whole site. */
    public const SITE = 0;

    /** Name of the table that keeps the overrides. */
    public const TABLE = 'local_delegateaccount_caps';

    /** Permissions an override can set. CAP_INHERIT (Not set) removes the override. */
    public const PERMISSIONS = [CAP_ALLOW, CAP_PREVENT, CAP_PROHIBIT];

    /** How many delegations one statement of a bulk change reaches. */
    private const CHUNK = 500;

    /** Capabilities in one statement; with CHUNK delegations the statement stays under the parameter limits. */
    private const CAPABILITY_CHUNK = 1000;

    /** Changes listed in one event, so that an entry of the log stays small. */
    private const EVENT_CHANGES = 50;

    /** Name of the setting that holds the revision of the overrides: every write gives it a new value. */
    public const REVISION = 'overridesrevision';

    /**
     * Capabilities every delegated session is prohibited, whatever the overrides of the site or of the delegation say.
     *
     * Each one sets or reveals a way to log in, or gives rights that outlive the session: a password, the email address a
     * password reset is sent to, the authentication method, a second factor, a linked login, a web service or API token, a new
     * account, accounts uploaded with known passwords or created by a restore, the address the notifications of a person are
     * mailed to, cohort membership or a meta link that enrols the real account in courses, the enrolment methods that let it
     * in later (self enrolment, cohort sync, guest access, a published LTI tool), policies accepted on behalf of a person (the
     * real one included), a request to delete personal data filed in the name of the account's owner, a role given or
     * redefined (the person's own real account among the ones it reaches), the site's configuration (this plugin's settings
     * included), another Log in as, and this plugin's own management. What the person did with them would outlive the
     * delegation and let them in, or keep their rights, once it is revoked or expired, so an Allow cannot lift them.
     * Enrolling people is the account's ordinary work and is not listed: only the real person is refused, by
     * {@see require_not_real_person()}. Editing enrolments is listed (enrol/manual:manage, enrol/self:manage) because core's
     * bulk form writes them without the hook that refusal needs. Restoring people is listed (moodle/restore:userinfo) because a
     * restore runs in cron, where nothing tells that a delegated session queued it, and would enrol the real person; the copy
     * of a course keeps enrolments only for who holds moodle/restore:createuser. Configuring enrolment methods as a whole is
     * listed (moodle/course:enrolconfig) because a restore writes the methods of a backup asking for that capability alone,
     * not for the one of each method.
     * Core refuses some of these under "Log in as" on its own pages (the password page, linked logins); they are listed too,
     * so the rule does not depend on every route remembering it. Keys that core gives without a capability (the calendar
     * export and RSS tokens) cannot be held back here.
     */
    public const ALWAYS_PROHIBITED = [
        'auth/oauth2:managelinkedlogins',
        'enrol/cohort:config',
        'enrol/guest:config',
        'enrol/lti:config',
        'enrol/manual:manage',
        'enrol/meta:config',
        'enrol/self:config',
        'enrol/self:manage',
        'local/delegateaccount:create',
        'local/delegateaccount:manage',
        'local/delegateaccount:managepermissions',
        'local/delegateaccount:revoke',
        'local/delegateaccount:update',
        'local/delegateaccount:use',
        'local/delegateaccount:view',
        'local/delegateaccount:viewactivity',
        'moodle/api:createtoken',
        'moodle/cohort:assign',
        'moodle/course:enrolconfig',
        'moodle/restore:createuser',
        'moodle/restore:userinfo',
        'moodle/role:assign',
        'moodle/role:manage',
        'moodle/role:override',
        'moodle/role:safeoverride',
        'moodle/role:switchroles',
        'moodle/site:config',
        'moodle/site:uploadusers',
        'moodle/user:changeownpassword',
        'moodle/user:create',
        'moodle/user:editmessageprofile',
        'moodle/user:editownmessageprofile',
        'moodle/user:editownprofile',
        'moodle/user:editprofile',
        'moodle/user:loginas',
        'moodle/user:update',
        'moodle/webservice:createmobiletoken',
        'moodle/webservice:createtoken',
        'moodle/webservice:managealltokens',
        'tool/dataprivacy:makedatadeletionrequestsforchildren',
        'tool/dataprivacy:requestdelete',
        'tool/dataprivacy:requestdeleteforotheruser',
        'tool/mfa:mfaaccess',
        'tool/policy:acceptbehalf',
    ];

    /** Identifier of the role that only exists in the access data of a delegated session. */
    private const ROLE_ID = -1;

    /** Identifier of the role that only exists in the access data of the authorised user, during a delegated session. */
    private const REAL_USER_ROLE_ID = -2;

    /** Capability Moodle requires of the person behind a "Log in as" session to let it into a course. */
    private const COURSE_VIEW = 'moodle/course:view';

    /** Offset of the identifiers that copy the roles of the account with Prevent applied: the copy of role 5 is -1000000005. */
    private const COPY_OFFSET = 1000000000;

    /**
     * Returns the overrides of one delegation, or of the site.
     *
     * @param int $delegationid Delegation identifier, or self::SITE.
     * @return int[] Permission by capability name.
     */
    public static function get_overrides(int $delegationid): array {
        global $DB;

        // The revision is read before the rows: an entry stored by a reader that read rows older than a write carries the
        // revision from before that write, which no longer matches, on every node.
        $revision = (string)get_config('local_delegateaccount', self::REVISION);
        $cache = \cache::make('local_delegateaccount', 'overrides');
        $entry = $cache->get($delegationid);
        if (is_array($entry) && ($entry['revision'] ?? null) === $revision && is_array($entry['overrides'] ?? null)) {
            return $entry['overrides'];
        }

        $overrides = array_map('intval', $DB->get_records_menu(
            self::TABLE,
            ['delegationid' => $delegationid],
            'capability',
            'capability, permission'
        ));
        $cache->set($delegationid, ['revision' => $revision, 'overrides' => $overrides]);

        return $overrides;
    }

    /**
     * Returns the permissions a session opened through a delegation gets: the site overrides with the delegation's on top.
     *
     * A site Prohibit is kept whatever the delegation says: it is the site's policy, and a delegation may add to it but
     * not soften it. Every other site override gives way to the delegation's.
     *
     * @param int $delegationid Delegation identifier.
     * @return int[] Permission by capability name.
     */
    public static function get_effective_permissions(int $delegationid): array {
        $permissions = self::get_overrides(self::SITE);
        if ($delegationid !== self::SITE) {
            $prohibited = array_filter($permissions, fn(int $permission): bool => $permission === CAP_PROHIBIT);
            $permissions = $prohibited + self::get_overrides($delegationid) + $permissions;
        }
        ksort($permissions);

        return $permissions;
    }

    /**
     * Counts the overrides of several delegations.
     *
     * @param int[] $delegationids Delegation identifiers.
     * @return int[] Number of overrides by delegation identifier; delegations without any are left out.
     */
    public static function count_overrides(array $delegationids): array {
        global $DB;

        $delegationids = array_values(array_unique(array_filter(array_map('intval', $delegationids))));
        if (!$delegationids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($delegationids, SQL_PARAMS_NAMED, 'delegation');

        $counts = array_map('intval', $DB->get_records_sql_menu(
            "SELECT delegationid, COUNT(id)
               FROM {" . self::TABLE . "}
              WHERE delegationid $insql
           GROUP BY delegationid",
            $params
        ));
        ksort($counts);

        return $counts;
    }

    /**
     * Checks a list of changes and returns it in its canonical form.
     *
     * @param array $changes Permission by capability name; CAP_INHERIT removes the override.
     * @return int[] The same changes, sorted, with integer permissions.
     * @throws \invalid_parameter_exception When a capability does not exist or a permission cannot be set.
     */
    public static function validate_changes(array $changes): array {
        global $DB;

        $clean = [];
        foreach ($changes as $capability => $permission) {
            $permission = (int)$permission;
            if ($permission !== CAP_INHERIT && !in_array($permission, self::PERMISSIONS, true)) {
                throw new \invalid_parameter_exception('Unsupported permission ' . $permission . ' for ' . $capability . '.');
            }
            $clean[(string)$capability] = $permission;
        }
        if (!$clean) {
            return [];
        }

        // Removing an override is always possible, also for a capability that went away with its plugin.
        $set = array_keys(array_filter($clean, fn(int $permission): bool => $permission !== CAP_INHERIT));
        $known = [];
        foreach (array_chunk($set, self::CHUNK) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'capability');
            $known += array_flip($DB->get_fieldset_select('capabilities', 'name', "name $insql", $params));
        }
        $unknown = array_diff_key(array_flip($set), $known);
        if ($unknown) {
            throw new \invalid_parameter_exception(get_string(
                'error_unknowncapability',
                'local_delegateaccount',
                s(implode(', ', array_keys($unknown)))
            ));
        }
        ksort($clean);

        return $clean;
    }

    /**
     * Changes some overrides of one delegation, or of the site, and leaves the others as they are.
     *
     * @param int $delegationid Delegation identifier, or self::SITE.
     * @param array $changes Permission by capability name; CAP_INHERIT removes the override.
     * @return int How many capabilities changed.
     * @throws \invalid_parameter_exception When a capability does not exist or a permission cannot be set.
     * @throws \moodle_exception When someone other than a site administrator sets Allow.
     */
    public static function update(int $delegationid, array $changes): int {
        $changes = self::validate_changes($changes);
        $apply = function (array $open) use ($delegationid, $changes): array {
            if ($delegationid !== self::SITE && !$open) {
                return [0, []];
            }
            $current = self::get_overrides($delegationid);
            $changes = array_filter(
                $changes,
                fn(int $permission, string $capability): bool => ($current[$capability] ?? CAP_INHERIT) !== $permission,
                ARRAY_FILTER_USE_BOTH
            );
            if (!$changes) {
                return [0, []];
            }
            self::require_allow_permitted($changes);

            self::write([$delegationid], $changes);

            return [count($changes), $changes];
        };
        [$count, $written] = $delegationid === self::SITE ? $apply([]) : self::under_locks([$delegationid], $apply);
        if ($written) {
            self::trigger($delegationid === self::SITE ? 'site' : 'delegation', [$delegationid], $written);
        }

        return $count;
    }

    /**
     * Replaces every override of one delegation, or of the site, with a new list.
     *
     * @param int $delegationid Delegation identifier, or self::SITE.
     * @param array $overrides Permission by capability name; capabilities left out lose their override.
     * @return int How many capabilities changed.
     * @throws \invalid_parameter_exception When a capability does not exist or a permission cannot be set.
     * @throws \moodle_exception When someone other than a site administrator sets Allow.
     */
    public static function replace(int $delegationid, array $overrides): int {
        $overrides = array_filter(self::validate_changes($overrides), fn(int $permission): bool => $permission !== CAP_INHERIT);
        $changes = array_fill_keys(array_keys(self::get_overrides($delegationid)), CAP_INHERIT);

        return self::update($delegationid, $overrides + $changes);
    }

    /**
     * Applies the same changes to many delegations, in statements that each reach a bounded number of them.
     *
     * @param int[] $delegationids Delegation identifiers.
     * @param array $changes Permission by capability name; CAP_INHERIT removes the override.
     * @return int How many delegations were reached.
     * @throws \invalid_parameter_exception When a capability does not exist or a permission cannot be set.
     * @throws \moodle_exception When someone other than a site administrator sets Allow.
     */
    public static function update_many(array $delegationids, array $changes): int {
        $changes = self::validate_changes($changes);
        self::require_allow_permitted($changes);
        if (!$changes) {
            return 0;
        }
        [$reached, $written] = self::under_locks($delegationids, function (array $open) use ($changes): array {
            if (!$open) {
                return [[], []];
            }
            // The same rule as update(): a change that no delegation would feel is neither written nor logged.
            $effective = self::effective_changes($open, $changes);
            if (!$effective) {
                return [[], []];
            }
            self::write($open, $effective);

            return [$open, $effective];
        });
        if ($reached) {
            self::trigger('bulk', $reached, $written);
        }

        return count($reached);
    }

    /**
     * Copies the overrides of one delegation to others.
     *
     * @param int $sourceid Delegation whose overrides are copied.
     * @param int[] $delegationids Delegations that receive them.
     * @param bool $replace True to remove the overrides the targets have and the source has not; false to keep them.
     * @return int How many delegations were reached.
     * @throws \moodle_exception When someone other than a site administrator would copy an Allow.
     */
    public static function copy(int $sourceid, array $delegationids, bool $replace): int {
        global $DB;

        // The source's authorised user is locked with the targets', so a revocation cannot remove the source's overrides
        // between the check that it is open and the read of what it copies.
        [$reached, $written] = self::under_locks(
            array_merge([$sourceid], $delegationids),
            function (array $open) use ($sourceid, $replace, $DB): array {
                // A source revoked meanwhile has no overrides left: copying it would be an empty set, and with $replace it
                // would wipe the targets'.
                if (!in_array($sourceid, $open, true)) {
                    return [[], []];
                }
                $open = array_values(array_diff($open, [$sourceid]));
                if (!$open) {
                    return [[], []];
                }
                $changes = self::get_overrides($sourceid);
                // Copying writes every Allow of the source again, under the name of whoever copies.
                self::require_allow_permitted($changes);
                if ($replace) {
                    foreach (array_chunk($open, self::CHUNK) as $chunk) {
                        [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'delegation');
                        $names = $DB->get_fieldset_select(self::TABLE, 'DISTINCT capability', "delegationid $insql", $params);
                        foreach ($names as $name) {
                            $changes[$name] ??= CAP_INHERIT;
                        }
                    }
                }
                if (!$changes) {
                    return [[], []];
                }
                self::write($open, $changes);

                return [$open, $changes];
            }
        );
        if ($reached) {
            self::trigger('copy', $reached, $written, $sourceid);
        }

        return count($reached);
    }

    /**
     * Gives a delegation that renews an expired one the overrides of the expired one, inside the creation's transaction.
     *
     * The caller holds the locks of the authorised user and has just created the target. An Allow is carried only when the
     * real person renewing is a site administrator: it would be written again under their name, and update() refuses an
     * Allow from anyone else. Prevent and Prohibit are always carried, so a renewal never lifts a restriction.
     *
     * @param int $sourceid The expired delegation.
     * @param int $delegationid The delegation that renews it.
     * @return int How many overrides were carried.
     */
    public static function carry_over(int $sourceid, int $delegationid): int {
        global $DB;

        $changes = array_map('intval', $DB->get_records_menu(
            self::TABLE,
            ['delegationid' => $sourceid],
            'capability',
            'capability, permission'
        ));
        if (!is_siteadmin((int)\core\session\manager::get_realuser()->id)) {
            $changes = array_filter($changes, fn(int $permission): bool => $permission !== CAP_ALLOW);
        }
        if (!$changes) {
            return 0;
        }
        self::write([$delegationid], $changes);
        self::trigger('copy', [$delegationid], $changes, $sourceid);

        return count($changes);
    }

    /**
     * Removes every override of some delegations, for instance when their records are deleted.
     *
     * @param int[] $delegationids Delegation identifiers.
     */
    public static function delete_for_delegations(array $delegationids): void {
        global $DB;

        $delegationids = array_values(array_unique(array_filter(array_map('intval', $delegationids))));
        foreach (array_chunk($delegationids, self::CHUNK) as $chunk) {
            $DB->delete_records_list(self::TABLE, 'delegationid', $chunk);
        }
        self::forget($delegationids);
    }

    /**
     * Makes every node read the overrides of some delegations again: a new revision, and their cached copies purged.
     *
     * A caller that deletes the rows itself, inside its own transaction, calls this after the commit: called before,
     * another node could cache the old rows under the new revision.
     *
     * @param int[] $delegationids Delegation identifiers.
     */
    public static function forget(array $delegationids): void {
        self::new_revision();
        self::purge(array_values(array_unique(array_filter(array_map('intval', $delegationids)))));
    }

    /**
     * Whether the current session was opened through a delegation.
     *
     * @return bool
     */
    public static function is_delegated_session(): bool {
        global $USER;

        return !empty($USER->local_delegateaccount_delegated) && \core\session\manager::is_loggedinas();
    }

    /**
     * Whether a user is the person behind the current delegated session. Outside one, nobody is.
     *
     * @param int $userid User identifier.
     * @return bool
     */
    public static function is_real_person(int $userid): bool {
        return self::is_delegated_session() && $userid === (int)\core\session\manager::get_realuser()->id;
    }

    /**
     * Refuses to give the person behind the current delegated session an enrolment, new or changed: it would let them into the
     * course from their own account after the delegation ends.
     *
     * @param int $userid User whose enrolment is written.
     * @throws \moodle_exception error_ownenrolment when the user is that person.
     */
    public static function require_not_real_person(int $userid): void {
        if (self::is_real_person($userid)) {
            throw new \moodle_exception('error_ownenrolment', 'local_delegateaccount');
        }
    }

    /**
     * Whether core is restoring a backup in this request.
     *
     * @return bool
     */
    public static function is_restoring(): bool {
        return class_exists('restore_controller', false) && \restore_controller::is_executing();
    }

    /**
     * Returns the delegation the current session was opened through, or zero.
     *
     * @return int Delegation identifier.
     */
    public static function get_session_delegation_id(): int {
        global $USER;

        if (!self::is_delegated_session()) {
            return 0;
        }
        $marker = $USER->local_delegateaccount_delegated;
        if (is_int($marker) && $marker > 0) {
            return $marker;
        }

        // A marker of true (no delegation id known when the session started) resolves to the pair's current delegation.
        return manager::get_current_delegation_id((int)\core\session\manager::get_realuser()->id, (int)$USER->id);
    }

    /**
     * The capabilities that some permissions would leave less restricted for a delegation than the site leaves them.
     *
     * Read as get_effective_permissions() combines them: a site Prohibit, and every capability of ALWAYS_PROHIBITED, stays
     * whatever the delegation says, so only an Allow over a site Prevent lifts a restriction of the site.
     *
     * @param array $changes Permissions by capability, as a delegation would have them.
     * @return string[] The capabilities whose permission would be weaker than the Prevent of the site, sorted.
     */
    public static function get_weakened(array $changes): array {
        $site = self::get_overrides(self::SITE);
        $weakened = [];
        foreach ($changes as $capability => $permission) {
            if (
                (int)$permission === CAP_ALLOW && ($site[$capability] ?? null) === CAP_PREVENT
                && !in_array((string)$capability, self::ALWAYS_PROHIBITED, true)
            ) {
                $weakened[] = (string)$capability;
            }
        }
        sort($weakened);

        return $weakened;
    }

    /**
     * Applies the overrides again after a change of roles in the middle of a request.
     *
     * Moodle reloads the access data of the current user, without the overrides, at the next capability check after a role is
     * assigned or unassigned or a permission is changed in a context the user is in, for example when the account enrols itself
     * in a course. Reloading it here first and applying the overrides again keeps them for the rest of the request.
     *
     * A failure ends the session, as the per-page check does ({@see \local_delegateaccount\hook\after_config::check()}), and is
     * rethrown as an Error: core's event manager only logs the exceptions an observer throws, so an exception would let the
     * request go on with the access data core reloaded, which holds neither the prohibited capabilities nor the Prevents.
     *
     * @throws \Error When the overrides could not be applied inside a delegated session.
     */
    public static function refresh(): void {
        if (!self::is_delegated_session()) {
            return;
        }
        try {
            $outcome = \local_delegateaccount\hook\after_config::check(static function (): bool {
                self::apply();
                return false;
            });
        } catch (\Throwable $exception) {
            // The logout itself failed: the request still must not go on.
            throw new \Error('The overrides of a delegated session could not be applied.', 0, $exception);
        }
        if ($outcome === \local_delegateaccount\hook\after_config::ENDED) {
            throw new \Error('The overrides of a delegated session could not be applied, so the session was ended.');
        }
    }

    /**
     * Applies the overrides to the access data of the current request.
     *
     * It runs on every request of a delegated session, so a change of an override also reaches the sessions that are open,
     * from their next page. The capabilities of self::ALWAYS_PROHIBITED are prohibited whatever the overrides say.
     */
    public static function apply(): void {
        global $USER, $ACCESSLIB_PRIVATE;

        if (!self::is_delegated_session()) {
            return;
        }
        if (!isset($USER->access) || !is_array($USER->access)) {
            load_all_capabilities();
        }
        // A role change since the access data was loaded would make Moodle reload it in the middle of the request and drop the
        // overrides for the rest of it, so it is reloaded now, before they are applied.
        self::reload_if_dirty();
        self::restore($USER->access);

        $permissions = array_fill_keys(self::ALWAYS_PROHIBITED, CAP_PROHIBIT)
            + self::get_effective_permissions(self::get_session_delegation_id());
        if ($permissions) {
            $path = \context_system::instance()->path;
            $direct = array_filter($permissions, fn(int $permission): bool => $permission !== CAP_PREVENT);
            $prevented = array_keys(array_diff_key($permissions, $direct));
            if ($direct) {
                $USER->access['ra'][$path][self::ROLE_ID] = self::ROLE_ID;
                $ACCESSLIB_PRIVATE->cacheroledefs[self::ROLE_ID] = [$path => $direct];
            }
            if ($prevented) {
                self::prevent($USER->access, $path, $prevented);
            }
        }
        $ACCESSLIB_PRIVATE->accessdatabyuser[$USER->id] = $USER->access;
        self::apply_real_user_course_access();
    }

    /**
     * Whether the authorised user of a delegated session may enter the courses the account can enter.
     *
     * @return bool
     */
    public static function real_user_course_access_enabled(): bool {
        return manager::get_config_bool('realusercourseaccess', true);
    }

    /**
     * Lets the authorised user of the session pass the check Moodle makes of the person behind a "Log in as" session.
     *
     * require_login() lets a "Log in as" session into a course only when the real person is enrolled in it, can view it or is a
     * site administrator, and only then checks the account. The authorised user is given moodle/course:view in the system
     * context, in the access data of this request alone, so the account decides which courses the session enters, as it does
     * for a site administrator. Nothing is stored and the authorised user keeps their own permissions outside the session.
     */
    private static function apply_real_user_course_access(): void {
        global $ACCESSLIB_PRIVATE;

        $realuserid = (int)\core\session\manager::get_realuser()->id;
        $path = \context_system::instance()->path;
        // The access data of the authorised user is read once in a request (the check of the delegation already reads it), and
        // what an earlier call of this request added is taken out of it, instead of reading it again.
        $access = get_user_accessdata($realuserid);
        unset($access['ra'][$path][self::REAL_USER_ROLE_ID]);
        if (!self::real_user_course_access_enabled() || is_siteadmin($realuserid)) {
            $ACCESSLIB_PRIVATE->accessdatabyuser[$realuserid] = $access;
            return;
        }

        $access['ra'][$path][self::REAL_USER_ROLE_ID] = self::REAL_USER_ROLE_ID;
        $ACCESSLIB_PRIVATE->cacheroledefs[self::REAL_USER_ROLE_ID] = [$path => [self::COURSE_VIEW => CAP_ALLOW]];
        $ACCESSLIB_PRIVATE->accessdatabyuser[$realuserid] = $access;
    }

    /**
     * Replaces each role assigned or switched to in the access data with a copy that sets the capabilities to Prevent.
     *
     * Covers the roles in `ra` and `rsw`, except the plugin's own role and ids below 1. The Prevent goes into the copy's
     * definition at system level and in every context where the role is overridden for that capability, since the most
     * specific definition wins; a Prohibit in the original definition is kept. The copies get identifiers from copy_id(),
     * which restore() reverses.
     *
     * @param array $access Access data of the session.
     * @param string $path Path of the system context.
     * @param string[] $capabilities Capabilities to prevent.
     */
    private static function prevent(array &$access, string $path, array $capabilities): void {
        global $ACCESSLIB_PRIVATE;

        $roleids = [];
        foreach ($access['ra'] ?? [] as $roles) {
            foreach ($roles as $roleid) {
                $roleids[(int)$roleid] = true;
            }
        }
        foreach ($access['rsw'] ?? [] as $roleid) {
            $roleids[(int)$roleid] = true;
        }
        unset($roleids[self::ROLE_ID]);
        $roleids = array_keys(array_filter($roleids, fn(bool $value, int $roleid): bool => $roleid > 0, ARRAY_FILTER_USE_BOTH));
        if (!$roleids) {
            return;
        }

        $definitions = get_role_definitions($roleids);
        foreach ($roleids as $roleid) {
            $definition = $definitions[$roleid] ?? [];
            // The definition of a role in the most specific context wins, so Prevent is set at site level and also in every
            // course or activity where the role is overridden; a Prohibit is kept, as it is stronger.
            $paths = array_unique(array_merge([$path], array_keys($definition)));
            foreach ($capabilities as $capability) {
                foreach ($paths as $contextpath) {
                    $defined = $definition[$contextpath][$capability] ?? null;
                    if ($defined === null && $contextpath !== $path) {
                        continue;
                    }
                    if ($defined !== CAP_PROHIBIT) {
                        $definition[$contextpath][$capability] = CAP_PREVENT;
                    }
                }
            }
            $ACCESSLIB_PRIVATE->cacheroledefs[self::copy_id($roleid)] = $definition;
        }

        foreach ($access['ra'] ?? [] as $contextpath => $roles) {
            foreach ($roles as $roleid) {
                if ((int)$roleid > 0) {
                    unset($access['ra'][$contextpath][$roleid]);
                    $access['ra'][$contextpath][self::copy_id((int)$roleid)] = self::copy_id((int)$roleid);
                }
            }
        }
        foreach ($access['rsw'] ?? [] as $contextpath => $roleid) {
            if ((int)$roleid > 0) {
                $access['rsw'][$contextpath] = self::copy_id((int)$roleid);
            }
        }
    }

    /**
     * Takes out of the access data what an earlier request of the session added, so it holds the roles of the account again.
     *
     * The access data lives in the session, so what one request changes is still there in the next one.
     *
     * @param array $access Access data of the session.
     */
    private static function restore(array &$access): void {
        global $ACCESSLIB_PRIVATE;

        foreach ($access['ra'] ?? [] as $contextpath => $roles) {
            foreach ($roles as $roleid) {
                $roleid = (int)$roleid;
                if ($roleid === self::ROLE_ID) {
                    unset($access['ra'][$contextpath][$roleid]);
                } else if ($roleid <= -self::COPY_OFFSET) {
                    unset($access['ra'][$contextpath][$roleid]);
                    $access['ra'][$contextpath][self::original_id($roleid)] = self::original_id($roleid);
                }
            }
            if (empty($access['ra'][$contextpath])) {
                unset($access['ra'][$contextpath]);
            }
        }
        foreach ($access['rsw'] ?? [] as $contextpath => $roleid) {
            if ((int)$roleid <= -self::COPY_OFFSET) {
                $access['rsw'][$contextpath] = self::original_id((int)$roleid);
            }
        }
        foreach (array_keys($ACCESSLIB_PRIVATE->cacheroledefs ?? []) as $roleid) {
            if ((int)$roleid < 0) {
                unset($ACCESSLIB_PRIVATE->cacheroledefs[$roleid]);
            }
        }
    }

    /**
     * Reloads the access data of the session when a role changed since it was loaded.
     *
     * Mirrors {@see \core\context::reload_if_dirty()}, except that any dirty context triggers the reload, not only the
     * parents of one context. Like core, a CLI process reads no flags from the database but honours the ones it set itself,
     * which is what a function run earlier in the same request leaves.
     */
    private static function reload_if_dirty(): void {
        global $ACCESSLIB_PRIVATE, $USER;

        if (!isset($USER->access['time'])) {
            return;
        }
        if (CLI_SCRIPT) {
            $ACCESSLIB_PRIVATE->dirtycontexts ??= [];
        } else {
            $changedsince = $USER->access['time'] - 2;
            if (!isset($ACCESSLIB_PRIVATE->dirtycontexts)) {
                $ACCESSLIB_PRIVATE->dirtycontexts = get_cache_flags('accesslib/dirtycontexts', $changedsince);
            }
            if (!isset($ACCESSLIB_PRIVATE->dirtyusers[$USER->id])) {
                $ACCESSLIB_PRIVATE->dirtyusers[$USER->id] = get_cache_flag('accesslib/dirtyusers', $USER->id, $changedsince);
            }
        }
        if (!empty($ACCESSLIB_PRIVATE->dirtyusers[$USER->id]) || !empty($ACCESSLIB_PRIVATE->dirtycontexts)) {
            reload_all_capabilities();
        }
    }

    /**
     * Identifier of the copy of a role.
     *
     * @param int $roleid Role identifier.
     * @return int Identifier of its copy.
     */
    private static function copy_id(int $roleid): int {
        return -(self::COPY_OFFSET + $roleid);
    }

    /**
     * Identifier of the role a copy was made from.
     *
     * @param int $copyid Identifier of the copy.
     * @return int Role identifier.
     */
    private static function original_id(int $copyid): int {
        return -$copyid - self::COPY_OFFSET;
    }

    /**
     * Runs a write under the locks of the authorised users of some delegations, with the open ones read under them.
     *
     * Revoking a delegation (a deleted account's included) takes the same locks, so a delegation read as open here is not
     * revoked until the write ends, and one revoked meanwhile is not in the set the function gets.
     *
     * @param int[] $delegationids Delegation identifiers.
     * @param callable $function Gets the open delegations among them, in the order of their identifiers.
     * @return mixed What the function returned.
     * @throws \moodle_exception error_locktimeout when a lock cannot be taken.
     */
    private static function under_locks(array $delegationids, callable $function): mixed {
        global $DB;

        $delegationids = array_values(array_unique(array_filter(array_map('intval', $delegationids))));
        $realuserids = [];
        foreach (array_chunk($delegationids, self::CHUNK) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'delegation');
            $realuserids = array_merge(
                $realuserids,
                $DB->get_fieldset_select('local_delegateaccount', 'DISTINCT realuserid', "id $insql", $params)
            );
        }

        return manager::with_people_locked(
            $realuserids,
            fn() => $function(self::existing_delegations($delegationids))
        );
    }

    /**
     * Keeps only the delegations that exist and are open: not revoked.
     *
     * @param int[] $delegationids Delegation identifiers.
     * @return int[] The ones that exist and are open.
     */
    private static function existing_delegations(array $delegationids): array {
        global $DB;

        $delegationids = array_values(array_unique(array_filter(array_map('intval', $delegationids))));
        $existing = [];
        foreach (array_chunk($delegationids, self::CHUNK) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'delegation');
            $existing = array_merge($existing, array_map('intval', $DB->get_fieldset_select(
                'local_delegateaccount',
                'id',
                "id $insql AND activekey = 0 AND timerevoked = 0",
                $params
            )));
        }
        sort($existing);

        return $existing;
    }

    /**
     * Keeps the changes that alter at least one of the delegations.
     *
     * A removal is kept when one delegation holds an override of that capability, a permission when one delegation does not hold
     * it yet. Counted in SQL, so the overrides of thousands of delegations are never loaded.
     *
     * @param int[] $delegationids Delegation identifiers, without duplicates.
     * @param int[] $changes Permission by capability name; CAP_INHERIT removes the override.
     * @return int[] The changes that alter something, in the same order.
     */
    private static function effective_changes(array $delegationids, array $changes): array {
        global $DB;

        // The delegations that hold each permission of each capability.
        $holding = [];
        foreach (array_chunk($delegationids, self::CHUNK) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'delegation');
            foreach (array_chunk(array_keys($changes), self::CAPABILITY_CHUNK) as $capabilities) {
                [$capsql, $capparams] = $DB->get_in_or_equal($capabilities, SQL_PARAMS_NAMED, 'capability');
                $rows = $DB->get_recordset_sql(
                    "SELECT capability, permission, COUNT(DISTINCT delegationid) AS holders
                       FROM {" . self::TABLE . "}
                      WHERE delegationid $insql AND capability $capsql
                   GROUP BY capability, permission",
                    $params + $capparams
                );
                foreach ($rows as $row) {
                    $holding[$row->capability][(int)$row->permission] =
                        ($holding[$row->capability][(int)$row->permission] ?? 0) + (int)$row->holders;
                }
                $rows->close();
            }
        }

        return array_filter(
            $changes,
            function (int $permission, string $capability) use ($holding, $delegationids): bool {
                if ($permission === CAP_INHERIT) {
                    return !empty($holding[$capability]);
                }

                return ($holding[$capability][$permission] ?? 0) < count($delegationids);
            },
            ARRAY_FILTER_USE_BOTH
        );
    }

    /**
     * Writes the changes for each delegation: one delete for every chunk of capabilities and of delegations, then bounded inserts.
     *
     * @param int[] $delegationids Delegation identifiers, or self::SITE alone.
     * @param int[] $changes Permission by capability name; CAP_INHERIT removes the override.
     */
    private static function write(array $delegationids, array $changes): void {
        global $DB, $USER;

        $now = time();
        $transaction = $DB->start_delegated_transaction();
        foreach (array_chunk($delegationids, self::CHUNK) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'delegation');
            foreach (array_chunk($changes, self::CAPABILITY_CHUNK, true) as $part) {
                [$capsql, $capparams] = $DB->get_in_or_equal(array_keys($part), SQL_PARAMS_NAMED, 'capability');
                $DB->delete_records_select(self::TABLE, "delegationid $insql AND capability $capsql", $params + $capparams);

                $rows = [];
                foreach ($chunk as $delegationid) {
                    foreach ($part as $capability => $permission) {
                        if ($permission !== CAP_INHERIT) {
                            $rows[] = [
                                'delegationid' => $delegationid,
                                'capability' => $capability,
                                'permission' => $permission,
                                'timemodified' => $now,
                                'usermodified' => (int)$USER->id,
                            ];
                        }
                    }
                    // Never more than one capability chunk of rows waits to be inserted.
                    if (count($rows) >= self::CAPABILITY_CHUNK) {
                        $DB->insert_records(self::TABLE, $rows);
                        $rows = [];
                    }
                }
                if ($rows) {
                    $DB->insert_records(self::TABLE, $rows);
                }
            }
        }
        $transaction->allow_commit();
        self::new_revision();
        self::purge($delegationids);
    }

    /**
     * Refuses an Allow written by someone who is not a site administrator.
     *
     * An Allow gives a session a capability its account may not have, so only a site administrator may write one. The
     * person asked about is the real one: inside "Log in as" the session's account may be an administrator the person is not.
     *
     * @param int[] $changes Permission by capability name, as they will be written.
     * @throws \moodle_exception error_cannotallow when one of them is an Allow and the real person is not a site administrator.
     */
    private static function require_allow_permitted(array $changes): void {
        $allowed = array_keys($changes, CAP_ALLOW, true);
        if ($allowed && !is_siteadmin((int)\core\session\manager::get_realuser()->id)) {
            throw new \moodle_exception('error_cannotallow', 'local_delegateaccount', '', s(implode(', ', $allowed)));
        }
    }

    /**
     * Gives the overrides a new revision, so a cached copy stored before the write is not used on any node.
     *
     * A random value rather than a counter: two writers that both read the same counter would store the same next value,
     * and a copy cached between their writes would pass for current.
     */
    private static function new_revision(): void {
        set_config(self::REVISION, random_string(20), 'local_delegateaccount');
    }

    /**
     * Forgets the cached overrides of some delegations.
     *
     * @param int[] $delegationids Delegation identifiers.
     */
    private static function purge(array $delegationids): void {
        if ($delegationids) {
            \cache::make('local_delegateaccount', 'overrides')->delete_many($delegationids);
        }
    }

    /**
     * Records the change in the logs.
     *
     * @param string $scope Site, delegation, bulk or copy.
     * @param int[] $delegationids Delegations that changed.
     * @param int[] $changes Permission by capability name.
     * @param int $sourceid Delegation the overrides were copied from, or zero.
     */
    private static function trigger(string $scope, array $delegationids, array $changes, int $sourceid = 0): void {
        global $DB;

        $data = [
            'context' => \context_system::instance(),
            // Zero when the change is not about one delegation: the site, or many delegations at once.
            'objectid' => 0,
            'other' => [
                'scope' => $scope,
                'count' => count($delegationids),
                'sourceid' => $sourceid,
                'totalchanges' => count($changes),
            ],
        ];
        if (count($delegationids) === 1 && $delegationids[0] !== self::SITE) {
            $delegation = $DB->get_record('local_delegateaccount', ['id' => $delegationids[0]], 'id, realuserid, delegateduserid');
            if ($delegation) {
                $data['objectid'] = (int)$delegation->id;
                $data['relateduserid'] = (int)$delegation->delegateduserid;
                $data['other']['realuserid'] = (int)$delegation->realuserid;
            }
        }
        // Every change is logged: one event for each part of the list, so none is left out by the size of the others.
        foreach (array_chunk($changes, self::EVENT_CHANGES, true) as $part) {
            $data['other']['changes'] = $part;
            event\session_permissions_updated::create($data)->trigger();
        }
    }
}
