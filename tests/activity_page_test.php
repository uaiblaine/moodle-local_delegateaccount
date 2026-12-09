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
     * @return int Log row identifier.
     */
    private function log(int $realuserid, int $userid, int $time, int $anonymous = 0, ?int $relateduserid = null): int {
        global $DB;

        $context = \context_course::instance($this->course->id);

        return (int)$DB->insert_record('logstore_standard_log', (object)[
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
        ]);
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
     * The last access of several delegations, read in one query, is what each delegation's own read says.
     */
    public function test_last_access_of_a_page_equals_the_per_row_read(): void {
        global $DB;

        $now = time();
        $generator = $this->getDataGenerator();
        // One: open, two events. Two: no events. Three: events of another pair only. Four: revoked, events before and after.
        $one = $this->delegation($now - 10 * DAYSECS);
        $this->log((int)$one->realuserid, (int)$one->delegateduserid, $now - 5 * DAYSECS);
        $this->log((int)$one->realuserid, (int)$one->delegateduserid, $now - 3 * DAYSECS);
        $two = $this->delegation($now - 10 * DAYSECS);
        $three = $this->delegation($now - 10 * DAYSECS);
        $this->log((int)$three->delegateduserid, (int)$three->realuserid, $now - DAYSECS);
        $this->log((int)$one->realuserid, (int)$three->delegateduserid, $now - DAYSECS);
        $four = $this->delegation($now - 10 * DAYSECS);
        $this->log((int)$four->realuserid, (int)$four->delegateduserid, $now - 6 * DAYSECS);
        manager::revoke_delegations([(int)$four->id]);
        $DB->set_field('local_delegateaccount', 'timerevoked', $now - 4 * DAYSECS, ['id' => $four->id]);
        $this->log((int)$four->realuserid, (int)$four->delegateduserid, $now - 2 * DAYSECS);
        // Five: an expired period, an event after its end, and an anonymous event the viewer may not read.
        $five = $this->delegation($now - 10 * DAYSECS, $now - 7 * DAYSECS);
        $this->log((int)$five->realuserid, (int)$five->delegateduserid, $now - 8 * DAYSECS);
        $this->log((int)$five->realuserid, (int)$five->delegateduserid, $now - 8 * DAYSECS + 60, 1);
        $this->log((int)$five->realuserid, (int)$five->delegateduserid, $now - DAYSECS);

        $rows = array_map(fn(\stdClass $row): \stdClass => $DB->get_record('local_delegateaccount', ['id' => $row->id]), [
            $one, $two, $three, $four, $five,
        ]);
        $viewers = ['the administrator' => null, 'a person without the anonymous events' => $generator->create_user()];
        foreach ($viewers as $label => $viewer) {
            if ($viewer) {
                $this->setUser($viewer);
            }
            $expected = [];
            foreach ($rows as $row) {
                $expected[(int)$row->id] = manager::get_last_delegated_access($row);
            }
            $reads = $DB->perf_get_reads();
            $batch = manager::get_last_delegated_accesses($rows);
            $this->assertLessThanOrEqual(2, $DB->perf_get_reads() - $reads, $label);

            $this->assertSame($expected, $batch, $label);
            // Controls: the fixture holds delegations with an access and delegations without one, and a window that matters.
            $this->assertSame($now - 3 * DAYSECS, $batch[(int)$one->id], $label);
            $this->assertSame(0, $batch[(int)$two->id], $label);
            $this->assertSame(0, $batch[(int)$three->id], $label);
            $this->assertSame($now - 6 * DAYSECS, $batch[(int)$four->id], $label);
            $this->assertSame($now - 8 * DAYSECS + ($viewer ? 0 : 60), $batch[(int)$five->id], $label);
        }
    }
}
