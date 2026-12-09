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
 * Tests for the permission overrides of delegated sessions.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Didactika.org
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\session_capabilities::class)]
final class session_capabilities_test extends \advanced_testcase {
    /**
     * Creates a delegation from the administrator to a new account.
     *
     * @return array The account and the delegation identifier.
     */
    private function create_delegation(): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $target = $this->getDataGenerator()->create_user();
        manager::create_delegations([get_admin()->id], [$target->id], ['notificationmode' => 'never']);

        return [$target, manager::get_current_delegation_id((int)get_admin()->id, (int)$target->id)];
    }

    /**
     * Opens a delegated session as a person who is not an administrator, so capabilities are really checked.
     *
     * The overrides are written by the administrator before the session opens: an Allow is written only by a site
     * administrator, and inside the session the real person is not one.
     *
     * @param array $overrides Permission by capability name, written for the delegation.
     * @param array $siteoverrides Permission by capability name, written for the site.
     * @return array The account, the delegation and the authorised user.
     */
    private function open_session(array $overrides = [], array $siteoverrides = []): array {
        global $DB;

        $this->resetAfterTest();
        $real = $this->getDataGenerator()->create_user();
        $target = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $real->id, \context_system::instance()->id);
        $this->setAdminUser();
        manager::create_delegations([$real->id], [$target->id], ['notificationmode' => 'never']);
        $delegationid = manager::get_current_delegation_id((int)$real->id, (int)$target->id);
        if ($siteoverrides) {
            session_capabilities::update(session_capabilities::SITE, $siteoverrides);
        }
        if ($overrides) {
            session_capabilities::update($delegationid, $overrides);
        }

        $this->setUser($real);
        manager::start_delegated_session((int)$target->id);
        $this->assertSame((int)$target->id, (int)$DB->get_field('user', 'id', ['id' => $target->id]));

        return [$target, $delegationid, $real];
    }

    /**
     * A person who holds the capability that changes overrides, and is not a site administrator.
     *
     * @return \stdClass The person.
     */
    private function create_permission_manager(): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/delegateaccount:managepermissions', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $user->id, \context_system::instance()->id);
        accesslib_clear_all_caches_for_unit_testing();

        return $user;
    }

    /**
     * Nothing is overridden until someone sets an override.
     */
    public function test_default_has_no_overrides(): void {
        $this->resetAfterTest();

        $this->assertSame([], session_capabilities::get_overrides(session_capabilities::SITE));
        $this->assertSame([], session_capabilities::get_effective_permissions(0));
    }

    /**
     * The override of a delegation wins over the one of the site, except over a site Prohibit; Not set removes an override.
     */
    public function test_delegation_overrides_win_over_site(): void {
        [, $delegationid] = $this->create_delegation();

        session_capabilities::update(0, [
            'moodle/user:editownprofile' => CAP_PROHIBIT,
            'moodle/user:changeownpassword' => CAP_PREVENT,
            'moodle/user:viewalldetails' => CAP_ALLOW,
        ]);
        session_capabilities::update($delegationid, [
            'moodle/user:editownprofile' => CAP_ALLOW,
            'moodle/user:changeownpassword' => CAP_ALLOW,
            'moodle/user:viewalldetails' => CAP_PREVENT,
        ]);

        // A site Prohibit stays whatever the delegation says; a site Prevent or Allow gives way to the delegation.
        $this->assertSame([
            'moodle/user:changeownpassword' => CAP_ALLOW,
            'moodle/user:editownprofile' => CAP_PROHIBIT,
            'moodle/user:viewalldetails' => CAP_PREVENT,
        ], session_capabilities::get_effective_permissions($delegationid));

        $this->assertSame(1, session_capabilities::update($delegationid, ['moodle/user:changeownpassword' => CAP_INHERIT]));
        $this->assertSame(
            CAP_PREVENT,
            session_capabilities::get_effective_permissions($delegationid)['moodle/user:changeownpassword']
        );
    }

    /**
     * In a session, a site Prohibit takes the capability away although the delegation allows it; a site Prevent does not.
     */
    public function test_site_prohibit_wins_in_session(): void {
        [$target] = $this->open_session(
            ['moodle/user:manageownfiles' => CAP_ALLOW, 'moodle/user:viewalldetails' => CAP_ALLOW],
            ['moodle/user:manageownfiles' => CAP_PROHIBIT, 'moodle/user:viewalldetails' => CAP_PREVENT]
        );
        $context = \context_system::instance();
        // Outside a session an account with the same roles holds one of the two capabilities and not the other. (Asking
        // about $target itself would read the session's access data, since it is the current user.)
        $same = $this->getDataGenerator()->create_user();
        $this->assertTrue(has_capability('moodle/user:manageownfiles', $context, $same));
        $this->assertFalse(has_capability('moodle/user:viewalldetails', $context, $same));
        $this->assertNotEmpty($target);

        $this->assertFalse(has_capability('moodle/user:manageownfiles', $context));
        $this->assertTrue(has_capability('moodle/user:viewalldetails', $context));
    }

    /**
     * Unknown capabilities and permissions cannot be set, but an override of a capability that went away can be removed.
     */
    public function test_validation(): void {
        $this->resetAfterTest();

        try {
            session_capabilities::update(0, ['local/nothing:here' => CAP_ALLOW]);
            $this->fail('An unknown capability was accepted.');
        } catch (\invalid_parameter_exception $exception) {
            $this->assertStringContainsString('local/nothing:here', $exception->getMessage() . $exception->debuginfo);
        }
        try {
            session_capabilities::update(0, ['moodle/user:update' => 5]);
            $this->fail('An unknown permission was accepted.');
        } catch (\invalid_parameter_exception $exception) {
            $this->assertNotEmpty($exception->getMessage());
        }
        $this->assertSame(
            ['local/nothing:here' => CAP_INHERIT],
            session_capabilities::validate_changes(['local/nothing:here' => 0])
        );
    }

    /**
     * Replacing the overrides of the site keeps only the new list.
     */
    public function test_replace(): void {
        $this->resetAfterTest();
        session_capabilities::update(0, ['moodle/user:update' => CAP_PROHIBIT]);

        session_capabilities::replace(0, ['moodle/user:editownprofile' => CAP_PREVENT, 'moodle/user:delete' => CAP_INHERIT]);

        $this->assertSame(['moodle/user:editownprofile' => CAP_PREVENT], session_capabilities::get_overrides(0));
    }

    /**
     * Prohibit takes a capability away from the session even though a role of the account allows it.
     */
    public function test_prohibit_in_session(): void {
        [$target, $delegationid] = $this->open_session();
        $context = \context_system::instance();
        $this->assertTrue(has_capability('moodle/user:manageownfiles', $context));

        session_capabilities::update($delegationid, ['moodle/user:manageownfiles' => CAP_PROHIBIT]);
        session_capabilities::apply();

        $this->assertFalse(has_capability('moodle/user:manageownfiles', $context));
        // Any other user keeps it: the override changes only this session's access data.
        $this->assertTrue(has_capability('moodle/user:manageownfiles', $context, $this->getDataGenerator()->create_user()));
        $this->assertNotEmpty($target);
    }

    /**
     * Prevent takes away what the roles of the account give at site level, without a role prohibiting it.
     */
    public function test_prevent_in_session(): void {
        [, $delegationid] = $this->open_session();
        $context = \context_system::instance();
        $this->assertTrue(has_capability('moodle/user:manageownfiles', $context));

        session_capabilities::update($delegationid, ['moodle/user:manageownfiles' => CAP_PREVENT]);
        session_capabilities::apply();

        $this->assertFalse(has_capability('moodle/user:manageownfiles', $context));
    }

    /**
     * Prevent leaves an override of a role in a course in place, as Prevent in a role definition does.
     */
    public function test_prevent_keeps_course_overrides(): void {
        global $DB;

        [$target] = $this->open_session([
            'moodle/course:viewparticipants' => CAP_PREVENT,
            'mod/forum:replypost' => CAP_PREVENT,
        ]);
        $course = $this->getDataGenerator()->create_course();
        $coursecontext = \context_course::instance($course->id);
        $studentrole = (int)$DB->get_field('role', 'id', ['shortname' => 'student']);
        $this->getDataGenerator()->enrol_user($target->id, $course->id, 'student');
        // The course gives its students this capability in an override of their role.
        assign_capability('moodle/course:viewparticipants', CAP_ALLOW, $studentrole, $coursecontext->id, true);
        reload_all_capabilities();
        session_capabilities::apply();

        $this->assertTrue(has_capability('moodle/course:viewparticipants', $coursecontext));
        $this->assertFalse(has_capability('mod/forum:replypost', $coursecontext));
    }

    /**
     * Allow gives a capability the account does not have.
     */
    public function test_allow_in_session(): void {
        $this->open_session(['moodle/user:viewalldetails' => CAP_ALLOW]);
        $context = \context_system::instance();
        // An account with the same roles, outside a session, does not have it.
        $this->assertFalse(has_capability('moodle/user:viewalldetails', $context, $this->getDataGenerator()->create_user()));

        $this->assertTrue(has_capability('moodle/user:viewalldetails', $context));
    }

    /**
     * Whatever the overrides say, a session never holds a capability that sets or reveals a way to log in.
     *
     * The account holds them outside the session, the site and the delegation allow them, and an Allow of a capability
     * outside the list still reaches the session: only the list takes them away.
     */
    public function test_credential_capabilities_are_always_prohibited_in_session(): void {
        $allow = array_fill_keys(session_capabilities::ALWAYS_PROHIBITED, CAP_ALLOW);
        [$target] = $this->open_session($allow + ['moodle/user:viewalldetails' => CAP_ALLOW], $allow);
        $system = \context_system::instance();
        $personal = \context_user::instance($target->id);
        // An account with the same roles holds them outside a session. (Asking about $target itself would read the
        // session's access data, since it is the current user.)
        $same = $this->getDataGenerator()->create_user();
        $this->assertTrue(has_capability('moodle/user:editownprofile', $system, $same));
        $this->assertTrue(has_capability('moodle/user:changeownpassword', $system, $same));
        $this->assertTrue(has_capability('moodle/webservice:createmobiletoken', $system, $same));
        $this->assertTrue(has_capability('moodle/api:createtoken', $system, $same));

        $this->assertTrue(has_capability('moodle/user:viewalldetails', $system));
        foreach (session_capabilities::ALWAYS_PROHIBITED as $capability) {
            $this->assertNotNull(get_capability_info($capability), $capability);
            $this->assertFalse(has_capability($capability, $system), $capability);
            $this->assertFalse(has_capability($capability, $personal), $capability);
        }
    }

    /**
     * Applying again on the next request starts from the roles of the account, so a removed override is gone.
     */
    public function test_apply_restores_between_requests(): void {
        global $USER;

        [, $delegationid] = $this->open_session([
            'moodle/user:manageownfiles' => CAP_PREVENT,
            'moodle/user:viewalldetails' => CAP_ALLOW,
        ]);
        $context = \context_system::instance();
        // The roles of the account: the copies Prevent made, taken back to the roles they copy.
        $roles = [];
        foreach ($USER->access['ra'] as $path => $ids) {
            foreach ($ids as $id) {
                $id = (int)$id < -1 ? -(int)$id - 1000000000 : (int)$id;
                $roles[$path][$id] = $id;
            }
        }
        $this->assertNotSame($roles, $USER->access['ra']);
        session_capabilities::apply();
        session_capabilities::apply();
        $this->assertFalse(has_capability('moodle/user:manageownfiles', $context));
        $this->assertTrue(has_capability('moodle/user:viewalldetails', $context));

        session_capabilities::update($delegationid, [
            'moodle/user:manageownfiles' => CAP_INHERIT,
            'moodle/user:viewalldetails' => CAP_INHERIT,
        ]);
        session_capabilities::apply();

        $this->assertTrue(has_capability('moodle/user:manageownfiles', $context));
        $this->assertFalse(has_capability('moodle/user:viewalldetails', $context));
        $this->assertEquals($roles, $USER->access['ra']);
    }

    /**
     * A normal login is never changed.
     */
    public function test_normal_session_is_not_changed(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        session_capabilities::update(0, ['moodle/user:editownprofile' => CAP_PROHIBIT]);
        $this->setUser($user);

        session_capabilities::apply();

        $this->assertTrue(has_capability('moodle/user:editownprofile', \context_system::instance()));
    }

    /**
     * The session knows the delegation that opened it.
     */
    public function test_session_delegation(): void {
        [, $delegationid] = $this->open_session();

        $this->assertTrue(session_capabilities::is_delegated_session());
        $this->assertSame($delegationid, session_capabilities::get_session_delegation_id());
    }

    /**
     * Many delegations change at once, and the counts follow; an id with no delegation is not counted.
     */
    public function test_update_many_and_count(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $targets = [];
        for ($i = 0; $i < 3; $i++) {
            $targets[] = (int)$this->getDataGenerator()->create_user()->id;
        }
        manager::create_delegations([get_admin()->id], $targets, ['notificationmode' => 'never']);
        $ids = array_values(manager::get_current_delegation_ids([(int)get_admin()->id], $targets));

        $this->assertSame(3, session_capabilities::update_many(array_merge($ids, [999999]), [
            'moodle/user:editownprofile' => CAP_PROHIBIT,
            'moodle/user:update' => CAP_PREVENT,
        ]));
        $this->assertSame(array_fill_keys($ids, 2), session_capabilities::count_overrides($ids));

        session_capabilities::update_many([$ids[0]], ['moodle/user:update' => CAP_INHERIT]);
        $this->assertSame(['moodle/user:editownprofile' => CAP_PROHIBIT], session_capabilities::get_overrides($ids[0]));
    }

    /**
     * Copying adds to the overrides of the targets, or replaces them.
     */
    public function test_copy(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $targets = [];
        for ($i = 0; $i < 3; $i++) {
            $targets[] = (int)$this->getDataGenerator()->create_user()->id;
        }
        manager::create_delegations([get_admin()->id], $targets, ['notificationmode' => 'never']);
        [$source, $merge, $replace] = array_values(manager::get_current_delegation_ids([(int)get_admin()->id], $targets));
        session_capabilities::update($source, ['moodle/user:editownprofile' => CAP_PROHIBIT]);
        session_capabilities::update_many([$merge, $replace], ['moodle/user:update' => CAP_PREVENT]);

        session_capabilities::copy($source, [$merge], false);
        session_capabilities::copy($source, [$replace, $source], true);

        $this->assertSame([
            'moodle/user:editownprofile' => CAP_PROHIBIT,
            'moodle/user:update' => CAP_PREVENT,
        ], session_capabilities::get_overrides($merge));
        $this->assertSame(['moodle/user:editownprofile' => CAP_PROHIBIT], session_capabilities::get_overrides($replace));
    }

    /**
     * Only a site administrator writes an Allow through update() and replace(); any other permission is written by anyone
     * the API is called for.
     */
    public function test_update_refuses_allow_from_a_non_administrator(): void {
        [, $delegationid] = $this->create_delegation();
        $this->setUser($this->create_permission_manager());

        foreach (['update', 'replace'] as $writer) {
            try {
                session_capabilities::$writer($delegationid, ['moodle/user:viewalldetails' => CAP_ALLOW]);
                $this->fail("$writer() wrote an Allow for someone who is not a site administrator.");
            } catch (\moodle_exception $exception) {
                $this->assertSame('error_cannotallow', $exception->errorcode);
            }
            $this->assertSame([], session_capabilities::get_overrides($delegationid));
        }

        // Control: the same person writes a Prohibit, and the administrator writes the Allow.
        $this->assertSame(1, session_capabilities::update($delegationid, ['moodle/user:viewalldetails' => CAP_PROHIBIT]));
        $this->setAdminUser();
        $this->assertSame(1, session_capabilities::replace($delegationid, ['moodle/user:viewalldetails' => CAP_ALLOW]));
        $this->assertSame(['moodle/user:viewalldetails' => CAP_ALLOW], session_capabilities::get_overrides($delegationid));
    }

    /**
     * Re-stating an Allow an administrator wrote changes nothing, so a non-administrator may keep it while changing the rest.
     */
    public function test_replace_keeps_an_existing_allow_for_a_non_administrator(): void {
        [, $delegationid] = $this->create_delegation();
        session_capabilities::update($delegationid, ['moodle/user:viewalldetails' => CAP_ALLOW]);
        $this->setUser($this->create_permission_manager());

        $this->assertSame(1, session_capabilities::replace($delegationid, [
            'moodle/user:viewalldetails' => CAP_ALLOW,
            'moodle/user:manageownfiles' => CAP_PROHIBIT,
        ]));

        $this->assertSame([
            'moodle/user:manageownfiles' => CAP_PROHIBIT,
            'moodle/user:viewalldetails' => CAP_ALLOW,
        ], session_capabilities::get_overrides($delegationid));
    }

    /**
     * update_many() refuses an Allow from a non-administrator and writes nothing; a Prohibit goes through.
     */
    public function test_update_many_refuses_allow_from_a_non_administrator(): void {
        [, $delegationid] = $this->create_delegation();
        $this->setUser($this->create_permission_manager());

        try {
            session_capabilities::update_many([$delegationid], ['moodle/user:viewalldetails' => CAP_ALLOW]);
            $this->fail('update_many() wrote an Allow for someone who is not a site administrator.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_cannotallow', $exception->errorcode);
        }
        $this->assertSame([], session_capabilities::get_overrides($delegationid));

        $this->assertSame(1, session_capabilities::update_many([$delegationid], ['moodle/user:viewalldetails' => CAP_PROHIBIT]));
        $this->assertSame(['moodle/user:viewalldetails' => CAP_PROHIBIT], session_capabilities::get_overrides($delegationid));
    }

    /**
     * copy() refuses to copy an Allow for a non-administrator and changes no target; a source without one is copied.
     */
    public function test_copy_refuses_allow_from_a_non_administrator(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $targets = [];
        for ($i = 0; $i < 3; $i++) {
            $targets[] = (int)$this->getDataGenerator()->create_user()->id;
        }
        manager::create_delegations([get_admin()->id], $targets, ['notificationmode' => 'never']);
        [$withallow, $withoutallow, $target] = array_values(
            manager::get_current_delegation_ids([(int)get_admin()->id], $targets)
        );
        session_capabilities::update($withallow, ['moodle/user:viewalldetails' => CAP_ALLOW]);
        session_capabilities::update($withoutallow, ['moodle/user:manageownfiles' => CAP_PROHIBIT]);
        $this->setUser($this->create_permission_manager());

        try {
            session_capabilities::copy($withallow, [$target], false);
            $this->fail('copy() wrote an Allow for someone who is not a site administrator.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_cannotallow', $exception->errorcode);
        }
        $this->assertSame([], session_capabilities::get_overrides($target));

        $this->assertSame(1, session_capabilities::copy($withoutallow, [$target], false));
        $this->assertSame(['moodle/user:manageownfiles' => CAP_PROHIBIT], session_capabilities::get_overrides($target));
    }

    /**
     * The rule asks about the real person, not the account of the session: inside a delegated session that opened a site
     * administrator's account, the person behind it still may not write an Allow.
     */
    public function test_allow_rule_reads_the_real_person(): void {
        set_config('protectprivilegedtargets', '0', 'local_delegateaccount');
        $this->resetAfterTest();
        $this->setAdminUser();
        [, $delegationid] = $this->create_delegation();
        $real = $this->create_permission_manager();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $real->id, \context_system::instance()->id);
        manager::create_delegations([$real->id], [get_admin()->id], ['notificationmode' => 'never']);
        $this->setUser($real);
        manager::start_delegated_session((int)get_admin()->id);
        // The convenient fact: the account of the session is a site administrator.
        $this->assertTrue(is_siteadmin());
        $this->assertTrue(\core\session\manager::is_loggedinas());

        try {
            session_capabilities::update($delegationid, ['moodle/user:viewalldetails' => CAP_ALLOW]);
            $this->fail('An Allow was written for a person who is not a site administrator.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_cannotallow', $exception->errorcode);
        }
        $this->assertSame([], session_capabilities::get_overrides($delegationid));
    }

    /**
     * A cached list of overrides stored under an older revision is not used: a reader that read the rows before a write and
     * stored them after the writer's purge cannot bring the old rows back.
     */
    public function test_cached_overrides_of_an_older_revision_are_not_used(): void {
        [, $delegationid] = $this->create_delegation();
        $cache = \cache::make('local_delegateaccount', 'overrides');
        session_capabilities::update($delegationid, ['moodle/user:viewalldetails' => CAP_PREVENT]);
        $before = (string)get_config('local_delegateaccount', session_capabilities::REVISION);

        session_capabilities::update($delegationid, ['moodle/user:viewalldetails' => CAP_PROHIBIT]);
        $cache->set($delegationid, ['revision' => $before, 'overrides' => ['moodle/user:viewalldetails' => CAP_PREVENT]]);

        $this->assertSame(['moodle/user:viewalldetails' => CAP_PROHIBIT], session_capabilities::get_overrides($delegationid));

        // Control: an entry of the current revision is what is read, without the database.
        $current = (string)get_config('local_delegateaccount', session_capabilities::REVISION);
        $this->assertNotSame($before, $current);
        $cache->set($delegationid, ['revision' => $current, 'overrides' => ['moodle/user:viewalldetails' => CAP_ALLOW]]);
        $this->assertSame(['moodle/user:viewalldetails' => CAP_ALLOW], session_capabilities::get_overrides($delegationid));
    }

    /**
     * Every writer moves the revision of the cached overrides; a write that changes nothing does not.
     */
    public function test_every_write_moves_the_revision(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $targets = [(int)$this->getDataGenerator()->create_user()->id, (int)$this->getDataGenerator()->create_user()->id];
        manager::create_delegations([get_admin()->id], $targets, ['notificationmode' => 'never']);
        [$first, $second] = array_values(manager::get_current_delegation_ids([(int)get_admin()->id], $targets));
        $revision = fn(): string => (string)get_config('local_delegateaccount', session_capabilities::REVISION);

        $writes = [
            'update' => fn() => session_capabilities::update($first, ['moodle/user:viewalldetails' => CAP_PREVENT]),
            'replace' => fn() => session_capabilities::replace($first, ['moodle/user:manageownfiles' => CAP_PREVENT]),
            'update_many' => fn() => session_capabilities::update_many([$first, $second], ['moodle/user:update' => CAP_PREVENT]),
            'copy' => fn() => session_capabilities::copy($first, [$second], true),
            'delete_for_delegations' => fn() => session_capabilities::delete_for_delegations([$second]),
        ];
        foreach ($writes as $name => $write) {
            $before = $revision();
            $write();
            $this->assertNotSame($before, $revision(), $name);
        }

        $before = $revision();
        $this->assertSame(0, session_capabilities::update($first, ['moodle/user:manageownfiles' => CAP_PREVENT]));
        $this->assertSame($before, $revision());
    }

    /**
     * Every change is logged; an update that changes nothing logs no event.
     */
    public function test_events(): void {
        [, $delegationid] = $this->create_delegation();
        $sink = $this->redirectEvents();

        session_capabilities::update(0, ['moodle/user:update' => CAP_PROHIBIT]);
        session_capabilities::update($delegationid, ['moodle/user:update' => CAP_ALLOW]);
        session_capabilities::update($delegationid, ['moodle/user:update' => CAP_ALLOW]);

        $events = array_values(array_filter(
            $sink->get_events(),
            fn($event) => $event instanceof event\session_permissions_updated
        ));
        $this->assertCount(2, $events);
        $this->assertSame('site', $events[0]->other['scope']);
        $this->assertSame($delegationid, (int)$events[1]->objectid);
    }
}
