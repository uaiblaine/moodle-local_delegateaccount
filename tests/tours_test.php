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
 * Tests for the move of the guided tours to language strings on upgrade.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('local_delegateaccount_update_tours')]
final class tours_test extends \advanced_testcase {
    /**
     * A tour renamed by case only is left alone instead of stopping the upgrade.
     *
     * A case-insensitive collation (MariaDB, MySQL) returns it for the English name of a shipped tour, and it is no key of
     * the shipped tours; PostgreSQL does not return it, so there the test pins the outcome only.
     */
    public function test_a_tour_renamed_by_case_only_is_left_alone(): void {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/local/delegateaccount/lib.php');
        $this->resetAfterTest();
        $english = get_string_manager()->get_string('tour_use_name', 'local_delegateaccount', null, 'en');
        $renamed = \core_text::strtoupper($english);
        $this->assertNotSame($english, $renamed);
        $tourid = $DB->insert_record('tool_usertours_tours', (object)[
            'name' => $renamed,
            'description' => '',
            'pathmatch' => '/local/delegateaccount/%',
            'enabled' => 1,
            'sortorder' => 0,
            'configdata' => '{}',
        ]);
        if ($DB->get_dbfamily() === 'mysql') {
            // The premise: the collation finds the renamed tour under the English name.
            $this->assertArrayHasKey($tourid, $DB->get_records_list('tool_usertours_tours', 'name', [$english]));
        }

        $this->assertSame(0, local_delegateaccount_update_tours());
        $this->assertSame($renamed, $DB->get_field('tool_usertours_tours', 'name', ['id' => $tourid]));
    }
}
