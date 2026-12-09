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
     * Deleting an account removes the delegations it is a party to with their overrides, and deleting the person who
     * created a delegation of others keeps it without their identifier; the other delegation is untouched.
     */
    public function test_deleting_an_account_removes_its_delegations(): void {
        global $DB;

        $first = $this->id('real1', 'target1');
        $second = $this->id('real2', 'target2');

        delete_user($DB->get_record('user', ['id' => $this->users['target1']->id]));

        $this->assertFalse($DB->record_exists('local_delegateaccount', ['id' => $first]));
        $this->assertFalse($DB->record_exists('local_delegateaccount_caps', ['delegationid' => $first]));
        // Control: the delegation of other people stays, with its overrides and its creator.
        $this->assertTrue($DB->record_exists('local_delegateaccount', ['id' => $second]));
        $this->assertSame(['moodle/user:editownprofile' => CAP_PROHIBIT], session_capabilities::get_overrides($second));
        $managerid = (int)$this->users['manager']->id;
        $this->assertSame($managerid, (int)$DB->get_field('local_delegateaccount', 'usercreated', ['id' => $second]));
        $capsmodifier = (int)$DB->get_field('local_delegateaccount_caps', 'usermodified', ['delegationid' => $second]);
        $this->assertSame($managerid, $capsmodifier);

        delete_user($DB->get_record('user', ['id' => $managerid]));

        $this->assertTrue($DB->record_exists('local_delegateaccount', ['id' => $second]));
        $this->assertSame(0, (int)$DB->get_field('local_delegateaccount', 'usercreated', ['id' => $second]));
        $this->assertSame(0, (int)$DB->get_field('local_delegateaccount', 'usermodified', ['id' => $second]));
        $this->assertSame(0, (int)$DB->get_field('local_delegateaccount_caps', 'usermodified', ['delegationid' => $second]));
    }

    /**
     * Deleting an account makes every node read the overrides again and ends the sessions remembered for its
     * delegations: the cached overrides are gone, the revision changed and the remembered sessions are forgotten; the
     * other delegation keeps both.
     */
    public function test_deleting_an_account_forgets_the_cached_overrides_and_sessions(): void {
        global $DB;

        $first = $this->id('real1', 'target1');
        $second = $this->id('real2', 'target2');
        $overrides = \cache::make('local_delegateaccount', 'overrides');
        $sessions = \cache::make('local_delegateaccount', 'sessions');

        // Warm both caches for both delegations; the sessions are remembered as manager does.
        foreach ([$first, $second] as $id) {
            session_capabilities::get_overrides($id);
            $this->assertIsArray($overrides->get($id));
            $sessions->set($id, ['sid' . $id => time()]);
            $this->assertNotEmpty($sessions->get($id));
        }
        $revision = get_config('local_delegateaccount', session_capabilities::REVISION);

        delete_user($DB->get_record('user', ['id' => $this->users['target1']->id]));

        $this->assertFalse($overrides->get($first));
        $this->assertFalse($sessions->get($first));
        $this->assertNotSame($revision, get_config('local_delegateaccount', session_capabilities::REVISION));
        // Control: the delegation of other people keeps its remembered session, and its overrides read again as before.
        $this->assertNotEmpty($sessions->get($second));
        $this->assertSame(['moodle/user:editownprofile' => CAP_PROHIBIT], session_capabilities::get_overrides($second));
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
     * The page of a delegation whose account was deleted shows its history with the person as deleted, not by name.
     */
    public function test_delegation_pages_show_a_deleted_account_as_deleted(): void {
        global $DB;

        $params = ['realuserid' => (int)$this->users['real1']->id, 'delegationid' => $this->id('real1', 'target1')];

        // Control: while the account exists, both pages name it.
        $this->assertStringContainsString('ZqTarget1 Person', $this->render_page('delegation.php', $params));
        $this->assertStringContainsString('ZqTarget1 Person', $this->render_page('activity.php', $params));

        // Deleted without the plugin's cleanup, as an older deletion left it; core keeps the names in the row.
        $DB->set_field('user', 'deleted', 1, ['id' => $this->users['target1']->id]);
        foreach (['delegation.php', 'activity.php'] as $page) {
            $html = $this->render_page($page, $params);
            $this->assertStringNotContainsString('ZqTarget1', $html, $page);
            $this->assertStringContainsString(get_string('delegation_unknown_user', 'local_delegateaccount'), $html, $page);
        }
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
