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

namespace local_delegateaccount\form;

use local_delegateaccount\manager;

/**
 * Tests of the form that creates delegations, sent through core's service for dynamic forms as the dialogue sends it.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\form\assign_dynamic_form::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\manager::class)]
final class assign_dynamic_form_test extends \advanced_testcase {
    /**
     * Sends the form.
     *
     * @param \stdClass[] $realusers Authorised users chosen.
     * @param \stdClass[] $targets Accounts chosen.
     * @return array What the service answers.
     */
    private function submit(array $realusers, array $targets): array {
        $now = usergetdate(time());
        $date = [
            'day' => $now['mday'],
            'month' => $now['mon'],
            'year' => $now['year'],
            'hour' => $now['hours'],
            'minute' => $now['minutes'],
        ];
        $_POST['sesskey'] = sesskey();
        $response = \core_external\external_api::call_external_function('core_form_dynamic_form', [
            'form' => assign_dynamic_form::class,
            'formdata' => http_build_query(assign_dynamic_form::mock_generate_submit_keys([
                'realuserids' => array_column($realusers, 'id'),
                'delegateduserids' => array_column($targets, 'id'),
                'timestart' => $date,
                'notificationmode' => manager::NOTIFICATION_NEVER,
            ])),
        ]);
        $this->assertFalse($response['error'], json_encode($response['exception'] ?? null));

        return $response['data'];
    }

    /**
     * People who may use delegated accounts, each at the limit of one account.
     *
     * @param int $count How many.
     * @return \stdClass[] The people.
     */
    private function create_authorised_users(int $count): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('maxdelegationsperuser', 1, 'local_delegateaccount');
        $system = \context_system::instance();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, $system->id);
        $users = [];
        for ($i = 0; $i < $count; $i++) {
            $users[] = $user = $this->getDataGenerator()->create_user();
            role_assign($roleid, $user->id, $system->id);
        }
        accesslib_clear_all_caches_for_unit_testing();

        return $users;
    }

    /**
     * The limit of accounts per person counts the delegations the request would create, as the web service does: a pair that
     * already exists takes no place.
     */
    public function test_the_limit_counts_only_new_pairs(): void {
        [$ana, $bruno] = $this->create_authorised_users(2);
        $account = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('local_delegateaccount')->create_delegation([
            'realuserid' => $ana->id,
            'delegateduserid' => $account->id,
        ]);

        // Ana is at the limit and already has the account, so only Bruno's delegation is new.
        $answer = $this->submit([$ana, $bruno], [$account]);

        $this->assertTrue($answer['submitted'], $answer['html'] ?? '');
        $this->assertSame(1, json_decode($answer['data'])->createdcount);
        $this->assertTrue(manager::delegation_exists((int)$bruno->id, (int)$account->id));
    }

    /**
     * An expired delegation that would be created again takes a place in the limit, and the form says so beside the field.
     */
    public function test_the_limit_counts_a_renewal(): void {
        global $DB;

        [$ana] = $this->create_authorised_users(1);
        $expired = $this->getDataGenerator()->create_user();
        $plugingenerator = $this->getDataGenerator()->get_plugin_generator('local_delegateaccount');
        $plugingenerator->create_delegation([
            'realuserid' => $ana->id,
            'delegateduserid' => $expired->id,
            'timestart' => time() - 2 * DAYSECS,
            'timeend' => time() - DAYSECS,
        ]);
        $plugingenerator->create_delegation([
            'realuserid' => $ana->id,
            'delegateduserid' => $this->getDataGenerator()->create_user()->id,
        ]);

        $answer = $this->submit([$ana], [$expired]);

        $this->assertFalse($answer['submitted']);
        $this->assertStringContainsString(get_string('error_maxdelegations', 'local_delegateaccount', 1), $answer['html']);
        $this->assertSame(2, $DB->count_records('local_delegateaccount'));
    }
}
