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
 * Tests for the decision of the per-page check of a delegated session.
 *
 * The hook itself returns on CLI_SCRIPT, so it never runs under PHPUnit; the decision it takes on what the check returns
 * or throws is after_config::check(), which these tests call with a check that passes, ends or fails.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(after_config::class)]
final class after_config_test extends \advanced_testcase {
    /**
     * Opens a delegated session as a person who is not an administrator.
     *
     * @return \stdClass The delegated account.
     */
    private function open_session(): \stdClass {
        $this->resetAfterTest();
        $real = $this->getDataGenerator()->create_user();
        $target = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $real->id, \context_system::instance()->id);
        $this->setAdminUser();
        manager::create_delegations([$real->id], [$target->id], ['notificationmode' => 'never']);
        $this->setUser($real);
        manager::start_delegated_session((int)$target->id);

        return $target;
    }

    /**
     * A check that throws inside a delegated session ends the session instead of letting the page run without checks.
     */
    public function test_a_failing_check_ends_the_delegated_session(): void {
        global $USER;

        $target = $this->open_session();

        // Control: the same session goes on when the check passes.
        $this->assertSame(after_config::PASSED, after_config::check(fn(): bool => false));
        $this->assertTrue(\core\session\manager::is_loggedinas());
        $this->assertSame((int)$target->id, (int)$USER->id);

        $outcome = after_config::check(function (): bool {
            throw new \moodle_exception('nopermissions', 'error', '', 'test');
        });

        $this->assertDebuggingCalled();
        $this->assertSame(after_config::ENDED, $outcome);
        $this->assertFalse(isloggedin());
        $this->assertFalse(\core\session\manager::is_loggedinas());
    }

    /**
     * Outside a delegated session a check that throws lets the request go on, and the person stays logged in.
     */
    public function test_a_failing_check_outside_a_delegated_session_lets_the_request_go_on(): void {
        global $USER;

        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $outcome = after_config::check(function (): bool {
            throw new \moodle_exception('nopermissions', 'error', '', 'test');
        });

        $this->assertDebuggingCalled();
        $this->assertSame(after_config::SKIPPED, $outcome);
        $this->assertSame((int)$user->id, (int)$USER->id);
        $this->assertTrue(isloggedin());
    }

    /**
     * While the plugin has no version recorded (on disk, not installed) a failing check lets the request go on; once the
     * version is there, the same failure ends the session.
     */
    public function test_a_failing_check_before_the_plugin_is_installed_lets_the_request_go_on(): void {
        global $USER;

        $target = $this->open_session();
        $version = get_config('local_delegateaccount', 'version');
        $this->assertNotFalse($version);
        $fail = function (): bool {
            throw new \moodle_exception('nopermissions', 'error', '', 'test');
        };

        unset_config('version', 'local_delegateaccount');
        $this->assertSame(after_config::SKIPPED, after_config::check($fail));
        $this->assertDebuggingCalled();
        $this->assertSame((int)$target->id, (int)$USER->id);

        set_config('version', $version, 'local_delegateaccount');
        $this->assertSame(after_config::ENDED, after_config::check($fail));
        $this->assertDebuggingCalled();
        $this->assertFalse(isloggedin());
    }

    /**
     * A check that ends the session is reported as ended, and the guard does not log anybody out on its own.
     */
    public function test_an_ended_session_is_reported(): void {
        global $USER;

        $target = $this->open_session();

        $this->assertSame(after_config::ENDED, after_config::check(fn(): bool => true));
        $this->assertSame((int)$target->id, (int)$USER->id);
    }
}
