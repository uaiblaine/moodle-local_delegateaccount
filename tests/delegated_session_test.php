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
 * Tests for opening, verifying and changing delegated access.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\manager::class)]
final class delegated_session_test extends \advanced_testcase {
    /** @var \stdClass Authorised user. */
    private \stdClass $realuser;

    /** @var \stdClass Delegated account. */
    private \stdClass $target;

    /** @var int Role that grants the use capability. */
    private int $useroleid;

    /**
     * Creates an authorised user with one active delegation.
     */
    protected function setUp(): void {
        global $DB;

        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();

        $generator = $this->getDataGenerator();
        $this->realuser = $generator->create_user();
        $this->target = $generator->create_user();

        $context = \context_system::instance();
        $this->useroleid = (int)$DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $this->useroleid, $context->id, true);
        role_assign($this->useroleid, $this->realuser->id, $context->id);
        accesslib_clear_all_caches_for_unit_testing();

        manager::create_delegations([(int)$this->realuser->id], [(int)$this->target->id], [
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);
    }

    /**
     * An active delegation to an eligible account can be opened.
     */
    public function test_access_is_allowed_for_valid_delegation(): void {
        $this->assertNull(manager::get_delegated_access_error((int)$this->realuser->id, (int)$this->target->id));
    }

    /**
     * A target promoted to site administrator after the delegation was created cannot be opened.
     */
    public function test_access_is_refused_when_target_becomes_site_admin(): void {
        $this->make_site_admin($this->target);

        $this->assertSame(
            'error_privilegedtarget',
            manager::get_delegated_access_error((int)$this->realuser->id, (int)$this->target->id)
        );

        set_config('protectprivilegedtargets', 0, 'local_delegateaccount');
        $this->assertNull(manager::get_delegated_access_error((int)$this->realuser->id, (int)$this->target->id));
    }

    /**
     * Administrators stay protected unless the setting holds an explicit '0'; an empty value keeps the default.
     */
    public function test_protection_is_off_only_for_an_explicit_zero(): void {
        $this->make_site_admin($this->target);
        $realuserid = (int)$this->realuser->id;
        $targetid = (int)$this->target->id;

        foreach (['', '1', 'yes'] as $value) {
            set_config('protectprivilegedtargets', $value, 'local_delegateaccount');
            $this->assertSame('error_privilegedtarget', manager::get_delegated_access_error($realuserid, $targetid), $value);
        }

        // Control: the value the checkbox stores when it is cleared.
        set_config('protectprivilegedtargets', '0', 'local_delegateaccount');
        $this->assertNull(manager::get_delegated_access_error($realuserid, $targetid));
    }

    /**
     * The accounts listed to the authorised user are the ones the access check lets them open.
     */
    public function test_listed_accounts_are_the_ones_that_can_be_opened(): void {
        global $DB;

        $realuserid = (int)$this->realuser->id;
        $listed = fn(): array => array_values(array_map(
            'intval',
            array_column(manager::get_delegated_accounts_for_user($realuserid), 'delegateduserid')
        ));
        $guest = guest_user();
        $DB->insert_record('local_delegateaccount', (object)[
            'realuserid' => $realuserid,
            'delegateduserid' => $guest->id,
            'timecreated' => time(),
            'timestart' => time() - 60,
        ]);
        $this->assertSame([(int)$this->target->id], $listed());

        $this->make_site_admin($this->target);
        $this->assertSame([], $listed());
        $this->assertSame('error_privilegedtarget', manager::get_delegated_access_error($realuserid, (int)$this->target->id));

        // Control: without the protection the administrator can be opened, and is listed.
        set_config('protectprivilegedtargets', '0', 'local_delegateaccount');
        $this->assertNull(manager::get_delegated_access_error($realuserid, (int)$this->target->id));
        $this->assertSame([(int)$this->target->id], $listed());
    }

    /**
     * Suspended and deleted targets cannot be opened.
     */
    public function test_access_is_refused_for_unavailable_targets(): void {
        global $DB;

        $DB->set_field('user', 'suspended', 1, ['id' => $this->target->id]);
        $this->assertSame(
            'error_targetunavailable',
            manager::get_delegated_access_error((int)$this->realuser->id, (int)$this->target->id)
        );

        // A deleted account whose delegation row is still there (core's deletion removes it; an older deletion did not).
        $DB->set_field('user', 'suspended', 0, ['id' => $this->target->id]);
        $DB->set_field('user', 'deleted', 1, ['id' => $this->target->id]);
        $this->assertSame(
            'error_targetunavailable',
            manager::get_delegated_access_error((int)$this->realuser->id, (int)$this->target->id)
        );
    }

    /**
     * A delegation record pointing at the guest account cannot be opened.
     */
    public function test_access_is_refused_for_guest_target(): void {
        global $DB;

        $guest = guest_user();
        $DB->insert_record('local_delegateaccount', (object)[
            'realuserid' => $this->realuser->id,
            'delegateduserid' => $guest->id,
            'timecreated' => time(),
            'timestart' => time() - 60,
        ]);

        $this->assertSame(
            'error_targetunavailable',
            manager::get_delegated_access_error((int)$this->realuser->id, (int)$guest->id)
        );
    }

    /**
     * The guest account can be neither selected nor submitted as a target.
     */
    public function test_guest_cannot_be_delegated(): void {
        $guest = guest_user();

        $this->assertArrayNotHasKey(
            (int)$guest->id,
            manager::get_delegated_account_options((int)$this->realuser->id, 'guest', 30)
        );

        try {
            manager::create_delegations([(int)$this->realuser->id], [(int)$guest->id]);
            $this->fail('The guest account must not be accepted as a delegated account.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_ineligibleuser', $exception->errorcode);
        }
    }

    /**
     * A delegated session survives while its delegation remains valid.
     */
    public function test_valid_delegated_session_is_kept(): void {
        $this->start_session();

        $this->assertFalse(manager::end_invalid_delegated_session());
        $this->assertTrue(\core\session\manager::is_loggedinas());
    }

    /**
     * Revoking a delegation ends the session that is using it.
     */
    public function test_delegated_session_ends_after_revocation(): void {
        global $DB;

        $this->start_session();
        $id = manager::get_current_delegation_id((int)$this->realuser->id, (int)$this->target->id);
        // Record the revocation as revoke_delegations() does, without its end_sessions() call, so only the per-request
        // check can end the session.
        $DB->set_field('local_delegateaccount', 'activekey', $id, ['id' => $id]);
        $DB->set_field('local_delegateaccount', 'timerevoked', time(), ['id' => $id]);

        $this->assertTrue(manager::end_invalid_delegated_session());
        $this->assertFalse(isloggedin());
    }

    /**
     * A session opened under a delegation that was revoked and issued again ends, even when the list of open sessions
     * was lost; while its own delegation is unchanged it stays.
     */
    public function test_session_of_a_replaced_delegation_ends(): void {
        global $DB;

        $this->start_session();
        $first = manager::get_current_delegation_id((int)$this->realuser->id, (int)$this->target->id);

        // Control: the delegation it was opened under is unchanged.
        $this->assertFalse(manager::end_invalid_delegated_session());
        $this->assertTrue(\core\session\manager::is_loggedinas());

        manager::revoke_delegations([$first]);
        // Lose the remembered sessions, as a session opened before they were kept in a table has none.
        $DB->delete_records(manager::SESSIONS_TABLE);
        manager::create_delegations([(int)$this->realuser->id], [(int)$this->target->id], [
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);
        $second = manager::get_current_delegation_id((int)$this->realuser->id, (int)$this->target->id);
        $this->assertNotSame($first, $second);
        $this->assertNull(manager::get_delegated_access_error((int)$this->realuser->id, (int)$this->target->id));

        $this->assertTrue(manager::end_invalid_delegated_session());
        $this->assertFalse(isloggedin());
    }

    /**
     * A session whose marker carries no delegation is checked by the pair of people, so a delegation issued again
     * keeps it.
     */
    public function test_session_without_a_delegation_id_is_checked_by_pair(): void {
        global $USER;

        $this->start_session();
        $USER->local_delegateaccount_delegated = true;
        $first = manager::get_current_delegation_id((int)$this->realuser->id, (int)$this->target->id);
        manager::revoke_delegations([$first]);
        manager::create_delegations([(int)$this->realuser->id], [(int)$this->target->id], [
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);

        $this->assertFalse(manager::end_invalid_delegated_session());
        $this->assertTrue(\core\session\manager::is_loggedinas());
    }

    /**
     * Revoking a delegation ends its remembered sessions through core's current API, without a deprecation notice.
     */
    public function test_revocation_destroys_remembered_sessions(): void {
        global $DB;

        $this->start_session();
        $id = manager::get_current_delegation_id((int)$this->realuser->id, (int)$this->target->id);
        // Remember a session of another request too.
        $DB->insert_record(manager::SESSIONS_TABLE, (object)[
            'delegationid' => $id,
            'sid' => 'delegateaccounttestsid',
            'timecreated' => time(),
        ]);

        $this->assertSame(1, manager::revoke_delegations([$id]));

        $this->assertDebuggingNotCalled();
        $this->assertFalse($DB->record_exists(manager::SESSIONS_TABLE, ['delegationid' => $id]));
    }

    /**
     * Revoking a delegation forgets the sessions that were open through it, after ending them.
     */
    public function test_revocation_ends_the_remembered_sessions(): void {
        global $DB;

        $this->start_session();
        $id = manager::get_current_delegation_id((int)$this->realuser->id, (int)$this->target->id);
        $this->assertTrue($DB->record_exists(manager::SESSIONS_TABLE, ['delegationid' => $id, 'sid' => session_id()]));

        $this->assertSame(1, manager::revoke_delegations([$id]));

        $this->assertFalse($DB->record_exists(manager::SESSIONS_TABLE, ['delegationid' => $id]));
    }

    /**
     * A session that is not remembered, as one opened before the sessions were kept in a table, is remembered by its next
     * request, once.
     */
    public function test_session_is_remembered_by_its_next_request(): void {
        global $DB, $USER;

        $this->start_session();
        $DB->delete_records(manager::SESSIONS_TABLE);
        $USER->local_delegateaccount_sid = 'an earlier session';

        $this->assertFalse(manager::end_invalid_delegated_session());

        $id = manager::get_current_delegation_id((int)$this->realuser->id, (int)$this->target->id);
        $this->assertTrue($DB->record_exists(manager::SESSIONS_TABLE, ['delegationid' => $id, 'sid' => session_id()]));
        $this->assertSame(session_id(), $USER->local_delegateaccount_sid);
        $this->assertFalse(manager::end_invalid_delegated_session());
        $this->assertSame(1, $DB->count_records(manager::SESSIONS_TABLE));
    }

    /**
     * Uninstalling the plugin forgets every delegated session after ending it.
     */
    public function test_end_all_sessions(): void {
        global $DB;

        $this->start_session();
        $DB->insert_record(manager::SESSIONS_TABLE, (object)['delegationid' => 1, 'sid' => 'other', 'timecreated' => time()]);

        manager::end_all_sessions();

        $this->assertSame(0, $DB->count_records(manager::SESSIONS_TABLE));
    }

    /**
     * A session opened before the mark moved from the session to the user carries only the old mark, and ends at its next
     * request; a Log in as session with no mark at all is not the plugin's and stays.
     */
    public function test_a_session_with_the_old_mark_ends(): void {
        global $SESSION, $USER;

        $this->start_session();
        unset($USER->local_delegateaccount_delegated);

        // Control: no mark of either kind, as in core's own Log in as.
        $this->assertFalse(manager::end_invalid_delegated_session());
        $this->assertTrue(\core\session\manager::is_loggedinas());

        $SESSION->local_delegateaccount_delegated = true;
        $this->assertTrue(manager::end_invalid_delegated_session());
        $this->assertFalse(isloggedin());
        $this->assertFalse(\core\session\manager::is_loggedinas());
    }

    /**
     * The uninstallation stops when the open sessions cannot be ended, and goes on when they can.
     */
    public function test_uninstall_aborts_when_the_sessions_cannot_be_ended(): void {
        global $DB;

        require_once(__DIR__ . '/../db/uninstall.php');
        $this->start_session();
        $DB->insert_record(manager::SESSIONS_TABLE, (object)['delegationid' => 1, 'sid' => 'other', 'timecreated' => time()]);

        // Control: sessions that can be ended let it go on.
        $this->assertTrue(xmldb_local_delegateaccount_uninstall());
        $this->assertSame(0, $DB->count_records(manager::SESSIONS_TABLE));

        $dbman = $DB->get_manager();
        $dbman->rename_table(new \xmldb_table(manager::SESSIONS_TABLE), 'local_delegateaccount_gone');
        $threw = false;
        try {
            xmldb_local_delegateaccount_uninstall();
        } catch (\Throwable $exception) {
            $threw = true;
        } finally {
            $dbman->rename_table(new \xmldb_table('local_delegateaccount_gone'), manager::SESSIONS_TABLE);
        }

        $this->assertTrue($threw, 'The uninstallation went on with sessions that could not be ended.');
    }

    /**
     * Nothing can be managed from inside a delegated session, even when the account could manage delegations.
     */
    public function test_management_is_refused_in_delegated_session(): void {
        $context = \context_system::instance();
        role_assign($this->useroleid, $this->target->id, $context->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($this->target);
        $this->assertTrue(permission::has(permission::CREATE));

        $this->start_session();

        // The session prohibits the plugin's own capabilities too (session_capabilities::ALWAYS_PROHIBITED).
        $this->assertFalse(has_capability('local/delegateaccount:create', $context));
        foreach ([permission::VIEW, permission::CREATE, permission::UPDATE, permission::REVOKE] as $action) {
            $this->assertFalse(permission::has($action));
        }
        try {
            permission::require_action(permission::CREATE);
            $this->fail('A delegated session must not manage delegations.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_delegatedsession', $exception->errorcode);
        }
        $this->expectException(\moodle_exception::class);
        \local_delegateaccount\external\get_delegation_list::execute([], 'account', 'asc', 0, 12);
    }

    /**
     * Reaching the end date ends the session that is using the delegation.
     */
    public function test_delegated_session_ends_after_expiry(): void {
        global $DB;

        $this->start_session();
        $DB->set_field('local_delegateaccount', 'timeend', time() - 1, ['realuserid' => $this->realuser->id]);

        $this->assertTrue(manager::end_invalid_delegated_session());
        $this->assertFalse(isloggedin());
    }

    /**
     * Losing the use capability ends the session that is using the delegation.
     */
    public function test_delegated_session_ends_when_permission_is_removed(): void {
        $this->start_session();
        role_unassign($this->useroleid, $this->realuser->id, \context_system::instance()->id);
        accesslib_clear_all_caches_for_unit_testing();

        $this->assertTrue(manager::end_invalid_delegated_session());
        $this->assertFalse(isloggedin());
    }

    /**
     * A target promoted to site administrator ends the session that is using it.
     */
    public function test_delegated_session_ends_when_target_becomes_site_admin(): void {
        $this->start_session();
        $this->make_site_admin($this->target);

        $this->assertTrue(manager::end_invalid_delegated_session());
        $this->assertFalse(isloggedin());
    }

    /**
     * A core "Log in as" session is not managed by this plugin.
     */
    public function test_core_login_as_session_is_ignored(): void {
        global $DB;

        $this->setUser($this->realuser);
        \core\session\manager::loginas((int)$this->target->id, \context_system::instance());
        $DB->set_field('local_delegateaccount', 'timeend', time() - 1, ['realuserid' => $this->realuser->id]);

        $this->assertFalse(manager::end_invalid_delegated_session());
        $this->assertTrue(\core\session\manager::is_loggedinas());
    }

    /**
     * Reactivating an expired delegation counts towards the authorised user's limit.
     */
    public function test_update_reactivation_respects_delegation_limit(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        $expiredtarget = $generator->create_user();
        $now = time();
        manager::create_delegations([(int)$this->realuser->id], [(int)$expiredtarget->id], [
            'timestart' => $now - 7200,
            'timeend' => $now - 3600,
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);
        $expiredid = manager::get_current_delegation_id((int)$this->realuser->id, (int)$expiredtarget->id);
        $currentid = manager::get_current_delegation_id((int)$this->realuser->id, (int)$this->target->id);
        set_config('maxdelegationsperuser', 1, 'local_delegateaccount');

        // Changing the dates of the delegation that is already current does not count it twice.
        $this->assertTrue(manager::update_delegation($currentid, $now - 60, $now + 3600, manager::NOTIFICATION_NEVER));

        try {
            manager::update_delegation($expiredid, $now - 60, 0, manager::NOTIFICATION_NEVER);
            $this->fail('Reactivating an expired delegation must respect the per-user limit.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_maxdelegations', $exception->errorcode);
        }

        try {
            manager::update_delegations([$expiredid], (int)$this->realuser->id, $now - 60, 0, manager::NOTIFICATION_NEVER);
            $this->fail('Bulk reactivation must respect the per-user limit.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_maxdelegations', $exception->errorcode);
        }
        $this->assertSame($now - 3600, (int)$DB->get_field('local_delegateaccount', 'timeend', ['id' => $expiredid]));
    }

    /**
     * Editing a delegation re-checks the target account.
     */
    public function test_update_rejects_target_that_became_site_admin(): void {
        $this->make_site_admin($this->target);
        $id = manager::get_current_delegation_id((int)$this->realuser->id, (int)$this->target->id);

        try {
            manager::update_delegation($id, time() - 60, 0, manager::NOTIFICATION_NEVER);
            $this->fail('A delegation to a site administrator must not be edited back into use.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_privilegedtarget', $exception->errorcode);
        }
    }

    /**
     * Editing a delegation re-checks the authorised user's permission.
     */
    public function test_update_requires_authorised_user(): void {
        role_unassign($this->useroleid, $this->realuser->id, \context_system::instance()->id);
        accesslib_clear_all_caches_for_unit_testing();
        $id = manager::get_current_delegation_id((int)$this->realuser->id, (int)$this->target->id);

        try {
            manager::update_delegations([$id], (int)$this->realuser->id, time() - 60, 0, manager::NOTIFICATION_NEVER);
            $this->fail('A user without the use capability must not have delegations edited back into use.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_unauthorised_realuser', $exception->errorcode);
        }
    }

    /**
     * A delegation revoked between the check of the page and the start of the session is refused, with nobody logged in as
     * the account; the same call with the delegation open starts the session.
     */
    public function test_start_is_refused_when_the_delegation_was_revoked_after_the_check(): void {
        $realuserid = (int)$this->realuser->id;
        $targetid = (int)$this->target->id;
        $this->setUser($this->realuser);
        // The check of the page passes.
        $this->assertNull(manager::get_delegated_access_error($realuserid, $targetid));
        // The delegation is revoked before the session starts.
        manager::revoke_delegations([manager::get_current_delegation_id($realuserid, $targetid)]);
        $this->setUser($this->realuser);

        try {
            manager::start_delegated_session($targetid);
            $this->fail('A revoked delegation opened a session.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_unauthorised', $exception->errorcode);
        }
        $this->assertFalse(\core\session\manager::is_loggedinas());
        $this->assertSame($realuserid, (int)$GLOBALS['USER']->id);
        $this->assertEmpty($GLOBALS['USER']->local_delegateaccount_delegated ?? null);

        // Control: an open delegation starts the session.
        $this->setAdminUser();
        manager::create_delegations([$realuserid], [$targetid], ['notificationmode' => manager::NOTIFICATION_NEVER]);
        $this->start_session();
        $this->assertSame($targetid, (int)$GLOBALS['USER']->id);
    }

    /**
     * Changing the period of delegations so that they are no longer in use ends the sessions open through them; a period
     * that keeps them in use does not.
     */
    public function test_updating_the_period_ends_the_sessions_of_a_delegation_no_longer_in_use(): void {
        global $DB;

        $id = manager::get_current_delegation_id((int)$this->realuser->id, (int)$this->target->id);
        $remember = fn() => $DB->insert_record(manager::SESSIONS_TABLE, (object)[
            'delegationid' => $id,
            'sid' => 'delegateaccounttestsid',
            'timecreated' => time(),
        ]);
        $remembered = fn(): bool => $DB->record_exists(manager::SESSIONS_TABLE, ['delegationid' => $id]);
        $now = time();
        $periods = [
            'an end in the past' => [$now - 2 * DAYSECS, $now - DAYSECS],
            'a start in the future' => [$now + DAYSECS, 0],
        ];
        $updates = [
            'one' => fn(int $start, int $end) => manager::update_delegation($id, $start, $end, manager::NOTIFICATION_NEVER),
            'several' => fn(int $start, int $end) => manager::update_delegations(
                [$id],
                (int)$this->realuser->id,
                $start,
                $end,
                manager::NOTIFICATION_NEVER
            ),
        ];

        foreach ($updates as $kind => $update) {
            // Control: a period that keeps the delegation in use keeps its sessions.
            $remember();
            $update($now - DAYSECS, $now + 5 * DAYSECS);
            $this->assertTrue($remembered(), "$kind, still in use");
            $DB->delete_records(manager::SESSIONS_TABLE);

            foreach ($periods as $label => [$start, $end]) {
                $remember();
                $update($start, $end);
                $this->assertFalse($remembered(), "$kind, $label");
                $update($now - DAYSECS, 0);
            }
        }
    }

    /**
     * Using the account keeps when it was, at most once a minute.
     */
    public function test_record_use(): void {
        global $DB, $USER;

        $id = manager::get_current_delegation_id((int)$this->realuser->id, (int)$this->target->id);
        $used = fn(): int => (int)$DB->get_field('local_delegateaccount', 'timelastused', ['id' => $id]);
        manager::record_use();
        $this->assertSame(0, $used());

        $this->start_session();
        $this->assertGreaterThan(0, $used());

        $DB->set_field('local_delegateaccount', 'timelastused', 1, ['id' => $id]);
        manager::record_use();
        $this->assertSame(1, $used());

        $USER->local_delegateaccount_used -= MINSECS;
        manager::record_use();
        $this->assertGreaterThan(1, $used());
    }

    /**
     * Opens the delegated account as the authorised user.
     */
    private function start_session(): void {
        $this->setUser($this->realuser);
        manager::start_delegated_session((int)$this->target->id);
        $this->assertTrue(\core\session\manager::is_loggedinas());
    }

    /**
     * Adds a user to the site administrators.
     *
     * @param \stdClass $user User to promote.
     */
    private function make_site_admin(\stdClass $user): void {
        global $CFG;

        set_config('siteadmins', $CFG->siteadmins . ',' . $user->id);
    }
}
