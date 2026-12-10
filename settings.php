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

/**
 * Site settings and administration navigation for delegated accounts.
 *
 * The settings answer four separate questions, so each has a tab: what a delegation may be (Delegations), who is told about
 * it (Notifications), what they are told (Messages) and what a delegated session may do (Session permissions).
 *
 * @package    local_delegateaccount
 * @author     Miguel Rivas Morantes <miguelrivasmorantes@gmail.com>
 * @author     Hector Arrechea <hectorlazaroarrechea@gmail.com>
 * @copyright  2026 Didactika.org
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// A Log in as session, a delegated one included, never reaches these settings: the account it opens may hold
// moodle/site:config, and the settings decide which accounts can be delegated and who is told.
if ($hassiteconfig && \local_delegateaccount\permission::in_real_session()) {
    require_once($CFG->dirroot . '/theme/boost/classes/admin_settingspage_tabs.php');

    $settings = new theme_boost_admin_settingspage_tabs(
        'local_delegateaccount_settings',
        get_string('settings', 'local_delegateaccount')
    );

    $delegations = new admin_settingpage(
        'local_delegateaccount_delegations',
        get_string('settings_delegations', 'local_delegateaccount')
    );
    $notifications = new admin_settingpage(
        'local_delegateaccount_notifications',
        get_string('settings_notifications', 'local_delegateaccount')
    );
    $messages = new admin_settingpage(
        'local_delegateaccount_messages',
        get_string('settings_messages', 'local_delegateaccount')
    );
    $permissions = new admin_settingpage(
        'local_delegateaccount_permissions',
        get_string('settings_sessioncapabilities', 'local_delegateaccount')
    );
    $hideifnever = [];
    $hideifnorevocation = [];

    if ($ADMIN->fulltree) {
        // Delegations: the limits every delegation keeps.
        $delegations->add(new admin_setting_heading(
            'local_delegateaccount/delegationsheading',
            get_string('settings_limits', 'local_delegateaccount'),
            get_string('settings_delegations_desc', 'local_delegateaccount')
        ));
        $delegations->add(new \local_delegateaccount\admin_setting_nonnegativeint(
            'local_delegateaccount/maxdelegationsperuser',
            get_string('maxdelegationsperuser', 'local_delegateaccount'),
            get_string('maxdelegationsperuser_desc', 'local_delegateaccount'),
            10
        ));
        $delegations->add(new admin_setting_configcheckbox(
            'local_delegateaccount/allowopenended',
            get_string('allowopenended', 'local_delegateaccount'),
            get_string('allowopenended_desc', 'local_delegateaccount'),
            1
        ));
        $delegations->add(new \local_delegateaccount\admin_setting_nonnegativeint(
            'local_delegateaccount/maximumdurationdays',
            get_string('maximumdurationdays', 'local_delegateaccount'),
            get_string('maximumdurationdays_desc', 'local_delegateaccount'),
            0
        ));
        $delegations->add(new admin_setting_configcheckbox(
            'local_delegateaccount/protectprivilegedtargets',
            get_string('protectprivilegedtargets', 'local_delegateaccount'),
            get_string('protectprivilegedtargets_desc', 'local_delegateaccount'),
            1
        ));
        $delegations->add(new admin_setting_configcheckbox(
            'local_delegateaccount/realusercourseaccess',
            get_string('realusercourseaccess', 'local_delegateaccount'),
            get_string('realusercourseaccess_desc', 'local_delegateaccount'),
            1
        ));
        $delegations->add(new \local_delegateaccount\admin_setting_nonnegativeint(
            'local_delegateaccount/maxbulkoperations',
            get_string('maxbulkoperations', 'local_delegateaccount'),
            get_string('maxbulkoperations_desc', 'local_delegateaccount'),
            100
        ));
        $delegations->add(new admin_setting_heading(
            'local_delegateaccount/usermenuheading',
            get_string('settings_usermenu', 'local_delegateaccount'),
            ''
        ));
        $delegations->add(new \local_delegateaccount\admin_setting_nonnegativeint(
            'local_delegateaccount/usermenulimit',
            get_string('usermenulimit', 'local_delegateaccount'),
            get_string('usermenulimit_desc', 'local_delegateaccount'),
            10
        ));

        // Notifications: whether and to whom.
        $notifications->add(new admin_setting_heading(
            'local_delegateaccount/notificationsheading',
            get_string('settings_notifications', 'local_delegateaccount'),
            get_string('settings_notifications_desc', 'local_delegateaccount')
        ));
        $notifications->add(new admin_setting_configselect(
            'local_delegateaccount/notificationpolicy',
            get_string('notificationpolicy', 'local_delegateaccount'),
            get_string('notificationpolicy_desc', 'local_delegateaccount'),
            \local_delegateaccount\manager::NOTIFICATION_OPTIONAL,
            [
                \local_delegateaccount\manager::NOTIFICATION_OPTIONAL =>
                    get_string('notificationpolicy_optional', 'local_delegateaccount'),
                \local_delegateaccount\manager::NOTIFICATION_ALWAYS =>
                    get_string('notificationpolicy_always', 'local_delegateaccount'),
                \local_delegateaccount\manager::NOTIFICATION_NEVER =>
                    get_string('notificationpolicy_never', 'local_delegateaccount'),
            ]
        ));
        $notifications->add(new admin_setting_configselect(
            'local_delegateaccount/notificationrecipients',
            get_string('notificationrecipients', 'local_delegateaccount'),
            get_string('notificationrecipients_desc', 'local_delegateaccount'),
            'both',
            [
                'authorised' => get_string('notificationrecipients_authorised', 'local_delegateaccount'),
                'target' => get_string('notificationrecipients_target', 'local_delegateaccount'),
                'both' => get_string('notificationrecipients_both', 'local_delegateaccount'),
            ]
        ));
        $notifications->add(new admin_setting_configcheckbox(
            'local_delegateaccount/notifyonrevocation',
            get_string('notifyonrevocation', 'local_delegateaccount'),
            get_string('notifyonrevocation_desc', 'local_delegateaccount'),
            1
        ));
        $notifications->add(new admin_setting_description(
            'local_delegateaccount/testnotification',
            get_string('testnotification', 'local_delegateaccount'),
            get_string('testnotification_desc', 'local_delegateaccount', (new moodle_url(
                '/local/delegateaccount/pages/testnotification.php'
            ))->out())
        ));
        $hideifnever = [
            'local_delegateaccount/notificationrecipients',
            'local_delegateaccount/notifyonrevocation',
            'local_delegateaccount/testnotification',
        ];

        // Messages: one subject and message per action for each installed language. Empty fields use the built-in text.
        $messages->add(new admin_setting_heading(
            'local_delegateaccount/messagesheading',
            get_string('settings_messages', 'local_delegateaccount'),
            get_string('settings_messages_desc', 'local_delegateaccount')
        ));
        $languages = get_string_manager()->get_list_of_translations();
        $languages['en'] = $languages['en'] ?? 'English';
        ksort($languages);
        foreach ($languages as $languagecode => $languagename) {
            if (!preg_match('/^[a-z0-9_]+$/', $languagecode)) {
                continue;
            }

            foreach (['granted', 'revoked'] as $action) {
                $subject = 'local_delegateaccount/notificationsubject_' . $action . '_' . $languagecode;
                $template = 'local_delegateaccount/notificationtemplate_' . $action . '_' . $languagecode;
                $messages->add(new admin_setting_configtext(
                    $subject,
                    get_string('notificationsubject_' . $action, 'local_delegateaccount', $languagename),
                    get_string('notificationsubject_desc', 'local_delegateaccount'),
                    '',
                    PARAM_TEXT,
                    80
                ));
                $messages->add(new \local_delegateaccount\admin_setting_notificationtemplate(
                    $template,
                    get_string('notificationtemplate_' . $action, 'local_delegateaccount', $languagename),
                    get_string('notificationtemplate_desc', 'local_delegateaccount'),
                    ''
                ));

                array_push($hideifnever, $subject, $template);
                if ($action === 'revoked') {
                    array_push($hideifnorevocation, $subject, $template);
                }
            }
        }

        // Session permissions: what every delegated session may do, whichever delegation opened it.
        $permissions->add(new \local_delegateaccount\admin_setting_sessioncapabilities());
    }

    $settings->add($delegations);
    $settings->add($notifications);
    $settings->add($messages);
    $settings->add($permissions);

    // Registered on the tabs page and after the tabs are added: the tabs page copies the settings of each tab but not their
    // dependencies, and the settings page reads them from it.
    $settings->hide_if('local_delegateaccount/maximumdurationdays', 'local_delegateaccount/allowopenended', 'checked');
    foreach ($hideifnever as $name) {
        $settings->hide_if(
            $name,
            'local_delegateaccount/notificationpolicy',
            'eq',
            \local_delegateaccount\manager::NOTIFICATION_NEVER
        );
    }
    foreach ($hideifnorevocation as $name) {
        $settings->hide_if($name, 'local_delegateaccount/notifyonrevocation', 'notchecked');
    }

    $ADMIN->add('localplugins', $settings);
}

// Moodle reads this file before the plugin is installed, when its capabilities do not exist yet.
if (
    get_capability_info('local/delegateaccount:view') &&
    get_capability_info('local/delegateaccount:manage') &&
    \local_delegateaccount\permission::in_real_session() &&
    ($hassiteconfig || has_any_capability(
        [
            'local/delegateaccount:view',
            'local/delegateaccount:manage',
        ],
        context_system::instance()
    ))
) {
    $managepage = new admin_externalpage(
        'local_delegateaccount_manage',
        get_string('manage_accounts', 'local_delegateaccount'),
        new moodle_url('/local/delegateaccount/pages/manage.php'),
        ['local/delegateaccount:view', 'local/delegateaccount:manage']
    );
    $ADMIN->add('accounts', $managepage);
}
