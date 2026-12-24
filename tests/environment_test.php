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

/**
 * Tests that what the plugin runs on every page waits for its tables and settings.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\environment::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\hook\extend_user_menu::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\hook\before_top_of_body::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\observer::class)]
final class environment_test extends \advanced_testcase {
    /**
     * Leaves the site in each of the situations in which the tables may not be the ones the code expects.
     *
     * @param string $situation notinstalled, pending or running.
     */
    private function leave(string $situation): void {
        global $CFG;

        $version = (int)get_config('local_delegateaccount', 'version');
        match ($situation) {
            'notinstalled' => unset_config('version', 'local_delegateaccount'),
            'pending' => set_config('version', $version - 1, 'local_delegateaccount'),
            'running' => $CFG->upgraderunning = time() + MINSECS,
        };
    }

    /**
     * The situations, and whether the plugin counts as installed in each.
     *
     * @return array[]
     */
    public static function situation_provider(): array {
        return [
            'The files are there but the plugin is not installed' => ['notinstalled', false],
            'The files are newer than the tables' => ['pending', true],
            'An upgrade is running' => ['running', false],
        ];
    }

    /**
     * An installed site with nothing pending is ready.
     */
    public function test_ready(): void {
        $this->assertTrue(environment::installed());
        $this->assertTrue(environment::ready());
    }

    /**
     * Nothing is ready in any of the situations; the controls of the sessions go on while an upgrade is pending.
     *
     * @param string $situation The situation.
     * @param bool $installed Whether the plugin counts as installed.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('situation_provider')]
    public function test_not_ready(string $situation, bool $installed): void {
        $this->resetAfterTest();
        $this->leave($situation);

        $this->assertFalse(environment::ready());
        $this->assertSame($installed, environment::installed());
    }

    /**
     * The user menu is left as it is, without reading the tables.
     *
     * @param string $situation The situation.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('situation_provider')]
    public function test_the_user_menu_waits(string $situation): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        $target = $this->getDataGenerator()->create_user();
        $real = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $real->id, \context_system::instance()->id);
        $this->getDataGenerator()->get_plugin_generator('local_delegateaccount')->create_delegation([
            'realuserid' => $real->id,
            'delegateduserid' => $target->id,
        ]);
        $this->setUser($real);
        $this->leave($situation);

        $menu = new \core_user\hook\extend_user_menu();
        hook\extend_user_menu::execute($menu);
        $this->assertSame([], hook\extend_user_menu::get_link_urls($menu));

        $body = new \core\hook\output\before_standard_top_of_body_html_generation($PAGE->get_renderer('core'));
        hook\before_top_of_body::execute($body);
        $this->assertSame('', $body->get_output());
    }

    /**
     * Deleting a user does not read the tables while the plugin is not installed, and revokes their delegations otherwise:
     * an upgrade in progress is no reason to leave a delegation open, since its tables are there.
     *
     * @param string $situation The situation.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('situation_provider')]
    public function test_deleting_a_user_revokes_wherever_there_are_tables(string $situation): void {
        // The observer is external: core holds it back while a transaction is open, the test's own on PostgreSQL included.
        $this->preventResetByRollback();
        $this->resetAfterTest();
        $this->setAdminUser();
        $target = $this->getDataGenerator()->create_user();
        $real = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $real->id, \context_system::instance()->id);
        $this->getDataGenerator()->get_plugin_generator('local_delegateaccount')->create_delegation([
            'realuserid' => $real->id,
            'delegateduserid' => $target->id,
        ]);
        $this->leave($situation);

        $this->assertTrue(manager::delegation_exists((int)$real->id, (int)$target->id));

        // Both the hook before the deletion and the observer after it run here, and neither stops the deletion.
        $this->assertTrue(delete_user($target));

        $this->assertSame($situation === 'notinstalled', manager::delegation_exists((int)$real->id, (int)$target->id));
    }
}
