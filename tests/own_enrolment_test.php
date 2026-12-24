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
 * The person behind a delegated session gets no enrolment of their own out of it: the account may enrol other people, as
 * its role lets it, but not the real person, whose enrolment would last after the delegation.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\observer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\session_capabilities::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\hook\after_user_enrolled::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\hook\before_user_enrolment_updated::class)]
final class own_enrolment_test extends \advanced_testcase {
    /** @var \stdClass The course the delegated account teaches. */
    private \stdClass $course;

    /** @var \stdClass The authorised user. */
    private \stdClass $real;

    /** @var \stdClass The delegated account, an editing teacher of the course. */
    private \stdClass $target;

    /** @var \stdClass A learner nobody delegated anything to. */
    private \stdClass $other;

    /** @var \stdClass The manual enrolment method of the course. */
    private \stdClass $instance;

    /**
     * An editing teacher's account delegated to a person who is not enrolled in the teacher's course.
     */
    protected function setUp(): void {
        global $DB;

        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->real = $generator->create_user();
        $this->target = $generator->create_user();
        $this->other = $generator->create_user();
        $generator->enrol_user($this->target->id, $this->course->id, 'editingteacher');
        $this->instance = $DB->get_record('enrol', ['courseid' => $this->course->id, 'enrol' => 'manual'], '*', MUST_EXIST);
        $system = \context_system::instance();
        $roleid = $generator->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, $system->id);
        role_assign($roleid, $this->real->id, $system->id);
        manager::create_delegations([(int)$this->real->id], [(int)$this->target->id], ['notificationmode' => 'never']);
    }

    /**
     * Opens the delegated session, in which the account still enrols people in its course.
     */
    private function open_session(): void {
        $this->setUser($this->real);
        manager::start_delegated_session((int)$this->target->id);
        $this->assertTrue(session_capabilities::is_delegated_session());
        $this->assertTrue(has_capability('enrol/manual:enrol', \context_course::instance($this->course->id)));
    }

    /**
     * Enrols a person with the manual method and no role, as core's "Enrol users" dialogue does when no role is chosen.
     *
     * @param \stdClass $user Person.
     * @param int $timeend End of the enrolment, or zero.
     * @param int|null $status Status, or null to leave it as it is.
     */
    private function enrol(\stdClass $user, int $timeend = 0, ?int $status = null): void {
        enrol_get_plugin('manual')->enrol_user($this->instance, $user->id, null, 0, $timeend, $status);
    }

    /**
     * The enrolment of a person through the manual method.
     *
     * @param \stdClass $user Person.
     * @return \stdClass|false The row.
     */
    private function enrolment(\stdClass $user): \stdClass|false {
        global $DB;

        return $DB->get_record('user_enrolments', ['enrolid' => $this->instance->id, 'userid' => $user->id]);
    }

    /**
     * The real person is not enrolled from the session, and no trace of access is left; anybody else is, and so is the same
     * person from the account's own session.
     */
    public function test_the_real_person_is_not_enrolled_from_a_delegated_session(): void {
        global $DB;

        // The log stores are told once a transaction ends, and the one of the test would hide what they write.
        $this->preventResetByRollback();
        set_config('enabled_stores', 'logstore_standard', 'tool_log');
        set_config('buffersize', 0, 'logstore_standard');
        get_log_manager(true);
        $context = \context_course::instance($this->course->id);
        $this->open_session();

        try {
            $this->enrol($this->real);
            $this->fail('The person behind the delegated session was enrolled.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_ownenrolment', $exception->errorcode);
        }
        $this->assertFalse($this->enrolment($this->real));
        $this->assertFalse(is_enrolled($context, $this->real));
        // The log tells that the enrolment core had announced was taken back.
        $logged = fn(string $event): int => $DB->count_records('logstore_standard_log', [
            'eventname' => '\\core\\event\\' . $event,
            'relateduserid' => $this->real->id,
            'courseid' => $this->course->id,
        ]);
        $this->assertSame(1, $logged('user_enrolment_created'));
        $this->assertSame(1, $logged('user_enrolment_deleted'));

        // Control: the ordinary work of the account goes on in the same session.
        $this->enrol($this->other);
        $this->assertNotFalse($this->enrolment($this->other));

        // Control: the owner of the account enrols the same person.
        $this->setUser($this->target);
        $this->enrol($this->real);
        $this->assertNotFalse($this->enrolment($this->real));
    }

    /**
     * An enrolment the real person already has is neither reactivated nor extended from the session, and stays as it was.
     */
    public function test_the_enrolment_of_the_real_person_is_not_changed_from_a_delegated_session(): void {
        $ended = time() - DAYSECS;
        $this->enrol($this->real, $ended, ENROL_USER_SUSPENDED);
        $this->enrol($this->other, $ended, ENROL_USER_SUSPENDED);
        $before = $this->enrolment($this->real);
        $this->open_session();
        $plugin = enrol_get_plugin('manual');

        $changes = [
            'reactivated' => fn(\stdClass $user) => $plugin->update_user_enrol($this->instance, $user->id, ENROL_USER_ACTIVE),
            'extended' => fn(\stdClass $user) => $plugin->update_user_enrol($this->instance, $user->id, null, null, 0),
            'enrolled again' => fn(\stdClass $user) => $this->enrol($user, time() + DAYSECS, ENROL_USER_ACTIVE),
        ];
        foreach ($changes as $name => $change) {
            try {
                $change($this->real);
                $this->fail("The enrolment of the person behind the session was $name.");
            } catch (\moodle_exception $exception) {
                $this->assertSame('error_ownenrolment', $exception->errorcode, $name);
            }
            $this->assertEquals($before, $this->enrolment($this->real), $name);

            // Control: the same change of another person's enrolment is written.
            $old = $this->enrolment($this->other);
            $change($this->other);
            $this->assertNotEquals($old, $this->enrolment($this->other), $name);
        }
    }

    /**
     * Enrolling again, with nothing to change, a person who is already enrolled leaves their enrolment alone.
     */
    public function test_an_enrolment_from_before_the_session_is_kept(): void {
        $this->enrol($this->real);
        $before = $this->enrolment($this->real);
        $this->assertNotFalse($before);
        $this->open_session();

        $this->enrol($this->real);

        $this->assertEquals($before, $this->enrolment($this->real));
    }

    /**
     * The settings that let the real person in later, outside the session, are held back in the account's courses: self
     * enrolment, cohort sync, guest access and a published LTI tool. So are adding a method of any kind, and the editing of
     * enrolments, whose bulk form writes without telling the plugin first. Enrolling and unenrolling people is not.
     */
    public function test_settings_that_let_the_person_in_later_are_prohibited(): void {
        $prohibited = [
            'enrol/cohort:config',
            'enrol/guest:config',
            'enrol/lti:config',
            'enrol/manual:manage',
            'enrol/self:config',
            'enrol/self:manage',
            'moodle/course:enrolconfig',
        ];
        $same = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $context = \context_course::instance($this->course->id);
        $this->open_session();

        foreach ($prohibited as $capability) {
            // Control: another teacher of the course holds it.
            $this->assertTrue(has_capability($capability, $context, $same), $capability);
            $this->assertFalse(has_capability($capability, $context), $capability);
        }
        foreach (['enrol/manual:enrol', 'enrol/manual:unenrol'] as $capability) {
            $this->assertTrue(has_capability($capability, $context), $capability);
        }
    }

    /**
     * Gives the account a role that restores and copies courses with their people, and enrols the real person and somebody
     * else in the course.
     */
    private function prepare_manager_account(): void {
        global $CFG;

        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $this->getDataGenerator()->role_assign('manager', $this->target->id);
        foreach ([$this->real, $this->other] as $user) {
            $this->getDataGenerator()->enrol_user($user->id, $this->course->id, 'student');
        }
    }

    /**
     * Leaves the current session as another process sees it: core's helper that runs the tasks keeps a current user who is
     * the one of the task, with the mark of the delegated session, and accesslib keeps the access data of the session.
     */
    private function leave_session(): void {
        $this->setUser(null);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertFalse(session_capabilities::is_delegated_session());
    }

    /**
     * Runs the queued tasks of one class as cron does: with the account that queued them, outside its session.
     *
     * @param string $class Class of the tasks.
     */
    private function run_queued(string $class): void {
        $this->leave_session();
        ob_start();
        try {
            $this->runAdhocTasks($class);
        } finally {
            ob_end_clean();
        }
    }

    /**
     * Queues the restore of a backup of the course with its people into a new course, as backup/restore.php does, and runs it.
     *
     * @param \stored_file $file The backup.
     * @param bool $methods Whether to ask for the enrolment methods of the backup always, as the form offers.
     * @return \context_course The course restored.
     */
    private function restore_in_background(\stored_file $file, bool $methods = false): \context_course {
        global $DB, $USER;

        $directory = \restore_controller::get_tempdir_name($this->course->id, $USER->id);
        $file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), make_backup_temp_directory($directory));
        [$fullname, $shortname] = \restore_dbops::calculate_course_names(0, 'Restored', 'restored');
        $courseid = \restore_dbops::create_new_course($fullname, $shortname, $this->course->category);
        $controller = new \restore_controller(
            $directory,
            $courseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_ASYNC,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $setting = $controller->get_plan()->get_setting('enrolments');
        // The form does not let a locked setting be changed.
        if ($methods && $setting->get_status() === \base_setting::NOT_LOCKED) {
            $setting->set_value(\backup::ENROL_ALWAYS);
        }
        // The session gives no roles, so core warns that it cannot map the ones of the backup, and goes on.
        $controller->execute_precheck();
        $this->assertArrayNotHasKey('errors', $controller->get_precheck_results());
        $restoreid = $controller->get_restoreid();
        $controller->destroy();
        $task = new \core\task\asynchronous_restore_task();
        $task->set_userid($USER->id);
        $task->set_custom_data(['backupid' => $restoreid]);
        \core\task\manager::queue_adhoc_task($task);

        $this->run_queued(\core\task\asynchronous_restore_task::class);

        $status = $DB->get_field('backup_controllers', 'status', ['backupid' => $restoreid], MUST_EXIST);
        $this->assertEquals(\backup::STATUS_FINISHED_OK, $status);
        return \context_course::instance($courseid);
    }

    /**
     * Backs the course up with its people.
     *
     * @return \stored_file The backup.
     */
    private function back_up(): \stored_file {
        global $USER;

        $backup = new \backup_controller(
            \backup::TYPE_1COURSE,
            $this->course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id
        );
        $backup->execute_plan();
        $file = $backup->get_results()['backup_destination'];
        $backup->destroy();

        return $file;
    }

    /**
     * A restore queued from the session runs in cron, where nothing tells that it was a delegated session: it restores the
     * course without its people, so the real person is not enrolled in it.
     */
    public function test_a_restore_queued_from_the_session_enrols_nobody(): void {
        $this->prepare_manager_account();
        $file = $this->back_up();

        $this->open_session();
        $context = $this->restore_in_background($file);
        $this->assertFalse(is_enrolled($context, $this->real));
        $this->assertFalse(is_enrolled($context, $this->other));

        // Control: the same restore from the account's own session brings the people of the backup.
        $this->setUser($this->target);
        $context = $this->restore_in_background($file);
        $this->assertTrue(is_enrolled($context, $this->real));
        $this->assertTrue(is_enrolled($context, $this->other));
    }

    /**
     * Whether a course has the open self enrolment method that the backup of the test holds.
     *
     * @param \context_course $context Course.
     * @return bool
     */
    private function has_open_door(\context_course $context): bool {
        global $DB;

        return $DB->record_exists('enrol', [
            'courseid' => $context->instanceid,
            'enrol' => 'self',
            'name' => 'Open door',
            'status' => ENROL_INSTANCE_ENABLED,
        ]);
    }

    /**
     * A restore writes the enrolment methods of the backup without asking for the capability to configure each one, so the
     * session cannot ask for them: a self enrolment method would let the real person in after the delegation.
     */
    public function test_a_restore_from_the_session_brings_no_enrolment_method(): void {
        $this->prepare_manager_account();
        enrol_get_plugin('self')->add_instance($this->course, ['name' => 'Open door', 'status' => ENROL_INSTANCE_ENABLED]);
        $file = $this->back_up();

        $this->open_session();
        $this->assertFalse($this->has_open_door($this->restore_in_background($file, true)));

        // Control: the account's own session restores the method.
        $this->setUser($this->target);
        $this->assertTrue($this->has_open_door($this->restore_in_background($file, true)));
    }

    /**
     * Restores a deleted course from the recycle bin of its category, as admin/tool/recyclebin/index.php does.
     *
     * The course had an activity, somebody else as a student, and the real person as a teacher with a second role that lets
     * them in without an enrolment.
     *
     * @param \stdClass $user Whose session restores it; the authorised user's is the delegated one.
     * @param string $shortname Short name of the course.
     * @return \context_course The course restored.
     */
    private function restore_from_bin(\stdClass $user, string $shortname): \context_course {
        global $DB;

        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['shortname' => $shortname, 'category' => $this->course->category]);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Reading']);
        $generator->enrol_user($this->real->id, $course->id, 'editingteacher');
        $generator->enrol_user($this->other->id, $course->id, 'student');
        $generator->role_assign('manager', $this->real->id, \context_course::instance($course->id));
        delete_course($course, false);

        if ($user === $this->real) {
            $this->open_session();
        } else {
            $this->setUser($user);
        }
        $bin = new \tool_recyclebin\category_bin($this->course->category);
        $this->assertTrue($bin->can_restore());
        $items = $bin->get_items();
        $this->assertCount(1, $items);
        $bin->restore_item(reset($items));
        $this->assertCount(0, $bin->get_items());

        $courseid = $DB->get_field('course', 'id', ['shortname' => $shortname], MUST_EXIST);
        // The steps that follow the enrolments ran too.
        $this->assertTrue($DB->record_exists('page', ['course' => $courseid, 'name' => 'Reading']));
        $context = \context_course::instance($courseid);
        $this->assertTrue(is_enrolled($context, $this->other));
        $this->assertCount(1, get_user_roles($context, $this->other->id, false));

        return $context;
    }

    /**
     * The recycle bin restores a course at once and in the name of an administrator, so no capability holds its people back.
     * The course comes back whole from the session, but for the enrolment and the roles of the real person.
     */
    public function test_a_course_restored_from_the_recycle_bin_is_whole_without_the_real_person(): void {
        set_config('categorybinenable', 1, 'tool_recyclebin');
        $this->prepare_manager_account();

        $context = $this->restore_from_bin($this->real, 'binsession');
        $this->assertFalse(is_enrolled($context, $this->real));
        $this->assertCount(0, get_user_roles($context, $this->real->id, false));

        // Control: from the account's own session the same person comes back with both roles.
        $context = $this->restore_from_bin($this->target, 'binown');
        $this->assertTrue(is_enrolled($context, $this->real));
        $this->assertCount(2, get_user_roles($context, $this->real->id, false));
    }

    /**
     * Core enrols the people with a role in the category while it creates a course there. The course is created whole, and the
     * real person, who is one of them, is not enrolled by the session.
     */
    public function test_a_course_created_in_a_synchronised_category_is_whole_without_the_real_person(): void {
        $this->prepare_manager_account();
        $generator = $this->getDataGenerator();
        $category = $generator->create_category();
        $roleid = $generator->create_role();
        assign_capability('enrol/category:synchronised', CAP_ALLOW, $roleid, \context_system::instance()->id);
        foreach ([$this->real, $this->other] as $user) {
            role_assign($roleid, $user->id, \context_coursecat::instance($category->id)->id);
        }
        \core\plugininfo\enrol::enable_plugin('category', 1);
        $create = function (string $shortname) use ($category): \context_course {
            // The tags are written after the enrolments.
            $course = create_course((object)[
                'category' => $category->id,
                'fullname' => $shortname,
                'shortname' => $shortname,
                'tags' => ['afterwards'],
            ]);
            $this->assertCount(1, \core_tag_tag::get_item_tags('core', 'course', $course->id));

            return \context_course::instance($course->id);
        };

        $this->open_session();
        $context = $create('syncsession');
        $this->assertFalse(is_enrolled($context, $this->real));
        $this->assertTrue(is_enrolled($context, $this->other));

        // Control: the account's own session enrols both.
        $this->setUser($this->target);
        $context = $create('syncown');
        $this->assertTrue(is_enrolled($context, $this->real));
        $this->assertTrue(is_enrolled($context, $this->other));
    }

    /**
     * Posts the form that copies the course with the enrolments of its students, and runs the copy.
     *
     * @param string $shortname Short name of the copy.
     * @return \context_course The copy.
     */
    private function copy_in_background(string $shortname): \context_course {
        global $DB;

        $roleid = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        $_POST['sesskey'] = sesskey();
        $form = http_build_query([
            'courseid' => $this->course->id,
            'returnto' => '',
            'returnurl' => '',
            'sesskey' => sesskey(),
            '_qf__core_backup_output_copy_form' => 1,
            'fullname' => $shortname,
            'shortname' => $shortname,
            'category' => $this->course->category,
            'visible' => 1,
            'startdate' => ['day' => 5, 'month' => 5, 'year' => 2026, 'hour' => 0, 'minute' => 0],
            'idnumber' => '',
            'userdata' => 0,
            'role_' . $roleid => $roleid,
        ]);
        $answer = \core_external\external_api::call_external_function(
            'core_backup_submit_copy_form',
            ['jsonformdata' => json_encode($form)]
        );
        $this->assertFalse($answer['error'], json_encode($answer));

        $this->run_queued(\core\task\asynchronous_copy_task::class);

        return \context_course::instance($DB->get_field('course', 'id', ['shortname' => $shortname], MUST_EXIST));
    }

    /**
     * The copy of a course runs in cron too. Core offers to keep its enrolments only to who may create users in a restore,
     * which the session may not, so the role posted anyway is ignored and nobody is enrolled in the copy.
     */
    public function test_a_copy_queued_from_the_session_enrols_nobody(): void {
        $this->prepare_manager_account();

        $this->open_session();
        $context = $this->copy_in_background('copysession');
        $this->assertFalse(is_enrolled($context, $this->real));
        $this->assertFalse(is_enrolled($context, $this->other));

        // Control: the same copy from the account's own session keeps the enrolments.
        $this->setUser($this->target);
        $context = $this->copy_in_background('copyown');
        $this->assertTrue(is_enrolled($context, $this->real));
        $this->assertTrue(is_enrolled($context, $this->other));
    }
}
