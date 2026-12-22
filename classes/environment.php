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
 * Whether the code of the plugin that runs on every page may touch its tables and settings.
 *
 * Moodle runs the hooks and the observers of a plugin as soon as its files are on disk: while the site is installed, before the
 * plugin is, and between a new version of the files and its upgrade.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class environment {
    /**
     * Whether the plugin is installed, so that it has tables, whatever is being upgraded now.
     *
     * The revocation of a deleted account's delegations asks only this: skipping it during an upgrade would leave them open.
     *
     * @return bool
     */
    public static function has_tables(): bool {
        return !during_initial_install() && self::installed_version() > 0;
    }

    /**
     * Whether the plugin is installed and nothing is being installed or upgraded now.
     *
     * The controls of a delegated session ask only this: they go on while an upgrade of the plugin is pending, so that nobody is
     * free of them in the meantime.
     *
     * @return bool
     */
    public static function installed(): bool {
        global $CFG;

        return self::has_tables() && empty($CFG->upgraderunning);
    }

    /**
     * Whether, besides, the tables and the settings are the ones this code expects.
     *
     * @return bool
     */
    public static function ready(): bool {
        return self::installed() && self::installed_version() >= self::code_version();
    }

    /**
     * The version of the plugin that is installed.
     *
     * @return int Zero when it is not.
     */
    private static function installed_version(): int {
        return (int)get_config('local_delegateaccount', 'version');
    }

    /**
     * The version of the files, read once per request.
     *
     * @return int
     */
    private static function code_version(): int {
        static $version = null;

        if ($version === null) {
            $plugin = new \stdClass();
            require(__DIR__ . '/../version.php');
            $version = (int)$plugin->version;
        }

        return $version;
    }
}
