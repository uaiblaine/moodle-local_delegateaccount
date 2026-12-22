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

namespace local_delegateaccount\hook;

use local_delegateaccount\environment;
use local_delegateaccount\manager;

/**
 * Adds a link to the page of delegated accounts to the user menu, for a user who has one.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class extend_user_menu {
    /**
     * Adds one native entry that remains useful when JavaScript is unavailable.
     *
     * @param \core_user\hook\extend_user_menu $hook User-menu extension hook.
     */
    public static function execute(\core_user\hook\extend_user_menu $hook): void {
        global $USER;

        if (
            !environment::ready() ||
            !isloggedin() ||
            isguestuser() ||
            \core\session\manager::is_loggedinas() ||
            !has_capability('local/delegateaccount:use', \context_system::instance())
        ) {
            return;
        }

        try {
            if (!manager::get_delegated_accounts_for_user((int)$USER->id, 1)) {
                return;
            }
        } catch (\dml_exception $exception) {
            // The menu never takes the page down.
            debugging('Delegated accounts of the user menu not read: ' . $exception->getMessage(), DEBUG_DEVELOPER);
            return;
        }

        $url = new \moodle_url('/local/delegateaccount/pages/accounts.php');
        $title = get_string('delegated_accounts_menu', 'local_delegateaccount');
        if (in_array($url->out(false), self::get_link_urls($hook), true)) {
            return;
        }

        if (method_exists($hook, 'add_menu_item')) {
            // Moodle 5.3 deprecates add_navitem() in favour of typed menu items.
            $hook->add_menu_item(new \core_user\output\user_action_menu\link($url, $title, null, new \pix_icon('i/switch', '')));
        } else {
            $hook->add_navitem((object) [
                'itemtype' => 'link',
                'url' => $url,
                'title' => $title,
                'pix' => 'i/switch',
            ]);
        }
    }

    /**
     * Returns the URLs of the links already in the user menu.
     *
     * @param \core_user\hook\extend_user_menu $hook User-menu extension hook.
     * @return string[] Link URLs.
     */
    public static function get_link_urls(\core_user\hook\extend_user_menu $hook): array {
        global $PAGE;

        $urls = [];
        if (method_exists($hook, 'get_menu_items')) {
            $renderer = $PAGE->get_renderer('core');
            foreach ($hook->get_menu_items() as $item) {
                if ($item instanceof \core_user\output\user_action_menu\link) {
                    $urls[] = $item->export_for_template($renderer)['url'];
                }
            }
            return $urls;
        }

        foreach ($hook->get_navitems() as $navitem) {
            if (($navitem->itemtype ?? '') === 'link' && ($navitem->url ?? null) instanceof \moodle_url) {
                $urls[] = $navitem->url->out(false);
            }
        }

        return $urls;
    }
}
