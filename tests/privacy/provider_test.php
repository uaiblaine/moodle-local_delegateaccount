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

namespace local_delegateaccount\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Tests for the privacy provider: every column that names a person is found, exported and erased through the finders.
 *
 * Each case enters through get_contexts_for_userid() or get_users_in_context(), as core's privacy manager does, so a
 * column the finders miss leaves its rows unexported and unerased and the case fails, whatever the delete methods do.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\local\user_cleanup::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * The plugin counts as compliant: core's own compliance sweep is not in the plugin's test suite.
     */
    public function test_the_component_is_compliant(): void {
        $this->assertTrue((new \core_privacy\manager())->component_is_compliant('local_delegateaccount'));
    }

    /**
     * The metadata describes every column of the plugin's tables but the keys, each with a string, read from the
     * schema; the schema is read as the database has it, so a column added later is held too.
     */
    public function test_the_metadata_describes_every_column(): void {
        global $DB;

        $described = [];
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('local_delegateaccount'));
        foreach ($collection->get_collection() as $item) {
            $described[$item->get_name()] = $item->get_privacy_fields();
        }
        // Control: the schema read has the column this test was written for.
        $this->assertContains('timenotified', array_keys($DB->get_columns('local_delegateaccount')));
        $tables = [
            'local_delegateaccount' => ['id', 'activekey'],
            'local_delegateaccount_caps' => ['id'],
            'local_delegateaccount_sess' => ['id'],
        ];
        foreach ($tables as $table => $keys) {
            $columns = array_diff(array_keys($DB->get_columns($table)), $keys);
            $this->assertEqualsCanonicalizing($columns, array_keys($described[$table]), $table);
            foreach ($described[$table] as $column => $stringid) {
                $this->assertTrue(get_string_manager()->string_exists($stringid, 'local_delegateaccount'), $column);
            }
        }
    }

    /**
     * The columns that name a person.
     *
     * @return array Column name and whether the person is a party to the delegation (the row goes) or acted on it (the
     *               column is set to zero).
     */
    public static function column_provider(): array {
        return [
            'realuserid' => ['realuserid', true],
            'delegateduserid' => ['delegateduserid', true],
            'usercreated' => ['usercreated', false],
            'usermodified' => ['usermodified', false],
            'userrevoked' => ['userrevoked', false],
            'caps usermodified' => ['capsusermodified', false],
        ];
    }

    /**
     * A person named in one column is found by both finders and their data is exported into their own context.
     *
     * @param string $column Column that names the person.
     * @param bool $party Whether the person is a party to the delegation.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('column_provider')]
    public function test_finders_and_export_reach_every_column(string $column, bool $party): void {
        $this->resetAfterTest();
        $fixture = $this->create_fixture();
        $user = $fixture['users'][$column];

        // Control: a person with no row has no context and no place in the user list.
        $stranger = $this->getDataGenerator()->create_user();
        $this->assertSame([], provider::get_contexts_for_userid((int)$stranger->id)->get_contextids());
        $this->assertSame([], $this->users_in(\context_user::instance($stranger->id)));

        $context = \context_user::instance($user->id);
        $contextlist = provider::get_contexts_for_userid((int)$user->id);
        $this->assertSame([(int)$context->id], array_map('intval', $contextlist->get_contextids()));
        $this->assertSame([(int)$user->id], $this->users_in($context));

        provider::export_user_data(new approved_contextlist($user, 'local_delegateaccount', $contextlist->get_contextids()));
        $writer = writer::with_context($context);
        $this->assertTrue($writer->has_any_data());
        if ($column === 'capsusermodified') {
            $overrides = $writer->get_data([get_string('privacy:path:overrides', 'local_delegateaccount')])->overrides;
            $this->assertSame([$fixture['delegations'][0]], array_map(fn($override) => $override->delegationid, $overrides));
        } else {
            $delegations = $writer->get_data([get_string('privacy:path:delegations', 'local_delegateaccount')])->delegations;
            $this->assertCount(1, $delegations);
            $this->assertSame($party, str_contains($delegations[0]->roles, get_string(
                $column === 'realuserid' ? 'privacy:role:realuser' : 'privacy:role:delegateduser',
                'local_delegateaccount'
            )));
        }
    }

    /**
     * Each delete method, entered with what the finders return, removes or anonymises the person's rows and nobody else's.
     *
     * @param string $column Column that names the person.
     * @param bool $party Whether the person is a party to the delegation.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('column_provider')]
    public function test_every_delete_method_reaches_every_column(string $column, bool $party): void {
        $this->resetAfterTest();

        foreach (['delete_data_for_user', 'delete_data_for_users', 'delete_data_for_all_users_in_context'] as $method) {
            $fixture = $this->create_fixture();
            $user = $fixture['users'][$column];
            $context = \context_user::instance($user->id);
            [$mine, $other] = $fixture['delegations'];

            switch ($method) {
                case 'delete_data_for_user':
                    $contextlist = provider::get_contexts_for_userid((int)$user->id);
                    provider::delete_data_for_user(
                        new approved_contextlist($user, 'local_delegateaccount', $contextlist->get_contextids())
                    );
                    break;
                case 'delete_data_for_users':
                    $userlist = new userlist($context, 'local_delegateaccount');
                    provider::get_users_in_context($userlist);
                    provider::delete_data_for_users(
                        new approved_userlist($context, 'local_delegateaccount', $userlist->get_userids())
                    );
                    break;
                default:
                    $this->assertNotEmpty(provider::get_contexts_for_userid((int)$user->id)->get_contextids());
                    provider::delete_data_for_all_users_in_context($context);
            }

            $this->assert_erased($column, $party, (int)$user->id, $mine, $method);
            // Control: the delegation of other people, and their override, are untouched.
            $this->assert_untouched($other, $fixture['users']['other'], $method);
            $this->assertSame([], provider::get_contexts_for_userid((int)$user->id)->get_contextids(), $method);
        }
    }

    /**
     * Asserts that the person's rows are gone, or no longer name them.
     *
     * @param string $column Column that named the person.
     * @param bool $party Whether the person was a party to the delegation.
     * @param int $userid The person.
     * @param int $delegationid Their delegation.
     * @param string $method Delete method, for the failure message.
     */
    private function assert_erased(string $column, bool $party, int $userid, int $delegationid, string $method): void {
        global $DB;

        if ($party) {
            $this->assertFalse($DB->record_exists('local_delegateaccount', ['id' => $delegationid]), $method);
            $this->assertFalse($DB->record_exists('local_delegateaccount_caps', ['delegationid' => $delegationid]), $method);
            return;
        }
        if ($column === 'capsusermodified') {
            $this->assertSame(0, (int)$DB->get_field('local_delegateaccount_caps', 'usermodified', [
                'delegationid' => $delegationid,
            ], MUST_EXIST), $method);
            return;
        }
        $this->assertSame(0, (int)$DB->get_field('local_delegateaccount', $column, ['id' => $delegationid], MUST_EXIST), $method);
        $this->assertFalse($DB->record_exists('local_delegateaccount', [$column => $userid]), $method);
    }

    /**
     * Asserts that the other delegation and its override still name their people.
     *
     * @param int $delegationid The other delegation.
     * @param \stdClass $other The person who created and changed it.
     * @param string $method Delete method, for the failure message.
     */
    private function assert_untouched(int $delegationid, \stdClass $other, string $method): void {
        global $DB;

        $record = $DB->get_record('local_delegateaccount', ['id' => $delegationid], '*', MUST_EXIST);
        $this->assertSame((int)$other->id, (int)$record->usercreated, $method);
        $this->assertSame((int)$other->id, (int)$record->usermodified, $method);
        $this->assertSame((int)$other->id, (int)$DB->get_field('local_delegateaccount_caps', 'usermodified', [
            'delegationid' => $delegationid,
        ], MUST_EXIST), $method);
    }

    /**
     * The users the finder puts in a user context.
     *
     * @param \context $context User context.
     * @return int[] User identifiers.
     */
    private function users_in(\context $context): array {
        $userlist = new userlist($context, 'local_delegateaccount');
        provider::get_users_in_context($userlist);

        return array_map('intval', $userlist->get_userids());
    }

    /**
     * Two delegations: one where each column names a different person, and one of other people as the control.
     *
     * @return array users by column (and 'other'), and the two delegation identifiers.
     */
    private function create_fixture(): array {
        global $DB;

        $users = [];
        $columns = ['realuserid', 'delegateduserid', 'usercreated', 'usermodified', 'userrevoked', 'capsusermodified', 'other',
            'otherreal', 'otherdelegated'];
        foreach ($columns as $column) {
            $users[$column] = $this->getDataGenerator()->create_user();
        }
        $now = time();
        $mine = $DB->insert_record('local_delegateaccount', (object)[
            'realuserid' => $users['realuserid']->id,
            'delegateduserid' => $users['delegateduserid']->id,
            'timecreated' => $now - DAYSECS,
            'usercreated' => $users['usercreated']->id,
            'timestart' => $now - DAYSECS,
            'timeend' => 0,
            'timemodified' => $now,
            'usermodified' => $users['usermodified']->id,
            'timerevoked' => $now,
            'userrevoked' => $users['userrevoked']->id,
            'activekey' => 0,
            'notificationmode' => 'never',
        ]);
        $DB->set_field('local_delegateaccount', 'activekey', $mine, ['id' => $mine]);
        $other = $DB->insert_record('local_delegateaccount', (object)[
            'realuserid' => $users['otherreal']->id,
            'delegateduserid' => $users['otherdelegated']->id,
            'timecreated' => $now,
            'usercreated' => $users['other']->id,
            'timestart' => $now,
            'timeend' => 0,
            'timemodified' => $now,
            'usermodified' => $users['other']->id,
            'activekey' => 0,
            'notificationmode' => 'never',
        ]);
        foreach ([$mine => $users['capsusermodified'], $other => $users['other']] as $delegationid => $user) {
            $DB->insert_record('local_delegateaccount_caps', (object)[
                'delegationid' => $delegationid,
                'capability' => 'moodle/user:manageownfiles',
                'permission' => CAP_PROHIBIT,
                'timemodified' => $now,
                'usermodified' => $user->id,
            ]);
        }

        return ['users' => $users, 'delegations' => [(int)$mine, (int)$other]];
    }
}
