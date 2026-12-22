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
 * Delivers configured notifications without retaining message content in plugin data.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class notification_manager {
    /** Notification sent when a delegation is created. */
    public const ACTION_CREATED = 'created';

    /** Notification sent when a delegation is revoked. */
    public const ACTION_REVOKED = 'revoked';

    /** Recipient who can use the delegated account. */
    public const AUDIENCE_AUTHORISED = 'authorised';

    /** Recipient whose account is delegated. */
    public const AUDIENCE_TARGET = 'target';

    /** Placeholders that subjects and messages may use. */
    public const PLACEHOLDERS = [
        'recipient',
        'authoriseduser',
        'delegateduser',
        'actor',
        'timestart',
        'timeend',
        'sitefullname',
        'siteurl',
        'accountsurl',
    ];

    /**
     * Sends notifications for one delegation when the configured policy permits it.
     *
     * @param \stdClass $delegation Delegation database record.
     * @param string $action Lifecycle action.
     * @param int $actorid User who performed the action.
     * @return bool Whether at least one message was accepted by Moodle.
     */
    public static function notify(\stdClass $delegation, string $action, int $actorid): bool {
        global $DB;

        if (!self::should_notify($delegation, $action)) {
            return false;
        }

        $userids = self::get_recipient_ids($delegation);
        if (empty($userids)) {
            return false;
        }

        // The message names both people of the delegation whoever receives it, and the person who acted only fills
        // {$a->actor}, so a missing actor (a script, or a deleted account) does not stop the notification.
        $users = $DB->get_records_list('user', 'id', array_unique([
            (int)$delegation->realuserid,
            (int)$delegation->delegateduserid,
            $actorid,
        ]));
        if (!isset($users[$delegation->realuserid], $users[$delegation->delegateduserid])) {
            return false;
        }

        $sent = false;
        foreach ($userids as $recipientid) {
            if (!isset($users[$recipientid])) {
                continue;
            }

            $recipient = $users[$recipientid];
            $message = self::build_message(
                $action,
                self::get_recipient_language($recipient),
                (int)$recipientid === (int)$delegation->delegateduserid ? self::AUDIENCE_TARGET : self::AUDIENCE_AUTHORISED,
                $delegation,
                $users[$delegation->realuserid],
                $users[$delegation->delegateduserid],
                $users[$actorid] ?? null,
                $recipient
            );

            try {
                $sent = message_send($message) !== false || $sent;
            } catch (\Throwable $exception) {
                // One recipient's failure must not keep the message from the other one.
                debugging(
                    'Delegation notification to user ' . (int)$recipientid . ' failed: ' . $exception->getMessage(),
                    DEBUG_DEVELOPER
                );
                continue;
            }
        }

        if ($sent) {
            $DB->set_field('local_delegateaccount', 'timenotified', time(), ['id' => $delegation->id]);
        }

        return $sent;
    }

    /**
     * Sends a test notification to a user, once as each recipient would receive it.
     *
     * Uses the saved subject and message for the action in the chosen language, with sample
     * names, and adds a test marker to the subject.
     *
     * @param string $action Lifecycle action.
     * @param string $language Language whose subject and message are tested.
     * @param \stdClass $user User who receives the test.
     * @return int Number of messages accepted by Moodle.
     */
    public static function send_test(string $action, string $language, \stdClass $user): int {
        $stringmanager = get_string_manager();
        $string = static fn(string $identifier): string =>
            $stringmanager->get_string($identifier, 'local_delegateaccount', null, $language);
        $authorised = self::make_sample_user($string('test_authoriseduser_firstname'), $string('test_authoriseduser_lastname'));
        $delegated = self::make_sample_user($string('test_delegateduser_firstname'), $string('test_delegateduser_lastname'));
        $delegation = (object)[
            'id' => 0,
            'realuserid' => 0,
            'delegateduserid' => 0,
            'timestart' => time(),
            'timeend' => time() + WEEKSECS,
        ];

        $sent = 0;
        foreach ([self::AUDIENCE_AUTHORISED, self::AUDIENCE_TARGET] as $audience) {
            $message = self::build_message($action, $language, $audience, $delegation, $authorised, $delegated, $user, $user);
            $message->subject = $stringmanager->get_string('test_subject', 'local_delegateaccount', (object)[
                'audience' => match ($audience) {
                    self::AUDIENCE_AUTHORISED => $string('test_audience_authorised'),
                    self::AUDIENCE_TARGET => $string('test_audience_target'),
                },
                'subject' => $message->subject,
            ], $language);
            if (message_send($message) !== false) {
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Builds the notification one recipient receives.
     *
     * @param string $action Lifecycle action.
     * @param string $language Language of the notification.
     * @param string $audience Whether the recipient is the authorised user or the delegated account.
     * @param \stdClass $delegation Delegation database record.
     * @param \stdClass $authoriseduser Authorised user record.
     * @param \stdClass $delegateduser Delegated account record.
     * @param \stdClass|null $actor User who performed the action, if known.
     * @param \stdClass $recipient Notification recipient.
     * @return \core\message\message Message ready to send.
     */
    private static function build_message(
        string $action,
        string $language,
        string $audience,
        \stdClass $delegation,
        \stdClass $authoriseduser,
        \stdClass $delegateduser,
        ?\stdClass $actor,
        \stdClass $recipient
    ): \core\message\message {
        // Compose in the recipient's language, so that dates and any other text formatted
        // through the current language follow the recipient rather than whoever acted.
        $previouslanguage = force_current_language($language);
        try {
            $messagehtml = self::render_message(
                $action,
                $language,
                $audience,
                $delegation,
                $authoriseduser,
                $delegateduser,
                $actor,
                $recipient
            );
        } finally {
            force_current_language($previouslanguage);
        }
        $messagebody = html_to_text($messagehtml);

        $message = new \core\message\message();
        $message->component = 'local_delegateaccount';
        $message->name = 'delegationnotification';
        $message->userfrom = self::get_sender();
        $message->userto = $recipient;
        $message->subject = self::get_subject(
            $action,
            $language,
            $audience,
            self::get_placeholders($delegation, $authoriseduser, $delegateduser, $actor, $recipient, $language)
        );
        $message->fullmessage = $messagebody;
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = $messagehtml;
        $message->smallmessage = shorten_text($messagebody, 255);
        $message->notification = 1;
        if ($audience === self::AUDIENCE_AUTHORISED) {
            $message->contexturl = (new \moodle_url('/local/delegateaccount/pages/accounts.php'))->out(false);
            $message->contexturlname = get_string_manager()->get_string(
                'my_delegated_accounts',
                'local_delegateaccount',
                null,
                $language
            );
        }

        return $message;
    }

    /**
     * Creates a user record with only a name, for test notifications.
     *
     * @param string $firstname First name.
     * @param string $lastname Last name.
     * @return \stdClass User record.
     */
    private static function make_sample_user(string $firstname, string $lastname): \stdClass {
        $user = (object)array_fill_keys(\core_user\fields::get_name_fields(), '');
        $user->firstname = $firstname;
        $user->lastname = $lastname;

        return $user;
    }

    /**
     * Decides whether the current lifecycle action should produce a notification.
     *
     * @param \stdClass $delegation Delegation database record.
     * @param string $action Lifecycle action.
     * @return bool Whether notification delivery is enabled.
     */
    private static function should_notify(\stdClass $delegation, string $action): bool {
        // Never notify applies from the moment it is set, also to delegations created before.
        if (get_config('local_delegateaccount', 'notificationpolicy') === manager::NOTIFICATION_NEVER) {
            return false;
        }
        if ($delegation->notificationmode === manager::NOTIFICATION_NEVER) {
            return false;
        }
        if ($action === self::ACTION_REVOKED && !manager::get_config_bool('notifyonrevocation', true)) {
            return false;
        }

        return $action === self::ACTION_CREATED || $action === self::ACTION_REVOKED;
    }

    /**
     * Returns the distinct selected recipients for a delegation notification.
     *
     * @param \stdClass $delegation Delegation database record.
     * @return int[] Recipient user IDs.
     */
    private static function get_recipient_ids(\stdClass $delegation): array {
        $recipients = get_config('local_delegateaccount', 'notificationrecipients') ?: 'both';
        if ($recipients === 'authorised') {
            return [(int) $delegation->realuserid];
        }
        if ($recipients === 'target') {
            return [(int) $delegation->delegateduserid];
        }

        return array_values(array_unique([
            (int) $delegation->realuserid,
            (int) $delegation->delegateduserid,
        ]));
    }

    /**
     * Returns the values of the placeholders that subjects and messages may use.
     *
     * The values are plain text: messages escape them, subjects use them as they are.
     *
     * @param \stdClass $delegation Delegation database record.
     * @param \stdClass $authoriseduser Authorised user record.
     * @param \stdClass $delegateduser Target account record.
     * @param \stdClass|null $actor User who performed the action, if known.
     * @param \stdClass $recipient Notification recipient.
     * @param string $language Recipient language.
     * @return string[] Values indexed by placeholder name.
     */
    private static function get_placeholders(
        \stdClass $delegation,
        \stdClass $authoriseduser,
        \stdClass $delegateduser,
        ?\stdClass $actor,
        \stdClass $recipient,
        string $language
    ): array {
        global $CFG, $SITE;

        $previouslanguage = force_current_language($language);
        try {
            $timestart = userdate((int)$delegation->timestart, '', $recipient->timezone ?? 99);
            $timeend = (int)$delegation->timeend === 0
                ? get_string_manager()->get_string('never', 'moodle', null, $language)
                : userdate((int)$delegation->timeend, '', $recipient->timezone ?? 99);
        } finally {
            force_current_language($previouslanguage);
        }

        return [
            'recipient' => fullname($recipient),
            'authoriseduser' => fullname($authoriseduser),
            'delegateduser' => fullname($delegateduser),
            'actor' => $actor ? fullname($actor) : '',
            'timestart' => $timestart,
            'timeend' => $timeend,
            'sitefullname' => format_string($SITE->fullname, true, ['context' => \context_system::instance(), 'escape' => false]),
            'siteurl' => $CFG->wwwroot,
            'accountsurl' => (new \moodle_url('/local/delegateaccount/pages/accounts.php'))->out(false),
        ];
    }

    /**
     * Returns the user that notifications come from: the no-reply address, named after the site.
     *
     * The name is what mail programs show as the sender, so recipients see the site rather than "No reply".
     *
     * @return \stdClass Sender user record.
     */
    private static function get_sender(): \stdClass {
        global $SITE;

        $sender = clone \core_user::get_noreply_user();
        foreach (\core_user\fields::get_name_fields() as $field) {
            $sender->$field = '';
        }
        $sender->firstname = format_string($SITE->fullname, true, [
            'context' => \context_system::instance(),
            'escape' => false,
        ]);

        return $sender;
    }

    /**
     * Renders one recipient's notification through its Mustache template.
     *
     * The built-in message is worded for the recipient: the authorised user is told which
     * account they can use, and the target account is told who can use it. A message configured
     * for the action, the recipient and their language replaces the built-in text, inside the same frame.
     *
     * @param string $action Lifecycle action.
     * @param string $language Recipient language.
     * @param string $audience Whether the recipient is the authorised user or the delegated account.
     * @param \stdClass $delegation Delegation database record.
     * @param \stdClass $authoriseduser Authorised user record.
     * @param \stdClass $delegateduser Target account record.
     * @param \stdClass|null $actor User who performed the action, if known.
     * @param \stdClass $recipient Notification recipient.
     * @return string Rendered HTML notification.
     */
    private static function render_message(
        string $action,
        string $language,
        string $audience,
        \stdClass $delegation,
        \stdClass $authoriseduser,
        \stdClass $delegateduser,
        ?\stdClass $actor,
        \stdClass $recipient
    ): string {
        global $OUTPUT;

        $stringmanager = get_string_manager();
        $values = self::get_placeholders($delegation, $authoriseduser, $delegateduser, $actor, $recipient, $language);
        $escaped = array_map('s', $values);
        $string = static fn(string $identifier, $a = null): string =>
            $stringmanager->get_string($identifier, 'local_delegateaccount', $a, $language);
        $isauthorised = $audience === self::AUDIENCE_AUTHORISED;
        $isgranted = $action === self::ACTION_CREATED;

        $context = [
            'footer' => $string('notificationfooter', (object)[
                'siteurl' => $escaped['siteurl'],
                'sitefullname' => $escaped['sitefullname'],
            ]),
            'preferencesurl' => (new \moodle_url('/message/notificationpreferences.php'))->out(false),
            'preferences' => $string('notificationpreferences'),
        ];

        $customcontent = (string)get_config(
            'local_delegateaccount',
            self::get_setting_name('notificationtemplate', $action, $audience, $language)
        );
        if (trim($customcontent) !== '') {
            return $OUTPUT->render_from_template('local_delegateaccount/notification/message', $context + [
                'hascustomcontent' => true,
                'customcontent' => format_text(self::replace_placeholders($customcontent, $escaped), FORMAT_HTML, [
                    'context' => \context_system::instance(),
                ]),
            ]);
        }

        $names = (object)$escaped;
        $names->authoriseduser = \html_writer::tag('strong', $escaped['authoriseduser']);
        $names->delegateduser = \html_writer::tag('strong', $escaped['delegateduser']);
        $names->siteurl = \html_writer::link($values['siteurl'], s(preg_replace('#^https?://#', '', $values['siteurl'])));

        return $OUTPUT->render_from_template('local_delegateaccount/notification/message', $context + [
            'hascustomcontent' => false,
            'greeting' => $string('notificationgreeting', $values['recipient']),
            'summary' => match ([$isgranted, $isauthorised]) {
                [true, true] => $string('notification_granted_authorised', $names),
                [true, false] => $string('notification_granted_target', $names),
                [false, true] => $string('notification_revoked_authorised', $names),
                [false, false] => $string('notification_revoked_target', $names),
            },
            'detail' => match ([$isgranted, $isauthorised]) {
                [true, true] => $string('notification_granted_authorised_detail', $names),
                [true, false] => $string('notification_granted_target_detail', $names),
                default => '',
            },
            'isgranted' => $isgranted,
            'accessstarts' => $string('notificationaccessstarts'),
            'timestart' => $values['timestart'],
            'accessends' => $string('notificationaccessends'),
            'timeend' => $values['timeend'],
            'buttonurl' => $isauthorised ? $values['accountsurl'] : $values['siteurl'],
            'buttontext' => $isauthorised
                ? $string('notificationviewaccounts')
                : $string('notificationgotosite', $values['sitefullname']),
            'supportmessage' => $string('notificationsupportmessage'),
        ]);
    }

    /**
     * Replaces the supported placeholders in an administrator-supplied subject or message.
     *
     * @param string $content Trusted administrator-supplied content.
     * @param string[] $values Replacement values indexed by placeholder name, escaped where the content is HTML.
     * @return string Content with placeholders replaced.
     */
    private static function replace_placeholders(string $content, array $values): string {
        return preg_replace_callback(
            '/\{\$a->([^}]+)\}/',
            static function (array $matches) use ($values): string {
                return $values[$matches[1]] ?? '';
            },
            $content
        );
    }

    /**
     * Returns the notification subject in the recipient language.
     *
     * A subject configured for the action, the recipient and their language replaces the built-in subject.
     * Both may use the placeholders of the messages.
     *
     * @param string $action Lifecycle action.
     * @param string $language Recipient language.
     * @param string $audience Whether the recipient is the authorised user or the delegated account.
     * @param string[] $values Plain-text placeholder values.
     * @return string Notification subject.
     */
    private static function get_subject(string $action, string $language, string $audience, array $values): string {
        $subject = trim((string)get_config(
            'local_delegateaccount',
            self::get_setting_name('notificationsubject', $action, $audience, $language)
        ));
        if ($subject === '') {
            $subject = get_string_manager()->get_string(
                self::get_setting_action($action) === 'granted' ? 'notification_subject_granted' : 'notification_subject_revoked',
                'local_delegateaccount',
                null,
                $language
            );
        }

        // A subject is plain text in every sink (mail header, notification list), each of which escapes it itself, so the values
        // go in as they are; line breaks are removed.
        return trim(preg_replace('/\s+/u', ' ', self::replace_placeholders($subject, $values)));
    }

    /**
     * Returns the name of the setting that holds a subject or message.
     *
     * @param string $type Either 'notificationsubject' or 'notificationtemplate'.
     * @param string $action Lifecycle action.
     * @param string $audience Recipient of the message.
     * @param string $language Language code.
     * @return string Setting name.
     */
    public static function get_setting_name(string $type, string $action, string $audience, string $language): string {
        return $type . '_' . self::get_setting_action($action) . '_' . $audience . '_' . $language;
    }

    /**
     * Returns the language a recipient's notification is written in.
     *
     * Matches the language Moodle shows the recipient: their profile language when it is
     * installed, otherwise the site language, for example after a language pack is removed.
     *
     * @param \stdClass $recipient Notification recipient.
     * @return string Language code.
     */
    private static function get_recipient_language(\stdClass $recipient): string {
        global $CFG;

        if (!empty($recipient->lang) && get_string_manager()->translation_exists($recipient->lang, false)) {
            return $recipient->lang;
        }

        return $CFG->lang;
    }

    /**
     * Returns the word used for an action in setting and string names.
     *
     * @param string $action Lifecycle action.
     * @return string Either 'granted' or 'revoked'.
     */
    private static function get_setting_action(string $action): string {
        return ($action === self::ACTION_CREATED || $action === 'granted') ? 'granted' : 'revoked';
    }
}
