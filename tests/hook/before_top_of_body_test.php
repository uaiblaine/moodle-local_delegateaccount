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

namespace local_delegateaccount\hook;

use local_delegateaccount\manager;

/**
 * Tests of the submenu the plugin writes before the body of the page.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\hook\before_top_of_body::class)]
final class before_top_of_body_test extends \advanced_testcase {
    /**
     * The submenu is written once, in a template element, and the component that moves it into the user menu starts from
     * that element: the same markup is not handed to it a second time as a property for the client to parse as HTML.
     */
    public function test_the_submenu_is_in_the_template_only(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $real = $generator->create_user();
        $target = $generator->create_user(['firstname' => 'Zqsubmenu', 'lastname' => 'Target']);
        $roleid = (int)$DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, \context_system::instance()->id, true);
        role_assign($roleid, $real->id, \context_system::instance()->id);
        accesslib_clear_all_caches_for_unit_testing();
        manager::create_delegations([(int)$real->id], [(int)$target->id]);

        $this->setUser($real);
        $hook = new \core\hook\output\before_standard_top_of_body_html_generation((new \moodle_page())->get_renderer('core'));
        before_top_of_body::execute($hook);
        $output = $hook->get_output();

        // Control: the template holds the submenu, with the account.
        $this->assertMatchesRegularExpression(
            '~<template data-region="local-delegateaccount-usermenu-source">.*Zqsubmenu Target.*</template>~s',
            $output
        );
        $this->assertStringContainsString('local_delegateaccount/UserMenu', $output);
        preg_match('~data-react-props="([^"]*)"~', $output, $match);
        $props = json_decode(html_entity_decode($match[1]), true);
        $this->assertIsArray($props);
        $this->assertArrayNotHasKey('html', $props);
    }
}
