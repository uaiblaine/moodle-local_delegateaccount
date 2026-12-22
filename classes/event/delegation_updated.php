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

namespace local_delegateaccount\event;

/**
 * Event emitted when a delegated-account authorisation is updated.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class delegation_updated extends \core\event\base {
    /**
     * Initialises the event metadata.
     */
    protected function init(): void {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_delegateaccount';
    }

    /**
     * Gets the event name.
     *
     * @return string Localised event name.
     */
    public static function get_name(): string {
        return get_string('eventdelegationupdated', 'local_delegateaccount');
    }

    /**
     * Gets the event description for the log store.
     *
     * @return string Event description.
     */
    public function get_description(): string {
        return "The user with id '{$this->userid}' updated a delegation for the user with id " .
            "'{$this->relateduserid}' to access the account with id '{$this->other['delegateduserid']}'.";
    }

    /**
     * Gets a URL for the management page.
     *
     * @return \moodle_url Event URL.
     */
    public function get_url(): \moodle_url {
        return new \moodle_url('/local/delegateaccount/pages/manage.php');
    }
}
