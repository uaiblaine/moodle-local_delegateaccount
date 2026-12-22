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
 * Tests for delegated account management.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\manager::class)]
final class manager_test extends \advanced_testcase {
    /**
     * Creates non-duplicate delegations and excludes self-delegation.
     */
    public function test_create_delegations_is_idempotent_and_excludes_self_delegation(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $sourceuser = $generator->create_user();
        $targetuser = $generator->create_user();
        $this->grant_delegated_account_use($sourceuser);

        $created = manager::create_delegations(
            [(int) $sourceuser->id],
            [(int) $sourceuser->id, (int) $targetuser->id]
        );

        $this->assertSame(1, $created);
        $this->assertTrue(manager::delegation_exists((int) $sourceuser->id, (int) $targetuser->id));
        $this->assertFalse(manager::delegation_exists((int) $sourceuser->id, (int) $sourceuser->id));
        $this->assertSame(1, $DB->count_records('local_delegateaccount'));

        $this->assertSame(
            0,
            manager::create_delegations([(int) $sourceuser->id], [(int) $targetuser->id])
        );
    }

    /**
     * Revokes the selected delegations without affecting other records.
     */
    public function test_revoke_delegations_only_affects_selected_records(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $sourceuser = $generator->create_user();
        $firsttarget = $generator->create_user();
        $secondtarget = $generator->create_user();
        $this->grant_delegated_account_use($sourceuser);

        manager::create_delegations(
            [(int) $sourceuser->id],
            [(int) $firsttarget->id, (int) $secondtarget->id]
        );

        $first = $DB->get_record('local_delegateaccount', [
            'realuserid' => $sourceuser->id,
            'delegateduserid' => $firsttarget->id,
        ], '*', MUST_EXIST);

        manager::revoke_delegations([(int) $first->id]);

        $this->assertFalse(manager::delegation_exists((int) $sourceuser->id, (int) $firsttarget->id));
        $this->assertTrue(manager::delegation_exists((int) $sourceuser->id, (int) $secondtarget->id));
    }

    /**
     * Records the configurable lifecycle of a delegation and its audit events.
     */
    public function test_delegation_lifecycle_preserves_audit_evidence(): void {
        global $DB, $USER;

        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        $targetuser = $generator->create_user();
        $this->grant_delegated_account_use($authoriseduser);
        $now = time();

        $eventsink = $this->redirectEvents();
        $created = manager::create_delegations(
            [(int) $authoriseduser->id],
            [(int) $targetuser->id],
            [
                'timestart' => $now + 60,
                'timeend' => $now + 3600,
                'notificationmode' => manager::NOTIFICATION_NEVER,
            ]
        );
        $events = $eventsink->get_events();
        $creationevents = array_values(array_filter(
            $events,
            static fn($event): bool => $event instanceof \local_delegateaccount\event\delegation_created
        ));

        $this->assertSame(1, $created);
        $this->assertCount(1, $creationevents);
        $this->assertSame((int) $USER->id, (int) $creationevents[0]->userid);
        $this->assertSame((int) $authoriseduser->id, (int) $creationevents[0]->relateduserid);
        $this->assertSame((int) $targetuser->id, (int) $creationevents[0]->other['delegateduserid']);

        $delegation = $DB->get_record('local_delegateaccount', [
            'realuserid' => $authoriseduser->id,
            'delegateduserid' => $targetuser->id,
        ], '*', MUST_EXIST);
        $this->assertSame(manager::STATUS_SCHEDULED, manager::get_delegation_status($delegation, $now));

        $eventsink->clear();
        $this->assertTrue(manager::update_delegation(
            (int) $delegation->id,
            $now - 60,
            0,
            manager::NOTIFICATION_ALWAYS
        ));
        $events = $eventsink->get_events();
        $updateevents = array_values(array_filter(
            $events,
            static fn($event): bool => $event instanceof \local_delegateaccount\event\delegation_updated
        ));

        $this->assertCount(1, $updateevents);
        $delegation = $DB->get_record('local_delegateaccount', ['id' => $delegation->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATUS_ACTIVE, manager::get_delegation_status($delegation, $now));

        $eventsink->clear();
        manager::revoke_delegations([(int) $delegation->id]);
        $events = $eventsink->get_events();
        $revocationevents = array_values(array_filter(
            $events,
            static fn($event): bool => $event instanceof \local_delegateaccount\event\delegation_revoked
        ));

        $this->assertCount(1, $revocationevents);
        $this->assertSame((int) $delegation->id, (int) $revocationevents[0]->objectid);
        $delegation = $DB->get_record('local_delegateaccount', ['id' => $delegation->id], '*', MUST_EXIST);
        $this->assertSame((int) $delegation->id, (int) $delegation->activekey);
        $this->assertGreaterThan(0, (int) $delegation->timerevoked);
        $this->assertFalse(manager::delegation_exists((int) $authoriseduser->id, (int) $targetuser->id));
    }

    /**
     * Revokes every selected delegation while preserving unselected records.
     */
    public function test_bulk_revoke_only_updates_selected_delegations(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        $firsttarget = $generator->create_user();
        $secondtarget = $generator->create_user();
        $thirdtarget = $generator->create_user();
        $this->grant_delegated_account_use($authoriseduser);

        manager::create_delegations(
            [(int) $authoriseduser->id],
            [(int) $firsttarget->id, (int) $secondtarget->id, (int) $thirdtarget->id]
        );
        $delegations = $DB->get_records('local_delegateaccount', [], 'delegateduserid ASC');
        $delegationsbyuser = [];
        foreach ($delegations as $delegation) {
            $delegationsbyuser[(int) $delegation->delegateduserid] = $delegation;
        }

        $eventsink = $this->redirectEvents();
        manager::revoke_delegations([
            (int) $delegationsbyuser[$firsttarget->id]->id,
            (int) $delegationsbyuser[$secondtarget->id]->id,
        ]);
        $events = $eventsink->get_events();
        $revocationevents = array_values(array_filter(
            $events,
            static fn($event): bool => $event instanceof \local_delegateaccount\event\delegation_revoked
        ));
        $revokedids = array_map(
            static fn($event): int => (int) $event->objectid,
            $revocationevents
        );
        $expectedids = [
            (int) $delegationsbyuser[$firsttarget->id]->id,
            (int) $delegationsbyuser[$secondtarget->id]->id,
        ];
        sort($revokedids);
        sort($expectedids);

        $this->assertCount(2, $revocationevents);
        $this->assertSame($expectedids, $revokedids);
        $this->assertFalse(manager::delegation_exists((int) $authoriseduser->id, (int) $firsttarget->id));
        $this->assertFalse(manager::delegation_exists((int) $authoriseduser->id, (int) $secondtarget->id));
        $this->assertTrue(manager::delegation_exists((int) $authoriseduser->id, (int) $thirdtarget->id));
    }

    /**
     * Applies one period to the selected delegations and emits one event per record; another user's delegation keeps its own.
     */
    public function test_bulk_update_is_scoped_to_one_authorised_user(): void {
        global $DB, $USER;

        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        $otherauthoriseduser = $generator->create_user();
        $firsttarget = $generator->create_user();
        $secondtarget = $generator->create_user();
        $othertarget = $generator->create_user();
        $this->grant_delegated_account_use($authoriseduser);
        $this->grant_delegated_account_use($otherauthoriseduser);
        manager::create_delegations(
            [(int)$authoriseduser->id],
            [(int)$firsttarget->id, (int)$secondtarget->id]
        );
        manager::create_delegations([(int)$otherauthoriseduser->id], [(int)$othertarget->id]);
        $selected = $DB->get_records('local_delegateaccount', ['realuserid' => $authoriseduser->id]);
        $start = time() + HOURSECS;
        $end = $start + DAYSECS;

        $eventsink = $this->redirectEvents();
        $updated = manager::update_delegations(
            array_keys($selected),
            (int)$authoriseduser->id,
            $start,
            $end,
            manager::NOTIFICATION_NEVER
        );
        $events = $eventsink->get_events();

        $this->assertSame(2, $updated);
        $this->assertCount(2, $events);
        $this->assertContainsOnlyInstancesOf(\local_delegateaccount\event\delegation_updated::class, $events);
        foreach (array_keys($selected) as $delegationid) {
            $record = $DB->get_record('local_delegateaccount', ['id' => $delegationid], '*', MUST_EXIST);
            $this->assertSame($start, (int)$record->timestart);
            $this->assertSame($end, (int)$record->timeend);
            $this->assertSame((int)$USER->id, (int)$record->usermodified);
        }
        $otherrecord = $DB->get_record('local_delegateaccount', [
            'realuserid' => $otherauthoriseduser->id,
        ], '*', MUST_EXIST);
        $this->assertNotSame($start, (int)$otherrecord->timestart);
    }

    /**
     * Rejects a mixed-owner bulk update without changing any selected record.
     */
    public function test_bulk_update_rejects_mixed_owner_selection_atomically(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $firstauthoriseduser = $generator->create_user();
        $secondauthoriseduser = $generator->create_user();
        $firsttarget = $generator->create_user();
        $secondtarget = $generator->create_user();
        $this->grant_delegated_account_use($firstauthoriseduser);
        $this->grant_delegated_account_use($secondauthoriseduser);
        manager::create_delegations([(int)$firstauthoriseduser->id], [(int)$firsttarget->id]);
        manager::create_delegations([(int)$secondauthoriseduser->id], [(int)$secondtarget->id]);
        $records = array_values($DB->get_records('local_delegateaccount', [], 'id ASC'));
        $originalstart = (int)$records[0]->timestart;

        try {
            manager::update_delegations(
                [(int)$records[0]->id, (int)$records[1]->id],
                (int)$firstauthoriseduser->id,
                time() + HOURSECS,
                time() + DAYSECS,
                manager::NOTIFICATION_NEVER
            );
            $this->fail('A mixed-owner selection must be rejected.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_invaliddelegations', $exception->errorcode);
        }

        $unchanged = $DB->get_record('local_delegateaccount', ['id' => $records[0]->id], '*', MUST_EXIST);
        $this->assertSame($originalstart, (int)$unchanged->timestart);
    }

    /**
     * Limits the active delegated accounts returned for the user menu.
     */
    public function test_user_menu_query_honours_configured_limit(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        $firsttarget = $generator->create_user();
        $secondtarget = $generator->create_user();
        $thirdtarget = $generator->create_user();
        $this->grant_delegated_account_use($authoriseduser);

        manager::create_delegations(
            [(int) $authoriseduser->id],
            [(int) $firsttarget->id, (int) $secondtarget->id, (int) $thirdtarget->id]
        );

        $this->assertCount(2, manager::get_delegated_accounts_for_user((int) $authoriseduser->id, 2));
        $this->assertCount(3, manager::get_delegated_accounts_for_user((int) $authoriseduser->id));
    }

    /**
     * Access ends at the earlier of timeend and timerevoked; the displayed end is timerevoked whenever it is set.
     */
    public function test_delegation_end_boundaries_are_unambiguous(): void {
        $delegation = (object) [
            'timeend' => 2_000,
            'timerevoked' => 1_500,
        ];

        $this->assertSame(1_500, manager::get_delegation_access_end($delegation));
        $this->assertSame(1_500, manager::get_delegation_display_end($delegation));

        $delegation->timeend = 1_000;
        $this->assertSame(1_000, manager::get_delegation_access_end($delegation));
        $this->assertSame(1_500, manager::get_delegation_display_end($delegation));

        $delegation->timeend = 0;
        $delegation->timerevoked = 0;
        $this->assertSame(0, manager::get_delegation_access_end($delegation));
        $this->assertSame(0, manager::get_delegation_display_end($delegation));
    }

    /**
     * Applies the site notification policy to a requested delegation choice.
     */
    public function test_notification_policy_overrides_requested_choice(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_ALWAYS, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        $targetuser = $generator->create_user();
        $this->grant_delegated_account_use($authoriseduser);

        manager::create_delegations(
            [(int) $authoriseduser->id],
            [(int) $targetuser->id],
            ['notificationmode' => manager::NOTIFICATION_NEVER]
        );

        $delegation = $DB->get_record('local_delegateaccount', [
            'realuserid' => $authoriseduser->id,
            'delegateduserid' => $targetuser->id,
        ], '*', MUST_EXIST);
        $this->assertSame(manager::NOTIFICATION_ALWAYS, $delegation->notificationmode);
    }

    /**
     * Rejects an open-ended delegation when the site requires an end date.
     */
    public function test_open_ended_delegation_can_be_disabled(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('allowopenended', 0, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        $targetuser = $generator->create_user();
        $this->grant_delegated_account_use($authoriseduser);

        $this->expectException(\moodle_exception::class);
        manager::create_delegations([(int) $authoriseduser->id], [(int) $targetuser->id]);
    }

    /**
     * Limits the number of current or scheduled targets for each authorised user.
     */
    public function test_delegation_limit_is_enforced_per_authorised_user(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('maxdelegationsperuser', 1, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        $firsttarget = $generator->create_user();
        $secondtarget = $generator->create_user();
        $this->grant_delegated_account_use($authoriseduser);

        manager::create_delegations([(int) $authoriseduser->id], [(int) $firsttarget->id]);

        $this->expectException(\moodle_exception::class);
        manager::create_delegations([(int) $authoriseduser->id], [(int) $secondtarget->id]);
    }

    /**
     * Rejects suspended users and protects site administrator target accounts.
     */
    public function test_ineligible_and_privileged_targets_are_rejected(): void {
        global $DB, $USER;

        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        $suspendedtarget = $generator->create_user();
        $this->grant_delegated_account_use($authoriseduser);
        $suspendedtarget->suspended = 1;
        $DB->update_record('user', $suspendedtarget);

        try {
            manager::create_delegations([(int) $authoriseduser->id], [(int) $suspendedtarget->id]);
            $this->fail('A suspended target must be rejected.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_ineligibleuser', $exception->errorcode);
        }

        $this->expectException(\moodle_exception::class);
        manager::create_delegations([(int) $authoriseduser->id], [(int) $USER->id]);
    }

    /**
     * Rejects a source account that is not allowed to use delegated accounts.
     */
    public function test_delegation_requires_authorised_source_user(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $sourceuser = $generator->create_user();
        $targetuser = $generator->create_user();

        try {
            manager::create_delegations([(int)$sourceuser->id], [(int)$targetuser->id]);
            $this->fail('A source user without the use capability must be rejected.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_unauthorised_realuser', $exception->errorcode);
        }
    }

    /**
     * Target options exclude the authorised user and every current non-revoked target.
     */
    public function test_target_options_exclude_self_and_existing_delegations(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        $existingtarget = $generator->create_user();
        $availabletarget = $generator->create_user();
        $this->grant_delegated_account_use($authoriseduser);
        manager::create_delegations([(int)$authoriseduser->id], [(int)$existingtarget->id]);

        $options = manager::get_delegated_account_options((int)$authoriseduser->id);

        $this->assertArrayNotHasKey((int)$authoriseduser->id, $options);
        $this->assertArrayNotHasKey((int)$existingtarget->id, $options);
        $this->assertArrayHasKey((int)$availabletarget->id, $options);
    }

    /**
     * The end date must be later than the start date; one before 1970, whose timestamp is negative, is not a time at all.
     */
    public function test_end_date_is_later_than_the_start_date(): void {
        $this->resetAfterTest();
        $start = time();
        $error = get_string('error_invalidperiod', 'local_delegateaccount');

        $this->assertNull(manager::get_period_error($start, $start + 1));
        $this->assertSame($error, manager::get_period_error($start, $start));
        $this->assertSame($error, manager::get_period_error($start, $start - DAYSECS));
        $this->assertSame(
            get_string('error_invalidtime', 'local_delegateaccount'),
            manager::get_period_error($start, -DAYSECS)
        );
    }

    /**
     * The maximum duration only applies while every delegation must have an end date.
     */
    public function test_maximum_duration_applies_only_when_end_date_is_required(): void {
        $this->resetAfterTest();
        set_config('maximumdurationdays', 30, 'local_delegateaccount');
        $start = time();
        $longend = $start + (90 * DAYSECS);

        set_config('allowopenended', 1, 'local_delegateaccount');
        $this->assertNull(manager::get_period_error($start, $longend));
        $this->assertNull(manager::get_period_error($start, 0));

        set_config('allowopenended', 0, 'local_delegateaccount');
        $this->assertSame(
            get_string('error_maximumduration', 'local_delegateaccount', 30),
            manager::get_period_error($start, $longend)
        );
        $this->assertNull(manager::get_period_error($start, $start + (30 * DAYSECS)));
        $this->assertSame(
            get_string('error_openendednotallowed', 'local_delegateaccount'),
            manager::get_period_error($start, 0)
        );
    }

    /**
     * The test data generator creates and revokes delegations.
     */
    public function test_data_generator_creates_and_revokes_delegations(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        $target = $generator->create_user();
        $this->grant_delegated_account_use($authoriseduser);
        $plugingenerator = $generator->get_plugin_generator('local_delegateaccount');
        $record = ['realuserid' => (int)$authoriseduser->id, 'delegateduserid' => (int)$target->id];

        $delegation = $plugingenerator->create_delegation($record);
        $this->assertSame(manager::STATUS_ACTIVE, manager::get_delegation_status($delegation));

        $plugingenerator->create_revocation($record);
        $this->assertFalse(manager::delegation_exists((int)$authoriseduser->id, (int)$target->id));
    }

    /**
     * Both user pickers find people by their full name.
     */
    public function test_user_pickers_search_by_full_name(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user(['firstname' => 'Ada', 'lastname' => 'Authorised']);
        $target = $generator->create_user(['firstname' => 'Tom', 'lastname' => 'Target']);
        $this->grant_delegated_account_use($authoriseduser);

        $this->assertArrayHasKey((int)$target->id, manager::get_delegated_account_options(0, 'Tom Target', 30));
        $this->assertArrayHasKey((int)$authoriseduser->id, manager::get_authorised_users('Ada Authorised', 30));
    }

    /**
     * Every management tab has the description that its page displays.
     */
    public function test_management_tab_descriptions_exist(): void {
        foreach (['authorised', 'historical'] as $tab) {
            $this->assertTrue(
                get_string_manager()->string_exists('manage_' . $tab . '_users_description', 'local_delegateaccount'),
                $tab
            );
        }
    }

    /**
     * Role setup guidance is offered, as a help icon, until some user holds the use capability through a role.
     */
    public function test_role_setup_help_icon_until_a_role_grants_use(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->assertTrue(manager::needs_role_setup());
        $this->assertStringContainsString('popover', manager::get_role_setup_help_icon());
        $this->assertStringContainsString('/admin/roles/manage.php', manager::get_role_setup_help_icon());

        $this->grant_delegated_account_use($this->getDataGenerator()->create_user());
        $this->assertFalse(manager::needs_role_setup());
        $this->assertSame('', manager::get_role_setup_help_icon());
    }

    /**
     * Role setup guidance is not offered to users who cannot define roles.
     */
    public function test_role_setup_help_icon_requires_role_management(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $this->assertFalse(manager::needs_role_setup());
        $this->assertSame('', manager::get_role_setup_help_icon());
    }

    /**
     * Creating a delegation again after it expired replaces it: the old one stays as expired history, the new one is current
     * and keeps the permissions of the old one.
     */
    public function test_expired_delegation_is_renewed(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        $target = $generator->create_user();
        $this->grant_delegated_account_use($authoriseduser);
        $now = time();
        manager::create_delegations([(int)$authoriseduser->id], [(int)$target->id], [
            'timestart' => $now - 7200,
            'timeend' => $now - 3600,
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);
        $oldid = manager::get_current_delegation_id((int)$authoriseduser->id, (int)$target->id);
        session_capabilities::update($oldid, ['moodle/user:changeownpassword' => CAP_PROHIBIT]);
        $this->assertArrayHasKey((int)$target->id, manager::get_delegated_account_options((int)$authoriseduser->id));

        $created = manager::create_delegations([(int)$authoriseduser->id], [(int)$target->id], [
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);

        $this->assertSame(1, $created);
        $newid = manager::get_current_delegation_id((int)$authoriseduser->id, (int)$target->id);
        $this->assertNotSame($oldid, $newid);
        $this->assertTrue(manager::delegation_exists((int)$authoriseduser->id, (int)$target->id));
        $old = $DB->get_record('local_delegateaccount', ['id' => $oldid]);
        $this->assertSame($oldid, (int)$old->activekey);
        $this->assertSame(0, (int)$old->timerevoked);
        $this->assertSame(manager::STATUS_EXPIRED, manager::get_delegation_status($old));
        $this->assertSame(['moodle/user:changeownpassword' => CAP_PROHIBIT], session_capabilities::get_overrides($newid));
        $this->assertSame(1, manager::get_delegations_page(0, 10, (int)$authoriseduser->id, manager::STATUS_EXPIRED)['total']);
        $this->assertSame(0, manager::get_delegations_page(0, 10, (int)$authoriseduser->id, manager::STATUS_REVOKED)['total']);
        $this->assertSame(
            1,
            \local_delegateaccount\local\listing::delegations(
                ['realuserid' => (int)$authoriseduser->id, 'status' => manager::STATUS_EXPIRED, 'search' => ''],
                'account',
                'asc',
                0,
                10
            )['total']
        );
    }

    /**
     * A delegation to a suspended account still counts towards the limit, since the account may be reactivated; the one of a
     * deleted account is revoked and stops counting.
     */
    public function test_delegation_limit_counts_suspended_but_not_deleted_targets(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('maxdelegationsperuser', 1, 'local_delegateaccount');
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        [$first, $second] = [$generator->create_user(), $generator->create_user()];
        $this->grant_delegated_account_use($authoriseduser);

        manager::create_delegations([(int)$authoriseduser->id], [(int)$first->id]);
        $DB->set_field('user', 'suspended', 1, ['id' => $first->id]);
        try {
            manager::create_delegations([(int)$authoriseduser->id], [(int)$second->id]);
            $this->fail('A delegation to a suspended account must count towards the limit.');
        } catch (\moodle_exception $exception) {
            $this->assertSame(0, $DB->count_records('local_delegateaccount', ['delegateduserid' => $second->id]));
        }

        // Control: once the account is deleted its delegation is revoked, and the limit has room again.
        delete_user($DB->get_record('user', ['id' => $first->id]));
        $this->assertSame(
            0,
            $DB->count_records('local_delegateaccount', ['delegateduserid' => $first->id, 'activekey' => 0])
        );
        $this->assertSame(1, manager::create_delegations([(int)$authoriseduser->id], [(int)$second->id]));
    }

    /**
     * A renewal by someone who is not a site administrator carries the Prevent and Prohibit of the expired delegation but
     * not its Allow, which only a site administrator may write; renewed by an administrator, the Allow is carried too.
     */
    public function test_renewal_carries_allow_only_for_an_administrator(): void {
        global $DB;

        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        [$target, $other] = [$generator->create_user(), $generator->create_user()];
        $this->grant_delegated_account_use($authoriseduser);
        $creator = $generator->create_user();
        $roleid = $generator->create_role();
        $context = \context_system::instance();
        assign_capability('local/delegateaccount:create', CAP_ALLOW, $roleid, $context->id);
        role_assign($roleid, $creator->id, $context->id);
        $now = time();
        $expired = [
            'timestart' => $now - 7200,
            'timeend' => $now - 3600,
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ];
        $overrides = ['moodle/course:update' => CAP_ALLOW, 'moodle/user:viewalldetails' => CAP_PROHIBIT];
        $this->setAdminUser();
        manager::create_delegations([(int)$authoriseduser->id], [(int)$target->id, (int)$other->id], $expired);
        foreach ([$target, $other] as $account) {
            $id = manager::get_current_delegation_id((int)$authoriseduser->id, (int)$account->id);
            session_capabilities::update($id, $overrides);
        }

        $this->setUser($creator);
        $this->assertSame(1, manager::create_delegations([(int)$authoriseduser->id], [(int)$target->id], [
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]));
        $renewed = manager::get_current_delegation_id((int)$authoriseduser->id, (int)$target->id);
        $this->assertSame(['moodle/user:viewalldetails' => CAP_PROHIBIT], session_capabilities::get_overrides($renewed));
        $this->assertSame(0, $DB->count_records('local_delegateaccount_caps', [
            'delegationid' => $renewed,
            'permission' => CAP_ALLOW,
        ]));

        // Control: renewed by a site administrator, the Allow comes along.
        $this->setAdminUser();
        $this->assertSame(1, manager::create_delegations([(int)$authoriseduser->id], [(int)$other->id], [
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]));
        $renewed = manager::get_current_delegation_id((int)$authoriseduser->id, (int)$other->id);
        $this->assertSame($overrides, session_capabilities::get_overrides($renewed));
    }

    /**
     * Deleting an authorised user revokes their delegations, without notifying anyone.
     */
    public function test_deleting_authorised_user_revokes_delegations(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $authoriseduser = $generator->create_user();
        $target = $generator->create_user();
        $this->grant_delegated_account_use($authoriseduser);
        manager::create_delegations([(int)$authoriseduser->id], [(int)$target->id], [
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);
        set_config('notificationpolicy', manager::NOTIFICATION_ALWAYS, 'local_delegateaccount');
        $sink = $this->redirectMessages();

        delete_user($DB->get_record('user', ['id' => $authoriseduser->id]));

        $record = $DB->get_record('local_delegateaccount', ['realuserid' => $authoriseduser->id]);
        $this->assertGreaterThan(0, (int)$record->timerevoked);
        $this->assertSame(manager::STATUS_REVOKED, manager::get_delegation_status($record));
        $this->assertSame(0, $sink->count());
    }

    /**
     * The email address is only shown and searched when the identity fields of the site let the person see it.
     */
    public function test_email_follows_identity_fields(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $target = $generator->create_user(['email' => 'hidden.person@example.com']);
        $viewer = $generator->create_user();
        $roleid = $generator->create_role();
        assign_capability('local/delegateaccount:create', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $viewer->id, \context_system::instance()->id);
        set_config('showuseridentity', '');
        $this->setUser($viewer);

        $emailvisible = fn(): bool => in_array('email', local\identity::visible_fields(\context_system::instance()), true);
        $this->assertFalse($emailvisible());
        $this->assertSame('', \local_delegateaccount\output\exporter::user($target)['email']);
        $this->assertArrayNotHasKey((int)$target->id, manager::get_delegated_account_options(0, 'hidden.person', 30));

        set_config('showuseridentity', 'email');
        assign_capability('moodle/site:viewuseridentity', CAP_ALLOW, $roleid, \context_system::instance()->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertTrue($emailvisible());
        $this->assertSame('hidden.person@example.com', \local_delegateaccount\output\exporter::user($target)['email']);
        $this->assertArrayHasKey((int)$target->id, manager::get_delegated_account_options(0, 'hidden.person', 30));
    }

    /**
     * Grants the test user the system capability required to use delegations.
     *
     * @param \stdClass $user Test user.
     */
    private function grant_delegated_account_use(\stdClass $user): void {
        global $DB;

        $context = \context_system::instance();
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, $context->id, true);
        role_assign($roleid, $user->id, $context->id);
        accesslib_clear_all_caches_for_unit_testing();
    }
}
