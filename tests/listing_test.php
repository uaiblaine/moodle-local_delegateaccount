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

use local_delegateaccount\local\identity;
use local_delegateaccount\local\listing;
use local_delegateaccount\output\exporter;

/**
 * Tests for the queries behind the lists of the plugin.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\local\listing::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\local\identity::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\output\exporter::class)]
final class listing_test extends \advanced_testcase {
    /** @var \stdClass[] People who may use delegations. */
    private array $authorised = [];

    /** @var \stdClass[] Accounts that are delegated. */
    private array $accounts = [];

    /** @var int[] Delegation identifiers by status. */
    private array $delegations = [];

    /**
     * Two authorised people and four delegations of the first one, one in each status.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $roleid = $generator->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, \context_system::instance()->id);
        foreach (['Alice', 'Bruno'] as $name) {
            $user = $generator->create_user(['firstname' => $name, 'lastname' => 'Person']);
            role_assign($roleid, $user->id, \context_system::instance()->id);
            $this->authorised[] = $user;
        }
        foreach (['Carla', 'Dario', 'Elena', 'Fabio'] as $name) {
            $this->accounts[] = $generator->create_user(['firstname' => $name, 'lastname' => 'Account']);
        }
        $now = time();
        $real = (int)$this->authorised[0]->id;
        $periods = [
            manager::STATUS_ACTIVE => [$now - DAYSECS, 0],
            manager::STATUS_SCHEDULED => [$now + DAYSECS, 0],
            manager::STATUS_EXPIRED => [$now - 3 * DAYSECS, $now - DAYSECS],
            manager::STATUS_REVOKED => [$now - DAYSECS, 0],
        ];
        $index = 0;
        foreach ($periods as $status => [$start, $end]) {
            $target = (int)$this->accounts[$index++]->id;
            manager::create_delegations([$real], [$target], [
                'timestart' => $start,
                'timeend' => $end,
                'notificationmode' => 'never',
            ]);
            $this->delegations[$status] = manager::get_current_delegation_id($real, $target);
        }
        manager::revoke_delegations([$this->delegations[manager::STATUS_REVOKED]]);
    }

    /**
     * The people list counts each status and filters by it.
     */
    public function test_users(): void {
        $all = listing::users(listing::SCOPE_AUTHORISED, '', '', 'name', 'asc', 0, 20);
        // Both people and the administrator may use delegations.
        $this->assertSame(3, $all['total']);
        $this->assertSame(1, $all['counts'][manager::STATUS_ACTIVE]);
        $this->assertSame(2, $all['counts']['none']);

        $active = listing::users(listing::SCOPE_AUTHORISED, '', manager::STATUS_ACTIVE, 'name', 'asc', 0, 20);
        $this->assertSame(1, $active['total']);
        $this->assertSame((int)$this->authorised[0]->id, (int)$active['rows'][0]->id);
        $this->assertSame(1, (int)$active['rows'][0]->activecount);
        $this->assertSame(1, (int)$active['rows'][0]->scheduledcount);

        $search = listing::users(listing::SCOPE_AUTHORISED, 'bruno', '', 'name', 'asc', 0, 20);
        $this->assertSame([(int)$this->authorised[1]->id], array_map(fn($row) => (int)$row->id, $search['rows']));
    }

    /**
     * A person who lost the permission moves to the historical list.
     */
    public function test_historical_users(): void {
        $this->assertSame(0, listing::users(listing::SCOPE_HISTORICAL, '', '', 'name', 'asc', 0, 20)['total']);

        role_unassign_all(['userid' => $this->authorised[0]->id]);
        accesslib_clear_all_caches_for_unit_testing();

        $historical = listing::users(listing::SCOPE_HISTORICAL, '', '', 'name', 'asc', 0, 20);
        $this->assertSame(1, $historical['total']);
        $this->assertSame((int)$this->authorised[0]->id, (int)$historical['rows'][0]->id);
    }

    /**
     * The list of delegations counts and filters by status, searches and pages.
     */
    public function test_delegations(): void {
        $filters = ['realuserid' => (int)$this->authorised[0]->id, 'status' => '', 'search' => ''];
        $all = listing::delegations($filters, 'account', 'asc', 0, 20);
        $this->assertSame(4, $all['total']);
        $this->assertSame(['all' => 4, 'active' => 1, 'scheduled' => 1, 'expired' => 1, 'revoked' => 1], $all['counts']);
        $this->assertSame('Carla', $all['rows'][0]->delegated_firstname);

        $expired = listing::delegations(['status' => manager::STATUS_EXPIRED] + $filters, 'account', 'asc', 0, 20);
        $this->assertSame([$this->delegations[manager::STATUS_EXPIRED]], array_map(fn($row) => (int)$row->id, $expired['rows']));

        $search = listing::delegations(['search' => 'fabio'] + $filters, 'account', 'asc', 0, 20);
        $this->assertSame([$this->delegations[manager::STATUS_REVOKED]], array_map(fn($row) => (int)$row->id, $search['rows']));

        $page = listing::delegations($filters, 'account', 'desc', 1, 3);
        $this->assertCount(1, $page['rows']);
        $this->assertSame('Carla', $page['rows'][0]->delegated_firstname);

        $other = ['realuserid' => (int)$this->authorised[1]->id] + $filters;
        $this->assertSame(0, listing::delegations($other, 'account', 'asc', 0, 20)['total']);
    }

    /**
     * The list opens with the active delegations, unless the person has none.
     */
    public function test_initial_status(): void {
        $this->assertSame(manager::STATUS_ACTIVE, listing::initial_status(0));
        $this->assertSame(manager::STATUS_ACTIVE, listing::initial_status((int)$this->authorised[0]->id));
        $this->assertSame('', listing::initial_status((int)$this->authorised[1]->id));

        manager::revoke_delegations([$this->delegations[manager::STATUS_ACTIVE]]);
        $this->assertSame('', listing::initial_status((int)$this->authorised[0]->id));
    }

    /**
     * Searching the list of everyone also finds the authorised person.
     */
    public function test_delegations_of_everyone(): void {
        $result = listing::delegations(['realuserid' => 0, 'status' => '', 'search' => 'alice'], 'user', 'asc', 0, 20);

        $this->assertSame(4, $result['total']);
    }

    /**
     * People are in the order of their names as the site shows them, in both directions.
     */
    public function test_order_by_name(): void {
        global $CFG, $DB;

        // The last names are in the opposite order of the first names.
        foreach (['Zeta', 'Yago', 'Xara', 'Wert'] as $index => $lastname) {
            $DB->set_field('user', 'lastname', $lastname, ['id' => $this->accounts[$index]->id]);
        }
        $names = fn(string $direction): array => array_map(
            fn(\stdClass $row): string => $row->delegated_firstname,
            listing::delegations(['status' => ''], 'account', $direction, 0, 20)['rows']
        );
        $this->assertSame(['Carla', 'Dario', 'Elena', 'Fabio'], $names('asc'));
        $this->assertSame(['Fabio', 'Elena', 'Dario', 'Carla'], $names('desc'));

        $CFG->fullnamedisplay = 'lastname, firstname';
        $this->assertSame(['Fabio', 'Elena', 'Dario', 'Carla'], $names('asc'));
    }

    /**
     * The delegations can be sorted by their last use; the ones never used count as the oldest.
     */
    public function test_order_by_last_use(): void {
        global $DB;

        $DB->set_field('local_delegateaccount', 'timelastused', 200, ['id' => $this->delegations[manager::STATUS_ACTIVE]]);
        $DB->set_field('local_delegateaccount', 'timelastused', 100, ['id' => $this->delegations[manager::STATUS_EXPIRED]]);
        $rows = listing::delegations(['status' => ''], 'lastused', 'desc', 0, 2)['rows'];

        $this->assertSame(
            [$this->delegations[manager::STATUS_ACTIVE], $this->delegations[manager::STATUS_EXPIRED]],
            array_map(fn(\stdClass $row): int => (int)$row->id, $rows)
        );
    }

    /**
     * Every delegation that matches the filters, for an action on all of them.
     */
    public function test_delegation_ids(): void {
        $ids = listing::delegation_ids(['realuserid' => 0, 'status' => manager::STATUS_ACTIVE, 'search' => '']);

        $this->assertSame([$this->delegations[manager::STATUS_ACTIVE]], $ids);
    }

    /**
     * A person sees the accounts they may open now, and only those.
     */
    public function test_my_accounts(): void {
        $result = listing::my_accounts((int)$this->authorised[0]->id, '', 0, 20);

        $this->assertSame(1, $result['total']);
        $this->assertSame((int)$this->accounts[0]->id, $result['rows'][0]->id);
        $this->assertSame($this->delegations[manager::STATUS_ACTIVE], $result['rows'][0]->delegationid);
        $this->assertSame(0, listing::my_accounts((int)$this->authorised[0]->id, 'nobody', 0, 20)['total']);
    }

    /**
     * The accounts a person may open, and the ones listed as in use now, are only those the gate would open.
     */
    public function test_listed_accounts_follow_target_eligibility(): void {
        global $CFG, $DB;

        $real = (int)$this->authorised[0]->id;
        $account = (int)$this->accounts[0]->id;
        $inuse = function () use ($real): array {
            foreach (listing::users(listing::SCOPE_AUTHORISED, '', '', 'name', 'asc', 0, 20)['rows'] as $row) {
                if ((int)$row->id === $real) {
                    return array_map(fn(\stdClass $user): int => (int)$user->id, $row->accounts);
                }
            }
            return [];
        };
        $mine = fn(): array => array_map(fn(\stdClass $row): int => (int)$row->id, listing::my_accounts($real, '', 0, 20)['rows']);
        // An active delegation to the guest account, which no form creates and the gate refuses.
        $DB->insert_record('local_delegateaccount', (object)[
            'realuserid' => $real,
            'delegateduserid' => (int)$CFG->siteguest,
            'timecreated' => time(),
            'timestart' => time() - DAYSECS,
            'timeend' => 0,
            'timemodified' => time(),
            'activekey' => 0,
            'notificationmode' => 'never',
        ]);
        $this->assertSame([$account], $mine());
        $this->assertSame([$account], $inuse());

        // A site administrator is left out while privileged targets are protected, which is the default.
        set_config('siteadmins', $CFG->siteadmins . ',' . $account);
        $this->assertSame([], $mine());
        $this->assertSame([], $inuse());
        set_config('protectprivilegedtargets', '0', 'local_delegateaccount');
        $this->assertSame([$account], $mine());
        $this->assertSame([$account], $inuse());

        // A suspended account is left out of both.
        $DB->set_field('user', 'suspended', 1, ['id' => $account]);
        $this->assertSame([], $mine());
        $this->assertSame([], $inuse());
    }

    /**
     * Email and ID number are searched, and email is returned, only as "Show user identity" allows the viewer.
     */
    public function test_identity_fields_decide_search_and_email(): void {
        global $DB;

        $account = $this->accounts[0];
        $DB->set_field('user', 'email', 'zeta.hidden@example.org', ['id' => $account->id]);
        $DB->set_field('user', 'idnumber', 'IDX-77', ['id' => $account->id]);
        $account = $DB->get_record('user', ['id' => $account->id]);
        $filters = ['realuserid' => (int)$this->authorised[0]->id, 'status' => ''];
        $found = fn(string $search): int =>
            listing::delegations(['search' => $search] + $filters, 'account', 'asc', 0, 20)['total'];

        set_config('showuseridentity', 'email');
        $this->assertSame(['email'], identity::search_fields(\context_system::instance()));
        $this->assertSame(1, $found('zeta.hidden'));
        $this->assertSame(0, $found('IDX-77'));
        $this->assertSame('zeta.hidden@example.org', exporter::user($account)['email']);

        set_config('showuseridentity', 'email,idnumber');
        $this->assertSame(1, $found('IDX-77'));

        set_config('showuseridentity', '');
        $this->assertSame(0, $found('zeta.hidden'));
        $this->assertSame(0, $found('IDX-77'));
        $this->assertSame('', exporter::user($account)['email']);
        // The name is still searched.
        $this->assertSame(1, $found('carla'));
    }

    /**
     * A viewer of the management list without moodle/site:viewuseridentity neither reads nor finds email through the web
     * service; with it, they do.
     */
    public function test_identity_fields_in_the_web_service_follow_the_viewer(): void {
        global $DB;

        set_config('showuseridentity', 'email');
        $DB->set_field('user', 'email', 'alice.mail@example.org', ['id' => $this->authorised[0]->id]);
        $viewer = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/delegateaccount:view', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $viewer->id, \context_system::instance()->id);
        $this->setUser($viewer);
        $call = function (string $search): array {
            $_POST['sesskey'] = sesskey();
            $response = \core_external\external_api::call_external_function('local_delegateaccount_get_user_list', [
                'search' => $search,
            ]);
            $this->assertFalse($response['error'], json_encode($response));
            return $response['data'];
        };

        $this->assertFalse(has_capability('moodle/site:viewuseridentity', \context_system::instance()));
        $this->assertSame(0, $call('alice.mail')['total']);
        $everyone = $call('');
        $this->assertSame(3, $everyone['total']);
        $this->assertSame(['', '', ''], array_map(fn(array $row): string => $row['user']['email'], $everyone['rows']));

        // Control: the same viewer with the capability core asks for.
        assign_capability('moodle/site:viewuseridentity', CAP_ALLOW, $roleid, \context_system::instance()->id, true);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertSame(1, $call('alice.mail')['total']);
        $this->assertContains('alice.mail@example.org', array_map(
            fn(array $row): string => $row['user']['email'],
            $call('')['rows']
        ));
    }

    /**
     * A name with a bare `<` or an `&` comes back as plain text the web service accepts, not escaped.
     */
    public function test_names_are_plain_text(): void {
        global $DB;

        // Core's PARAM_TEXT strips a tag-like `<2`; returned as it is stored, the response would fail as a whole.
        $DB->set_field('user', 'lastname', 'Smith & Co<2', ['id' => $this->authorised[0]->id]);
        $_POST['sesskey'] = sesskey();
        $response = \core_external\external_api::call_external_function('local_delegateaccount_get_user_list', []);

        $this->assertFalse($response['error'], json_encode($response));
        $names = implode('|', array_map(fn(array $row): string => $row['user']['fullname'], $response['data']['rows']));
        $this->assertStringContainsString('Alice Smith & Co', $names);
        $this->assertStringContainsString('Bruno Person', $names);
        $this->assertStringNotContainsString('&amp;', $names);
    }

    /**
     * The name of the context of an activity row is plain text: React prints it, escaping it once.
     */
    public function test_activity_context_name_is_plain_text(): void {
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Rock & Roll']);
        $context = \context_course::instance($course->id);

        $row = exporter::activity_row((object)[
            'id' => 1,
            'contextid' => $context->id,
            'timecreated' => time(),
            'component' => 'core',
            'eventname' => '\\core\\event\\course_viewed',
            'relateduserid' => 0,
        ]);

        $this->assertStringContainsString('Rock & Roll', $row['contextname']);
        $this->assertStringNotContainsString('&amp;', $row['contextname']);
    }

    /**
     * Sorting by email follows email only for a viewer who sees it; otherwise the list sorts by name, which tells nothing.
     */
    public function test_email_sort_needs_visible_email(): void {
        global $DB;

        $DB->set_field('user', 'email', 'zz@example.org', ['id' => $this->authorised[0]->id]);
        $DB->set_field('user', 'email', 'aa@example.org', ['id' => $this->authorised[1]->id]);
        $order = fn(): array => array_map(
            fn(\stdClass $row): int => (int)$row->id,
            listing::users(listing::SCOPE_AUTHORISED, '', '', 'email', 'asc', 0, 20)['rows']
        );
        $alice = (int)$this->authorised[0]->id;
        $bruno = (int)$this->authorised[1]->id;

        set_config('showuseridentity', 'email');
        $visible = $order();
        $this->assertLessThan(array_search($alice, $visible), array_search($bruno, $visible));

        set_config('showuseridentity', '');
        $hidden = $order();
        $this->assertLessThan(array_search($bruno, $hidden), array_search($alice, $hidden));
    }

    /**
     * An expired delegation that was renewed is history: its row offers no action, and its page neither. One that nobody
     * renewed is still current, so its period can be edited and it can be revoked.
     */
    public function test_a_renewed_delegation_offers_no_action(): void {
        global $CFG, $DB, $OUTPUT, $PAGE, $SITE;

        $real = (int)$this->authorised[0]->id;
        $target = (int)$this->accounts[2]->id;
        $id = $this->delegations[manager::STATUS_EXPIRED];
        $row = function () use ($id, $real): array {
            $_POST['sesskey'] = sesskey();
            $response = \core_external\external_api::call_external_function('local_delegateaccount_get_delegation_list', [
                'filters' => ['realuserid' => $real, 'status' => manager::STATUS_EXPIRED, 'search' => ''],
            ]);
            $this->assertFalse($response['error'], json_encode($response['exception'] ?? null));
            return array_column($response['data']['rows'], null, 'id')[$id];
        };
        $actions = fn(array $row): array => array_intersect_key($row, array_flip(['canupdate', 'canrevoke', 'selectable']));

        // Control: expired and not renewed.
        $this->assertSame(['canupdate' => true, 'canrevoke' => true, 'selectable' => true], $actions($row()));

        manager::create_delegations([$real], [$target], ['notificationmode' => 'never']);
        $this->assertNotSame($id, manager::get_current_delegation_id($real, $target));
        $renewed = $row();
        $this->assertSame(manager::STATUS_EXPIRED, $renewed['status']);
        $this->assertSame(['canupdate' => false, 'canrevoke' => false, 'selectable' => false], $actions($renewed));

        $_GET = ['realuserid' => $real, 'delegationid' => $id];
        ob_start();
        try {
            (static function () use ($CFG, $DB, $OUTPUT, $PAGE, $SITE): void {
                require($CFG->dirroot . '/local/delegateaccount/pages/delegation.php');
            })();
        } finally {
            $html = html_entity_decode(ob_get_clean(), ENT_QUOTES);
            $_GET = [];
        }
        $this->assertStringContainsString('"canupdate":false', $html);
        $this->assertStringContainsString('"canrevoke":false', $html);
    }
}
