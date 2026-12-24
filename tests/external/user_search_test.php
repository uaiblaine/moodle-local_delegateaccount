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
 * Tests that the searches of people in the manager match the full name and only the identity fields the searcher sees.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\manager::class)]
final class user_search_test extends \advanced_testcase {
    /** @var \stdClass Authorised user. */
    private \stdClass $realuser;

    /** @var \stdClass Account delegated to the authorised user. */
    private \stdClass $target;

    /** @var \stdClass Account not delegated yet. */
    private \stdClass $candidate;

    /**
     * Creates people whose username, email and ID number share no fragment with any name.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');

        $generator = $this->getDataGenerator();
        $this->realuser = $generator->create_user([
            'firstname' => 'Ada', 'lastname' => 'Real', 'username' => 'zqrealuser', 'email' => 'zqreal@example.com',
        ]);
        $this->target = $generator->create_user([
            'firstname' => 'Bea', 'lastname' => 'Target', 'username' => 'zqtarget', 'email' => 'zqtargetmail@example.com',
            'idnumber' => 'ZQID77',
        ]);
        $this->candidate = $generator->create_user([
            'firstname' => 'Cid', 'lastname' => 'Candidate', 'username' => 'zqcandidate', 'email' => 'zqcandmail@example.com',
        ]);
        $system = \context_system::instance();
        $roleid = $generator->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, $system->id, true);
        role_assign($roleid, $this->realuser->id, $system->id);
        accesslib_clear_all_caches_for_unit_testing();
        manager::create_delegations([(int)$this->realuser->id], [(int)$this->target->id], [
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);
    }

    /**
     * With no identity field shown, a search by username, email or ID number finds nobody and a search by name still
     * does; once the fields are shown, the same searches find the people.
     */
    public function test_searches_match_only_the_identity_fields_shown(): void {
        set_config('showuseridentity', '');
        $this->assertSame([], $this->candidates('zqcandmail'));
        $this->assertSame([], $this->authorised('zqrealuser'));
        $this->assertSame([], $this->delegations('zqtargetmail'));
        $this->assertSame([], $this->delegations('ZQID77'));
        // The name is always searched.
        $this->assertSame([(int)$this->candidate->id], $this->candidates('Candidate'));
        $this->assertSame([(int)$this->realuser->id], $this->authorised('Ada Real'));
        $this->assertCount(1, $this->delegations('Target'));

        // Control: the same searches once core shows those fields.
        set_config('showuseridentity', 'username,email,idnumber');
        $this->assertSame([(int)$this->candidate->id], $this->candidates('zqcandmail'));
        $this->assertSame([(int)$this->realuser->id], $this->authorised('zqrealuser'));
        $this->assertCount(1, $this->delegations('zqtargetmail'));
        $this->assertCount(1, $this->delegations('ZQID77'));
    }

    /**
     * A name core did not clean (written by an import) does not fail the services that return names: it comes as plain text.
     */
    public function test_a_name_with_an_angle_bracket_does_not_fail_the_services(): void {
        global $DB;

        foreach ([$this->realuser, $this->target, $this->candidate] as $user) {
            $DB->set_field('user', 'lastname', 'Silva <b', ['id' => $user->id]);
        }
        $names = fn(string $name, array $args): array => array_column($this->call($name, $args)['data'] ?? [], 'name', 'id');

        $options = $names('local_delegateaccount_get_authorised_user_options', ['query' => 'Ada']);
        $this->assertSame([(int)$this->realuser->id => 'Ada Silva'], array_map('trim', $options));
        $options = $names('local_delegateaccount_get_delegated_account_options', ['query' => 'Cid']);
        $this->assertSame([(int)$this->candidate->id => 'Cid Silva'], array_map('trim', $options));

        $calls = [
            'local_delegateaccount_get_delegations' => [],
            'local_delegateaccount_get_user_delegations' => ['realuserid' => (int)$this->realuser->id],
        ];
        foreach ($calls as $name => $args) {
            $response = $this->call($name, $args);
            $this->assertFalse($response['error'], $name);
            $this->assertCount(1, $response['data']['delegations'], $name);
            $this->assertSame('Ada Silva', trim($response['data']['delegations'][0]['realuserfullname']), $name);
            $this->assertSame('Bea Silva', trim($response['data']['delegations'][0]['delegateduserfullname']), $name);
        }
    }

    /**
     * The accounts the delegated account options service finds.
     *
     * @param string $query Search.
     * @return int[] User identifiers.
     */
    private function candidates(string $query): array {
        return $this->ids('local_delegateaccount_get_delegated_account_options', ['query' => $query]);
    }

    /**
     * The people the authorised user options service finds.
     *
     * @param string $query Search.
     * @return int[] User identifiers.
     */
    private function authorised(string $query): array {
        return $this->ids('local_delegateaccount_get_authorised_user_options', ['query' => $query]);
    }

    /**
     * The delegations the get_delegations service finds.
     *
     * @param string $search Search.
     * @return array Delegations.
     */
    private function delegations(string $search): array {
        $response = $this->call('local_delegateaccount_get_delegations', ['search' => $search]);
        $this->assertFalse($response['error']);

        return $response['data']['delegations'];
    }

    /**
     * Calls an options service and returns the identifiers it lists.
     *
     * @param string $name Function name.
     * @param array $args Arguments.
     * @return int[] User identifiers.
     */
    private function ids(string $name, array $args): array {
        $response = $this->call($name, $args);
        $this->assertFalse($response['error']);

        return array_map(static fn(array $option): int => (int)$option['id'], $response['data']);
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
