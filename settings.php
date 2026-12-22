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
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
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
            html_writer::tag('p', get_string('testnotification_desc', 'local_delegateaccount')) . html_writer::link(
                new moodle_url('/local/delegateaccount/pages/testnotification.php'),
                get_string('testnotification', 'local_delegateaccount'),
                ['class' => 'btn btn-secondary']
            )
        ));
        $hideifnever = [
            'local_delegateaccount/notificationrecipients',
            'local_delegateaccount/notifyonrevocation',
            'local_delegateaccount/testnotification',
        ];

        // Messages: a subject and a message for each action, recipient and installed language. Two menus, which are not
        // saved, choose which of them the page shows, so that it does not list them all at once. Empty fields use the built-in
        // text.
        $messages->add(new admin_setting_heading(
            'local_delegateaccount/messagesheading',
            get_string('settings_messages', 'local_delegateaccount'),
            get_string('settings_messages_desc', 'local_delegateaccount')
        ));
        $languages = get_string_manager()->get_list_of_translations();
        $languages['en'] = $languages['en'] ?? 'English';
        $languages = array_filter(
            $languages,
            static fn(string $code): bool => (bool)preg_match('/^[a-z0-9_]+$/', $code),
            ARRAY_FILTER_USE_KEY
        );
        ksort($languages);
        // Each key is an action and an audience, the two parts of the names of the settings below.
        $variants = [
            'granted_authorised' => get_string('messagevariant_granted_authorised', 'local_delegateaccount'),
            'granted_target' => get_string('messagevariant_granted_target', 'local_delegateaccount'),
            'revoked_authorised' => get_string('messagevariant_revoked_authorised', 'local_delegateaccount'),
            'revoked_target' => get_string('messagevariant_revoked_target', 'local_delegateaccount'),
        ];
        $messages->add(new \local_delegateaccount\admin_setting_messagechooser(
            'local_delegateaccount/messagevariant',
            get_string('messagevariant', 'local_delegateaccount'),
            get_string('messagevariant_desc', 'local_delegateaccount'),
            'granted_authorised',
            $variants
        ));
        $messages->add(new \local_delegateaccount\admin_setting_messagechooser(
            'local_delegateaccount/messagelanguage',
            get_string('messagelanguage', 'local_delegateaccount'),
            get_string('messagelanguage_desc', 'local_delegateaccount'),
            isset($languages[$CFG->lang]) ? $CFG->lang : 'en',
            $languages
        ));
        $messages->add(new admin_setting_description(
            'local_delegateaccount/messageplaceholders',
            get_string('messageplaceholders', 'local_delegateaccount'),
            get_string('messageplaceholders_desc', 'local_delegateaccount')
        ));
        $hideifnever[] = 'local_delegateaccount/messagevariant';
        $hideifnever[] = 'local_delegateaccount/messagelanguage';
        $hideifnever[] = 'local_delegateaccount/messageplaceholders';

        foreach ($languages as $languagecode => $languagename) {
            foreach ($variants as $variant => $variantname) {
                [$action, $audience] = explode('_', $variant, 2);
                $names = (object)['message' => $variantname, 'language' => $languagename];
                $subject = 'local_delegateaccount/' . \local_delegateaccount\notification_manager::get_setting_name(
                    'notificationsubject',
                    $action,
                    $audience,
                    $languagecode
                );
                $template = 'local_delegateaccount/' . \local_delegateaccount\notification_manager::get_setting_name(
                    'notificationtemplate',
                    $action,
                    $audience,
                    $languagecode
                );
                $messages->add(new \local_delegateaccount\admin_setting_notificationsubject(
                    $subject,
                    get_string('notificationsubject', 'local_delegateaccount', $names),
                    get_string('notificationsubject_desc', 'local_delegateaccount', s(get_string_manager()->get_string(
                        $action === 'granted' ? 'notification_subject_granted' : 'notification_subject_revoked',
                        'local_delegateaccount',
                        null,
                        $languagecode
                    ))),
                    ''
                ));
                $messages->add(new \local_delegateaccount\admin_setting_notificationtemplate(
                    $template,
                    get_string('notificationtemplate', 'local_delegateaccount', $names),
                    get_string('notificationtemplate_desc', 'local_delegateaccount'),
                    ''
                ));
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

    $ADMIN->add('localplugins', $settings);

    // The test of the notifications is reached from the settings, not from the menu, but belongs to the same place in the
    // administration so that its navigation and breadcrumbs are those of the settings.
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_delegateaccount_testnotification',
        get_string('testnotification', 'local_delegateaccount'),
        new moodle_url('/local/delegateaccount/pages/testnotification.php'),
        'moodle/site:config',
        true
    ));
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
