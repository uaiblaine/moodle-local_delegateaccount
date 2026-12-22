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
 * Tests for the menus that choose which message the Messages tab shows.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\admin_setting_messagechooser::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\admin_setting_notificationsubject::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\admin_setting_notificationtemplate::class)]
final class admin_setting_messagechooser_test extends \advanced_testcase {
    /**
     * Saving the settings page saves the messages, but not which of them the page was showing.
     */
    public function test_the_choice_is_not_saved(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');

        $this->resetAfterTest();
        $this->setAdminUser();
        unset_config('messagevariant', 'local_delegateaccount');
        unset_config('messagelanguage', 'local_delegateaccount');
        admin_get_root(true);

        admin_write_settings([
            's_local_delegateaccount_messagevariant' => 'revoked_target',
            's_local_delegateaccount_messagelanguage' => 'en',
            's_local_delegateaccount_notificationsubject_revoked_target_en' => 'Access ended',
        ]);

        $this->assertSame(
            'Access ended',
            get_config('local_delegateaccount', 'notificationsubject_revoked_target_en')
        );
        $this->assertFalse(get_config('local_delegateaccount', 'messagevariant'));
        $this->assertFalse(get_config('local_delegateaccount', 'messagelanguage'));
    }

    /**
     * Moodle does not ask for the value of the menus as new settings, and they show no default.
     */
    public function test_it_is_not_a_new_setting(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');

        $this->resetAfterTest();
        $this->setAdminUser();
        $chooser = new admin_setting_messagechooser(
            'local_delegateaccount/messagevariant',
            'Message',
            '',
            'granted_target',
            ['granted_authorised' => 'One', 'granted_target' => 'Two']
        );

        $this->assertTrue($chooser->nosave);
        $this->assertSame('granted_target', $chooser->get_setting());
        $html = $chooser->output_html($chooser->get_setting());
        $this->assertMatchesRegularExpression('/value="granted_target"\s+selected/', $html);
        $this->assertStringNotContainsString(get_string('defaultsettinginfo', 'admin', 'Two'), $html);
    }

    /**
     * Moodle asks for nothing of the Messages tab as new settings, where the fields would be listed without the menus.
     */
    public function test_the_messages_tab_has_no_new_settings(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');

        $this->resetAfterTest();
        $this->setAdminUser();
        foreach (array_keys((array)get_config('local_delegateaccount')) as $name) {
            if (preg_match('/^(notificationsubject|notificationtemplate|message)/', $name)) {
                unset_config($name, 'local_delegateaccount');
            }
        }
        $page = admin_get_root(true)->locate('local_delegateaccount_settings', true);

        $messages = 0;
        foreach ($page->settings as $setting) {
            if (preg_match('/^(notificationsubject|notificationtemplate|message)/', $setting->name)) {
                $this->assertNotNull($setting->get_setting(), $setting->name);
                $messages++;
            }
        }
        $this->assertGreaterThanOrEqual(12, $messages);
    }
}
