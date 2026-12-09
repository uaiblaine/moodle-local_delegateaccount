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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/adminlib.php');

/**
 * Tests for the plugin's entries in the administration tree.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class settings_test extends \advanced_testcase {
    /**
     * Creates an account that holds the site's configuration and the plugin's management, without being an administrator.
     *
     * @return \stdClass The account.
     */
    private function create_configurer(): \stdClass {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        $systemid = \context_system::instance()->id;
        assign_capability('moodle/site:config', CAP_ALLOW, $roleid, $systemid);
        assign_capability('local/delegateaccount:view', CAP_ALLOW, $roleid, $systemid);
        assign_capability('local/delegateaccount:manage', CAP_ALLOW, $roleid, $systemid);
        role_assign($roleid, $user->id, $systemid);

        return $user;
    }

    /**
     * Inside a Log in as session the settings and the management page are left out of the tree, though the account opened
     * holds the capabilities that show them; the same account in its own session sees both.
     */
    public function test_settings_are_left_out_inside_log_in_as(): void {
        $user = $this->create_configurer();

        // Control: the account in its own session reaches both.
        $this->setUser($user);
        $root = admin_get_root(true, true);
        $this->assertNotNull($root->locate('local_delegateaccount_settings'));
        $this->assertNotNull($root->locate('local_delegateaccount_manage'));

        $this->setAdminUser();
        \core\session\manager::loginas((int)$user->id, \context_system::instance());
        $this->assertTrue(\core\session\manager::is_loggedinas());
        $this->assertTrue(has_capability('moodle/site:config', \context_system::instance()));

        $root = admin_get_root(true, true);
        $this->assertNull($root->locate('local_delegateaccount_settings'));
        $this->assertNull($root->locate('local_delegateaccount_manage'));
    }
}
