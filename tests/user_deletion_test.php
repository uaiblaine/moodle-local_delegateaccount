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

namespace local_delegateaccount;

/**
 * Tests of what happens to delegations when core deletes an account.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\local\user_cleanup::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\hook\before_user_deleted::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\local\deleted_user::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\observer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\manager::class)]
final class user_deletion_test extends \advanced_testcase {
    /** @var \stdClass[] People by role in the fixture. */
    private array $users = [];

    /**
     * Creates two delegations with overrides, made by a manager who is not an administrator.
     *
     * The delegations are real user one to target one and real user two to target two; the manager created both.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');

        $generator = $this->getDataGenerator();
        foreach (['real1', 'real2', 'target1', 'target2', 'manager'] as $key) {
            $this->users[$key] = $generator->create_user(['firstname' => 'Zq' . ucfirst($key), 'lastname' => 'Person']);
        }
        $system = \context_system::instance();
        $useroleid = $generator->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $useroleid, $system->id, true);
        role_assign($useroleid, $this->users['real1']->id, $system->id);
        role_assign($useroleid, $this->users['real2']->id, $system->id);
        accesslib_clear_all_caches_for_unit_testing();

        $this->setUser($this->users['manager']);
        foreach ([['real1', 'target1'], ['real2', 'target2']] as [$real, $target]) {
            manager::create_delegations([(int)$this->users[$real]->id], [(int)$this->users[$target]->id], [
                'notificationmode' => manager::NOTIFICATION_NEVER,
            ]);
            session_capabilities::update($this->id($real, $target), ['moodle/user:editownprofile' => CAP_PROHIBIT]);
        }
        $this->setAdminUser();
    }

    /**
     * The two sides of a delegation.
     *
     * @return array Key of the person core deletes.
     */
    public static function party_provider(): array {
        return [
            'the authorised user' => ['real1'],
            'the delegated account' => ['target1'],
        ];
    }

    /**
     * Deleting a party to a delegation revokes it and keeps the row: the overrides go, every node reads them again, the
     * remembered sessions end and delegation_revoked is triggered by the person who deletes the account; the delegation
     * of other people keeps all of it.
     *
     * @param string $party Key of the person core deletes.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('party_provider')]
    public function test_deleting_a_party_revokes_the_delegation_and_keeps_it(string $party): void {
        global $DB;

        $first = $this->id('real1', 'target1');
        $second = $this->id('real2', 'target2');
        $overrides = \cache::make('local_delegateaccount', 'overrides');
        $remembered = fn(int $id): bool => $DB->record_exists(manager::SESSIONS_TABLE, ['delegationid' => $id]);
        foreach ([$first, $second] as $id) {
            session_capabilities::get_overrides($id);
            $this->assertIsArray($overrides->get($id));
            $DB->insert_record(manager::SESSIONS_TABLE, (object)[
                'delegationid' => $id,
                'sid' => 'sid' . $id,
                'timecreated' => time(),
            ]);
        }
        $revision = get_config('local_delegateaccount', session_capabilities::REVISION);
        $before = $DB->get_record('local_delegateaccount', ['id' => $first], '*', MUST_EXIST);
        $this->assertSame(0, (int)$before->activekey);

        $sink = $this->redirectEvents();
        $this->assertTrue(delete_user($DB->get_record('user', ['id' => $this->users[$party]->id])));
        $revoked = $this->revocations($sink);

        $after = $DB->get_record('local_delegateaccount', ['id' => $first], '*', MUST_EXIST);
        $this->assertSame($first, (int)$after->activekey);
        $this->assertGreaterThan(0, (int)$after->timerevoked);
        $this->assertSame((int)get_admin()->id, (int)$after->userrevoked);
        foreach (['realuserid', 'delegateduserid', 'timecreated', 'timestart', 'timeend', 'notificationmode'] as $field) {
            $this->assertSame($before->$field, $after->$field, $field);
        }
        $this->assertSame(manager::STATUS_REVOKED, manager::get_delegation_status($after));
        $this->assertFalse($DB->record_exists('local_delegateaccount_caps', ['delegationid' => $first]));
        $this->assertFalse($overrides->get($first));
        $this->assertFalse($remembered($first));
        $this->assertNotSame($revision, get_config('local_delegateaccount', session_capabilities::REVISION));
        $this->assertSame([$first], array_keys($revoked));
        $this->assertSame((int)get_admin()->id, (int)$revoked[$first]->userid);
        $this->assertSame((int)$this->users['real1']->id, (int)$revoked[$first]->relateduserid);

        // Control: the delegation of other people stays open with its overrides and its remembered session.
        $this->assertSame(0, (int)$DB->get_field('local_delegateaccount', 'activekey', ['id' => $second]));
        $this->assertSame(['moodle/user:editownprofile' => CAP_PROHIBIT], session_capabilities::get_overrides($second));
        $this->assertTrue($remembered($second));
    }

    /**
     * A delegation revoked before the account is deleted is left exactly as it was, overrides included, and no event
     * is triggered for it; an open delegation of the same account is revoked in the same deletion.
     */
    public function test_an_already_revoked_delegation_is_left_as_it_was(): void {
        global $DB;

        $revokedearlier = $this->id('real2', 'target2');
        $this->setUser($this->users['manager']);
        $this->assertSame(1, manager::revoke_delegations([$revokedearlier]));
        $open = manager::create_delegation_pairs([(int)$this->users['real1']->id], [(int)$this->users['target2']->id], [
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);
        $open = (int)reset($open);
        $this->setAdminUser();
        $before = $DB->get_record('local_delegateaccount', ['id' => $revokedearlier], '*', MUST_EXIST);
        $capsbefore = $DB->get_records('local_delegateaccount_caps', ['delegationid' => $revokedearlier]);
        $this->assertNotEmpty($capsbefore);

        $sink = $this->redirectEvents();
        delete_user($DB->get_record('user', ['id' => $this->users['target2']->id]));
        $revoked = $this->revocations($sink);

        $this->assertEquals($before, $DB->get_record('local_delegateaccount', ['id' => $revokedearlier]));
        $this->assertEquals($capsbefore, $DB->get_records('local_delegateaccount_caps', ['delegationid' => $revokedearlier]));
        $this->assertArrayNotHasKey($revokedearlier, $revoked);
        // Control: the open delegation of the same account was revoked by this deletion.
        $this->assertSame([$open], array_keys($revoked));
        $this->assertSame($open, (int)$DB->get_field('local_delegateaccount', 'activekey', ['id' => $open]));
    }

    /**
     * Deleting the person who created and changed delegations of others keeps them open without their identifier;
     * deleting a party to one of them then revokes it.
     */
    public function test_deleting_a_person_who_acted_on_delegations_anonymises_them(): void {
        global $DB;

        $first = $this->id('real1', 'target1');
        $second = $this->id('real2', 'target2');
        $managerid = (int)$this->users['manager']->id;
        $this->assertSame($managerid, (int)$DB->get_field('local_delegateaccount', 'usercreated', ['id' => $second]));
        $capsmodifier = (int)$DB->get_field('local_delegateaccount_caps', 'usermodified', ['delegationid' => $second]);
        $this->assertSame($managerid, $capsmodifier);

        delete_user($DB->get_record('user', ['id' => $managerid]));

        foreach ([$first, $second] as $id) {
            $record = $DB->get_record('local_delegateaccount', ['id' => $id], '*', MUST_EXIST);
            $this->assertSame(0, (int)$record->activekey);
            $this->assertSame(0, (int)$record->usercreated);
            $this->assertSame(0, (int)$record->usermodified);
            $this->assertSame(0, (int)$DB->get_field('local_delegateaccount_caps', 'usermodified', ['delegationid' => $id]));
        }
        $this->assertSame(['moodle/user:editownprofile' => CAP_PROHIBIT], session_capabilities::get_overrides($second));

        // Control: deleting a party to the first delegation revokes it.
        delete_user($DB->get_record('user', ['id' => $this->users['target1']->id]));
        $this->assertSame($first, (int)$DB->get_field('local_delegateaccount', 'activekey', ['id' => $first]));
        $this->assertSame(0, (int)$DB->get_field('local_delegateaccount', 'activekey', ['id' => $second]));
    }

    /**
     * A delegation created after the sweep core's hook runs, while the account is not yet marked deleted, is revoked
     * by the observer of user_deleted, so nothing open names a deleted account.
     */
    public function test_a_delegation_created_during_the_deletion_is_revoked(): void {
        global $DB;

        // The observer is external: it runs once no transaction is open, and the test's own rollback would hold one.
        $this->preventResetByRollback();
        $first = $this->id('real1', 'target1');
        $realid = (int)$this->users['real1']->id;
        $targetid = (int)$this->users['target1']->id;
        $created = 0;
        $this->redirectHook(\core_user\hook\before_user_deleted::class, function ($hook) use (&$created, $realid, $targetid) {
            global $DB;

            \local_delegateaccount\hook\before_user_deleted::execute($hook);
            // Another request creates a delegation to the account before core marks it deleted.
            $ids = manager::create_delegation_pairs([$realid], [$targetid], ['notificationmode' => manager::NOTIFICATION_NEVER]);
            $created = (int)reset($ids);
            // Precondition: after the first sweep the new delegation is open.
            $this->assertSame(0, (int)$DB->get_field('local_delegateaccount', 'activekey', ['id' => $created]));
        });

        $this->assertTrue(delete_user($DB->get_record('user', ['id' => $targetid])));
        $this->stopHookRedirections();

        $this->assertGreaterThan($first, $created);
        $this->assertSame($first, (int)$DB->get_field('local_delegateaccount', 'activekey', ['id' => $first]));
        $this->assertSame($created, (int)$DB->get_field('local_delegateaccount', 'activekey', ['id' => $created]));
        $this->assertFalse($DB->record_exists_select(
            'local_delegateaccount',
            'activekey = 0 AND (realuserid = :realuserid OR delegateduserid = :delegateduserid)',
            ['realuserid' => $targetid, 'delegateduserid' => $targetid]
        ));
    }

    /**
     * When the sweep of core's hook cannot take its lock, the deletion still completes and the observer of
     * user_deleted revokes the delegation; the sweep locks the person deleted and the authorised user.
     */
    public function test_the_observer_revokes_what_the_first_sweep_could_not(): void {
        global $CFG, $DB;

        // The observer is external: it runs once no transaction is open, and the test's own rollback would hold one.
        $this->preventResetByRollback();
        require_once(__DIR__ . '/fixtures/deleting_lock_factory.php');
        $CFG->lock_factory = '\\local_delegateaccount\\tests\\deleting_lock_factory';
        tests\deleting_lock_factory::reset();
        tests\deleting_lock_factory::$refusals = 1;
        $first = $this->id('real1', 'target1');
        $targetid = (int)$this->users['target1']->id;

        $this->assertTrue(delete_user($DB->get_record('user', ['id' => $targetid])));

        // The first sweep was refused its lock and said so.
        $this->assertDebuggingCalled();
        $this->assertSame(0, tests\deleting_lock_factory::$refusals);
        $this->assertSame($first, (int)$DB->get_field('local_delegateaccount', 'activekey', ['id' => $first]));
        $this->assertContains('realuser_' . $targetid, tests\deleting_lock_factory::$requested);
        $this->assertContains('realuser_' . $this->users['real1']->id, tests\deleting_lock_factory::$requested);
    }

    /**
     * When even the observer cannot take its lock, core only logs the exception: a task is queued once to revoke later, and
     * running it with a working lock revokes the delegation. Without a timeout nothing is queued.
     */
    public function test_a_lock_timeout_in_the_observer_queues_a_task_that_revokes_later(): void {
        global $CFG, $DB;

        $this->preventResetByRollback();
        require_once(__DIR__ . '/fixtures/deleting_lock_factory.php');
        $CFG->lock_factory = '\\local_delegateaccount\\tests\\deleting_lock_factory';
        tests\deleting_lock_factory::reset();
        $first = $this->id('real1', 'target1');
        $targetid = (int)$this->users['target1']->id;
        $task = '\\local_delegateaccount\\task\\revoke_deleted_user_delegations';

        // Control: with no timeout the deletion revokes it and no task is queued.
        $this->assertTrue(delete_user($DB->get_record('user', ['id' => $this->users['target2']->id])));
        $this->assertSame([], \core\task\manager::get_adhoc_tasks($task));

        // The hook and the observer both time out (the hook says so): still open (activekey 0), one task queued.
        tests\deleting_lock_factory::$refusals = 100;
        $this->assertTrue(delete_user($DB->get_record('user', ['id' => $targetid])));
        $this->assertDebuggingCalled();
        $this->assertSame(0, (int)$DB->get_field('local_delegateaccount', 'activekey', ['id' => $first]));
        $queued = \core\task\manager::get_adhoc_tasks($task);
        $this->assertCount(1, $queued);
        $this->assertSame($targetid, (int)reset($queued)->get_custom_data()->userid);

        // Queued again for the same person it is not duplicated.
        \local_delegateaccount\observer::user_deleted(\core\event\user_deleted::create([
            'objectid' => $targetid,
            'relateduserid' => $targetid,
            'context' => \context_system::instance(),
            'other' => ['username' => 'x', 'email' => 'x@example.com', 'idnumber' => '', 'picture' => 0,
                'mnethostid' => $CFG->mnet_localhost_id],
        ]));
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks($task));

        // The task with a working lock revokes it.
        tests\deleting_lock_factory::$refusals = 0;
        $this->runAdhocTasks($task);
        $this->assertSame($first, (int)$DB->get_field('local_delegateaccount', 'activekey', ['id' => $first]));
        $this->assertSame([], \core\task\manager::get_adhoc_tasks($task));
    }

    /**
     * A creation decides on the accounts under its locks: an account core marks deleted while the creation waits is
     * refused with nothing written; the same creation is accepted for an account that stays, and it locks both people.
     */
    public function test_creation_refuses_an_account_deleted_while_it_waits_for_the_lock(): void {
        global $CFG, $DB;

        require_once(__DIR__ . '/fixtures/deleting_lock_factory.php');
        $CFG->lock_factory = '\\local_delegateaccount\\tests\\deleting_lock_factory';
        tests\deleting_lock_factory::reset();
        $realid = (int)$this->users['real1']->id;
        $target = $this->getDataGenerator()->create_user();
        $count = $DB->count_records('local_delegateaccount');

        tests\deleting_lock_factory::$deleteonlock = (int)$target->id;
        try {
            manager::create_delegations([$realid], [(int)$target->id], ['notificationmode' => manager::NOTIFICATION_NEVER]);
            $this->fail('A delegation to an account deleted meanwhile was created.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_ineligibleuser', $exception->errorcode);
        }
        $this->assertSame($count, $DB->count_records('local_delegateaccount'));

        // Control: the same creation once the account is live again.
        $DB->set_field('user', 'deleted', 0, ['id' => $target->id]);
        tests\deleting_lock_factory::$requested = [];
        $this->assertSame(1, manager::create_delegations([$realid], [(int)$target->id], [
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]));
        $this->assertEqualsCanonicalizing(
            ['realuser_' . $realid, 'realuser_' . $target->id],
            tests\deleting_lock_factory::$requested
        );
    }

    /**
     * A privacy erasure removes the person's delegations and forgets what other nodes hold of them: the cached overrides,
     * the remembered sessions and the revision every node reads; the delegation of other people keeps all of it.
     */
    public function test_erasure_forgets_the_cached_overrides_and_sessions(): void {
        global $DB;

        $first = $this->id('real1', 'target1');
        $second = $this->id('real2', 'target2');
        $overrides = \cache::make('local_delegateaccount', 'overrides');
        $remembered = fn(int $id): bool => $DB->record_exists(manager::SESSIONS_TABLE, ['delegationid' => $id]);
        foreach ([$first, $second] as $id) {
            session_capabilities::get_overrides($id);
            $this->assertIsArray($overrides->get($id));
            $DB->insert_record(manager::SESSIONS_TABLE, (object)[
                'delegationid' => $id,
                'sid' => 'sid' . $id,
                'timecreated' => time(),
            ]);
            $this->assertTrue($remembered($id));
        }
        $revision = get_config('local_delegateaccount', session_capabilities::REVISION);

        \local_delegateaccount\local\user_cleanup::delete_user_data((int)$this->users['target1']->id);

        $this->assertFalse($DB->record_exists('local_delegateaccount', ['id' => $first]));
        $this->assertFalse($DB->record_exists('local_delegateaccount_caps', ['delegationid' => $first]));
        $this->assertFalse($overrides->get($first));
        $this->assertFalse($remembered($first));
        $this->assertNotSame($revision, get_config('local_delegateaccount', session_capabilities::REVISION));
        // Control: the delegation of other people keeps its row, its remembered session and its overrides.
        $this->assertTrue($DB->record_exists('local_delegateaccount', ['id' => $second]));
        $this->assertTrue($remembered($second));
        $this->assertSame(['moodle/user:editownprofile' => CAP_PROHIBIT], session_capabilities::get_overrides($second));
    }

    /**
     * The hook alone revokes before core marks the account deleted, so no page of the delegated session runs between
     * the two: the observer is not reached here.
     */
    public function test_the_hook_revokes_before_the_account_is_marked_deleted(): void {
        global $DB;

        $id = $this->id('real1', 'target1');
        $user = $DB->get_record('user', ['id' => $this->users['target1']->id]);
        // Control: the delegation is open before the hook runs.
        $this->assertSame(0, (int)$DB->get_field('local_delegateaccount', 'timerevoked', ['id' => $id]));

        \local_delegateaccount\hook\before_user_deleted::execute(new \core_user\hook\before_user_deleted($user));

        $this->assertSame(0, (int)$DB->get_field('user', 'deleted', ['id' => $user->id]));
        $this->assertNotSame(0, (int)$DB->get_field('local_delegateaccount', 'timerevoked', ['id' => $id]));
        $this->assertTrue($DB->record_exists('local_delegateaccount', ['id' => $id]));
    }

    /**
     * A delegation to an account deleted before its row could be removed no longer counts towards the per-person limit.
     */
    public function test_limit_ignores_delegations_to_deleted_accounts(): void {
        global $DB;

        set_config('maxdelegationsperuser', 1, 'local_delegateaccount');
        $realid = (int)$this->users['real1']->id;
        $other = (int)$this->users['target2']->id;

        // Control: while the first account exists, a second delegation passes the limit.
        $this->assertSame(
            get_string('error_maxdelegations', 'local_delegateaccount', 1),
            manager::get_delegation_limit_error([$realid => 1])
        );

        // The account is deleted without the plugin's cleanup, as an older deletion left it.
        $DB->set_field('user', 'deleted', 1, ['id' => $this->users['target1']->id]);
        $this->assertNull(manager::get_delegation_limit_error([$realid => 1]));
        $this->assertSame(1, manager::create_delegations([$realid], [$other], ['notificationmode' => manager::NOTIFICATION_NEVER]));
    }

    /**
     * After core deletes a party, both pages of the delegation show it as revoked with that person as deleted and the
     * other person by name.
     *
     * @param string $party Key of the person core deletes.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('party_provider')]
    public function test_delegation_pages_show_a_deleted_party_as_deleted(string $party): void {
        global $DB;

        $params = ['realuserid' => (int)$this->users['real1']->id, 'delegationid' => $this->id('real1', 'target1')];
        $names = ['real1' => 'ZqReal1 Person', 'target1' => 'ZqTarget1 Person'];
        $other = $party === 'real1' ? 'target1' : 'real1';

        // Control: while the account exists, both pages name both people.
        foreach (['delegation.php', 'activity.php'] as $page) {
            $html = $this->render_page($page, $params);
            $this->assertStringContainsString($names[$party], $html, $page);
            $this->assertStringContainsString($names[$other], $html, $page);
        }

        // Core keeps the names in the user row.
        delete_user($DB->get_record('user', ['id' => $this->users[$party]->id]));
        foreach (['delegation.php', 'activity.php'] as $page) {
            $html = $this->render_page($page, $params);
            $this->assertStringNotContainsString($names[$party], $html, $page);
            $this->assertStringContainsString($names[$other], $html, $page);
            $this->assertStringContainsString(get_string('delegation_unknown_user', 'local_delegateaccount'), $html, $page);
        }
        $html = $this->render_page('delegation.php', $params);
        $this->assertStringContainsString(get_string('delegation_status_revoked', 'local_delegateaccount'), $html);
    }

    /**
     * Runs one of the plugin's pages as the administrator and returns what it prints.
     *
     * @param string $page File name under pages/.
     * @param array $params Request parameters.
     * @return string The page.
     */
    private function render_page(string $page, array $params): string {
        // The page reads these globals at its top level.
        global $CFG, $DB, $OUTPUT, $PAGE, $SITE, $USER;

        require_once($CFG->libdir . '/adminlib.php');
        // The administration tree is kept for the request; build it again for the administrator.
        admin_get_root(true, false);
        $PAGE = new \moodle_page();
        $OUTPUT = new \bootstrap_renderer();
        $_GET = $params;
        ob_start();
        try {
            require($CFG->dirroot . '/local/delegateaccount/pages/' . $page);
        } finally {
            $html = ob_get_clean();
        }

        return $html;
    }

    /**
     * The delegation_revoked events a sink caught, by delegation, and closes it.
     *
     * @param \phpunit_event_sink $sink Event sink.
     * @return \local_delegateaccount\event\delegation_revoked[] Events by delegation identifier.
     */
    private function revocations(\phpunit_event_sink $sink): array {
        $events = [];
        foreach ($sink->get_events() as $event) {
            if ($event instanceof \local_delegateaccount\event\delegation_revoked) {
                $events[(int)$event->objectid] = $event;
            }
        }
        $sink->close();

        return $events;
    }

    /**
     * The current delegation between two people of the fixture.
     *
     * @param string $real Key of the authorised user.
     * @param string $target Key of the account.
     * @return int Delegation identifier.
     */
    private function id(string $real, string $target): int {
        return manager::get_current_delegation_id((int)$this->users[$real]->id, (int)$this->users[$target]->id);
    }
}
