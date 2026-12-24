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

use local_delegateaccount\output\exporter;

/**
 * Tests of the activity of a delegation and the last access shown in the lists.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\output\exporter::class)]
final class activity_page_test extends \advanced_testcase {
    /** @var \stdClass The course the events are about. */
    private \stdClass $course;

    /** @var int Role that lets a person use delegated accounts, created on first use. */
    private int $roleid = 0;

    /**
     * The standard log store is the reader, and the site has a course for the events.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enabled_stores', 'logstore_standard', 'tool_log');
        set_config('buffersize', 0, 'logstore_standard');
        get_log_manager(true);
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');
        $this->course = $this->getDataGenerator()->create_course();
    }

    /**
     * Writes one logged event as the delegated account, through a delegation of the authorised user.
     *
     * @param int $realuserid Authorised user.
     * @param int $userid Delegated account.
     * @param int $time Time of the event.
     * @param int $anonymous Whether the event is anonymous.
     * @param int|null $relateduserid User the event is about.
     * @param array $fields Fields of the row to write instead of the ones of a course view.
     * @return int Log row identifier.
     */
    private function log(
        int $realuserid,
        int $userid,
        int $time,
        int $anonymous = 0,
        ?int $relateduserid = null,
        array $fields = []
    ): int {
        global $DB;

        $context = \context_course::instance($this->course->id);

        return (int)$DB->insert_record('logstore_standard_log', (object)($fields + [
            'eventname' => '\\core\\event\\course_viewed',
            'component' => 'core',
            'action' => 'viewed',
            'target' => 'course',
            'crud' => 'r',
            'edulevel' => 2,
            'contextid' => $context->id,
            'contextlevel' => CONTEXT_COURSE,
            'contextinstanceid' => $this->course->id,
            'userid' => $userid,
            'courseid' => $this->course->id,
            'relateduserid' => $relateduserid,
            'anonymous' => $anonymous,
            'other' => 'N;',
            'timecreated' => $time,
            'origin' => 'web',
            'ip' => '127.0.0.1',
            'realuserid' => $realuserid,
        ]));
    }

    /**
     * Creates a delegation between two new people.
     *
     * @param int $start Start of the period.
     * @param int $end End of the period, or zero.
     * @return \stdClass The delegation record.
     */
    private function delegation(int $start, int $end = 0): \stdClass {
        global $DB;

        $generator = $this->getDataGenerator();
        $real = $generator->create_user();
        $target = $generator->create_user();
        $system = \context_system::instance();
        if (!$this->roleid) {
            $this->roleid = $generator->create_role();
            assign_capability('local/delegateaccount:use', CAP_ALLOW, $this->roleid, $system->id, true);
        }
        role_assign($this->roleid, $real->id, $system->id);
        accesslib_clear_all_caches_for_unit_testing();
        manager::create_delegations([(int)$real->id], [(int)$target->id], [
            'timestart' => $start,
            'timeend' => $end,
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);

        return $DB->get_record('local_delegateaccount', [
            'realuserid' => $real->id,
            'delegateduserid' => $target->id,
        ], '*', MUST_EXIST);
    }

    /**
     * The person an activity row names as related is named only while the account exists: core keeps the name of a deleted
     * account in its row.
     */
    public function test_activity_row_does_not_name_a_deleted_related_user(): void {
        global $DB;

        $live = $this->getDataGenerator()->create_user(['firstname' => 'Zqlive', 'lastname' => 'Related']);
        $gone = $this->getDataGenerator()->create_user(['firstname' => 'Zqgone', 'lastname' => 'Related']);
        $event = fn(int $userid): \stdClass => (object)[
            'id' => 1,
            'contextid' => \context_course::instance($this->course->id)->id,
            'timecreated' => time(),
            'component' => 'core',
            'eventname' => '\\core\\event\\course_viewed',
            'relateduserid' => $userid,
        ];

        // Control: a live person is named.
        $this->assertSame('Zqlive Related', exporter::activity_row($event((int)$live->id))['relateduser']);

        delete_user($DB->get_record('user', ['id' => $gone->id]));
        $this->assertSame('Zqgone', $DB->get_field('user', 'firstname', ['id' => $gone->id]));
        $row = exporter::activity_row($event((int)$gone->id));
        $this->assertStringNotContainsString('Zqgone', $row['relateduser']);
        $this->assertSame(get_string('delegation_unknown_user', 'local_delegateaccount'), $row['relateduser']);
    }

    /**
     * Only the first ten distinct words of the first two hundred characters of a search are read.
     */
    public function test_search_is_bounded(): void {
        $now = time();
        $delegation = $this->delegation($now - DAYSECS);
        $this->log((int)$delegation->realuserid, (int)$delegation->delegateduserid, $now - 60);
        $search = fn(string $text): int => manager::get_delegation_activity_page(
            (int)$delegation->id,
            0,
            10,
            0,
            0,
            '',
            '',
            $text
        )['total'];
        $ten = 'c o r e v i w d s u';

        // Controls: a word that matches nothing refuses the row, as the tenth word does; ten matching words find it.
        $this->assertSame(1, $search($ten));
        $this->assertSame(0, $search('zzznomatch'));
        $this->assertSame(0, $search('c o r e v i w d s zzznomatch'));

        // The eleventh word is ignored, and repeating a word does not use up the ten.
        $this->assertSame(1, $search($ten . ' zzznomatch'));
        $this->assertSame(1, $search('c c c c c c c c c c o r e v i w d s u zzznomatch'));

        // Past two hundred characters nothing is read.
        $long = str_repeat('c ', 100);
        $this->assertSame(200, \core_text::strlen($long));
        $this->assertSame(1, $search($long . 'zzznomatch'));
        $this->assertSame(0, $search(substr($long, 0, 50) . 'zzznomatch'));
    }

    /**
     * Times of the events the report of a delegation shows, the newest first.
     *
     * @param \stdClass $delegation Delegation.
     * @return int[] Times.
     */
    private function reported(\stdClass $delegation): array {
        $page = manager::get_delegation_activity_page((int)$delegation->id, 0, 50);

        return array_map(fn(\stdClass $event): int => (int)$event->timecreated, $page['events']);
    }

    /**
     * Ways to change the period of a delegation.
     *
     * @return array Name, then a closure that writes the period.
     */
    public static function period_door_provider(): array {
        return [
            'one' => [fn(\stdClass $delegation, int $start, int $end) => manager::update_delegation(
                (int)$delegation->id,
                $start,
                $end,
                manager::NOTIFICATION_NEVER
            )],
            'several' => [fn(\stdClass $delegation, int $start, int $end) => manager::update_delegations(
                [(int)$delegation->id],
                0,
                $start,
                $end,
                manager::NOTIFICATION_NEVER
            )],
        ];
    }

    /**
     * What was done through a delegation stays in its report when its period moves later, however many times it moves.
     *
     * @param \Closure $update Writes the period.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('period_door_provider')]
    public function test_a_later_period_keeps_what_was_done_before(\Closure $update): void {
        global $DB;

        $now = time();
        $earlier = $this->delegation($now - 40 * DAYSECS, $now - 30 * DAYSECS);
        $real = (int)$earlier->realuserid;
        $target = (int)$earlier->delegateduserid;
        manager::revoke_delegations([(int)$earlier->id]);
        manager::create_delegations([$real], [$target], [
            'timestart' => $now - 20 * DAYSECS,
            'timeend' => $now - 10 * DAYSECS,
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);
        $id = manager::get_current_delegation_id($real, $target);
        $delegation = $DB->get_record('local_delegateaccount', ['id' => $id], '*', MUST_EXIST);
        $done = $now - 15 * DAYSECS;
        $this->log($real, $target, $done);
        // Controls: what was done through the earlier delegation, and before either, belongs to other reports.
        $this->log($real, $target, $now - 35 * DAYSECS);
        $this->log($real, $target, $now - 50 * DAYSECS);
        $this->assertSame([$done], $this->reported($delegation));

        $update($delegation, $now - DAYSECS, $now + DAYSECS);
        $this->assertSame([$done], $this->reported($delegation));

        $update($delegation, $now + DAYSECS, $now + 2 * DAYSECS);
        $this->assertSame([$done], $this->reported($delegation));
        $this->assertSame([$now - 35 * DAYSECS], $this->reported($earlier));
    }

    /**
     * An end moved to a past day does not take away what was done between that day and the change; what comes after the change
     * was not done through the delegation.
     *
     * @param \Closure $update Writes the period.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('period_door_provider')]
    public function test_a_shorter_period_keeps_what_was_done_until_the_change(\Closure $update): void {
        $now = time();
        $delegation = $this->delegation($now - 20 * DAYSECS);
        $real = (int)$delegation->realuserid;
        $target = (int)$delegation->delegateduserid;
        $done = $now - 5 * DAYSECS;
        $this->log($real, $target, $done);

        $update($delegation, $now - 20 * DAYSECS, $now - 10 * DAYSECS);

        $this->log($real, $target, $now + HOURSECS);
        $this->assertSame([$done], $this->reported($delegation));
    }

    /**
     * A period that never began leaves nothing behind when it changes: the account could not be opened in it.
     */
    public function test_a_period_that_never_began_widens_nothing(): void {
        global $DB;

        $now = time();
        $delegation = $this->delegation($now + 5 * DAYSECS, $now + 6 * DAYSECS);
        $real = (int)$delegation->realuserid;
        $target = (int)$delegation->delegateduserid;
        // Core's own Log in as of the same two people, a day before the delegation begins.
        $this->log($real, $target, $now + 9 * DAYSECS);

        manager::update_delegation((int)$delegation->id, $now + 10 * DAYSECS, $now + 20 * DAYSECS, manager::NOTIFICATION_NEVER);

        $this->assertSame([], $this->reported($delegation));
        $record = $DB->get_record('local_delegateaccount', ['id' => $delegation->id], '*', MUST_EXIST);
        $this->assertSame([$now + 10 * DAYSECS, $now + 20 * DAYSECS], manager::get_activity_period($record));

        // Control: once a period has begun, the report starts where it did.
        manager::update_delegation((int)$delegation->id, $now - 2 * DAYSECS, 0, manager::NOTIFICATION_NEVER);
        manager::update_delegation((int)$delegation->id, $now + DAYSECS, $now + 3 * DAYSECS, manager::NOTIFICATION_NEVER);
        $record = $DB->get_record('local_delegateaccount', ['id' => $delegation->id], '*', MUST_EXIST);
        $this->assertSame([$now - 2 * DAYSECS, $now + 3 * DAYSECS], manager::get_activity_period($record));
    }

    /**
     * The page of the report says the days it covers, the ones before a change of the period included.
     */
    public function test_the_page_offers_the_days_the_report_covers(): void {
        global $CFG, $DB, $OUTPUT, $PAGE, $SITE;

        $now = time();
        $delegation = $this->delegation($now - 20 * DAYSECS, $now - 10 * DAYSECS);
        manager::update_delegation((int)$delegation->id, $now - DAYSECS, $now + DAYSECS, manager::NOTIFICATION_NEVER);
        $_GET = ['realuserid' => $delegation->realuserid, 'delegationid' => $delegation->id];

        ob_start();
        try {
            (static function () use ($CFG, $DB, $OUTPUT, $PAGE, $SITE): void {
                require($CFG->dirroot . '/local/delegateaccount/pages/activity.php');
            })();
        } finally {
            $html = ob_get_clean();
            $_GET = [];
        }

        $day = fn(int $time): string => (new \DateTimeImmutable('@' . $time))
            ->setTimezone(\core_date::get_user_timezone_object())->format('Y-m-d');
        $props = html_entity_decode($html, ENT_QUOTES);
        $this->assertStringContainsString('"mindate":"' . $day($now - 20 * DAYSECS) . '"', $props);
        $this->assertStringContainsString('"maxdate":"' . $day($now) . '"', $props);
        $this->assertStringContainsString(userdate($now - 20 * DAYSECS), $props);
    }

    /**
     * An event whose description holds markup, or a bare `<`, does not fail the page it is on: the description comes whole,
     * as text, and an HTML one loses its tags.
     */
    public function test_descriptions_with_markup_do_not_fail_the_page(): void {
        $now = time();
        $delegation = $this->delegation($now - DAYSECS);
        $real = (int)$delegation->realuserid;
        $target = (int)$delegation->delegateduserid;
        $events = [
            // A search for `x <`, which any delegated session can make from the address of the course search.
            ['courses_searched', ['query' => 'x <']],
            // What a mail server answers holds addresses between angle brackets.
            ['email_failed', ['subject' => 'S', 'message' => 'M', 'errorinfo' => 'failed: a@b.c: <a@b.c>: rejected']],
            // Core formats this one as HTML.
            ['virus_infected_file_detected', ['viruses' => ['EICAR'], 'incidentdetails' => 'Found & removed']],
        ];
        foreach ($events as $index => [$name, $other]) {
            $action = substr(strrchr($name, '_'), 1);
            $this->log($real, $target, $now - 60 - $index, 0, null, [
                'eventname' => '\\core\\event\\' . $name,
                'action' => $action,
                'target' => substr($name, 0, -strlen('_' . $action)),
                'other' => json_encode($other),
                'contextid' => \context_system::instance()->id,
                'contextlevel' => CONTEXT_SYSTEM,
                'contextinstanceid' => 0,
                'courseid' => 0,
            ]);
        }
        // Control: an ordinary event on the same page.
        $this->log($real, $target, $now - 120);

        $_POST['sesskey'] = sesskey();
        $response = \core_external\external_api::call_external_function('local_delegateaccount_get_activity_list', [
            'delegationid' => (int)$delegation->id,
        ]);

        $this->assertFalse($response['error'], json_encode($response['exception'] ?? null));
        $this->assertCount(4, $response['data']['rows']);
        [$search, $email, $virus, $view] = array_column($response['data']['rows'], 'description');
        $this->assertStringEndsWith("for the term 'x <'.", $search);
        $this->assertStringContainsString('<a@b.c>: rejected', $email);
        $this->assertSame('Found & removed', $virus);
        $this->assertStringContainsString("The user with id '$target' viewed the course", $view);
    }
}
