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
 * A menu that chooses which subject and message the Messages tab shows: one menu for the message, one for the language.
 *
 * It only filters the page and is not a setting of the site, so nothing it chooses is saved.
 *
 * The subject and message of every action, recipient and language are on the page, and the menus of the message and of
 * the language show only the pair they choose. Moodle's own dependencies between settings pass all of them to the page
 * in one call, which grows with every installed language, so the page shows and hides them itself.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_setting_messagechooser extends \admin_setting_configselect {
    /**
     * Creates the menu.
     *
     * @param string $name Name of the menu.
     * @param string $visiblename Label.
     * @param string $description Help text.
     * @param string $initial Choice the page starts with.
     * @param array $choices Labels by choice.
     */
    public function __construct($name, $visiblename, $description, $initial, $choices) {
        $this->nosave = true;
        parent::__construct($name, $visiblename, $description, $initial, $choices);
    }

    /**
     * Returns the choice the page starts with, as no other is saved.
     *
     * It is never null, so Moodle does not ask for a value as it does for new settings.
     *
     * @return string
     */
    public function get_setting() {
        return $this->defaultsetting;
    }

    /**
     * There is no default to show, as there is no value to save.
     *
     * @return null
     */
    public function get_defaultsetting() {
        return null;
    }

    /**
     * Saves nothing.
     *
     * @param mixed $data Submitted choice.
     * @return string Always empty, as there is no error.
     */
    public function write_setting($data) {
        return '';
    }

    /**
     * Returns the menu, and makes the page show only the subject and message it chooses.
     *
     * @param mixed $data Current value.
     * @param string $query Search query.
     * @return string HTML of the setting.
     */
    public function output_html($data, $query = '') {
        global $OUTPUT;

        // One React component, local_delegateaccount/MessageChooser, serves both menus.
        $chooser = $this->name === 'messagevariant' ? $OUTPUT->render(new output\component('MessageChooser')) : '';

        return parent::output_html($data, $query) . $chooser;
    }
}
