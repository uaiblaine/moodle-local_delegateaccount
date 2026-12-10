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

namespace local_delegateaccount\external;

use core_external\external_api;
use local_delegateaccount\manager;

/**
 * Tests of the rules every creation and change of a delegation meets, through the external functions.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(delegation_service::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(list_service::class)]
final class delegation_guards_test extends \advanced_testcase {
    /** @var \stdClass Authorised user. */
    private \stdClass $realuser;

    /** @var \stdClass[] Accounts that may be delegated. */
    private array $targets = [];

    /**
     * Creates an authorised user and three accounts, as the administrator.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');

        $generator = $this->getDataGenerator();
        $this->realuser = $generator->create_user();
        for ($i = 0; $i < 3; $i++) {
            $this->targets[] = $generator->create_user();
        }
        $system = \context_system::instance();
        $roleid = $generator->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, $system->id, true);
        role_assign($roleid, $this->realuser->id, $system->id);
        accesslib_clear_all_caches_for_unit_testing();
    }

    /**
     * A negative end, or a start that is not positive, is refused by creation and by a change of dates, with
     * nothing written; a real end date is accepted by both.
     */
    public function test_times_out_of_range_are_refused(): void {
        global $DB;

        // The setting a negative end used to slip past.
        set_config('allowopenended', 0, 'local_delegateaccount');
        $target = (int)$this->targets[0]->id;
        $now = time();

        $past = manager::MAX_TIME + 1;
        $periods = [[$now, -1], [-1, $now + HOURSECS], [0, $now + HOURSECS], [$now, $past], [$past, $past + 1]];
        foreach ($periods as [$timestart, $timeend]) {
            $response = $this->call('local_delegateaccount_create_delegations', [
                'realuserids' => [(int)$this->realuser->id],
                'delegateduserids' => [$target],
                'timestart' => $timestart,
                'timeend' => $timeend,
            ]);
            $this->assertTrue($response['error'], "$timestart, $timeend");
            $this->assertSame('error_invalidtime', $response['exception']->errorcode);
            $this->assertSame(0, $DB->count_records('local_delegateaccount'));
        }

        // Control: the same request with an end date after the start creates the delegation.
        $response = $this->call('local_delegateaccount_create_delegations', [
            'realuserids' => [(int)$this->realuser->id],
            'delegateduserids' => [$target],
            'timestart' => $now,
            'timeend' => $now + HOURSECS,
        ]);
        $this->assertFalse($response['error']);
        $this->assertSame(1, $response['data']['createdcount']);
        $id = manager::get_current_delegation_id((int)$this->realuser->id, $target);

        foreach ([[$now, -1], [-1, $now + HOURSECS]] as [$timestart, $timeend]) {
            $response = $this->call('local_delegateaccount_update_delegations', [
                'delegationids' => [$id],
                'realuserid' => (int)$this->realuser->id,
                'timestart' => $timestart,
                'timeend' => $timeend,
            ]);
            $this->assertTrue($response['error'], "$timestart, $timeend");
            $this->assertSame('error_invalidtime', $response['exception']->errorcode);
            $this->assertSame($now + HOURSECS, (int)$DB->get_field('local_delegateaccount', 'timeend', ['id' => $id]));
        }

        // Control: a later end date is a valid change.
        $response = $this->call('local_delegateaccount_update_delegations', [
            'delegationids' => [$id],
            'realuserid' => (int)$this->realuser->id,
            'timestart' => $now,
            'timeend' => $now + DAYSECS,
        ]);
        $this->assertFalse($response['error']);
        $this->assertSame($now + DAYSECS, (int)$DB->get_field('local_delegateaccount', 'timeend', ['id' => $id]));
    }

    /**
     * The bulk limit counts every pair asked for, the existing ones included, before anything is built from them.
     */
    public function test_bulk_limit_counts_every_requested_pair(): void {
        global $DB;

        set_config('maxbulkoperations', 2, 'local_delegateaccount');
        $ids = array_map(static fn(\stdClass $user): int => (int)$user->id, $this->targets);
        manager::create_delegations([(int)$this->realuser->id], [$ids[0], $ids[1]], [
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);

        // Three pairs asked for, though only one of them is new.
        $response = $this->call('local_delegateaccount_create_delegations', [
            'realuserids' => [(int)$this->realuser->id],
            'delegateduserids' => $ids,
            'timestart' => time(),
        ]);
        $this->assertTrue($response['error']);
        $this->assertSame('error_maxbulkoperations', $response['exception']->errorcode);
        $this->assertSame(2, $DB->count_records('local_delegateaccount'));

        // Control: two pairs asked for, within the limit.
        $response = $this->call('local_delegateaccount_create_delegations', [
            'realuserids' => [(int)$this->realuser->id],
            'delegateduserids' => [$ids[1], $ids[2]],
            'timestart' => time(),
        ]);
        $this->assertFalse($response['error']);
        $this->assertSame(1, $response['data']['createdcount']);
        $outcomes = array_column($response['data']['results'], 'outcome', 'delegateduserid');
        $this->assertSame(['unchanged', 'created'], [$outcomes[$ids[1]], $outcomes[$ids[2]]]);
    }

    /**
     * A list refuses a page size below one, which its queries would read as no limit, and accepts one.
     */
    public function test_lists_refuse_a_page_size_below_one(): void {
        $id = (int)$this->create_delegation((int)$this->targets[0]->id);
        $functions = [
            'local_delegateaccount_get_delegation_list' => ['filters' => []],
            'local_delegateaccount_get_user_list' => [],
            'local_delegateaccount_get_my_accounts' => [],
            'local_delegateaccount_get_activity_list' => ['delegationid' => $id],
        ];

        foreach ($functions as $name => $args) {
            $response = $this->call($name, $args + ['perpage' => 0]);
            $this->assertTrue($response['error'], $name);
            $this->assertSame('invalidparameter', $response['exception']->errorcode, $name);

            // Control: one row per page.
            $response = $this->call($name, $args + ['perpage' => 1]);
            $this->assertFalse($response['error'], $name . ': ' . ($response['exception']->message ?? ''));
        }
    }

    /**
     * A page whose offset overflows an integer is refused by every list, which would otherwise hand a float to array_slice().
     */
    public function test_lists_refuse_a_page_whose_offset_overflows(): void {
        $id = (int)$this->create_delegation((int)$this->targets[0]->id);
        $functions = [
            'local_delegateaccount_get_delegation_list' => ['filters' => []],
            'local_delegateaccount_get_user_list' => [],
            'local_delegateaccount_get_my_accounts' => [],
            'local_delegateaccount_get_activity_list' => ['delegationid' => $id],
            'local_delegateaccount_get_real_users_for_delegated_accounts' => ['delegateduserids' => [(int)$this->targets[0]->id]],
        ];

        foreach ($functions as $name => $args) {
            $response = $this->call($name, $args + ['page' => PHP_INT_MAX, 'perpage' => 25]);
            $this->assertTrue($response['error'], $name);
            $this->assertSame('invalidparameter', $response['exception']->errorcode, $name);

            // Control: an ordinary page is accepted.
            $response = $this->call($name, $args + ['page' => 1, 'perpage' => 25]);
            $this->assertFalse($response['error'], $name . ': ' . ($response['exception']->message ?? ''));
        }
    }

    /**
     * A creation or a change of dates for an authorised user whose lock another write holds is refused with nothing
     * written; once it is released, both are accepted.
     */
    public function test_writes_wait_for_the_lock_of_the_authorised_user(): void {
        global $CFG, $DB;

        // The database's own locks are re-entrant within one connection, so the test holds a record lock instead.
        $CFG->lock_factory = '\\core\\lock\\db_record_lock_factory';
        $id = (int)$this->create_delegation((int)$this->targets[0]->id);
        $before = $DB->get_records('local_delegateaccount', null, 'id');
        $factory = \core\lock\lock_config::get_lock_factory('local_delegateaccount');
        $lock = $factory->get_lock('realuser_' . $this->realuser->id, 0);
        $this->assertNotFalse($lock);

        $create = $this->call('local_delegateaccount_create_delegations', [
            'realuserids' => [(int)$this->realuser->id],
            'delegateduserids' => [(int)$this->targets[1]->id],
            'timestart' => time(),
        ]);
        $update = $this->call('local_delegateaccount_update_delegations', [
            'delegationids' => [$id],
            'realuserid' => (int)$this->realuser->id,
            'timestart' => time(),
            'timeend' => time() + DAYSECS,
        ]);
        foreach ([$create, $update] as $response) {
            $this->assertTrue($response['error']);
            $this->assertSame('error_locktimeout', $response['exception']->errorcode);
        }
        $this->assertEquals($before, $DB->get_records('local_delegateaccount', null, 'id'));

        // Control: the same calls once the lock is free.
        $lock->release();
        $create = $this->call('local_delegateaccount_create_delegations', [
            'realuserids' => [(int)$this->realuser->id],
            'delegateduserids' => [(int)$this->targets[1]->id],
            'timestart' => time(),
        ]);
        $update = $this->call('local_delegateaccount_update_delegations', [
            'delegationids' => [$id],
            'realuserid' => (int)$this->realuser->id,
            'timestart' => time(),
            'timeend' => time() + DAYSECS,
        ]);
        $this->assertFalse($create['error']);
        $this->assertSame(1, $create['data']['createdcount']);
        $this->assertFalse($update['error']);
        $this->assertSame(1, $update['data']['updatedcount']);
    }

    /**
     * A revocation of an authorised user's delegation waits for the lock the writes of that user take, and is refused
     * with nothing written while another write holds it; once it is released, the revocation is accepted.
     */
    public function test_revocation_waits_for_the_lock_of_the_authorised_user(): void {
        global $CFG, $DB;

        // The database's own locks are re-entrant within one connection, so the test holds a record lock instead.
        $CFG->lock_factory = '\\core\\lock\\db_record_lock_factory';
        $id = $this->create_delegation((int)$this->targets[0]->id);
        $before = $DB->get_records('local_delegateaccount', null, 'id');
        $factory = \core\lock\lock_config::get_lock_factory('local_delegateaccount');
        $lock = $factory->get_lock('realuser_' . $this->realuser->id, 0);
        $this->assertNotFalse($lock);

        try {
            manager::revoke_delegations([$id]);
            $this->fail('The revocation went ahead while the lock was held.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_locktimeout', $exception->errorcode);
        }
        $this->assertEquals($before, $DB->get_records('local_delegateaccount', null, 'id'));
        $this->assertSame(0, (int)$DB->get_field('local_delegateaccount', 'activekey', ['id' => $id]));

        // Control: the same call once the lock is free.
        $lock->release();
        $this->assertSame(1, manager::revoke_delegations([$id]));
        $this->assertSame($id, (int)$DB->get_field('local_delegateaccount', 'activekey', ['id' => $id]));
    }

    /**
     * Creates a current delegation from the authorised user to an account.
     *
     * @param int $targetid Account identifier.
     * @return int Delegation identifier.
     */
    private function create_delegation(int $targetid): int {
        manager::create_delegations([(int)$this->realuser->id], [$targetid], [
            'timestart' => time() - HOURSECS,
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);

        return manager::get_current_delegation_id((int)$this->realuser->id, $targetid);
    }

    /**
     * Calls an external function through core's door, with a valid session key.
     *
     * @param string $name Function name.
     * @param array $args Arguments.
     * @return array The response of external_api::call_external_function().
     */
    private function call(string $name, array $args): array {
        $_POST['sesskey'] = sesskey();

        return external_api::call_external_function($name, $args);
    }
}
