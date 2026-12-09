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
 * A setting that holds a whole number of zero or more, where zero means no limit.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_setting_nonnegativeint extends \admin_setting_configtext {
    /**
     * Creates the setting.
     *
     * @param string $name Unique setting name, with the plugin.
     * @param string $visiblename Name shown in the form.
     * @param string $description Description shown in the form.
     * @param int $defaultsetting Default value.
     */
    public function __construct(string $name, string $visiblename, string $description, int $defaultsetting) {
        parent::__construct($name, $visiblename, $description, $defaultsetting, PARAM_INT);
    }

    /**
     * Refuses what is not a whole number of zero or more.
     *
     * @param string $data Value posted.
     * @return true|string True, or the error to show.
     */
    public function validate($data) {
        $result = parent::validate($data);
        if ($result !== true) {
            return $result;
        }

        return (int)$data >= 0 ? true : get_string('error_negativesetting', 'local_delegateaccount');
    }
}
