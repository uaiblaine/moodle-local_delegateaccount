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

use local_delegateaccount\output\permission_editor;

/**
 * Tests that a delegation whose account is a site administrator says that session permissions do not restrict it.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\output\permission_editor::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\manager::class)]
final class admin_target_warning_test extends \advanced_testcase {
    /** @var \stdClass Authorised user. */
    private \stdClass $real;

    /** @var \stdClass Account that stays an ordinary account. */
    private \stdClass $ordinary;

    /** @var \stdClass Account that becomes a site administrator. */
    private \stdClass $admin;

    /**
     * Two delegations of one authorised user: to an ordinary account and to an account made a site administrator after.
     */
    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $this->real = $generator->create_user();
        $this->ordinary = $generator->create_user();
        $this->admin = $generator->create_user();
        $roleid = $generator->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, \context_system::instance()->id, true);
        role_assign($roleid, $this->real->id, \context_system::instance()->id);
        accesslib_clear_all_caches_for_unit_testing();
        manager::create_delegations([(int)$this->real->id], [(int)$this->ordinary->id, (int)$this->admin->id], [
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);
        set_config('siteadmins', $CFG->siteadmins . ',' . $this->admin->id);
    }

    /**
     * The delegation page and the editor of its permissions carry the warning for an administrator's account only.
     */
    public function test_the_warning_is_for_an_administrator_account_only(): void {
        global $CFG;

        require_once($CFG->libdir . '/adminlib.php');
        $warning = get_string('admin_target_warning', 'local_delegateaccount');
        $render = function (\stdClass $target): string {
            global $CFG, $DB, $OUTPUT, $PAGE, $SITE, $USER;
            admin_get_root(true, false);
            $PAGE = new \moodle_page();
            $OUTPUT = new \bootstrap_renderer();
            $_GET = [
                'realuserid' => (int)$this->real->id,
                'delegationid' => manager::get_current_delegation_id((int)$this->real->id, (int)$target->id),
            ];
            ob_start();
            try {
                require($CFG->dirroot . '/local/delegateaccount/pages/delegation.php');
            } finally {
                $html = ob_get_clean();
            }

            // The texts of the client travel in the properties of its components: only what the page itself prints counts.
            return preg_replace('/data-react-props="[^"]*"/', '', $html);
        };

        // Control: the ordinary account's page has none.
        $this->assertStringNotContainsString($warning, $render($this->ordinary));
        $this->assertStringContainsString($warning, $render($this->admin));

        $renderer = (new \moodle_page())->get_renderer('core');
        $props = fn(\stdClass $target): \stdClass => (new permission_editor(
            manager::get_current_delegation_id((int)$this->real->id, (int)$target->id)
        ))->get_react_component_props($renderer);
        $this->assertFalse($props($this->ordinary)->targetisadmin);
        $this->assertTrue($props($this->admin)->targetisadmin);
        // The editor of the site's overrides belongs to no account.
        $site = (new permission_editor(session_capabilities::SITE))->get_react_component_props($renderer);
        $this->assertFalse($site->targetisadmin);
    }
}
