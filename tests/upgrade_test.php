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
 * Tests of the upgrade of a site that has 1.3.5-m503+uai.1.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_delegateaccount_upgrade')]
final class upgrade_test extends \advanced_testcase {
    /** The version of the last release of the fork before the steps under test. */
    private const FROM = 2026121101;

    /**
     * Runs the steps a site at self::FROM has not run.
     */
    private function upgrade(): void {
        global $CFG;

        require_once($CFG->libdir . '/upgradelib.php');
        require_once(__DIR__ . '/../db/upgrade.php');
        set_config('version', self::FROM, 'local_delegateaccount');
        $this->assertTrue(xmldb_local_delegateaccount_upgrade(self::FROM));
    }

    /**
     * Every step runs, up to the version of the files: none is numbered below the release it upgrades from.
     */
    public function test_every_step_runs(): void {
        $this->resetAfterTest();
        $plugin = new \stdClass();
        require(__DIR__ . '/../version.php');

        $this->upgrade();

        $this->assertSame((int)$plugin->version, (int)get_config('local_delegateaccount', 'version'));
    }

    /**
     * A message saved for both recipients is kept for each, and the choice of the site about the courses stays as it was.
     */
    public function test_settings_are_carried_over(): void {
        $this->resetAfterTest();
        $component = 'local_delegateaccount';
        set_config('notificationsubject_granted_en', 'Granted', $component);
        set_config('notificationtemplate_revoked_pt_br', '<p>Revogado</p>', $component);
        set_config('notificationtemplate_revoked_target_pt_br', '<p>Outro</p>', $component);
        set_config('messagelanguage', 'en', $component);
        set_config('realusercourseaccess', '0', $component);

        $this->upgrade();

        $this->assertSame('Granted', get_config($component, 'notificationsubject_granted_authorised_en'));
        $this->assertSame('Granted', get_config($component, 'notificationsubject_granted_target_en'));
        $this->assertSame('<p>Revogado</p>', get_config($component, 'notificationtemplate_revoked_authorised_pt_br'));
        $this->assertSame('<p>Outro</p>', get_config($component, 'notificationtemplate_revoked_target_pt_br'));
        $this->assertFalse(get_config($component, 'notificationsubject_granted_en'));
        $this->assertFalse(get_config($component, 'notificationtemplate_revoked_pt_br'));
        $this->assertFalse(get_config($component, 'messagelanguage'));
        $this->assertSame('0', get_config($component, 'realusercourseaccess'));
        $this->assertFalse(session_capabilities::real_user_course_access_enabled());
    }

    /**
     * The last use comes from the log of the site, except where it is already known.
     */
    public function test_last_use_is_read_from_the_log(): void {
        global $DB;

        $this->resetAfterTest();
        $now = time();
        $ids = [];
        foreach (['used', 'unused', 'known'] as $case) {
            $real = $this->getDataGenerator()->create_user();
            $target = $this->getDataGenerator()->create_user();
            $ids[$case] = (int)$DB->insert_record('local_delegateaccount', (object)[
                'realuserid' => $real->id,
                'delegateduserid' => $target->id,
                'timestart' => $now - WEEKSECS,
                'timeend' => $now - DAYSECS,
                'activekey' => 0,
                'timelastused' => $case === 'known' ? 5 : 0,
                'timecreated' => $now - WEEKSECS,
                'timemodified' => $now - WEEKSECS,
            ]);
            // In the period, twice; after its end; and by the account itself, with nobody behind it.
            $uses = [
                [$now - 3 * DAYSECS, $real->id],
                [$now - 2 * DAYSECS, $real->id],
                [$now, $real->id],
                [$now - DAYSECS - 1, null],
            ];
            foreach ($case === 'unused' ? [end($uses)] : $uses as [$time, $realuserid]) {
                $DB->insert_record('logstore_standard_log', (object)[
                    'eventname' => '\core\event\course_viewed',
                    'component' => 'core',
                    'action' => 'viewed',
                    'target' => 'course',
                    'crud' => 'r',
                    'edulevel' => 0,
                    'contextid' => SYSCONTEXTID,
                    'contextlevel' => CONTEXT_SYSTEM,
                    'contextinstanceid' => 0,
                    'userid' => $target->id,
                    'realuserid' => $realuserid,
                    'anonymous' => 0,
                    'timecreated' => $time,
                ]);
            }
        }

        $this->upgrade();

        $lastused = fn(string $case): int
            => (int)$DB->get_field('local_delegateaccount', 'timelastused', ['id' => $ids[$case]]);
        $this->assertSame($now - 2 * DAYSECS, $lastused('used'));
        $this->assertSame(0, $lastused('unused'));
        $this->assertSame(5, $lastused('known'));
    }

    /**
     * A delegation from before the columns of the earlier periods existed gets them empty, and its next change fills them.
     */
    public function test_the_columns_of_the_earlier_periods_are_added(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $target = $this->getDataGenerator()->create_user();
        $delegation = $this->getDataGenerator()->get_plugin_generator('local_delegateaccount')->create_delegation([
            'realuserid' => get_admin()->id,
            'delegateduserid' => $target->id,
        ]);
        $table = new \xmldb_table('local_delegateaccount');
        foreach (['paststart', 'pastend'] as $name) {
            $DB->get_manager()->drop_field($table, new \xmldb_field($name));
        }
        $this->assertArrayNotHasKey('paststart', $DB->get_columns('local_delegateaccount'));

        $this->upgrade();

        $record = $DB->get_record('local_delegateaccount', ['id' => $delegation->id], '*', MUST_EXIST);
        $this->assertSame([0, 0], [(int)$record->paststart, (int)$record->pastend]);
        manager::update_delegation((int)$record->id, time() + DAYSECS, 0, manager::NOTIFICATION_NEVER);
        $record = $DB->get_record('local_delegateaccount', ['id' => $delegation->id], '*', MUST_EXIST);
        $this->assertSame((int)$delegation->timestart, (int)$record->paststart);
    }
}
