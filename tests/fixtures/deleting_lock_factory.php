<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_delegateaccount\tests;

/**
 * A lock factory that plays what another request does while a write waits for its lock.
 *
 * One process cannot interleave two requests, so the test names what happens between the moment a write asks for a
 * lock and the moment it holds it: an account core marks as deleted, or a lock another write holds until its timeout.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class deleting_lock_factory implements \core\lock\lock_factory {
    /** @var int Account core marks as deleted when the next lock is asked for, or zero. */
    public static int $deleteonlock = 0;

    /** @var int Number of the next lock requests that are refused as if they had timed out. */
    public static int $refusals = 0;

    /** @var \Closure|null What another request does when the next lock is asked for; it runs once, before that lock. */
    public static ?\Closure $onlock = null;

    /** @var string[] Keys of the locks asked for, in order. */
    public static array $requested = [];

    /** @var \core\lock\lock_factory The factory that takes the real locks. */
    private \core\lock\lock_factory $inner;

    /**
     * Forgets what an earlier test asked for: the properties are static, and one process runs every test.
     */
    public static function reset(): void {
        self::$deleteonlock = 0;
        self::$refusals = 0;
        self::$onlock = null;
        self::$requested = [];
    }

    /**
     * Builds the factory over a record lock factory.
     *
     * @param string $type Lock type.
     */
    public function __construct($type) {
        $this->inner = new \core\lock\db_record_lock_factory($type);
    }

    /**
     * Whether the factory honours a timeout.
     *
     * @return bool As the inner factory.
     */
    public function supports_timeout() {
        return $this->inner->supports_timeout();
    }

    /**
     * Whether a lock is released when the process ends.
     *
     * @return bool As the inner factory.
     */
    public function supports_auto_release() {
        return $this->inner->supports_auto_release();
    }

    /**
     * Whether the factory can be used.
     *
     * @return bool As the inner factory.
     */
    public function is_available() {
        return $this->inner->is_available();
    }

    /**
     * Plays the other request, then takes the lock.
     *
     * @param string $resource Lock key.
     * @param int $timeout Seconds to wait.
     * @param int $maxlifetime Seconds the lock may live.
     * @return \core\lock\lock|false The lock, or false as on a timeout.
     */
    public function get_lock($resource, $timeout, $maxlifetime = 86400) {
        global $DB;

        self::$requested[] = $resource;
        if (self::$onlock !== null) {
            $callback = self::$onlock;
            self::$onlock = null;
            $callback();
        }
        if (self::$deleteonlock > 0) {
            $DB->set_field('user', 'deleted', 1, ['id' => self::$deleteonlock]);
            self::$deleteonlock = 0;
        }
        if (self::$refusals > 0) {
            self::$refusals--;
            return false;
        }

        return $this->inner->get_lock($resource, $timeout, $maxlifetime);
    }

    /**
     * Releases a lock.
     *
     * @param \core\lock\lock $lock Lock.
     * @return bool As the inner factory.
     */
    public function release_lock(\core\lock\lock $lock) {
        return $this->inner->release_lock($lock);
    }
}
