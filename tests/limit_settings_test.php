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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/adminlib.php');

/**
 * Tests of the numeric limits of the site settings: a negative number is refused when saved and read as no limit.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\admin_setting_nonnegativeint::class)]
final class limit_settings_test extends \advanced_testcase {
    /**
     * The limits.
     *
     * @return array Setting names.
     */
    public static function limit_provider(): array {
        return [
            'delegations per person' => ['maxdelegationsperuser'],
            'maximum duration' => ['maximumdurationdays'],
            'bulk operations' => ['maxbulkoperations'],
            'user menu entries' => ['usermenulimit'],
        ];
    }

    /**
     * A negative number is refused when the setting is saved and nothing is stored; zero and a positive number are saved.
     *
     * @param string $name Setting name.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('limit_provider')]
    public function test_a_negative_limit_is_not_saved(string $name): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $page = admin_get_root(true, true)->locate('local_delegateaccount_settings');
        $this->assertNotNull($page);
        $setting = $page->settings->{$name} ?? null;
        $this->assertNotNull($setting);
        $this->assertInstanceOf(admin_setting_nonnegativeint::class, $setting);

        // Control: a positive number and zero are saved.
        $this->assertSame('', $setting->write_setting('7'));
        $this->assertSame('7', get_config('local_delegateaccount', $name));
        $this->assertSame('', $setting->write_setting('0'));
        $this->assertSame('0', get_config('local_delegateaccount', $name));

        $this->assertNotSame('', $setting->write_setting('-1'));
        $this->assertSame('0', get_config('local_delegateaccount', $name));
        $this->assertNotSame('', $setting->write_setting('abc'));
    }

    /**
     * A negative value that is already stored (an import, a hand-edited configuration) reads as no limit, not as a limit that
     * blocks every creation.
     */
    public function test_a_stored_negative_limit_reads_as_none(): void {
        $this->resetAfterTest();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');

        // Control: a limit of one is exceeded by two new delegations.
        set_config('maxdelegationsperuser', 1, 'local_delegateaccount');
        $this->assertNotNull(manager::get_delegation_limit_error([42 => 2]));
        set_config('maxdelegationsperuser', -1, 'local_delegateaccount');
        $this->assertNull(manager::get_delegation_limit_error([42 => 2]));

        set_config('maxbulkoperations', 1, 'local_delegateaccount');
        $this->assertNotNull(manager::get_bulk_operation_error(2));
        set_config('maxbulkoperations', -5, 'local_delegateaccount');
        $this->assertNull(manager::get_bulk_operation_error(2));

        set_config('allowopenended', 0, 'local_delegateaccount');
        set_config('maximumdurationdays', 1, 'local_delegateaccount');
        $now = time();
        $this->assertNotNull(manager::get_period_error($now, $now + 2 * DAYSECS));
        set_config('maximumdurationdays', -3, 'local_delegateaccount');
        $this->assertNull(manager::get_period_error($now, $now + 2 * DAYSECS));
    }

    /**
     * The maximum duration is counted in days as the calendar has them, and never in fewer than 24 hours each: the change of
     * the clocks makes the allowed days an hour longer in autumn and does not make them shorter in spring.
     */
    public function test_the_maximum_duration_crosses_the_change_of_the_clocks(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user(['timezone' => 'Europe/Madrid']));
        set_config('allowopenended', 0, 'local_delegateaccount');
        set_config('maximumdurationdays', 30, 'local_delegateaccount');
        $time = fn(string $date): int => (new \DateTimeImmutable($date, new \DateTimeZone('Europe/Madrid')))->getTimestamp();

        $autumn = $time('2026-10-01 10:00');
        $end = $time('2026-10-31 10:00');
        $this->assertSame(30 * DAYSECS + HOURSECS, $end - $autumn);
        $this->assertNull(manager::get_period_error($autumn, $end));
        $this->assertNotNull(manager::get_period_error($autumn, $end + MINSECS));

        $spring = $time('2027-03-15 10:00');
        $this->assertSame(30 * DAYSECS - HOURSECS, $time('2027-04-14 10:00') - $spring);
        $this->assertNull(manager::get_period_error($spring, $spring + 30 * DAYSECS));
        $this->assertNotNull(manager::get_period_error($spring, $spring + 30 * DAYSECS + MINSECS));

        // A maximum longer than any time a delegation can hold is no limit, and no error.
        set_config('maximumdurationdays', PHP_INT_MAX, 'local_delegateaccount');
        $this->assertNull(manager::get_period_error($autumn, manager::MAX_TIME));
    }
}
