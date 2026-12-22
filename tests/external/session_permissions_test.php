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

namespace local_delegateaccount\external;

use core_external\external_api;
use local_delegateaccount\manager;
use local_delegateaccount\session_capabilities;

/**
 * Tests for the web services of the session permissions.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\external\get_session_permissions::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\external\save_session_permissions::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\external\update_session_permissions::class)]
final class session_permissions_test extends \advanced_testcase {
    /**
     * Creates delegations from the administrator to some new accounts.
     *
     * @param int $count How many.
     * @return int[] Delegation identifiers.
     */
    private function create_delegations(int $count): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $targets = [];
        for ($i = 0; $i < $count; $i++) {
            $targets[] = (int)$this->getDataGenerator()->create_user()->id;
        }
        manager::create_delegations([get_admin()->id], $targets, ['notificationmode' => 'never']);

        return array_values(manager::get_current_delegation_ids([(int)get_admin()->id], $targets));
    }

    /**
     * A manager who may change session permissions but holds only some capabilities.
     *
     * @return \stdClass The user.
     */
    private function create_permissions_manager(): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        $system = \context_system::instance();
        foreach (['local/delegateaccount:managepermissions', 'local/delegateaccount:view'] as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, $system->id);
        }
        role_assign($roleid, $user->id, $system->id);

        return $user;
    }

    /**
     * A user who holds exactly the given capabilities at the system level.
     *
     * @param string[] $capabilities Capability names.
     * @return \stdClass The user.
     */
    private function create_user_holding(array $capabilities): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        $system = \context_system::instance();
        foreach ($capabilities as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, $system->id);
        }
        role_assign($roleid, $user->id, $system->id);

        return $user;
    }

    /**
     * The editor gets every capability and the overrides of the site and of the delegation.
     */
    public function test_get(): void {
        [$id] = $this->create_delegations(1);
        session_capabilities::update(0, ['moodle/user:update' => CAP_PROHIBIT]);
        session_capabilities::update($id, ['moodle/user:editownprofile' => CAP_PREVENT]);

        $result = external_api::clean_returnvalue(
            get_session_permissions::execute_returns(),
            get_session_permissions::execute($id)
        );

        $this->assertGreaterThan(100, count($result['capabilities']));
        $this->assertSame([['capability' => 'moodle/user:editownprofile', 'permission' => CAP_PREVENT]], $result['overrides']);
        $this->assertSame([['capability' => 'moodle/user:update', 'permission' => CAP_PROHIBIT]], $result['site']);
        $this->assertTrue($result['canedit']);
    }

    /**
     * Saving changes some overrides and says which the delegation has now.
     */
    public function test_save(): void {
        [$id] = $this->create_delegations(1);

        $returns = save_session_permissions::execute_returns();
        $result = external_api::clean_returnvalue($returns, save_session_permissions::execute($id, [
            ['capability' => 'moodle/user:editownprofile', 'permission' => CAP_PROHIBIT],
            ['capability' => 'moodle/user:update', 'permission' => CAP_INHERIT],
        ]));

        $this->assertSame(1, $result['changed']);
        $this->assertSame(['moodle/user:editownprofile' => CAP_PROHIBIT], session_capabilities::get_overrides($id));
    }

    /**
     * Without local/delegateaccount:managepermissions nothing can be changed, even by someone who manages delegations.
     */
    public function test_save_requires_capability(): void {
        [$id] = $this->create_delegations(1);
        $user = $this->getDataGenerator()->create_user();
        global $DB;

        $managerrole = (int)$DB->get_field('role', 'id', ['shortname' => 'manager']);
        role_assign($managerrole, $user->id, \context_system::instance()->id);
        $this->setUser($user);

        $this->expectException(\required_capability_exception::class);
        save_session_permissions::execute($id, [['capability' => 'moodle/user:update', 'permission' => CAP_PROHIBIT]]);
    }

    /**
     * A person who is not a site administrator can set Prohibit, but not Allow, on a capability they lack.
     */
    public function test_only_own_capabilities_can_be_allowed(): void {
        [$id] = $this->create_delegations(1);
        $this->setUser($this->create_permissions_manager());

        save_session_permissions::execute($id, [['capability' => 'moodle/site:config', 'permission' => CAP_PROHIBIT]]);
        $this->assertSame(['moodle/site:config' => CAP_PROHIBIT], session_capabilities::get_overrides($id));

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage('moodle/site:config');
        save_session_permissions::execute($id, [['capability' => 'moodle/site:config', 'permission' => CAP_ALLOW]]);
    }

    /**
     * Allowing gives a session a capability its account may not have, so only site administrators can do it.
     */
    public function test_only_administrators_can_allow(): void {
        [$id] = $this->create_delegations(1);
        $user = $this->create_permissions_manager();
        $roleid = (int)$this->getDataGenerator()->create_role();
        assign_capability('moodle/user:update', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $user->id, \context_system::instance()->id);
        $this->setUser($user);

        try {
            save_session_permissions::execute($id, [['capability' => 'moodle/user:update', 'permission' => CAP_ALLOW]]);
            $this->fail('A person who is not a site administrator allowed a capability.');
        } catch (\moodle_exception $exception) {
            $this->assertStringContainsString('moodle/user:update', $exception->getMessage());
        }

        $this->setAdminUser();
        save_session_permissions::execute($id, [['capability' => 'moodle/user:update', 'permission' => CAP_ALLOW]]);
        $this->assertSame(['moodle/user:update' => CAP_ALLOW], session_capabilities::get_overrides($id));
    }

    /**
     * Changing the site-wide overrides (delegation id 0) also requires moodle/site:config.
     */
    public function test_site_requires_config(): void {
        $this->create_delegations(1);
        $this->setUser($this->create_permissions_manager());

        $this->expectException(\required_capability_exception::class);
        save_session_permissions::execute(0, [['capability' => 'moodle/user:update', 'permission' => CAP_PROHIBIT]]);
    }

    /**
     * Many delegations change in one call, chosen one by one or as every one that matches the filters of a list.
     */
    public function test_bulk(): void {
        $ids = $this->create_delegations(4);

        $result = update_session_permissions::execute(
            ['delegationids' => [$ids[0], $ids[1]], 'all' => false, 'filters' => []],
            [['capability' => 'moodle/user:update', 'permission' => CAP_PREVENT]]
        );
        $this->assertSame(2, $result['count']);
        $this->assertSame([$ids[0] => 1, $ids[1] => 1], session_capabilities::count_overrides($ids));

        $result = update_session_permissions::execute(
            ['delegationids' => [], 'all' => true, 'filters' => ['realuserid' => 0, 'status' => '', 'search' => '']],
            [['capability' => 'moodle/user:update', 'permission' => CAP_INHERIT],
                ['capability' => 'moodle/user:editownprofile', 'permission' => CAP_PROHIBIT]]
        );
        $this->assertSame(4, $result['count']);
        $this->assertSame(array_fill_keys($ids, 1), session_capabilities::count_overrides($ids));
    }

    /**
     * Copying from one delegation to many follows the same rules.
     */
    public function test_bulk_copy(): void {
        $ids = $this->create_delegations(3);
        session_capabilities::update($ids[0], ['moodle/user:update' => CAP_ALLOW]);

        $result = update_session_permissions::execute(
            ['delegationids' => [$ids[1], $ids[2]], 'all' => false, 'filters' => []],
            [],
            $ids[0],
            true
        );

        $this->assertSame(2, $result['count']);
        $this->assertSame(['moodle/user:update' => CAP_ALLOW], session_capabilities::get_overrides($ids[2]));

        // Someone who is not a site administrator cannot copy an Allow.
        $this->setUser($this->create_permissions_manager());
        $this->expectException(\moodle_exception::class);
        update_session_permissions::execute(['delegationids' => [$ids[1]], 'all' => false, 'filters' => []], [], $ids[0], false);
    }

    /**
     * A revoked delegation is no source to copy from: the call is refused and the targets keep their overrides.
     */
    public function test_copy_requires_an_open_source(): void {
        [$source, $target] = $this->create_delegations(2);
        session_capabilities::update($source, ['moodle/user:update' => CAP_PREVENT]);
        session_capabilities::update($target, ['moodle/user:delete' => CAP_PREVENT]);
        $selection = ['delegationids' => [$target], 'all' => false, 'filters' => []];

        // Control: the open source is copied.
        $this->assertSame(1, update_session_permissions::execute($selection, [], $source, true)['count']);
        $this->assertSame(['moodle/user:update' => CAP_PREVENT], session_capabilities::get_overrides($target));

        session_capabilities::update($target, ['moodle/user:delete' => CAP_PREVENT]);
        $this->assertSame(1, manager::revoke_delegations([$source]));
        $before = session_capabilities::get_overrides($target);
        try {
            update_session_permissions::execute($selection, [], $source, true);
            $this->fail('A revoked source must be refused.');
        } catch (\dml_missing_record_exception) {
            $this->assertSame($before, session_capabilities::get_overrides($target));
        }
    }

    /**
     * Changing overrides is not a way to read delegations: the capability to view them is needed as well, on every route.
     */
    public function test_view_is_required_with_managepermissions(): void {
        global $DB;
        [$id, $other] = $this->create_delegations(2);
        session_capabilities::update($other, ['moodle/user:update' => CAP_PROHIBIT]);
        $everyone = ['delegationids' => [], 'all' => true, 'filters' => ['realuserid' => 0, 'status' => '', 'search' => '']];
        $prevent = [['capability' => 'moodle/user:update', 'permission' => CAP_PREVENT]];
        $user = $this->create_user_holding(['local/delegateaccount:managepermissions']);
        $this->setUser($user);

        $refusals = [
            fn() => save_session_permissions::execute($id, []),
            fn() => update_session_permissions::execute($everyone, $prevent),
            fn() => update_session_permissions::execute($everyone, [], $other, false),
        ];
        foreach ($refusals as $call) {
            try {
                $call();
                $this->fail('A person without the capability to view delegations reached them.');
            } catch (\required_capability_exception $exception) {
                $this->assertStringContainsString('View account delegations', $exception->getMessage());
            }
        }
        $this->assertSame([], session_capabilities::get_overrides($id));

        // Control: the same calls work once the person may view delegations.
        $viewer = $this->create_user_holding(['local/delegateaccount:managepermissions', 'local/delegateaccount:view']);
        $this->setUser($viewer);
        $result = save_session_permissions::execute($id, []);
        $this->assertSame(0, $result['changed']);
        $result = update_session_permissions::execute($everyone, $prevent);
        $this->assertSame(2, $result['count']);
        $this->assertSame(2, $DB->count_records('local_delegateaccount_caps', ['capability' => 'moodle/user:update']));
    }

    /**
     * A revoked delegation keeps its overrides: neither the single nor the bulk save writes to it.
     */
    public function test_revoked_delegations_are_not_written(): void {
        global $DB;
        [$open, $revoked] = $this->create_delegations(2);
        $DB->set_field('local_delegateaccount', 'activekey', $revoked, ['id' => $revoked]);
        $DB->set_field('local_delegateaccount', 'timerevoked', time(), ['id' => $revoked]);
        $change = [['capability' => 'moodle/user:update', 'permission' => CAP_PREVENT]];

        try {
            save_session_permissions::execute($revoked, $change);
            $this->fail('A revoked delegation was changed.');
        } catch (\dml_missing_record_exception $exception) {
            $this->assertSame([], session_capabilities::get_overrides($revoked));
        }
        $selection = ['delegationids' => [$open, $revoked], 'all' => false, 'filters' => []];
        $result = update_session_permissions::execute($selection, $change);
        $this->assertSame(1, $result['count']);
        $this->assertSame([], session_capabilities::get_overrides($revoked));

        // Control: the open one changed.
        $this->assertSame(['moodle/user:update' => CAP_PREVENT], session_capabilities::get_overrides($open));
        $this->assertSame(1, save_session_permissions::execute($open, [
            ['capability' => 'moodle/user:editownprofile', 'permission' => CAP_PREVENT],
        ])['changed']);
    }

    /**
     * A selection of every delegation counts only the open ones it reaches against the bulk limit: revoked delegations the
     * filters still list neither count nor are written, and one open delegation too many is refused with nothing written.
     */
    public function test_all_selection_is_bounded_by_the_open_delegations_it_reaches(): void {
        global $DB;
        [$first, $second, $revoked] = $this->create_delegations(3);
        $DB->set_field('local_delegateaccount', 'activekey', $revoked, ['id' => $revoked]);
        $DB->set_field('local_delegateaccount', 'timerevoked', time(), ['id' => $revoked]);
        $change = [['capability' => 'moodle/user:update', 'permission' => CAP_PREVENT]];
        $selection = ['delegationids' => [], 'all' => true, 'filters' => []];
        // The filters reach the revoked one too: only the open filter keeps it out of the count.
        $this->assertContains($revoked, \local_delegateaccount\local\listing::delegation_ids([]));

        set_config('maxbulkoperations', 2, 'local_delegateaccount');
        $this->assertSame(2, update_session_permissions::execute($selection, $change)['count']);
        $this->assertSame([], session_capabilities::get_overrides($revoked));

        // A third open delegation is one too many.
        $DB->set_field('local_delegateaccount', 'activekey', 0, ['id' => $revoked]);
        $DB->set_field('local_delegateaccount', 'timerevoked', 0, ['id' => $revoked]);
        try {
            update_session_permissions::execute($selection, [
                ['capability' => 'moodle/user:editownprofile', 'permission' => CAP_PREVENT],
            ]);
            $this->fail('A selection of every delegation went past the limit.');
        } catch (\moodle_exception $exception) {
            $this->assertSame([], session_capabilities::get_overrides($revoked));
            $this->assertSame(['moodle/user:update' => CAP_PREVENT], session_capabilities::get_overrides($first));
            $this->assertSame(['moodle/user:update' => CAP_PREVENT], session_capabilities::get_overrides($second));
        }
    }

    /**
     * A bulk change reaches at most the site's limit of delegations, and a list of changes has a bound of its own.
     */
    public function test_bulk_is_bounded(): void {
        $ids = $this->create_delegations(3);
        $change = [['capability' => 'moodle/user:update', 'permission' => CAP_PREVENT]];
        $selection = ['delegationids' => $ids, 'all' => false, 'filters' => []];

        set_config('maxbulkoperations', 2, 'local_delegateaccount');
        try {
            update_session_permissions::execute($selection, $change);
            $this->fail('A bulk change went past the limit.');
        } catch (\moodle_exception $exception) {
            $this->assertSame([], session_capabilities::count_overrides($ids));
        }
        $selection['delegationids'] = [$ids[0], $ids[1]];
        $this->assertSame(2, update_session_permissions::execute($selection, $change)['count']);

        // Changes: no more entries than there are capabilities (names are validated, so the excess is repeated names).
        $limit = count(get_all_capabilities());
        $entries = array_fill(0, $limit, ['capability' => 'moodle/user:editownprofile', 'permission' => CAP_INHERIT]);
        $this->assertSame(0, update_session_permissions::execute($selection, $entries)['count']);
        $entries[] = ['capability' => 'moodle/user:editownprofile', 'permission' => CAP_INHERIT];
        $before = session_capabilities::count_overrides($ids);
        try {
            update_session_permissions::execute($selection, $entries);
            $this->fail('A list of changes longer than the capabilities was accepted.');
        } catch (\invalid_parameter_exception $exception) {
            $this->assertSame($before, session_capabilities::count_overrides($ids));
        }
    }

    /**
     * An explicit selection past the limit is refused by its size, before any delegation is looked up: ids that do not
     * exist count as much as the ones that do.
     */
    public function test_explicit_selection_is_bounded_before_it_is_resolved(): void {
        $ids = $this->create_delegations(2);
        $change = [['capability' => 'moodle/user:update', 'permission' => CAP_PREVENT]];
        set_config('maxbulkoperations', 2, 'local_delegateaccount');

        // Control: two ids pass.
        $selection = ['delegationids' => $ids, 'all' => false, 'filters' => []];
        $this->assertSame(2, update_session_permissions::execute($selection, $change)['count']);

        // Three that do not exist: refused by the limit, not let through as an empty selection.
        $selection['delegationids'] = [987654, 987655, 987656];
        try {
            update_session_permissions::execute($selection, $change);
            $this->fail('A selection past the limit was resolved.');
        } catch (\moodle_exception $exception) {
            $this->assertSame(
                get_string('generalexceptionmessage', 'error', get_string('error_maxbulkoperations', 'local_delegateaccount', 2)),
                $exception->getMessage()
            );
        }
    }

    /**
     * The editor is told it may not edit a revoked delegation.
     */
    public function test_a_revoked_delegation_cannot_be_edited(): void {
        [$open, $revoked] = $this->create_delegations(2);
        $this->assertTrue(get_session_permissions::execute($open)['canedit']);
        $this->assertSame(1, manager::revoke_delegations([$revoked]));
        $this->assertFalse(get_session_permissions::execute($revoked)['canedit']);
        $this->assertTrue(get_session_permissions::execute($open)['canedit']);
    }

    /**
     * Lifting a restriction of the site for a delegation is refused until it is confirmed, when saving, changing many
     * delegations at once or copying; a change the site's Prohibit outranks asks for nothing, since it lifts nothing.
     */
    public function test_weakening_the_site_needs_confirmation(): void {
        $ids = $this->create_delegations(3);
        session_capabilities::update(0, [
            'moodle/course:update' => CAP_PREVENT,
            'moodle/user:viewalldetails' => CAP_PROHIBIT,
        ]);
        $allow = [['capability' => 'moodle/course:update', 'permission' => CAP_ALLOW]];

        try {
            save_session_permissions::execute($ids[0], $allow);
            $this->fail('Lifting a Prevent of the site must be confirmed.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_weakensite', $exception->errorcode);
            $this->assertStringContainsString('moodle/course:update', $exception->getMessage());
        }
        $this->assertSame([], session_capabilities::get_overrides($ids[0]));

        // Control: confirmed, it is saved.
        save_session_permissions::execute($ids[0], $allow, true);
        $this->assertSame(['moodle/course:update' => CAP_ALLOW], session_capabilities::get_overrides($ids[0]));

        // A change that keeps the restriction, or that a Prohibit of the site outranks, needs nothing more.
        save_session_permissions::execute($ids[1], [
            ['capability' => 'moodle/course:update', 'permission' => CAP_PROHIBIT],
            ['capability' => 'moodle/user:viewalldetails', 'permission' => CAP_ALLOW],
        ]);
        $this->assertSame(CAP_PROHIBIT, session_capabilities::get_effective_permissions($ids[1])['moodle/user:viewalldetails']);

        $selection = ['delegationids' => [$ids[1], $ids[2]], 'all' => false, 'filters' => []];
        try {
            update_session_permissions::execute($selection, $allow);
            $this->fail('Lifting a Prevent of the site for many delegations must be confirmed.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_weakensite', $exception->errorcode);
        }
        try {
            update_session_permissions::execute($selection, [], $ids[0]);
            $this->fail('Copying a weaker override must be confirmed.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_weakensite', $exception->errorcode);
        }
        $this->assertSame(CAP_PROHIBIT, session_capabilities::get_overrides($ids[1])['moodle/course:update']);
        $this->assertSame(2, update_session_permissions::execute($selection, [], $ids[0], false, true)['count']);
        $this->assertSame(['moodle/course:update' => CAP_ALLOW], session_capabilities::get_overrides($ids[2]));
    }
}
