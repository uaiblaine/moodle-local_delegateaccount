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

use core_external\external_api;
use local_delegateaccount\external\create_delegation;
use local_delegateaccount\external\create_delegations;
use local_delegateaccount\external\get_activity_list;
use local_delegateaccount\external\get_authorised_user_options;
use local_delegateaccount\external\get_delegated_account_options;
use local_delegateaccount\external\get_delegation_activity;
use local_delegateaccount\external\get_delegation_ids;
use local_delegateaccount\external\get_delegation_list;
use local_delegateaccount\external\get_delegations;
use local_delegateaccount\external\get_my_accounts;
use local_delegateaccount\external\get_real_users_for_delegated_accounts;
use local_delegateaccount\external\get_session_permissions;
use local_delegateaccount\external\get_user_delegations;
use local_delegateaccount\external\get_user_list;
use local_delegateaccount\external\revoke_delegations;
use local_delegateaccount\external\save_session_permissions;
use local_delegateaccount\external\update_delegations;
use local_delegateaccount\external\update_session_permissions;

/**
 * Tests the granular delegated-account external API.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\external\create_delegation::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\external\create_delegations::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\external\get_authorised_user_options::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\external\get_delegated_account_options::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\external\get_delegation_activity::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\external\get_delegations::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\external\get_real_users_for_delegated_accounts::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\external\get_user_delegations::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\external\revoke_delegations::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\external\update_delegations::class)]
final class delegation_api_test extends \advanced_testcase {
    /**
     * Verifies that every public function is backed by its own external class.
     */
    public function test_service_registry_uses_one_class_per_function(): void {
        $definitions = (static function (): array {
            require(__DIR__ . '/../db/services.php');

            return $functions;
        })();
        $expectedclasses = [
            'local_delegateaccount_get_delegations' => get_delegations::class,
            'local_delegateaccount_get_user_delegations' => get_user_delegations::class,
            'local_delegateaccount_get_real_users_for_delegated_accounts' => get_real_users_for_delegated_accounts::class,
            'local_delegateaccount_create_delegation' => create_delegation::class,
            'local_delegateaccount_create_delegations' => create_delegations::class,
            'local_delegateaccount_update_delegations' => update_delegations::class,
            'local_delegateaccount_revoke_delegations' => revoke_delegations::class,
            'local_delegateaccount_get_delegation_activity' => get_delegation_activity::class,
            'local_delegateaccount_get_delegated_account_options' => get_delegated_account_options::class,
            'local_delegateaccount_get_authorised_user_options' => get_authorised_user_options::class,
            'local_delegateaccount_get_user_list' => get_user_list::class,
            'local_delegateaccount_get_delegation_list' => get_delegation_list::class,
            'local_delegateaccount_get_delegation_ids' => get_delegation_ids::class,
            'local_delegateaccount_get_activity_list' => get_activity_list::class,
            'local_delegateaccount_get_my_accounts' => get_my_accounts::class,
            'local_delegateaccount_get_session_permissions' => get_session_permissions::class,
            'local_delegateaccount_save_session_permissions' => save_session_permissions::class,
            'local_delegateaccount_update_session_permissions' => update_session_permissions::class,
        ];

        $this->assertSame(array_keys($expectedclasses), array_keys($definitions));
        foreach ($expectedclasses as $functionname => $classname) {
            $this->assertSame($classname, $definitions[$functionname]['classname']);
            $this->assertSame('execute', $definitions[$functionname]['methodname']);
            $this->assertTrue(method_exists($classname, 'execute_parameters'));
            $this->assertTrue(method_exists($classname, 'execute'));
            $this->assertTrue(method_exists($classname, 'execute_returns'));
        }
    }

    /**
     * Creates one delegation through the scalar external contract idempotently.
     */
    public function test_create_delegation_supports_single_external_requests(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        $targetuser = $generator->create_user();
        $this->grant_capability($authoriseduser, 'local/delegateaccount:use');
        $start = time();

        $first = create_delegation::execute(
            (int)$authoriseduser->id,
            (int)$targetuser->id,
            $start,
            0,
            manager::NOTIFICATION_NEVER
        );
        $first = external_api::clean_returnvalue(create_delegation::execute_returns(), $first);
        $second = create_delegation::execute(
            (int)$authoriseduser->id,
            (int)$targetuser->id,
            $start,
            0,
            manager::NOTIFICATION_NEVER
        );
        $second = external_api::clean_returnvalue(create_delegation::execute_returns(), $second);

        $this->assertSame('created', $first['outcome']);
        $this->assertGreaterThan(0, $first['delegationid']);
        $this->assertSame((int)$authoriseduser->id, $first['realuserid']);
        $this->assertSame((int)$targetuser->id, $first['delegateduserid']);
        $this->assertSame('unchanged', $second['outcome']);
        $this->assertSame($first['delegationid'], $second['delegationid']);
        $this->assertSame(1, $DB->count_records('local_delegateaccount'));
    }

    /**
     * Requires the granular create capability for the singular external operation.
     */
    public function test_create_delegation_requires_create_capability(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $integrationuser = $generator->create_user();
        $authoriseduser = $generator->create_user();
        $targetuser = $generator->create_user();
        $this->grant_capability($integrationuser, 'local/delegateaccount:view');
        $this->setUser($integrationuser);

        $this->expectException(\required_capability_exception::class);
        create_delegation::execute(
            (int)$authoriseduser->id,
            (int)$targetuser->id,
            time()
        );
    }

    /**
     * Creates a user-by-account matrix idempotently and lists it in the authorised user's page of delegations.
     */
    public function test_create_and_list_delegations_are_idempotent(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        $targetuser = $generator->create_user();
        $this->grant_capability($authoriseduser, 'local/delegateaccount:use');
        $start = time();

        $first = create_delegations::execute(
            [(int)$authoriseduser->id],
            [(int)$targetuser->id],
            $start,
            0,
            manager::NOTIFICATION_NEVER
        );
        $first = external_api::clean_returnvalue(create_delegations::execute_returns(), $first);
        $second = create_delegations::execute(
            [(int)$authoriseduser->id],
            [(int)$targetuser->id],
            $start,
            0,
            manager::NOTIFICATION_NEVER
        );
        $second = external_api::clean_returnvalue(create_delegations::execute_returns(), $second);

        $this->assertSame(1, $first['createdcount']);
        $this->assertSame('created', $first['results'][0]['outcome']);
        $this->assertSame(0, $second['createdcount']);
        $this->assertSame('unchanged', $second['results'][0]['outcome']);

        $page = get_user_delegations::execute(
            (int)$authoriseduser->id,
            0,
            25,
            manager::STATUS_ACTIVE
        );
        $page = external_api::clean_returnvalue(get_user_delegations::execute_returns(), $page);
        $this->assertSame(1, $page['total']);
        $this->assertSame((int)$targetuser->id, $page['delegations'][0]['delegateduserid']);
        $this->assertSame(manager::STATUS_ACTIVE, $page['delegations'][0]['status']);
    }

    /**
     * Checks each service against its own action: a user with only the view capability can list but not revoke.
     */
    public function test_service_functions_enforce_independent_capabilities(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $integrationuser = $generator->create_user();
        $this->grant_capability($integrationuser, 'local/delegateaccount:view');
        $this->setUser($integrationuser);

        $page = get_delegations::execute();
        $this->assertArrayHasKey('total', $page);
        $this->assertArrayHasKey('delegations', $page);

        $this->expectException(\required_capability_exception::class);
        revoke_delegations::execute([1], true);
    }

    /**
     * Requires explicit acknowledgement for a destructive service call.
     */
    public function test_service_revocation_requires_confirmation(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->expectException(\invalid_parameter_exception::class);
        revoke_delegations::execute([1], false);
    }

    /**
     * Applies lifecycle updates and logical revocation through independent service functions.
     */
    public function test_service_updates_and_revokes_selected_delegation(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        $targetuser = $generator->create_user();
        $this->grant_capability($authoriseduser, 'local/delegateaccount:use');
        $start = time() - HOURSECS;

        $created = create_delegations::execute(
            [(int)$authoriseduser->id],
            [(int)$targetuser->id],
            $start,
            0,
            manager::NOTIFICATION_NEVER
        );
        $delegationid = (int)$created['results'][0]['delegationid'];
        $updated = update_delegations::execute(
            [$delegationid],
            (int)$authoriseduser->id,
            $start,
            time() + DAYSECS,
            manager::NOTIFICATION_NEVER
        );
        $updated = external_api::clean_returnvalue(update_delegations::execute_returns(), $updated);

        $this->assertSame(1, $updated['updatedcount']);
        $this->assertGreaterThan(0, (int)$DB->get_field('local_delegateaccount', 'timeend', [
            'id' => $delegationid,
        ]));

        $revoked = revoke_delegations::execute([$delegationid], true);
        $revoked = external_api::clean_returnvalue(revoke_delegations::execute_returns(), $revoked);
        $this->assertSame(1, $revoked['revokedcount']);
        $this->assertGreaterThan(0, (int)$DB->get_field('local_delegateaccount', 'timerevoked', [
            'id' => $delegationid,
        ]));
    }

    /**
     * The list of people names the first three accounts in use, and links to all of them when there are more.
     */
    public function test_user_list_links_to_every_account(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user(['firstname' => 'Jane', 'lastname' => 'Doe']);
        $this->grant_capability($authoriseduser, 'local/delegateaccount:use');
        $targets = [];
        for ($i = 0; $i < 5; $i++) {
            $targets[] = (int)$generator->create_user()->id;
        }
        create_delegations::execute([(int)$authoriseduser->id], $targets, time() - HOURSECS, 0, manager::NOTIFICATION_NEVER);

        $result = external_api::clean_returnvalue(
            get_user_list::execute_returns(),
            get_user_list::execute('authorised', 'Jane')
        );

        $this->assertCount(1, $result['rows']);
        $row = $result['rows'][0];
        $this->assertCount(3, $row['accounts']);
        $this->assertSame(2, $row['moreaccounts']);
        $this->assertSame(get_string('current_accounts_viewall', 'local_delegateaccount', 'Jane Doe'), $row['morelabel']);
        $this->assertStringEndsWith('/pages/delegations.php?realuserid=' . $authoriseduser->id, $row['url']);
    }

    /**
     * Rejects pages larger than the public contract permits.
     */
    public function test_service_rejects_oversized_pages(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->expectException(\invalid_parameter_exception::class);
        get_delegations::execute(0, 101);
    }

    /**
     * Applies the configured bulk-operation boundary to external creation matrices.
     */
    public function test_service_creation_respects_bulk_limit(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');
        set_config('maxbulkoperations', 1, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        $firsttarget = $generator->create_user();
        $secondtarget = $generator->create_user();
        $this->grant_capability($authoriseduser, 'local/delegateaccount:use');

        $this->expectException(\moodle_exception::class);
        create_delegations::execute(
            [(int)$authoriseduser->id],
            [(int)$firsttarget->id, (int)$secondtarget->id],
            time(),
            0,
            manager::NOTIFICATION_NEVER
        );
    }

    /**
     * Resolves single and multiple target accounts with outcome flags, business rules, and pagination.
     */
    public function test_get_real_users_for_delegated_accounts_filters_inactive_and_unauthorised(): void {
        global $CFG, $DB;

        require_once($CFG->libdir . '/upgradelib.php');

        $this->resetAfterTest();
        $this->setAdminUser();
        external_update_descriptions('local_delegateaccount');
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');
        $generator = $this->getDataGenerator();

        $target = $generator->create_user();
        $seconddelegatedtarget = $generator->create_user();
        $notdelegatedtarget = $generator->create_user();
        $suspendedtarget = $generator->create_user();
        $admintarget = $generator->create_user();

        $activefirst = $generator->create_user(['firstname' => 'Alice', 'lastname' => 'Alpha']);
        $activesecond = $generator->create_user(['firstname' => 'Bob', 'lastname' => 'Beta']);
        $adminrealuser = $generator->create_user(['firstname' => 'Carol', 'lastname' => 'Chief']);
        $scheduleduser = $generator->create_user();
        $expireduser = $generator->create_user();
        $revokeduser = $generator->create_user();
        $suspendeduser = $generator->create_user();
        $unauthoriseduser = $generator->create_user();

        foreach (
            [$activefirst, $activesecond, $scheduleduser, $expireduser, $revokeduser, $suspendeduser, $unauthoriseduser] as $user
        ) {
            $this->grant_capability($user, 'local/delegateaccount:use');
        }

        $originalsiteadmins = $CFG->siteadmins;
        $CFG->siteadmins = $originalsiteadmins . ',' . $adminrealuser->id;

        try {
            $now = time();
            manager::create_delegations(
                [(int)$activesecond->id, (int)$activefirst->id],
                [(int)$target->id, (int)$seconddelegatedtarget->id, (int)$suspendedtarget->id, (int)$admintarget->id],
                ['timestart' => $now - HOURSECS, 'timeend' => $now + HOURSECS]
            );
            // Site administrator is authorised without holding an explicit local/delegateaccount:use role.
            manager::create_delegations(
                [(int)$adminrealuser->id],
                [(int)$seconddelegatedtarget->id],
                ['timestart' => $now - HOURSECS, 'timeend' => $now + HOURSECS]
            );
            manager::create_delegations(
                [(int)$scheduleduser->id],
                [(int)$target->id],
                ['timestart' => $now + HOURSECS, 'timeend' => $now + (2 * HOURSECS)]
            );
            manager::create_delegations(
                [(int)$expireduser->id],
                [(int)$target->id],
                ['timestart' => $now - (2 * HOURSECS), 'timeend' => $now - HOURSECS]
            );
            manager::create_delegations([(int)$revokeduser->id], [(int)$target->id]);
            manager::revoke_delegations([manager::get_current_delegation_id((int)$revokeduser->id, (int)$target->id)]);

            manager::create_delegations([(int)$suspendeduser->id], [(int)$target->id]);
            $DB->set_field('user', 'suspended', 1, ['id' => $suspendeduser->id]);

            manager::create_delegations([(int)$unauthoriseduser->id], [(int)$target->id]);
            $unauthroleid = $DB->get_field(
                'role',
                'id',
                ['shortname' => 'delegateaccounttest' . $unauthoriseduser->id],
                MUST_EXIST
            );
            role_unassign($unauthroleid, $unauthoriseduser->id, \context_system::instance()->id);
            accesslib_clear_all_caches_for_unit_testing();

            $DB->set_field('user', 'suspended', 1, ['id' => $suspendedtarget->id]);
            // Target promoted to site administrator after creation becomes protected (RN-004).
            $CFG->siteadmins = $CFG->siteadmins . ',' . $admintarget->id;

            // 1. Invoking via Moodle's external dispatcher with a single account (omitting page/perpage defaults).
            $_POST['sesskey'] = sesskey();
            $dispatched = external_api::call_external_function(
                'local_delegateaccount_get_real_users_for_delegated_accounts',
                ['delegateduserids' => [(int)$target->id]]
            );
            $this->assertFalse($dispatched['error'], $dispatched['exception']->message ?? '');
            $single = $dispatched['data'];
            $this->assertSame(1, $single['total']);
            $this->assertCount(1, $single['accounts']);
            $this->assertSame((int)$target->id, $single['accounts'][0]['delegateduserid']);
            $this->assertTrue($single['accounts'][0]['isdelegated']);
            $this->assertSame('delegated', $single['accounts'][0]['outcome']);
            $this->assertSame([
                ['id' => (int)$activefirst->id, 'fullname' => fullname($activefirst)],
                ['id' => (int)$activesecond->id, 'fullname' => fullname($activesecond)],
            ], $single['accounts'][0]['realusers']);

            // 2. Single non-delegated account lookup.
            $notdelegated = get_real_users_for_delegated_accounts::execute([(int)$notdelegatedtarget->id]);
            $notdelegated = external_api::clean_returnvalue(
                get_real_users_for_delegated_accounts::execute_returns(),
                $notdelegated
            );
            $this->assertSame(1, $notdelegated['total']);
            $this->assertSame((int)$notdelegatedtarget->id, $notdelegated['accounts'][0]['delegateduserid']);
            $this->assertFalse($notdelegated['accounts'][0]['isdelegated']);
            $this->assertSame('notdelegated', $notdelegated['accounts'][0]['outcome']);
            $this->assertSame([], $notdelegated['accounts'][0]['realusers']);

            // 3. Privileged target account (RN-004): excluded when protectprivilegedtargets is enabled.
            $privileged = get_real_users_for_delegated_accounts::execute([(int)$admintarget->id]);
            $privileged = external_api::clean_returnvalue(get_real_users_for_delegated_accounts::execute_returns(), $privileged);
            $this->assertFalse($privileged['accounts'][0]['isdelegated']);
            $this->assertSame('notdelegated', $privileged['accounts'][0]['outcome']);
            $this->assertSame([], $privileged['accounts'][0]['realusers']);

            // 4. Multiple accounts via external dispatcher: deduplicates IDs, handles shared realusers & siteadmin realuser.
            $requested = [
                (int)$target->id,
                (int)$seconddelegatedtarget->id,
                (int)$notdelegatedtarget->id,
                (int)$suspendedtarget->id,
                (int)$target->id,
            ];
            $batchdispatched = external_api::call_external_function(
                'local_delegateaccount_get_real_users_for_delegated_accounts',
                ['delegateduserids' => $requested, 'page' => 0, 'perpage' => 2]
            );
            $this->assertDebuggingNotCalled();
            $this->assertFalse($batchdispatched['error']);
            $batchpage0 = $batchdispatched['data'];
            $this->assertSame(4, $batchpage0['total']);
            $this->assertCount(2, $batchpage0['accounts']);
            $this->assertSame((int)$target->id, $batchpage0['accounts'][0]['delegateduserid']);
            $this->assertSame(
                [(int)$activefirst->id, (int)$activesecond->id],
                array_column($batchpage0['accounts'][0]['realusers'], 'id')
            );
            $this->assertSame((int)$seconddelegatedtarget->id, $batchpage0['accounts'][1]['delegateduserid']);
            $this->assertTrue($batchpage0['accounts'][1]['isdelegated']);
            $this->assertSame('delegated', $batchpage0['accounts'][1]['outcome']);
            $this->assertSame(
                [(int)$activefirst->id, (int)$activesecond->id, (int)$adminrealuser->id],
                array_column($batchpage0['accounts'][1]['realusers'], 'id')
            );

            $batchpage1 = get_real_users_for_delegated_accounts::execute($requested, 1, 2);
            $batchpage1 = external_api::clean_returnvalue(get_real_users_for_delegated_accounts::execute_returns(), $batchpage1);
            $this->assertSame(4, $batchpage1['total']);
            $this->assertCount(2, $batchpage1['accounts']);
            $this->assertSame((int)$notdelegatedtarget->id, $batchpage1['accounts'][0]['delegateduserid']);
            $this->assertFalse($batchpage1['accounts'][0]['isdelegated']);
            $this->assertSame('notdelegated', $batchpage1['accounts'][0]['outcome']);
            $this->assertSame([], $batchpage1['accounts'][0]['realusers']);
            $this->assertSame((int)$suspendedtarget->id, $batchpage1['accounts'][1]['delegateduserid']);
            $this->assertFalse($batchpage1['accounts'][1]['isdelegated']);
            $this->assertSame('notdelegated', $batchpage1['accounts'][1]['outcome']);
            $this->assertSame([], $batchpage1['accounts'][1]['realusers']);

            // 5. Public integration endpoint is not exposed to browser core/ajax ($ajaxonly = true).
            $ajaxattempt = external_api::call_external_function(
                'local_delegateaccount_get_real_users_for_delegated_accounts',
                ['delegateduserids' => [(int)$target->id]],
                true
            );
            $this->assertTrue($ajaxattempt['error']);
            $this->assertSame('servicenotavailable', $ajaxattempt['exception']->errorcode);

            $empty = get_real_users_for_delegated_accounts::execute([]);
            $empty = external_api::clean_returnvalue(get_real_users_for_delegated_accounts::execute_returns(), $empty);
            $this->assertSame(['total' => 0, 'accounts' => []], $empty);
        } finally {
            unset($_POST['sesskey']);
            $CFG->siteadmins = $originalsiteadmins;
        }
    }

    /**
     * Enforces local/delegateaccount:view, accepts manage fallback, and honours explicit refusal.
     */
    public function test_get_real_users_for_delegated_accounts_requires_view_capability(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $caller = $generator->create_user();
        $viewer = $generator->create_user();
        $manageruser = $generator->create_user();
        $prohibitedmanager = $generator->create_user();
        $target = $generator->create_user();

        $this->grant_capability($viewer, 'local/delegateaccount:view');
        $this->grant_capability($manageruser, permission::MANAGE_CAPABILITY);
        $this->grant_capability($prohibitedmanager, permission::MANAGE_CAPABILITY);

        $context = \context_system::instance();
        $prohibitrole = create_role('Prohibit view role', 'prohibitviewtest', '');
        assign_capability('local/delegateaccount:view', CAP_PROHIBIT, $prohibitrole, $context->id, true);
        role_assign($prohibitrole, $prohibitedmanager->id, $context->id);
        accesslib_clear_all_caches_for_unit_testing();

        $this->setUser($viewer);
        $allowed = get_real_users_for_delegated_accounts::execute([(int)$target->id]);
        $this->assertSame(1, $allowed['total']);
        $this->assertSame('notdelegated', $allowed['accounts'][0]['outcome']);

        $this->setUser($manageruser);
        $allowedbymanage = get_real_users_for_delegated_accounts::execute([(int)$target->id]);
        $this->assertSame(1, $allowedbymanage['total']);

        $this->setUser($prohibitedmanager);
        try {
            get_real_users_for_delegated_accounts::execute([(int)$target->id]);
            $this->fail('Expected required_capability_exception when view is prohibited.');
        } catch (\required_capability_exception $exception) {
            $this->assertSame('nopermissions', $exception->errorcode);
        }

        $this->setUser($caller);
        $this->expectException(\required_capability_exception::class);
        get_real_users_for_delegated_accounts::execute([(int)$target->id]);
    }

    /**
     * A call names at most 1,000 accounts: one more is refused before anything is read.
     */
    public function test_get_real_users_for_delegated_accounts_bounds_the_accounts(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        // Control: 1,000 accounts are answered, a page at a time.
        $result = get_real_users_for_delegated_accounts::execute(range(1, 1000), 0, 10);
        $this->assertSame(1000, $result['total']);
        $this->assertCount(10, $result['accounts']);

        $this->expectException(\invalid_parameter_exception::class);
        get_real_users_for_delegated_accounts::execute(range(1, 1001), 0, 10);
    }

    /**
     * Names come back plain and without markup, as the other services return them: & is not escaped twice by the client, and
     * a tag does not fail the PARAM_TEXT return.
     */
    public function test_get_real_users_for_delegated_accounts_returns_plain_names(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $real = $generator->create_user(['firstname' => 'Ann & <b>Co</b>', 'lastname' => 'Lee']);
        $target = $generator->create_user();
        $this->grant_capability($real, 'local/delegateaccount:use');
        manager::create_delegations([(int)$real->id], [(int)$target->id]);

        $result = external_api::clean_returnvalue(
            get_real_users_for_delegated_accounts::execute_returns(),
            get_real_users_for_delegated_accounts::execute([(int)$target->id])
        );

        $this->assertSame('Ann & Co Lee', $result['accounts'][0]['realusers'][0]['fullname']);
    }

    /**
     * Rejects invalid pagination bounds and non-positive target identifiers.
     */
    public function test_get_real_users_for_delegated_accounts_validates_pagination_and_ids(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $invalidcalls = [
            static fn() => get_real_users_for_delegated_accounts::execute([1], -1, 25),
            static fn() => get_real_users_for_delegated_accounts::execute([1], 0, 0),
            static fn() => get_real_users_for_delegated_accounts::execute([1], 0, 101),
            static fn() => get_real_users_for_delegated_accounts::execute([0]),
            static fn() => get_real_users_for_delegated_accounts::execute([-5]),
        ];
        foreach ($invalidcalls as $call) {
            try {
                $call();
                $this->fail('Expected invalid_parameter_exception.');
            } catch (\invalid_parameter_exception $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
    }

    /**
     * Grants one system capability to a test user through an isolated role.
     *
     * @param \stdClass $user User receiving the capability.
     * @param string $capability Capability name.
     */
    private function grant_capability(\stdClass $user, string $capability): void {
        $context = \context_system::instance();
        $roleid = create_role(
            'Delegated account test role ' . $user->id,
            'delegateaccounttest' . $user->id,
            ''
        );
        assign_capability($capability, CAP_ALLOW, $roleid, $context->id, true);
        role_assign($roleid, $user->id, $context->id);
        accesslib_clear_all_caches_for_unit_testing();
    }
}
