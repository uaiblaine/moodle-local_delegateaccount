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

use local_delegateaccount\external\create_delegations;

/**
 * Tests for delegation notifications and notification settings.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\notification_manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\manager::class)]
final class notification_test extends \advanced_testcase {
    /** @var \stdClass Authorised user. */
    private \stdClass $realuser;

    /** @var \stdClass Delegated account. */
    private \stdClass $target;

    /**
     * Creates an authorised user and a target account, and notifies both of every change.
     */
    protected function setUp(): void {
        global $DB;

        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->preventResetByRollback();

        $generator = $this->getDataGenerator();
        $this->realuser = $generator->create_user(['firstname' => 'Ada', 'lastname' => 'Authorised']);
        $this->target = $generator->create_user(['firstname' => 'Tom', 'lastname' => 'Target']);

        $context = \context_system::instance();
        $roleid = (int)$DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, $context->id, true);
        role_assign($roleid, $this->realuser->id, $context->id);
        accesslib_clear_all_caches_for_unit_testing();

        set_config('notificationrecipients', 'both', 'local_delegateaccount');
        set_config('notifyonrevocation', 1, 'local_delegateaccount');
    }

    /**
     * The revocation notice is off only for an explicit '0': a setting that was never stored, or is empty, keeps it on.
     */
    public function test_revocation_notice_is_off_only_for_an_explicit_zero(): void {
        // An unset and an empty setting still notify both people.
        foreach ([null, ''] as $value) {
            if ($value === null) {
                unset_config('notifyonrevocation', 'local_delegateaccount');
            } else {
                set_config('notifyonrevocation', $value, 'local_delegateaccount');
            }
            $id = $this->create_delegation();
            $sink = $this->redirectMessages();
            manager::revoke_delegations([$id]);
            $this->assertCount(2, $sink->get_messages(), var_export($value, true));
            $sink->close();
        }

        // Control: an explicit '0' is the only value that silences it.
        set_config('notifyonrevocation', '0', 'local_delegateaccount');
        $id = $this->create_delegation();
        $sink = $this->redirectMessages();
        manager::revoke_delegations([$id]);
        $this->assertCount(0, $sink->get_messages());
        $sink->close();
    }

    /**
     * Each recipient of a granted-access notification reads about their own side of the delegation.
     */
    public function test_granted_message_is_worded_for_each_recipient(): void {
        $sink = $this->redirectMessages();
        $this->create_delegation();
        $messages = $this->index_by_recipient($sink->get_messages());

        $this->assertCount(2, $messages);
        foreach ($messages as $message) {
            $this->assertSame('PHPUnit test site: Delegated account access granted', $message->subject);
        }

        $authorised = $this->text($messages[(int)$this->realuser->id]);
        $this->assertStringContainsString('Dear Ada Authorised,', $authorised);
        $this->assertStringContainsString('you have been granted delegated access to the account of Tom Target', $authorised);

        $target = $this->text($messages[(int)$this->target->id]);
        $this->assertStringContainsString('Dear Tom Target,', $target);
        $this->assertStringContainsString('Ada Authorised has been granted delegated access to your account', $target);
    }

    /**
     * A revocation notification says that access was revoked.
     */
    public function test_revoked_message_says_access_was_revoked(): void {
        $id = $this->create_delegation();
        $sink = $this->redirectMessages();
        manager::revoke_delegations([$id]);
        $messages = $this->index_by_recipient($sink->get_messages());

        $this->assertCount(2, $messages);
        foreach ($messages as $message) {
            $this->assertSame('PHPUnit test site: Delegated account access revoked', $message->subject);
            $this->assertStringNotContainsString('granted', $message->fullmessagehtml);
        }
        $this->assertStringContainsString(
            'your delegated access to the account of Tom Target',
            $this->text($messages[(int)$this->realuser->id])
        );
        $this->assertStringContainsString(
            'Ada Authorised no longer has delegated access to your account',
            $this->text($messages[(int)$this->target->id])
        );
    }

    /**
     * The subject and message configured for granted access in the recipient's language replace the built-in ones.
     */
    public function test_custom_granted_subject_and_message_for_the_recipient_language(): void {
        $this->set_message('notificationsubject', 'granted', 'en', 'Custom subject');
        $this->set_message('notificationtemplate', 'granted', 'en', '<p>Custom message for {$a->delegateduser}</p>');

        $sink = $this->redirectMessages();
        $id = $this->create_delegation();
        $this->assertCount(2, $sink->get_messages());
        foreach ($sink->get_messages() as $message) {
            $this->assertSame('Custom subject', $message->subject);
            $this->assertStringContainsString('Custom message for Tom Target', $message->fullmessagehtml);
        }

        $sink->clear();
        manager::revoke_delegations([$id]);
        foreach ($sink->get_messages() as $message) {
            $this->assertSame('PHPUnit test site: Delegated account access revoked', $message->subject);
            $this->assertStringNotContainsString('Custom message', $message->fullmessagehtml);
        }
    }

    /**
     * Revocation has its own configurable subject and message, used only for recipients in that language.
     */
    public function test_custom_revoked_subject_and_message_for_the_recipient_language(): void {
        global $DB;

        $this->install_language('es');
        $this->set_message('notificationsubject', 'revoked', 'es', 'Acceso revocado');
        $this->set_message('notificationtemplate', 'revoked', 'es', '<p>{$a->authoriseduser} ya no accede</p>');
        $DB->set_field('user', 'lang', 'es', ['id' => $this->target->id]);

        $id = $this->create_delegation();
        $sink = $this->redirectMessages();
        manager::revoke_delegations([$id]);
        $messages = $this->index_by_recipient($sink->get_messages());

        $this->assertSame('Acceso revocado', $messages[(int)$this->target->id]->subject);
        $this->assertStringContainsString('Ada Authorised ya no accede', $this->text($messages[(int)$this->target->id]));
        $this->assertSame('PHPUnit test site: Delegated account access revoked', $messages[(int)$this->realuser->id]->subject);
        $this->assertStringContainsString(
            'your delegated access to the account of Tom Target',
            $this->text($messages[(int)$this->realuser->id])
        );
    }

    /**
     * Recipients whose language is not installed, or who have none, get the site language texts.
     */
    public function test_site_language_is_used_when_profile_language_is_unavailable(): void {
        global $DB;

        $this->set_message('notificationsubject', 'granted', 'en', 'Site language subject');
        $this->set_message('notificationsubject', 'granted', 'fr', 'Sujet en français');
        $DB->set_field('user', 'lang', 'fr', ['id' => $this->realuser->id]);
        $DB->set_field('user', 'lang', '', ['id' => $this->target->id]);

        $sink = $this->redirectMessages();
        $this->create_delegation();

        $this->assertCount(2, $sink->get_messages());
        foreach ($sink->get_messages() as $message) {
            $this->assertSame('Site language subject', $message->subject);
        }
    }

    /**
     * Dates in a notification follow the recipient's language, not the language of whoever acted.
     */
    public function test_dates_use_the_recipient_language(): void {
        global $DB;

        $this->install_language('es', ['strftimedaydatetime' => 'FECHA %d/%m/%Y']);
        $DB->set_field('user', 'lang', 'es', ['id' => $this->target->id]);

        $sink = $this->redirectMessages();
        $this->create_delegation();
        $messages = $this->index_by_recipient($sink->get_messages());

        $this->assertStringContainsString('FECHA ', $this->text($messages[(int)$this->target->id]));
        $this->assertStringNotContainsString('FECHA ', $this->text($messages[(int)$this->realuser->id]));
        $this->assertSame('en', current_language());
    }

    /**
     * With only the authorised user as recipient, they still read about the account they can use.
     */
    public function test_only_the_authorised_user_is_notified(): void {
        set_config('notificationrecipients', 'authorised', 'local_delegateaccount');

        $sink = $this->redirectMessages();
        $id = $this->create_delegation();
        $messages = $this->index_by_recipient($sink->get_messages());

        $this->assertSame([(int)$this->realuser->id], array_keys($messages));
        $this->assertStringContainsString(
            'you have been granted delegated access to the account of Tom Target',
            $this->text($messages[(int)$this->realuser->id])
        );

        $sink->clear();
        manager::revoke_delegations([$id]);
        $this->assertSame([(int)$this->realuser->id], array_keys($this->index_by_recipient($sink->get_messages())));
    }

    /**
     * With only the delegated account as recipient, it still reads who can use it.
     */
    public function test_only_the_delegated_account_is_notified(): void {
        set_config('notificationrecipients', 'target', 'local_delegateaccount');

        $sink = $this->redirectMessages();
        $id = $this->create_delegation();
        $messages = $this->index_by_recipient($sink->get_messages());

        $this->assertSame([(int)$this->target->id], array_keys($messages));
        $this->assertStringContainsString(
            'Ada Authorised has been granted delegated access to your account',
            $this->text($messages[(int)$this->target->id])
        );

        $sink->clear();
        manager::revoke_delegations([$id]);
        $this->assertSame([(int)$this->target->id], array_keys($this->index_by_recipient($sink->get_messages())));
    }

    /**
     * The actor only fills {$a->actor}: with no actor (id 0) the notification is still sent, with that placeholder empty.
     */
    public function test_notification_is_sent_without_the_actor(): void {
        global $DB, $USER;

        $this->set_message('notificationtemplate', 'granted', 'en', '<p>Granted by [{$a->actor}]</p>');
        $id = $this->create_delegation();
        $delegation = $DB->get_record('local_delegateaccount', ['id' => $id], '*', MUST_EXIST);

        $sink = $this->redirectMessages();
        $this->assertTrue(notification_manager::notify($delegation, notification_manager::ACTION_CREATED, (int)$USER->id));
        foreach ($sink->get_messages() as $message) {
            $this->assertStringContainsString('Granted by [' . fullname($USER) . ']', $message->fullmessagehtml);
        }

        $sink->clear();
        $this->assertTrue(notification_manager::notify($delegation, notification_manager::ACTION_CREATED, 0));
        $this->assertCount(2, $sink->get_messages());
        foreach ($sink->get_messages() as $message) {
            $this->assertStringContainsString('Granted by []', $message->fullmessagehtml);
        }
    }

    /**
     * Never notify stops notifications for delegations created while notifications were on.
     */
    public function test_never_policy_applies_to_existing_delegations(): void {
        $id = $this->create_delegation();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');

        $sink = $this->redirectMessages();
        manager::revoke_delegations([$id]);

        $this->assertCount(0, $sink->get_messages());
    }

    /**
     * The test notification reaches the administrator once for each recipient, worded for each.
     */
    public function test_test_notification_shows_each_recipient_version(): void {
        global $USER;

        $sink = $this->redirectMessages();
        $sent = notification_manager::send_test(notification_manager::ACTION_REVOKED, 'en', $USER);
        $messages = $sink->get_messages();

        $this->assertSame(2, $sent);
        $this->assertCount(2, $messages);
        foreach ($messages as $message) {
            $this->assertSame((int)$USER->id, (int)$message->useridto);
        }
        $this->assertSame('[Test: authorised user] PHPUnit test site: Delegated account access revoked', $messages[0]->subject);
        $this->assertStringContainsString(
            'your delegated access to the account of Sam Example',
            $this->text($messages[0])
        );
        $this->assertSame('[Test: delegated account] PHPUnit test site: Delegated account access revoked', $messages[1]->subject);
        $this->assertStringContainsString(
            'Alex Sample no longer has delegated access to your account',
            $this->text($messages[1])
        );
    }

    /**
     * The test notification uses the saved message for the chosen language and action.
     */
    public function test_test_notification_uses_the_saved_message(): void {
        global $USER;

        $this->set_message('notificationsubject', 'granted', 'en', 'Custom subject');
        $this->set_message('notificationtemplate', 'granted', 'en', '<p>{$a->authoriseduser} uses {$a->delegateduser}</p>');

        $sink = $this->redirectMessages();
        notification_manager::send_test(notification_manager::ACTION_CREATED, 'en', $USER);

        foreach ($sink->get_messages() as $message) {
            $this->assertStringEndsWith('] Custom subject', $message->subject);
            $this->assertStringContainsString(
                'Alex Sample uses Sam Example',
                $message->fullmessagehtml
            );
        }
    }

    /**
     * Each recipient has its own subject and message, and subjects take the placeholders of the messages.
     */
    public function test_messages_and_subjects_are_set_apart_for_each_recipient(): void {
        set_config(
            'notificationsubject_granted_authorised_en',
            '{$a->sitefullname}: you can use {$a->delegateduser}',
            'local_delegateaccount'
        );
        set_config(
            'notificationtemplate_granted_target_en',
            '<p>{$a->recipient}, {$a->authoriseduser} can use your account</p>',
            'local_delegateaccount'
        );

        $sink = $this->redirectMessages();
        $this->create_delegation();
        $messages = $this->index_by_recipient($sink->get_messages());

        $authorised = $messages[(int)$this->realuser->id];
        $this->assertSame('PHPUnit test site: you can use Tom Target', $authorised->subject);
        $this->assertStringContainsString(
            'you have been granted delegated access to the account of Tom Target',
            $this->text($authorised)
        );

        $target = $messages[(int)$this->target->id];
        $this->assertSame('PHPUnit test site: Delegated account access granted', $target->subject);
        $this->assertStringContainsString('Tom Target, Ada Authorised can use your account', $this->text($target));
        $this->assertStringNotContainsString('has been granted', $this->text($target));
    }

    /**
     * A subject or message with a placeholder that does not exist is refused.
     */
    public function test_unknown_placeholders_are_refused(): void {
        $subject = new admin_setting_notificationsubject('local_delegateaccount/test', 'Test', '', '');
        $this->assertTrue($subject->validate('{$a->sitefullname}: {$a->recipient}'));
        $this->assertIsString($subject->validate('{$a->password}'));

        $template = new admin_setting_notificationtemplate('local_delegateaccount/test', 'Test', '', '');
        $this->assertTrue($template->validate('<p>{$a->accountsurl}</p>'));
        $this->assertIsString($template->validate('<p>{$a->password}</p>'));
    }

    /**
     * The built-in message links to where each recipient sees the change, and to the notification preferences.
     */
    public function test_built_in_message_links_to_the_accounts_and_the_preferences(): void {
        global $CFG;

        $sink = $this->redirectMessages();
        $this->create_delegation();
        $messages = $this->index_by_recipient($sink->get_messages());

        $accounts = $CFG->wwwroot . '/local/delegateaccount/pages/accounts.php';
        $preferences = $CFG->wwwroot . '/message/notificationpreferences.php';
        $authorised = $messages[(int)$this->realuser->id]->fullmessagehtml;
        $this->assertStringContainsString('href="' . $accounts . '"', $authorised);
        $this->assertStringContainsString('href="' . $preferences . '"', $authorised);

        $target = $messages[(int)$this->target->id]->fullmessagehtml;
        $this->assertStringNotContainsString($accounts, $target);
        $this->assertStringContainsString('Go to PHPUnit test site', $target);
        $this->assertStringContainsString('href="' . $preferences . '"', $target);
    }

    /**
     * The email comes from the no-reply address under the name of the site.
     */
    public function test_email_sender_is_named_after_the_site(): void {
        global $CFG;

        $CFG->emailfromvia = EMAIL_VIA_NEVER;
        $sink = $this->redirectEmails();
        $this->create_delegation();
        $emails = $sink->get_messages();

        $this->assertCount(2, $emails);
        foreach ($emails as $email) {
            $this->assertMatchesRegularExpression('/^From: "?PHPUnit test site\s*"? </m', $email->header);
            $this->assertSame('PHPUnit test site: Delegated account access granted', $email->subject);
        }
    }

    /**
     * A web-service request with no notification decision ('site') is stored as the mode applied, 'always', and sends.
     */
    public function test_web_service_default_is_stored_as_always(): void {
        global $DB;

        $sink = $this->redirectMessages();
        create_delegations::execute([(int)$this->realuser->id], [(int)$this->target->id], time());

        $this->assertSame('always', $DB->get_field('local_delegateaccount', 'notificationmode', [
            'realuserid' => $this->realuser->id,
        ]));
        $this->assertCount(2, $sink->get_messages());
    }

    /**
     * The site name and the names of the people reach the built-in message escaped once, and the plain body as written.
     */
    public function test_names_with_ampersand_and_less_than_are_escaped_once(): void {
        global $DB, $SITE;

        $DB->set_field('user', 'lastname', 'Target & <Co>', ['id' => $this->target->id]);
        $SITE->fullname = 'Rock & Roll < Jazz';
        $sink = $this->redirectMessages();
        $this->create_delegation();
        $messages = $this->index_by_recipient($sink->get_messages());

        $this->assertStringContainsString('Tom Target &amp; &lt;Co&gt;', $messages[(int)$this->realuser->id]->fullmessagehtml);
        $message = $messages[(int)$this->target->id];
        $this->assertStringContainsString('Dear Tom Target &amp; &lt;Co&gt;,', $message->fullmessagehtml);
        $this->assertStringContainsString('on Rock &amp; Roll &lt; Jazz.', $message->fullmessagehtml);
        foreach ($messages as $one) {
            $this->assertStringNotContainsString('&amp;amp;', $one->fullmessagehtml);
            $this->assertStringNotContainsString('&amp;lt;', $one->fullmessagehtml);
        }
        $this->assertStringContainsString('Dear Tom Target & <Co>,', $message->fullmessage);
        $this->assertStringContainsString('Rock & Roll < Jazz', $message->fullmessage);
    }

    /**
     * An administrator's message receives the site name and the names escaped once, and their subject stays plain text.
     */
    public function test_custom_message_and_subject_are_escaped_once(): void {
        global $DB, $SITE;

        $this->set_message('notificationsubject', 'granted', 'en', 'Access & review: {$a->delegateduser}');
        $this->set_message('notificationtemplate', 'granted', 'en', '<p>{$a->delegateduser} on {$a->sitefullname}</p>');
        $DB->set_field('user', 'lastname', 'Target & <Co>', ['id' => $this->target->id]);
        $SITE->fullname = 'Rock & Roll < Jazz';
        $sink = $this->redirectMessages();
        $this->create_delegation();

        $this->assertCount(2, $sink->get_messages());
        foreach ($sink->get_messages() as $message) {
            $this->assertSame('Access & review: Tom Target & <Co>', $message->subject);
            $this->assertStringContainsString(
                'Tom Target &amp; &lt;Co&gt; on Rock &amp; Roll &lt; Jazz',
                $message->fullmessagehtml
            );
            $this->assertStringNotContainsString('&amp;amp;', $message->fullmessagehtml);
            $this->assertStringContainsString('Tom Target & <Co> on Rock & Roll < Jazz', $message->fullmessage);
        }
    }

    /**
     * Creates the test delegation with notifications enabled.
     *
     * @return int Delegation identifier.
     */
    private function create_delegation(): int {
        manager::create_delegations([(int)$this->realuser->id], [(int)$this->target->id], [
            'notificationmode' => manager::NOTIFICATION_ALWAYS,
        ]);

        return manager::get_current_delegation_id((int)$this->realuser->id, (int)$this->target->id);
    }

    /**
     * Makes a minimal language pack available to the string manager.
     *
     * @param string $language Language code.
     * @param array $strings Further langconfig strings indexed by identifier.
     */
    private function install_language(string $language, array $strings = []): void {
        global $CFG;

        $strings = ['thislanguage' => 'Test language ' . $language] + $strings;
        $content = "<?php\n";
        foreach ($strings as $identifier => $value) {
            $content .= '$string[' . var_export($identifier, true) . '] = ' . var_export($value, true) . ";\n";
        }

        $directory = $CFG->langotherroot . '/' . $language;
        make_writable_directory($directory);
        file_put_contents($directory . '/langconfig.php', $content);
        get_string_manager()->reset_caches();
    }

    /**
     * Indexes captured messages by recipient.
     *
     * @param \stdClass[] $messages Captured messages.
     * @return \stdClass[] Messages indexed by recipient user ID.
     */
    private function index_by_recipient(array $messages): array {
        $indexed = [];
        foreach ($messages as $message) {
            $indexed[(int)$message->useridto] = $message;
        }

        return $indexed;
    }

    /**
     * Saves a subject or message for both recipients of an action, as the settings of earlier versions did.
     *
     * @param string $type Either 'notificationsubject' or 'notificationtemplate'.
     * @param string $action Either 'granted' or 'revoked'.
     * @param string $language Language code.
     * @param string $value Subject or message.
     */
    private function set_message(string $type, string $action, string $language, string $value): void {
        foreach ([notification_manager::AUDIENCE_AUTHORISED, notification_manager::AUDIENCE_TARGET] as $audience) {
            $name = notification_manager::get_setting_name($type, $action, $audience, $language);
            set_config($name, $value, 'local_delegateaccount');
        }
    }

    /**
     * Returns the text of a message without its markup.
     *
     * @param \stdClass $message Captured message.
     * @return string Text of the HTML message.
     */
    private function text(\stdClass $message): string {
        return html_entity_decode(strip_tags($message->fullmessagehtml), ENT_QUOTES, 'UTF-8');
    }
}
