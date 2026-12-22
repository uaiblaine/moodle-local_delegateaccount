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
 * A plain-text notification subject that may use the placeholders of the messages.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_setting_notificationsubject extends \admin_setting_configtext {
    /**
     * Creates the setting.
     *
     * @param string $name Setting name, with the plugin prefix.
     * @param string $visiblename Setting label.
     * @param string $description Setting description.
     * @param string $defaultsetting Default value.
     */
    public function __construct($name, $visiblename, $description, $defaultsetting) {
        parent::__construct($name, $visiblename, $description, $defaultsetting, PARAM_TEXT, 80);
    }

    /**
     * Returns the saved value, or empty when there is none.
     *
     * Empty means the built-in text, so Moodle does not need to ask for a value as it does for new settings. It would show the
     * fields of every message and language at once, without the menus that choose one.
     *
     * @return string
     */
    public function get_setting() {
        return parent::get_setting() ?? '';
    }

    /**
     * Validates that a subject contains only the documented placeholders.
     *
     * @param string $data Proposed subject.
     * @return bool|string True when valid, otherwise an error message.
     */
    public function validate($data) {
        $validation = parent::validate($data);
        if ($validation !== true) {
            return $validation;
        }

        preg_match_all('/\{\$a->([^}]+)\}/', (string)$data, $matches);
        $unsupported = array_diff($matches[1], notification_manager::PLACEHOLDERS);
        if (!empty($unsupported)) {
            return get_string('error_invalidtemplateplaceholder', 'local_delegateaccount', implode(', ', $unsupported));
        }

        return true;
    }
}
