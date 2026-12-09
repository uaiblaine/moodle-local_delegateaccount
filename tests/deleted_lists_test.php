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

use local_delegateaccount\local\listing;
use local_delegateaccount\output\exporter;

/**
 * Tests that the lists keep the delegations of a deleted person as history, without the person, and that the pickers of
 * people never offer a deleted account.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\local\listing::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\output\exporter::class)]
final class deleted_lists_test extends \advanced_testcase {
    /** @var \stdClass[] People by key: real, target, otherreal, othertarget. */
    private array $users = [];

    /**
     * Two delegations between four people.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $names = ['real' => 'Zqreal', 'target' => 'Zqtarget', 'otherreal' => 'Zqotherreal', 'othertarget' => 'Zqothertarget'];
        foreach ($names as $key => $firstname) {
            $this->users[$key] = $generator->create_user([
                'firstname' => $firstname,
                'lastname' => 'Person',
                'email' => strtolower($firstname) . '@example.com',
            ]);
        }
        $roleid = $generator->create_role();
        $system = \context_system::instance();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, $system->id, true);
        foreach (['real', 'otherreal'] as $key) {
            role_assign($roleid, $this->users[$key]->id, $system->id);
        }
        accesslib_clear_all_caches_for_unit_testing();
        foreach ([['real', 'target'], ['otherreal', 'othertarget']] as [$real, $target]) {
            manager::create_delegations([(int)$this->users[$real]->id], [(int)$this->users[$target]->id], [
                'notificationmode' => manager::NOTIFICATION_NEVER,
            ]);
        }
    }

    /**
     * The two sides of a delegation.
     *
     * @return array Key of the person core deletes.
     */
    public static function party_provider(): array {
        return [
            'the authorised user' => ['real'],
            'the delegated account' => ['target'],
        ];
    }

    /**
     * Ids of the delegations of a listing result.
     *
     * @param array $result Result of listing::delegations().
     * @return int[] Delegation identifiers, sorted.
     */
    private function ids(array $result): array {
        $ids = array_map(fn(\stdClass $row): int => (int)$row->id, $result['rows']);
        sort($ids);

        return $ids;
    }

    /**
     * Both lists of delegations keep the row of a deleted person, revoked, with the person as deleted and every other person by
     * name; the pages of a person and the counts keep it too.
     *
     * @param string $party Key of the person core deletes.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('party_provider')]
    public function test_lists_keep_the_delegation_of_a_deleted_person(string $party): void {
        global $DB;

        $real = (int)$this->users['real']->id;
        $id = manager::get_current_delegation_id($real, (int)$this->users['target']->id);
        $other = $party === 'real' ? 'target' : 'real';
        $unknown = get_string('delegation_unknown_user', 'local_delegateaccount');

        // Control: before the deletion the row is listed with both names and is active.
        $before = listing::delegations(['realuserid' => 0], 'account', 'asc', 0, 20);
        $this->assertContains($id, $this->ids($before));

        delete_user($DB->get_record('user', ['id' => $this->users[$party]->id]));

        foreach ([['realuserid' => 0], ['realuserid' => $real]] as $filters) {
            $result = listing::delegations($filters, 'account', 'asc', 0, 20);
            $this->assertContains($id, $this->ids($result), json_encode($filters));
            $this->assertSame(1 + (int)empty($filters['realuserid']), $result['total'], json_encode($filters));
            $this->assertSame($result['total'], $result['counts']['all']);
            $row = array_values(array_filter($result['rows'], fn(\stdClass $row): bool => (int)$row->id === $id))[0];
            $this->assertSame(manager::STATUS_REVOKED, manager::get_delegation_status($row));
            $exported = exporter::delegation_row($row, 0, 0);
            $json = json_encode($exported);
            $this->assertStringNotContainsString($this->users[$party]->firstname, $json);
            $this->assertStringNotContainsString($this->users[$party]->email, $json);
            $this->assertSame($unknown, $exported[$party === 'real' ? 'realuser' : 'delegateduser']['fullname']);
            $this->assertSame('', $exported[$party === 'real' ? 'realuser' : 'delegateduser']['email']);
            $this->assertSame('', $exported[$party === 'real' ? 'realuser' : 'delegateduser']['imageurl']);
            $this->assertStringContainsString($this->users[$other]->firstname, $json);
            // The deleted person has no link to a profile; the live one keeps theirs.
            $this->assertSame('', $exported[$party === 'real' ? 'realuser' : 'delegateduser']['profileurl']);
            $this->assertNotSame('', $exported[$party === 'real' ? 'delegateduser' : 'realuser']['profileurl']);
        }

        // The page of the web services.
        $page = manager::get_delegations_page(0, 20);
        $record = array_values(array_filter($page['delegations'], fn(\stdClass $row): bool => (int)$row->id === $id))[0];
        $this->assertSame($unknown, $record->{$party === 'real' ? 'realuserfullname' : 'delegateduserfullname'});
        $this->assertStringContainsString(
            $this->users[$other]->firstname,
            $record->{$party === 'real' ? 'delegateduserfullname' : 'realuserfullname'}
        );
        $this->assertSame(2, $page['total']);
    }

    /**
     * A search never matches what is stored of a deleted person, by name or by an identity field; the same search finds the
     * person while the account exists, and the other delegation is still found by its own people.
     *
     * @param string $party Key of the person core deletes.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('party_provider')]
    public function test_search_does_not_match_a_deleted_person(string $party): void {
        global $DB;

        set_config('showuseridentity', 'email');
        $name = $this->users[$party]->firstname;
        $email = $this->users[$party]->email;
        $found = fn(string $search): array => [
            $this->ids(listing::delegations(['realuserid' => 0, 'search' => $search], 'account', 'asc', 0, 20)),
            array_map(
                fn(\stdClass $row): int => (int)$row->id,
                manager::get_delegations_page(0, 20, 0, '', $search)['delegations']
            ),
        ];
        $id = manager::get_current_delegation_id((int)$this->users['real']->id, (int)$this->users['target']->id);

        // Control: while the account exists both searches find the delegation by name and by email.
        foreach ([$name, $email] as $search) {
            [$list, $page] = $found($search);
            $this->assertSame([$id], $list, $search);
            $this->assertSame([$id], $page, $search);
        }

        delete_user($DB->get_record('user', ['id' => $this->users[$party]->id]));
        // Control: the name is still in the row.
        $this->assertSame($name, $DB->get_field('user', 'firstname', ['id' => $this->users[$party]->id]));
        [$list, $page] = $found($name);
        $this->assertSame([], $list);
        $this->assertSame([], $page);
        // The person who is left is found.
        $left = $party === 'real' ? 'target' : 'real';
        [$list, $page] = $found($this->users[$left]->firstname);
        $this->assertSame([$id], $list);
        $this->assertSame([$id], $page);
    }

    /**
     * What a sort by name reads on each side of a delegation.
     *
     * @return array Sort key, then the side whose people differ.
     */
    public static function sort_provider(): array {
        return [
            'by account' => ['account', 'delegated'],
            'by user' => ['user', 'real'],
        ];
    }

    /**
     * Sorting by name never places a deleted person among the others by the name core still stores: the row is shown as
     * "Deleted user", so its place would tell the name.
     *
     * @param string $sort Sort key of the list.
     * @param string $side The side of the delegation whose person is deleted.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('sort_provider')]
    public function test_sorting_by_name_does_not_place_a_deleted_person_by_their_name(string $sort, string $side): void {
        global $DB;

        $generator = $this->getDataGenerator();
        $roleid = $generator->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, \context_system::instance()->id, true);
        $fixed = $generator->create_user(['lastname' => 'Fixed']);
        $people = [];
        // The one to be deleted has a name that sorts between the two others.
        foreach (['first' => 'Aaasort', 'gone' => 'Mmmsort', 'last' => 'Zzzsort'] as $key => $lastname) {
            $people[$key] = $generator->create_user(['lastname' => $lastname]);
            role_assign($roleid, $people[$key]->id, \context_system::instance()->id);
        }
        role_assign($roleid, $fixed->id, \context_system::instance()->id);
        accesslib_clear_all_caches_for_unit_testing();
        $ids = [];
        foreach ($people as $key => $person) {
            $real = $side === 'real' ? (int)$person->id : (int)$fixed->id;
            $target = $side === 'real' ? (int)$fixed->id : (int)$person->id;
            manager::create_delegations([$real], [$target], ['notificationmode' => manager::NOTIFICATION_NEVER]);
            $ids[$key] = manager::get_current_delegation_id($real, $target);
        }
        $order = function (string $direction) use ($sort, $ids): array {
            $filters = ['realuserid' => 0, 'delegationids' => array_values($ids)];
            $rows = listing::delegations($filters, $sort, $direction, 0, 50)['rows'];
            $listed = array_map(fn(\stdClass $row): int => (int)$row->id, $rows);

            return array_map(fn(int $id): int|false => array_search($id, $listed, true), $ids);
        };

        // Control: while the account exists the row sorts by its name, between the other two, in both directions.
        $before = $order('asc');
        $this->assertGreaterThan($before['first'], $before['gone']);
        $this->assertLessThan($before['last'], $before['gone']);
        $before = $order('desc');
        $this->assertLessThan($before['first'], $before['gone']);
        $this->assertGreaterThan($before['last'], $before['gone']);

        delete_user($DB->get_record('user', ['id' => $people['gone']->id]));
        $this->assertSame('Mmmsort', $DB->get_field('user', 'lastname', ['id' => $people['gone']->id]));

        foreach (['asc', 'desc'] as $direction) {
            $after = $order($direction);
            $this->assertSame(1, abs($after['first'] - $after['last']), "$sort $direction: the deleted row is between");
        }
    }

    /**
     * The pickers of people never offer a deleted account, whatever the search.
     */
    public function test_pickers_do_not_offer_a_deleted_person(): void {
        global $DB;

        $gone = $this->getDataGenerator()->create_user(['firstname' => 'Zqgone', 'lastname' => 'Picker']);
        $roleid = (int)$DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        role_assign($roleid, $gone->id, \context_system::instance()->id);
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, \context_system::instance()->id, true);
        accesslib_clear_all_caches_for_unit_testing();
        $offered = fn(string $search): array => [
            array_keys(manager::get_delegated_account_options(0, $search)),
            array_keys(manager::get_authorised_users($search)),
        ];

        // Control: while the account exists it is offered in both pickers.
        foreach ([[''], ['Zqgone']] as [$search]) {
            [$accounts, $authorised] = $offered($search);
            $this->assertContains((int)$gone->id, $accounts, $search);
            $this->assertContains((int)$gone->id, $authorised, $search);
        }

        delete_user($DB->get_record('user', ['id' => $gone->id]));
        $this->assertSame('Zqgone', $DB->get_field('user', 'firstname', ['id' => $gone->id]));
        foreach ([[''], ['Zqgone']] as [$search]) {
            [$accounts, $authorised] = $offered($search);
            $this->assertNotContains((int)$gone->id, $accounts, $search);
            $this->assertNotContains((int)$gone->id, $authorised, $search);
        }
        $this->assertNotContains(
            (int)$gone->id,
            array_map(
                fn(\stdClass $row): int => (int)$row->id,
                listing::users(listing::SCOPE_AUTHORISED, '', '', 'name', 'asc', 0, 50)['rows']
            )
        );
        $this->assertNotContains(
            (int)$gone->id,
            array_map(
                fn(\stdClass $row): int => (int)$row->id,
                listing::users(listing::SCOPE_HISTORICAL, '', '', 'name', 'asc', 0, 50)['rows']
            )
        );
    }

    /**
     * The page of the delegations of a person opens for a deleted person, who is shown as deleted, with the delegation listed.
     */
    public function test_page_of_a_deleted_authorised_user_shows_them_as_deleted(): void {
        global $CFG, $DB, $OUTPUT, $PAGE;

        require_once($CFG->libdir . '/adminlib.php');
        $params = ['realuserid' => (int)$this->users['real']->id];
        $render = function () use ($params): string {
            global $CFG, $DB, $OUTPUT, $PAGE, $SITE, $USER;
            admin_get_root(true, false);
            $PAGE = new \moodle_page();
            $OUTPUT = new \bootstrap_renderer();
            $_GET = $params;
            ob_start();
            try {
                require($CFG->dirroot . '/local/delegateaccount/pages/delegations.php');
            } finally {
                $html = ob_get_clean();
            }

            return $html;
        };

        // Control: the page of a person who exists names them.
        $this->assertStringContainsString('Zqreal Person', $render());

        delete_user($DB->get_record('user', ['id' => $this->users['real']->id]));
        $html = $render();
        $this->assertStringNotContainsString('Zqreal Person', $html);
        $this->assertStringContainsString(get_string('delegation_unknown_user', 'local_delegateaccount'), $html);
    }
}
