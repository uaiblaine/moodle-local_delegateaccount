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
     * enrolment, cohort sync, guest access and a published LTI tool. So is the editing of enrolments, whose bulk form writes
     * without telling the plugin first. Enrolling and unenrolling people is not.
     */
    public function test_settings_that_let_the_person_in_later_are_prohibited(): void {
        $prohibited = [
            'enrol/cohort:config',
            'enrol/guest:config',
            'enrol/lti:config',
            'enrol/manual:manage',
            'enrol/self:config',
            'enrol/self:manage',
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
}
