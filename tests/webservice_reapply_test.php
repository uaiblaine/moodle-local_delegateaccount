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

use core_external\external_api;

/**
 * Tests that the overrides of a delegated session hold for every external function of a request.
 *
 * Core's AJAX service runs several functions in one request. One that marks the session's account or a context dirty makes
 * the next capability check reload the access data from the database, which drops the overrides for the rest of the
 * request; the plugin applies them again before each function.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Didactika.org
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\session_capabilities::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('local_delegateaccount_override_webservice_execution')]
final class webservice_reapply_test extends \advanced_testcase {
    /**
     * Loads the plugin's library, where the callback core calls before each external function lives.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;

        require_once($CFG->dirroot . '/local/delegateaccount/lib.php');
        parent::setUpBeforeClass();
    }

    /**
     * Opens a delegated session on an account whose own role holds a capability every delegated session is prohibited.
     *
     * The account is enrolled in a course through the manual method and may unenrol from it, so an external function the
     * session may call marks it dirty.
     *
     * @return array The account, the user enrolment identifier and another account the session tries to edit.
     */
    private function open_session(): array {
        global $DB;

        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $system = \context_system::instance();
        $real = $generator->create_user();
        $target = $generator->create_user();
        $other = $generator->create_user(['firstname' => 'Before']);

        $useroleid = $generator->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $useroleid, $system->id);
        role_assign($useroleid, $real->id, $system->id);
        $editorroleid = $generator->create_role();
        assign_capability('moodle/user:update', CAP_ALLOW, $editorroleid, $system->id);
        assign_capability('enrol/manual:unenrol', CAP_ALLOW, $editorroleid, $system->id);
        role_assign($editorroleid, $target->id, $system->id);

        $course = $generator->create_course();
        $generator->enrol_user($target->id, $course->id, 'student', 'manual');
        // Core lets a "Log in as" session into a course only when the real person may enter it too.
        $generator->enrol_user($real->id, $course->id, 'student', 'manual');
        $ueid = (int)$DB->get_field_sql(
            'SELECT ue.id
               FROM {user_enrolments} ue
               JOIN {enrol} e ON e.id = ue.enrolid
              WHERE e.courseid = :courseid AND e.enrol = :enrol AND ue.userid = :userid',
            ['courseid' => $course->id, 'enrol' => 'manual', 'userid' => $target->id]
        );

        $this->setAdminUser();
        manager::create_delegations([$real->id], [$target->id], ['notificationmode' => 'never']);
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($real);
        manager::start_delegated_session((int)$target->id);
        $_POST['sesskey'] = sesskey();

        return [$target, $ueid, $other];
    }

    /**
     * Arguments of core_user_update_users that rename an account.
     *
     * @param \stdClass $user The account.
     * @return array Arguments of the call.
     */
    private function rename_args(\stdClass $user): array {
        return ['users' => [['id' => (int)$user->id, 'firstname' => 'After']]];
    }

    /**
     * A function that marks the account dirty does not lift the Prohibits for the next function of the same request.
     */
    public function test_prohibit_holds_after_a_call_that_marks_the_account_dirty(): void {
        global $ACCESSLIB_PRIVATE, $DB, $USER;

        [$target, $ueid, $other] = $this->open_session();
        $system = \context_system::instance();
        $this->assertTrue(session_capabilities::is_delegated_session());
        $this->assertFalse(has_capability('moodle/user:update', $system));

        // Control: a dirty account reloads the access data at the next check, and the account's own role then answers.
        mark_user_dirty($USER->id);
        $this->assertTrue(has_capability('moodle/user:update', $system));
        session_capabilities::apply();
        $this->assertFalse(has_capability('moodle/user:update', $system));

        // The first function of the request unenrols the account from the course, which marks it dirty.
        $response = external_api::call_external_function('core_enrol_unenrol_user_enrolment', ['ueid' => $ueid], true);
        $this->assertFalse($response['error'], json_encode($response));
        $this->assertTrue($response['data']['result']);
        $this->assertFalse($DB->record_exists('user_enrolments', ['id' => $ueid]));
        $this->assertNotEmpty($ACCESSLIB_PRIVATE->dirtyusers[$USER->id]);

        // The second one needs a capability the session is prohibited, which the account's own role allows.
        $response = external_api::call_external_function('core_user_update_users', $this->rename_args($other), true);
        $this->assertTrue($response['error']);
        $this->assertSame('nopermissions', $response['exception']->errorcode);
        $this->assertSame('Before', $DB->get_field('user', 'firstname', ['id' => $other->id]));
        $this->assertFalse(has_capability('moodle/user:update', $system));

        // Control: the same call from the account's own session, outside the delegation, renames the other account.
        // The access data the delegated session stored for the account in this process is dropped, as a new session would.
        $this->setUser($target);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertFalse(session_capabilities::is_delegated_session());
        $_POST['sesskey'] = sesskey();
        $response = external_api::call_external_function('core_user_update_users', $this->rename_args($other), true);
        $this->assertFalse($response['error'], json_encode($response));
        $this->assertSame('After', $DB->get_field('user', 'firstname', ['id' => $other->id]));
    }

    /**
     * A context marked dirty between two functions does not lift the Prohibits either.
     */
    public function test_prohibit_holds_after_a_context_is_marked_dirty(): void {
        global $DB;

        [, , $other] = $this->open_session();
        $system = \context_system::instance();
        $this->assertFalse(has_capability('moodle/user:update', $system));

        // Control: a dirty system context reloads the access data at the next check.
        $system->mark_dirty();
        $this->assertTrue(has_capability('moodle/user:update', $system));
        session_capabilities::apply();
        $this->assertFalse(has_capability('moodle/user:update', $system));

        $system->mark_dirty();
        $response = external_api::call_external_function('core_user_update_users', $this->rename_args($other), true);
        $this->assertTrue($response['error']);
        $this->assertSame('nopermissions', $response['exception']->errorcode);
        $this->assertSame('Before', $DB->get_field('user', 'firstname', ['id' => $other->id]));
    }

    /**
     * Outside a delegated session the callback leaves the access data alone and lets core run the function.
     */
    public function test_callback_is_inert_outside_a_delegated_session(): void {
        global $USER;

        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertTrue(has_capability('moodle/user:editownprofile', \context_user::instance($USER->id)));
        $access = $USER->access;

        $info = external_api::external_function_info('core_user_update_users');
        $this->assertFalse(\local_delegateaccount_override_webservice_execution($info, []));
        $this->assertSame($access, $USER->access);
    }
}
