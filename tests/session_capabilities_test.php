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
 * Tests for the permission overrides of delegated sessions.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\session_capabilities::class)]
final class session_capabilities_test extends \advanced_testcase {
    /**
     * Creates a delegation from the administrator to a new account.
     *
     * @return array The account and the delegation identifier.
     */
    private function create_delegation(): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $target = $this->getDataGenerator()->create_user();
        manager::create_delegations([get_admin()->id], [$target->id], ['notificationmode' => 'never']);

        return [$target, manager::get_current_delegation_id((int)get_admin()->id, (int)$target->id)];
    }

    /**
     * Opens a delegated session as a person who is not an administrator, so capabilities are really checked.
     *
     * The overrides are written by the administrator before the session opens: an Allow is written only by a site
     * administrator, and inside the session the real person is not one.
     *
     * @param array $overrides Permission by capability name, written for the delegation.
     * @param array $siteoverrides Permission by capability name, written for the site.
     * @return array The account, the delegation and the authorised user.
     */
    private function open_session(array $overrides = [], array $siteoverrides = []): array {
        global $DB;

        $this->resetAfterTest();
        $real = $this->getDataGenerator()->create_user();
        $target = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $real->id, \context_system::instance()->id);
        $this->setAdminUser();
        manager::create_delegations([$real->id], [$target->id], ['notificationmode' => 'never']);
        $delegationid = manager::get_current_delegation_id((int)$real->id, (int)$target->id);
        if ($siteoverrides) {
            session_capabilities::update(session_capabilities::SITE, $siteoverrides);
        }
        if ($overrides) {
            session_capabilities::update($delegationid, $overrides);
        }

        $this->setUser($real);
        manager::start_delegated_session((int)$target->id);
        $this->assertSame((int)$target->id, (int)$DB->get_field('user', 'id', ['id' => $target->id]));

        return [$target, $delegationid, $real];
    }

    /**
     * A person who holds the capability that changes overrides, and is not a site administrator.
     *
     * @return \stdClass The person.
     */
    private function create_permission_manager(): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/delegateaccount:managepermissions', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $user->id, \context_system::instance()->id);
        accesslib_clear_all_caches_for_unit_testing();

        return $user;
    }

    /**
     * Nothing is overridden until someone sets an override.
     */
    public function test_default_has_no_overrides(): void {
        $this->resetAfterTest();

        $this->assertSame([], session_capabilities::get_overrides(session_capabilities::SITE));
        $this->assertSame([], session_capabilities::get_effective_permissions(0));
    }

    /**
     * The override of a delegation wins over the one of the site, except over a site Prohibit; Not set removes an override.
     */
    public function test_delegation_overrides_win_over_site(): void {
        [, $delegationid] = $this->create_delegation();

        session_capabilities::update(0, [
            'moodle/user:editownprofile' => CAP_PROHIBIT,
            'moodle/user:changeownpassword' => CAP_PREVENT,
            'moodle/user:viewalldetails' => CAP_ALLOW,
        ]);
        session_capabilities::update($delegationid, [
            'moodle/user:editownprofile' => CAP_ALLOW,
            'moodle/user:changeownpassword' => CAP_ALLOW,
            'moodle/user:viewalldetails' => CAP_PREVENT,
        ]);

        // A site Prohibit stays whatever the delegation says; a site Prevent or Allow gives way to the delegation.
        $this->assertSame([
            'moodle/user:changeownpassword' => CAP_ALLOW,
            'moodle/user:editownprofile' => CAP_PROHIBIT,
            'moodle/user:viewalldetails' => CAP_PREVENT,
        ], session_capabilities::get_effective_permissions($delegationid));

        $this->assertSame(1, session_capabilities::update($delegationid, ['moodle/user:changeownpassword' => CAP_INHERIT]));
        $this->assertSame(
            CAP_PREVENT,
            session_capabilities::get_effective_permissions($delegationid)['moodle/user:changeownpassword']
        );
    }

    /**
     * In a session, a site Prohibit takes the capability away although the delegation allows it; a site Prevent does not.
     */
    public function test_site_prohibit_wins_in_session(): void {
        [$target] = $this->open_session(
            ['moodle/user:manageownfiles' => CAP_ALLOW, 'moodle/user:viewalldetails' => CAP_ALLOW],
            ['moodle/user:manageownfiles' => CAP_PROHIBIT, 'moodle/user:viewalldetails' => CAP_PREVENT]
        );
        $context = \context_system::instance();
        // Outside a session an account with the same roles holds one of the two capabilities and not the other. (Asking
        // about $target itself would read the session's access data, since it is the current user.)
        $same = $this->getDataGenerator()->create_user();
        $this->assertTrue(has_capability('moodle/user:manageownfiles', $context, $same));
        $this->assertFalse(has_capability('moodle/user:viewalldetails', $context, $same));
        $this->assertNotEmpty($target);

        $this->assertFalse(has_capability('moodle/user:manageownfiles', $context));
        $this->assertTrue(has_capability('moodle/user:viewalldetails', $context));
    }

    /**
     * Unknown capabilities and permissions cannot be set, but an override of a capability that went away can be removed.
     */
    public function test_validation(): void {
        $this->resetAfterTest();

        try {
            session_capabilities::update(0, ['local/nothing:here' => CAP_ALLOW]);
            $this->fail('An unknown capability was accepted.');
        } catch (\invalid_parameter_exception $exception) {
            $this->assertStringContainsString('local/nothing:here', $exception->getMessage() . $exception->debuginfo);
        }
        try {
            session_capabilities::update(0, ['moodle/user:update' => 5]);
            $this->fail('An unknown permission was accepted.');
        } catch (\invalid_parameter_exception $exception) {
            $this->assertNotEmpty($exception->getMessage());
        }
        $this->assertSame(
            ['local/nothing:here' => CAP_INHERIT],
            session_capabilities::validate_changes(['local/nothing:here' => 0])
        );
    }

    /**
     * Replacing the overrides of the site keeps only the new list.
     */
    public function test_replace(): void {
        $this->resetAfterTest();
        session_capabilities::update(0, ['moodle/user:update' => CAP_PROHIBIT]);

        session_capabilities::replace(0, ['moodle/user:editownprofile' => CAP_PREVENT, 'moodle/user:delete' => CAP_INHERIT]);

        $this->assertSame(['moodle/user:editownprofile' => CAP_PREVENT], session_capabilities::get_overrides(0));
    }

    /**
     * Prohibit takes a capability away from the session even though a role of the account allows it.
     */
    public function test_prohibit_in_session(): void {
        [$target, $delegationid] = $this->open_session();
        $context = \context_system::instance();
        $this->assertTrue(has_capability('moodle/user:manageownfiles', $context));

        session_capabilities::update($delegationid, ['moodle/user:manageownfiles' => CAP_PROHIBIT]);
        session_capabilities::apply();

        $this->assertFalse(has_capability('moodle/user:manageownfiles', $context));
        // Any other user keeps it: the override changes only this session's access data.
        $this->assertTrue(has_capability('moodle/user:manageownfiles', $context, $this->getDataGenerator()->create_user()));
        $this->assertNotEmpty($target);
    }

    /**
     * Prevent takes away what the roles of the account give at site level, without a role prohibiting it.
     */
    public function test_prevent_in_session(): void {
        [, $delegationid] = $this->open_session();
        $context = \context_system::instance();
        $this->assertTrue(has_capability('moodle/user:manageownfiles', $context));

        session_capabilities::update($delegationid, ['moodle/user:manageownfiles' => CAP_PREVENT]);
        session_capabilities::apply();

        $this->assertFalse(has_capability('moodle/user:manageownfiles', $context));
    }

    /**
     * Prevent also takes away what an override of a role in a course gives.
     */
    public function test_prevent_applies_to_course_overrides(): void {
        global $DB;

        [$target] = $this->open_session([
            'moodle/course:viewparticipants' => CAP_PREVENT,
            'mod/forum:replypost' => CAP_PREVENT,
        ]);
        $course = $this->getDataGenerator()->create_course();
        $coursecontext = \context_course::instance($course->id);
        $studentrole = (int)$DB->get_field('role', 'id', ['shortname' => 'student']);
        $this->getDataGenerator()->enrol_user($target->id, $course->id, 'student');
        // The course gives its students this capability in an override of their role.
        assign_capability('moodle/course:viewparticipants', CAP_ALLOW, $studentrole, $coursecontext->id, true);
        reload_all_capabilities();
        session_capabilities::apply();

        $this->assertFalse(has_capability('moodle/course:viewparticipants', $coursecontext));
        $this->assertFalse(has_capability('mod/forum:replypost', $coursecontext));
        // Another capability the override gives is not touched.
        assign_capability('moodle/course:viewhiddenactivities', CAP_ALLOW, $studentrole, $coursecontext->id, true);
        reload_all_capabilities();
        session_capabilities::apply();
        $this->assertTrue(has_capability('moodle/course:viewhiddenactivities', $coursecontext));
    }

    /**
     * The overrides stay for the rest of a request in which the account gets a new role, as when it enrols itself.
     */
    public function test_overrides_survive_a_role_change_in_the_request(): void {
        [$target, $delegationid] = $this->open_session();
        $course = $this->getDataGenerator()->create_course();
        $coursecontext = \context_course::instance($course->id);
        session_capabilities::update($delegationid, [
            'mod/forum:replypost' => CAP_PREVENT,
            'mod/forum:startdiscussion' => CAP_PROHIBIT,
        ]);
        session_capabilities::apply();

        // Moodle marks the account dirty and reloads its access data at the next check; the overrides come back with it.
        $this->getDataGenerator()->enrol_user($target->id, $course->id, 'student');

        $this->assertTrue(has_capability('mod/forum:viewdiscussion', $coursecontext));
        $this->assertFalse(has_capability('mod/forum:replypost', $coursecontext));
        $this->assertFalse(has_capability('mod/forum:startdiscussion', $coursecontext));
    }

    /**
     * An override that cannot be applied after a change of roles ends the session instead of letting the request go on with the
     * access data core reloaded, which holds neither the always prohibited capabilities nor the Prevents.
     */
    public function test_a_failing_refresh_ends_the_session_and_the_request_does_not_keep_the_reloaded_access(): void {
        global $DB;

        [$target] = $this->open_session();
        $system = \context_system::instance();
        $capability = 'moodle/role:assign';
        $rolea = $this->getDataGenerator()->create_role();
        $roleb = $this->getDataGenerator()->create_role();
        assign_capability($capability, CAP_ALLOW, $rolea, $system->id);
        assign_capability($capability, CAP_ALLOW, $roleb, $system->id);
        $same = $this->getDataGenerator()->create_user();
        role_assign($rolea, $same->id, $system->id);

        // Control: without a failure the session stays and the capability the roles grant is still prohibited.
        role_assign($rolea, $target->id, $system->id);
        $this->assertTrue(has_capability($capability, $system, $same));
        $this->assertTrue(\core\session\manager::is_loggedinas());
        $this->assertFalse(has_capability($capability, $system));

        // The overrides cannot be read: the cache holds an older revision and the table is not there.
        set_config(session_capabilities::REVISION, random_string(20), 'local_delegateaccount');
        $dbman = $DB->get_manager();
        $dbman->rename_table(new \xmldb_table(session_capabilities::TABLE), 'local_delegateaccount_gone');
        $caught = null;
        try {
            role_assign($roleb, $target->id, $system->id);
        } catch (\Error $error) {
            $caught = $error;
        } finally {
            $dbman->rename_table(new \xmldb_table('local_delegateaccount_gone'), session_capabilities::TABLE);
        }

        $this->assertDebuggingCalled();
        $this->assertNotNull($caught, 'The request went on after the overrides could not be applied.');
        $this->assertFalse(\core\session\manager::is_loggedinas());
        $this->assertFalse(isloggedin());
        $this->assertFalse(has_capability($capability, $system));
    }

    /**
     * A change that leaves a delegation less restricted than the site is found: an Allow over a site Prevent. A change a site
     * Prohibit or ALWAYS_PROHIBITED outranks lifts nothing and is not reported.
     */
    public function test_get_weakened(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        session_capabilities::update(0, [
            'moodle/course:update' => CAP_PREVENT,
            'moodle/user:viewalldetails' => CAP_PROHIBIT,
            'moodle/user:changeownpassword' => CAP_PREVENT,
        ]);

        $this->assertSame([], session_capabilities::get_weakened([
            'moodle/course:update' => CAP_PROHIBIT,
            'moodle/user:viewalldetails' => CAP_ALLOW,
            'moodle/user:changeownpassword' => CAP_ALLOW,
            'moodle/user:update' => CAP_ALLOW,
        ]));
        $this->assertSame(['moodle/course:update'], session_capabilities::get_weakened([
            'moodle/course:update' => CAP_ALLOW,
            'moodle/user:viewalldetails' => CAP_PREVENT,
        ]));
        $this->assertSame([], session_capabilities::get_weakened(['moodle/course:update' => CAP_INHERIT]));
    }

    /**
     * Allow gives a capability the account does not have.
     */
    public function test_allow_in_session(): void {
        $this->open_session(['moodle/user:viewalldetails' => CAP_ALLOW]);
        $context = \context_system::instance();
        // An account with the same roles, outside a session, does not have it.
        $this->assertFalse(has_capability('moodle/user:viewalldetails', $context, $this->getDataGenerator()->create_user()));

        $this->assertTrue(has_capability('moodle/user:viewalldetails', $context));
    }

    /**
     * Whatever the overrides say, a session never holds a capability that sets or reveals a way to log in.
     *
     * The account holds them outside the session, the site and the delegation allow them, and an Allow of a capability
     * outside the list still reaches the session: only the list takes them away.
     */
    public function test_credential_capabilities_are_always_prohibited_in_session(): void {
        $allow = array_fill_keys(session_capabilities::ALWAYS_PROHIBITED, CAP_ALLOW);
        [$target] = $this->open_session($allow + ['moodle/user:viewalldetails' => CAP_ALLOW], $allow);
        $system = \context_system::instance();
        $personal = \context_user::instance($target->id);
        // An account with the same roles holds them outside a session. (Asking about $target itself would read the
        // session's access data, since it is the current user.)
        $same = $this->getDataGenerator()->create_user();
        $this->assertTrue(has_capability('moodle/user:editownprofile', $system, $same));
        $this->assertTrue(has_capability('moodle/user:changeownpassword', $system, $same));
        $this->assertTrue(has_capability('moodle/webservice:createmobiletoken', $system, $same));
        $this->assertTrue(has_capability('moodle/api:createtoken', $system, $same));

        $this->assertTrue(has_capability('moodle/user:viewalldetails', $system));
        foreach (session_capabilities::ALWAYS_PROHIBITED as $capability) {
            $this->assertNotNull(get_capability_info($capability), $capability);
            $this->assertFalse(has_capability($capability, $system), $capability);
            $this->assertFalse(has_capability($capability, $personal), $capability);
        }
    }

    /**
     * A session never holds the rights that outlive it, even when the account's own roles give them: roles given or
     * redefined, users uploaded, the site's configuration, another Log in as, and this plugin's management.
     *
     * The account holds them through a role, not through an override, as a manager's account does; an account with the
     * same role holds them outside a session.
     */
    public function test_rights_that_outlive_the_session_are_prohibited_whatever_the_roles(): void {
        $this->resetAfterTest();
        $system = \context_system::instance();
        $capabilities = [
            'local/delegateaccount:manage',
            'moodle/role:assign',
            'moodle/role:manage',
            'moodle/role:override',
            'moodle/role:safeoverride',
            'moodle/role:switchroles',
            'moodle/site:config',
            'moodle/site:uploadusers',
            'moodle/user:loginas',
            'moodle/restore:createuser',
            'moodle/cohort:assign',
            'tool/policy:acceptbehalf',
        ];
        $category = $this->getDataGenerator()->create_category();
        $categorycontext = \context_coursecat::instance($category->id);
        $roleid = $this->getDataGenerator()->create_role();
        foreach ($capabilities as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, $system->id);
        }
        $real = $this->getDataGenerator()->create_user();
        $target = $this->getDataGenerator()->create_user();
        $same = $this->getDataGenerator()->create_user();
        role_assign($roleid, $target->id, $system->id);
        role_assign($roleid, $same->id, $system->id);
        $useroleid = $this->getDataGenerator()->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $useroleid, $system->id);
        role_assign($useroleid, $real->id, $system->id);
        $this->setAdminUser();
        manager::create_delegations([$real->id], [$target->id], ['notificationmode' => 'never']);

        $this->setUser($real);
        manager::start_delegated_session((int)$target->id);
        $this->assertTrue(\core\session\manager::is_loggedinas());
        foreach ($capabilities as $capability) {
            $this->assertTrue(has_capability($capability, $system, $same), $capability);
            $this->assertFalse(has_capability($capability, $system), $capability);
        }
        // Cohort membership is assigned in a category too, and enrols through the cohort sync of a course.
        $this->assertTrue(has_capability('moodle/cohort:assign', $categorycontext, $same));
        $this->assertFalse(has_capability('moodle/cohort:assign', $categorycontext));
    }

    /**
     * A meta link enrols the real account in another course for good: it is prohibited at the course too, whatever the roles.
     */
    public function test_meta_link_configuration_is_prohibited_in_a_course(): void {
        $this->resetAfterTest();
        $this->assertNotNull(get_capability_info('enrol/meta:config'));
        $this->assertNotNull(get_capability_info('tool/policy:acceptbehalf'));
        $this->assertContains('enrol/meta:config', session_capabilities::ALWAYS_PROHIBITED);
        $this->assertContains('tool/policy:acceptbehalf', session_capabilities::ALWAYS_PROHIBITED);

        $system = \context_system::instance();
        $course = $this->getDataGenerator()->create_course();
        $coursecontext = \context_course::instance($course->id);
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('enrol/meta:config', CAP_ALLOW, $roleid, $system->id);
        $real = $this->getDataGenerator()->create_user();
        $target = $this->getDataGenerator()->create_user();
        $same = $this->getDataGenerator()->create_user();
        role_assign($roleid, $target->id, $system->id);
        role_assign($roleid, $same->id, $system->id);
        $useroleid = $this->getDataGenerator()->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $useroleid, $system->id);
        role_assign($useroleid, $real->id, $system->id);
        $this->setAdminUser();
        manager::create_delegations([$real->id], [$target->id], ['notificationmode' => 'never']);

        $this->setUser($real);
        manager::start_delegated_session((int)$target->id);
        $this->assertTrue(has_capability('enrol/meta:config', $coursecontext, $same));
        $this->assertFalse(has_capability('enrol/meta:config', $coursecontext));
    }

    /**
     * The address the notifications of the account go to is not changed from the session: they would keep going there after
     * the delegation. The owner of the account changes it.
     */
    public function test_the_notification_address_of_the_account_is_not_changed(): void {
        global $CFG;

        [$target] = $this->open_session();
        $CFG->messagingallowemailoverride = 1;
        $change = function () use ($target): array {
            $_POST['sesskey'] = sesskey();
            return \core_external\external_api::call_external_function('core_message_message_processor_config_form', [
                'userid' => (int)$target->id,
                'name' => 'email',
                'formvalues' => [['name' => 'email_email', 'value' => 'outside@example.com']],
            ]);
        };
        $address = fn(): ?string => get_user_preferences('message_processor_email_email', null, (int)$target->id);

        $response = $change();
        $this->assertTrue($response['error']);
        $this->assertSame('nopermissions', $response['exception']->errorcode);
        $this->assertNull($address());

        // Control: the account's own session.
        $this->setUser($target);
        accesslib_clear_all_caches_for_unit_testing();
        $response = $change();
        $this->assertFalse($response['error'], json_encode($response['exception'] ?? null));
        $this->assertSame('outside@example.com', $address());
    }

    /**
     * Nor is the address of another person's notifications, where the account may edit it, as a manager's may.
     */
    public function test_the_notification_address_of_another_person_is_not_changed(): void {
        global $CFG;

        [$target] = $this->open_session();
        $CFG->messagingallowemailoverride = 1;
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('moodle/user:editmessageprofile', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $target->id, \context_system::instance()->id);
        $other = $this->getDataGenerator()->create_user();
        $change = function () use ($other): array {
            $_POST['sesskey'] = sesskey();
            return \core_external\external_api::call_external_function('core_message_message_processor_config_form', [
                'userid' => (int)$other->id,
                'name' => 'email',
                'formvalues' => [['name' => 'email_email', 'value' => 'outside@example.com']],
            ]);
        };
        $address = fn(): ?string => get_user_preferences('message_processor_email_email', null, (int)$other->id);

        $response = $change();
        $this->assertTrue($response['error']);
        $this->assertSame('nopermissions', $response['exception']->errorcode);
        $this->assertNull($address());

        // Control: the account's own session.
        $this->setUser($target);
        accesslib_clear_all_caches_for_unit_testing();
        $response = $change();
        $this->assertFalse($response['error'], json_encode($response['exception'] ?? null));
        $this->assertSame('outside@example.com', $address());
    }

    /**
     * A session files no request to delete personal data in the name of the account's owner, about them, a child of theirs or
     * anyone else; the owner does.
     */
    public function test_no_deletion_of_personal_data_is_requested_in_the_name_of_the_owner(): void {
        [$target] = $this->open_session();
        $this->assertFalse(\tool_dataprivacy\api::can_create_data_deletion_request_for_self());
        // The two a role gives: about anyone else, and about a child.
        $system = \context_system::instance();
        $roleid = $this->getDataGenerator()->create_role();
        $same = $this->getDataGenerator()->create_user();
        foreach (['requestdeleteforotheruser', 'makedatadeletionrequestsforchildren'] as $name) {
            assign_capability('tool/dataprivacy:' . $name, CAP_ALLOW, $roleid, $system->id);
            role_assign($roleid, $target->id, $system->id);
            role_assign($roleid, $same->id, $system->id);
            $this->assertTrue(has_capability('tool/dataprivacy:' . $name, $system, $same), $name);
            $this->assertFalse(has_capability('tool/dataprivacy:' . $name, $system), $name);
        }

        // Control: the account's own session.
        $this->setUser($target);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertTrue(\tool_dataprivacy\api::can_create_data_deletion_request_for_self());
    }

    /**
     * Prevent also reaches the guest role core gives the account inside require_login(), in the request that gives it: the
     * first page of a course with guest access is as restricted as the next one.
     */
    public function test_prevent_reaches_the_guest_role_given_by_require_login(): void {
        global $CFG, $DB, $USER;

        $course = $this->getDataGenerator()->create_course();
        $DB->set_field('enrol', 'status', ENROL_INSTANCE_ENABLED, ['courseid' => $course->id, 'enrol' => 'guest']);
        $context = \context_course::instance($course->id);

        $this->open_session(['mod/resource:view' => CAP_PREVENT]);
        $this->assertArrayNotHasKey($context->path, $USER->access['ra']);
        require_login($course, false, null, false, true);
        // Core gave the guest role: what it allows and nobody prevents is allowed.
        $this->assertArrayHasKey($course->id, $USER->enrol['tempguest']);
        $this->assertTrue(has_capability('mod/page:view', $context));
        $this->assertFalse(has_capability('mod/resource:view', $context));

        // Control: without the override the same visit allows it, through the guest role.
        $this->open_session();
        require_login($course, false, null, false, true);
        $this->assertTrue(has_capability('mod/resource:view', $context));
        $this->assertArrayHasKey((int)$CFG->guestroleid, $USER->access['ra'][$context->path]);
    }

    /**
     * Applying again on the next request starts from the roles of the account, so a removed override is gone.
     */
    public function test_apply_restores_between_requests(): void {
        global $USER;

        [, $delegationid] = $this->open_session([
            'moodle/user:manageownfiles' => CAP_PREVENT,
            'moodle/user:viewalldetails' => CAP_ALLOW,
        ]);
        $context = \context_system::instance();
        // The roles of the account: the copies Prevent made, taken back to the roles they copy.
        $roles = [];
        foreach ($USER->access['ra'] as $path => $ids) {
            foreach ($ids as $id) {
                $id = (int)$id < -1 ? -(int)$id - 1000000000 : (int)$id;
                $roles[$path][$id] = $id;
            }
        }
        $this->assertNotSame($roles, $USER->access['ra']);
        session_capabilities::apply();
        session_capabilities::apply();
        $this->assertFalse(has_capability('moodle/user:manageownfiles', $context));
        $this->assertTrue(has_capability('moodle/user:viewalldetails', $context));

        session_capabilities::update($delegationid, [
            'moodle/user:manageownfiles' => CAP_INHERIT,
            'moodle/user:viewalldetails' => CAP_INHERIT,
        ]);
        session_capabilities::apply();

        $this->assertTrue(has_capability('moodle/user:manageownfiles', $context));
        $this->assertFalse(has_capability('moodle/user:viewalldetails', $context));
        $this->assertEquals($roles, $USER->access['ra']);
    }

    /**
     * A normal login is never changed.
     */
    public function test_normal_session_is_not_changed(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        session_capabilities::update(0, ['moodle/user:editownprofile' => CAP_PROHIBIT]);
        $this->setUser($user);

        session_capabilities::apply();

        $this->assertTrue(has_capability('moodle/user:editownprofile', \context_system::instance()));
    }

    /**
     * The session knows the delegation that opened it.
     */
    public function test_session_delegation(): void {
        [, $delegationid] = $this->open_session();

        $this->assertTrue(session_capabilities::is_delegated_session());
        $this->assertSame($delegationid, session_capabilities::get_session_delegation_id());
    }

    /**
     * Many delegations change at once, and the counts follow; an id with no delegation is not counted.
     */
    public function test_update_many_and_count(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $targets = [];
        for ($i = 0; $i < 3; $i++) {
            $targets[] = (int)$this->getDataGenerator()->create_user()->id;
        }
        manager::create_delegations([get_admin()->id], $targets, ['notificationmode' => 'never']);
        $ids = array_values(manager::get_current_delegation_ids([(int)get_admin()->id], $targets));

        $this->assertSame(3, session_capabilities::update_many(array_merge($ids, [999999]), [
            'moodle/user:editownprofile' => CAP_PROHIBIT,
            'moodle/user:update' => CAP_PREVENT,
        ]));
        $this->assertSame(array_fill_keys($ids, 2), session_capabilities::count_overrides($ids));

        session_capabilities::update_many([$ids[0]], ['moodle/user:update' => CAP_INHERIT]);
        $this->assertSame(['moodle/user:editownprofile' => CAP_PROHIBIT], session_capabilities::get_overrides($ids[0]));
    }

    /**
     * Copying adds to the overrides of the targets, or replaces them.
     */
    public function test_copy(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $targets = [];
        for ($i = 0; $i < 3; $i++) {
            $targets[] = (int)$this->getDataGenerator()->create_user()->id;
        }
        manager::create_delegations([get_admin()->id], $targets, ['notificationmode' => 'never']);
        [$source, $merge, $replace] = array_values(manager::get_current_delegation_ids([(int)get_admin()->id], $targets));
        session_capabilities::update($source, ['moodle/user:editownprofile' => CAP_PROHIBIT]);
        session_capabilities::update_many([$merge, $replace], ['moodle/user:update' => CAP_PREVENT]);

        session_capabilities::copy($source, [$merge], false);
        session_capabilities::copy($source, [$replace, $source], true);

        $this->assertSame([
            'moodle/user:editownprofile' => CAP_PROHIBIT,
            'moodle/user:update' => CAP_PREVENT,
        ], session_capabilities::get_overrides($merge));
        $this->assertSame(['moodle/user:editownprofile' => CAP_PROHIBIT], session_capabilities::get_overrides($replace));
    }

    /**
     * Only a site administrator writes an Allow through update() and replace(); any other permission is written by anyone
     * the API is called for.
     */
    public function test_update_refuses_allow_from_a_non_administrator(): void {
        [, $delegationid] = $this->create_delegation();
        $this->setUser($this->create_permission_manager());

        foreach (['update', 'replace'] as $writer) {
            try {
                session_capabilities::$writer($delegationid, ['moodle/user:viewalldetails' => CAP_ALLOW]);
                $this->fail("$writer() wrote an Allow for someone who is not a site administrator.");
            } catch (\moodle_exception $exception) {
                $this->assertSame('error_cannotallow', $exception->errorcode);
            }
            $this->assertSame([], session_capabilities::get_overrides($delegationid));
        }

        // Control: the same person writes a Prohibit, and the administrator writes the Allow.
        $this->assertSame(1, session_capabilities::update($delegationid, ['moodle/user:viewalldetails' => CAP_PROHIBIT]));
        $this->setAdminUser();
        $this->assertSame(1, session_capabilities::replace($delegationid, ['moodle/user:viewalldetails' => CAP_ALLOW]));
        $this->assertSame(['moodle/user:viewalldetails' => CAP_ALLOW], session_capabilities::get_overrides($delegationid));
    }

    /**
     * Re-stating an Allow an administrator wrote changes nothing, so a non-administrator may keep it while changing the rest.
     */
    public function test_replace_keeps_an_existing_allow_for_a_non_administrator(): void {
        [, $delegationid] = $this->create_delegation();
        session_capabilities::update($delegationid, ['moodle/user:viewalldetails' => CAP_ALLOW]);
        $this->setUser($this->create_permission_manager());

        $this->assertSame(1, session_capabilities::replace($delegationid, [
            'moodle/user:viewalldetails' => CAP_ALLOW,
            'moodle/user:manageownfiles' => CAP_PROHIBIT,
        ]));

        $this->assertSame([
            'moodle/user:manageownfiles' => CAP_PROHIBIT,
            'moodle/user:viewalldetails' => CAP_ALLOW,
        ], session_capabilities::get_overrides($delegationid));
    }

    /**
     * update_many() refuses an Allow from a non-administrator and writes nothing; a Prohibit goes through.
     */
    public function test_update_many_refuses_allow_from_a_non_administrator(): void {
        [, $delegationid] = $this->create_delegation();
        $this->setUser($this->create_permission_manager());

        try {
            session_capabilities::update_many([$delegationid], ['moodle/user:viewalldetails' => CAP_ALLOW]);
            $this->fail('update_many() wrote an Allow for someone who is not a site administrator.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_cannotallow', $exception->errorcode);
        }
        $this->assertSame([], session_capabilities::get_overrides($delegationid));

        $this->assertSame(1, session_capabilities::update_many([$delegationid], ['moodle/user:viewalldetails' => CAP_PROHIBIT]));
        $this->assertSame(['moodle/user:viewalldetails' => CAP_PROHIBIT], session_capabilities::get_overrides($delegationid));
    }

    /**
     * copy() refuses to copy an Allow for a non-administrator and changes no target; a source without one is copied.
     */
    public function test_copy_refuses_allow_from_a_non_administrator(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $targets = [];
        for ($i = 0; $i < 3; $i++) {
            $targets[] = (int)$this->getDataGenerator()->create_user()->id;
        }
        manager::create_delegations([get_admin()->id], $targets, ['notificationmode' => 'never']);
        [$withallow, $withoutallow, $target] = array_values(
            manager::get_current_delegation_ids([(int)get_admin()->id], $targets)
        );
        session_capabilities::update($withallow, ['moodle/user:viewalldetails' => CAP_ALLOW]);
        session_capabilities::update($withoutallow, ['moodle/user:manageownfiles' => CAP_PROHIBIT]);
        $this->setUser($this->create_permission_manager());

        try {
            session_capabilities::copy($withallow, [$target], false);
            $this->fail('copy() wrote an Allow for someone who is not a site administrator.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_cannotallow', $exception->errorcode);
        }
        $this->assertSame([], session_capabilities::get_overrides($target));

        $this->assertSame(1, session_capabilities::copy($withoutallow, [$target], false));
        $this->assertSame(['moodle/user:manageownfiles' => CAP_PROHIBIT], session_capabilities::get_overrides($target));
    }

    /**
     * The rule asks about the real person, not the account of the session: inside a delegated session that opened a site
     * administrator's account, the person behind it still may not write an Allow.
     */
    public function test_allow_rule_reads_the_real_person(): void {
        set_config('protectprivilegedtargets', '0', 'local_delegateaccount');
        $this->resetAfterTest();
        $this->setAdminUser();
        [, $delegationid] = $this->create_delegation();
        $real = $this->create_permission_manager();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $real->id, \context_system::instance()->id);
        manager::create_delegations([$real->id], [get_admin()->id], ['notificationmode' => 'never']);
        $this->setUser($real);
        manager::start_delegated_session((int)get_admin()->id);
        // The convenient fact: the account of the session is a site administrator.
        $this->assertTrue(is_siteadmin());
        $this->assertTrue(\core\session\manager::is_loggedinas());

        try {
            session_capabilities::update($delegationid, ['moodle/user:viewalldetails' => CAP_ALLOW]);
            $this->fail('An Allow was written for a person who is not a site administrator.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('error_cannotallow', $exception->errorcode);
        }
        $this->assertSame([], session_capabilities::get_overrides($delegationid));
    }

    /**
     * A cached list of overrides stored under an older revision is not used: a reader that read the rows before a write and
     * stored them after the writer's purge cannot bring the old rows back.
     */
    public function test_cached_overrides_of_an_older_revision_are_not_used(): void {
        [, $delegationid] = $this->create_delegation();
        $cache = \cache::make('local_delegateaccount', 'overrides');
        session_capabilities::update($delegationid, ['moodle/user:viewalldetails' => CAP_PREVENT]);
        $before = (string)get_config('local_delegateaccount', session_capabilities::REVISION);

        session_capabilities::update($delegationid, ['moodle/user:viewalldetails' => CAP_PROHIBIT]);
        $cache->set($delegationid, ['revision' => $before, 'overrides' => ['moodle/user:viewalldetails' => CAP_PREVENT]]);

        $this->assertSame(['moodle/user:viewalldetails' => CAP_PROHIBIT], session_capabilities::get_overrides($delegationid));

        // Control: an entry of the current revision is what is read, without the database.
        $current = (string)get_config('local_delegateaccount', session_capabilities::REVISION);
        $this->assertNotSame($before, $current);
        $cache->set($delegationid, ['revision' => $current, 'overrides' => ['moodle/user:viewalldetails' => CAP_ALLOW]]);
        $this->assertSame(['moodle/user:viewalldetails' => CAP_ALLOW], session_capabilities::get_overrides($delegationid));
    }

    /**
     * Every writer moves the revision of the cached overrides; a write that changes nothing does not.
     */
    public function test_every_write_moves_the_revision(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $targets = [(int)$this->getDataGenerator()->create_user()->id, (int)$this->getDataGenerator()->create_user()->id];
        manager::create_delegations([get_admin()->id], $targets, ['notificationmode' => 'never']);
        [$first, $second] = array_values(manager::get_current_delegation_ids([(int)get_admin()->id], $targets));
        $revision = fn(): string => (string)get_config('local_delegateaccount', session_capabilities::REVISION);

        $writes = [
            'update' => fn() => session_capabilities::update($first, ['moodle/user:viewalldetails' => CAP_PREVENT]),
            'replace' => fn() => session_capabilities::replace($first, ['moodle/user:manageownfiles' => CAP_PREVENT]),
            'update_many' => fn() => session_capabilities::update_many([$first, $second], ['moodle/user:update' => CAP_PREVENT]),
            'copy' => fn() => session_capabilities::copy($first, [$second], true),
            'delete_for_delegations' => fn() => session_capabilities::delete_for_delegations([$second]),
        ];
        foreach ($writes as $name => $write) {
            $before = $revision();
            $write();
            $this->assertNotSame($before, $revision(), $name);
        }

        $before = $revision();
        $this->assertSame(0, session_capabilities::update($first, ['moodle/user:manageownfiles' => CAP_PREVENT]));
        $this->assertSame($before, $revision());
    }

    /**
     * The authorised user enters a course the account is enrolled in, though they are not enrolled in it themselves.
     */
    public function test_real_user_enters_the_courses_of_the_account(): void {
        [$target, , $real] = $this->open_session();
        $course = $this->getDataGenerator()->create_course();
        $coursecontext = \context_course::instance($course->id);
        $this->getDataGenerator()->enrol_user($target->id, $course->id, 'student');
        // The next request loads the access data of the account with the enrolment.
        reload_all_capabilities();
        session_capabilities::apply();

        $this->assertTrue(is_viewing($coursecontext, $real->id));
        // Moodle checks the person behind the session and then the account.
        require_login($course, false, null, false, true);
        $this->assertFalse(is_siteadmin($real->id));
        // The account itself gets nothing from it.
        $this->assertFalse(is_viewing($coursecontext, $target->id));
    }

    /**
     * The authorised user does not enter a course the account cannot enter.
     */
    public function test_real_user_does_not_enter_other_courses(): void {
        [, , $real] = $this->open_session();
        $course = $this->getDataGenerator()->create_course();
        session_capabilities::apply();

        $this->assertTrue(is_viewing(\context_course::instance($course->id), $real->id));
        $this->expectException(\require_login_exception::class);
        require_login($course, false, null, false, true);
    }

    /**
     * With the setting disabled, Moodle keeps the authorised user out of the courses they could not enter themselves.
     */
    public function test_real_user_course_access_can_be_disabled(): void {
        [$target, , $real] = $this->open_session();
        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($target->id, $course->id, 'student');
        set_config('realusercourseaccess', 0, 'local_delegateaccount');
        reload_all_capabilities();
        session_capabilities::apply();

        $this->assertFalse(session_capabilities::real_user_course_access_enabled());
        $this->assertFalse(is_viewing(\context_course::instance($course->id), $real->id));
        $this->expectException(\require_login_exception::class);
        $this->expectExceptionMessage('Invalid course login-as access');
        require_login($course, false, null, false, true);
    }

    /**
     * Nothing is stored: in a request outside a delegated session the authorised user only has their own permissions.
     */
    public function test_real_user_keeps_own_permissions_outside_the_session(): void {
        [, , $real] = $this->open_session();
        $coursecontext = \context_course::instance($this->getDataGenerator()->create_course()->id);
        session_capabilities::apply();
        $this->assertTrue(is_viewing($coursecontext, $real->id));

        // A new request of the authorised user, logged in normally.
        \core\session\manager::init_empty_session();
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($real);
        session_capabilities::apply();

        $this->assertFalse(is_viewing($coursecontext, $real->id));
        $this->assertFalse(has_capability('moodle/course:view', \context_system::instance(), $real->id));
    }

    /**
     * A course of the account is still listed in its courses, but what the session takes away is refused inside it.
     *
     * Lists such as My courses read the roles in the database and do not see the overrides of the session;
     * what keeps the session safe is that every page checks the capability before it does anything.
     */
    public function test_course_lists_do_not_open_what_the_session_takes_away(): void {
        [$target, $delegationid] = $this->open_session();
        $course = $this->getDataGenerator()->create_course();
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $course->id]);
        $this->getDataGenerator()->enrol_user($target->id, $course->id, 'student');
        $cm = get_coursemodule_from_instance('forum', $forum->id, $course->id);
        $modulecontext = \context_module::instance($cm->id);
        session_capabilities::update($delegationid, [
            'mod/forum:viewdiscussion' => CAP_PROHIBIT,
            'moodle/course:viewparticipants' => CAP_PREVENT,
        ]);
        reload_all_capabilities();
        session_capabilities::apply();

        // The course is listed and the account enters it as before.
        $this->assertArrayHasKey($course->id, enrol_get_my_courses());
        require_login($course, false, $cm, false, true);
        // Inside it, what the session takes away is refused.
        $this->assertFalse(has_capability('mod/forum:viewdiscussion', $modulecontext));
        $this->assertFalse(has_capability('moodle/course:viewparticipants', \context_course::instance($course->id)));
        $this->expectException(\required_capability_exception::class);
        require_capability('mod/forum:viewdiscussion', $modulecontext);
    }

    /**
     * Lists of people that read the roles in the database still count the account, but the account cannot act.
     */
    public function test_people_lists_do_not_see_the_session(): void {
        [$target, $delegationid] = $this->open_session();
        $course = $this->getDataGenerator()->create_course();
        $coursecontext = \context_course::instance($course->id);
        $this->getDataGenerator()->enrol_user($target->id, $course->id, 'editingteacher');
        session_capabilities::update($delegationid, ['moodle/grade:viewall' => CAP_PROHIBIT]);
        reload_all_capabilities();
        session_capabilities::apply();

        // The list of graders is built from the roles, so the account is still in it.
        $this->assertArrayHasKey($target->id, get_users_by_capability($coursecontext, 'moodle/grade:viewall', 'u.id'));
        // The account itself cannot open the grades of everyone.
        $this->assertFalse(has_capability('moodle/grade:viewall', $coursecontext));
        $this->expectException(\required_capability_exception::class);
        require_capability('moodle/grade:viewall', $coursecontext);
    }

    /**
     * What the session allows works when the account opens the course, even if no list shows it. The Allow is written by
     * the administrator before the session opens, since inside it the real person is no administrator.
     */
    public function test_session_allow_opens_a_hidden_course(): void {
        [$target] = $this->open_session();
        $course = $this->getDataGenerator()->create_course(['visible' => 0]);
        $this->getDataGenerator()->enrol_user($target->id, $course->id, 'student');
        reload_all_capabilities();
        session_capabilities::apply();

        try {
            require_login($course, false, null, false, true);
            $this->fail('A student cannot enter a hidden course.');
        } catch (\require_login_exception $exception) {
            $this->assertStringContainsString('hidden', $exception->getMessage());
        }

        [$target] = $this->open_session(['moodle/course:viewhiddencourses' => CAP_ALLOW]);
        $this->getDataGenerator()->enrol_user($target->id, $course->id, 'student');
        reload_all_capabilities();
        session_capabilities::apply();
        require_login($course, false, null, false, true);
        $this->assertTrue(has_capability('moodle/course:viewhiddencourses', \context_course::instance($course->id)));
    }

    /**
     * Every change is logged; an update that changes nothing logs no event.
     */
    public function test_events(): void {
        [, $delegationid] = $this->create_delegation();
        $sink = $this->redirectEvents();

        session_capabilities::update(0, ['moodle/user:update' => CAP_PROHIBIT]);
        session_capabilities::update($delegationid, ['moodle/user:update' => CAP_ALLOW]);
        session_capabilities::update($delegationid, ['moodle/user:update' => CAP_ALLOW]);

        $events = array_values(array_filter(
            $sink->get_events(),
            fn($event) => $event instanceof event\session_permissions_updated
        ));
        $this->assertCount(2, $events);
        $this->assertSame('site', $events[0]->other['scope']);
        $this->assertSame($delegationid, (int)$events[1]->objectid);
    }

    /**
     * Removals that remove nothing are not logged, so padding a request with them cannot push a real change out of the log.
     */
    public function test_bulk_log_keeps_the_real_change_among_inert_ones(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $targets = [(int)$this->getDataGenerator()->create_user()->id, (int)$this->getDataGenerator()->create_user()->id];
        manager::create_delegations([get_admin()->id], $targets, ['notificationmode' => 'never']);
        $ids = array_values(manager::get_current_delegation_ids([(int)get_admin()->id], $targets));
        $padding = array_slice($DB->get_fieldset_select('capabilities', 'name', "name < 'moodle/' ORDER BY name"), 0, 60);
        $this->assertCount(60, $padding);
        $changes = array_fill_keys($padding, CAP_INHERIT) + ['moodle/user:update' => CAP_PROHIBIT];

        $sink = $this->redirectEvents();
        $this->assertSame(2, session_capabilities::update_many($ids, $changes));
        $logged = [];
        foreach ($sink->get_events() as $event) {
            if ($event instanceof \local_delegateaccount\event\session_permissions_updated) {
                $logged += $event->other['changes'];
                $this->assertSame(1, $event->other['totalchanges']);
            }
        }
        $sink->close();
        $this->assertSame(['moodle/user:update' => CAP_PROHIBIT], $logged);

        // Control: the same padding is logged once the delegations hold those overrides, however many events it takes.
        session_capabilities::update_many($ids, array_fill_keys($padding, CAP_PREVENT));
        $sink = $this->redirectEvents();
        session_capabilities::update_many($ids, $changes);
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($event) => $event instanceof \local_delegateaccount\event\session_permissions_updated
        ));
        $sink->close();
        $logged = [];
        foreach ($events as $event) {
            $logged += $event->other['changes'];
            $this->assertSame(60, $event->other['totalchanges']);
            $this->assertLessThanOrEqual(50, count($event->other['changes']));
        }
        $this->assertGreaterThan(1, count($events));
        $this->assertSame($padding, array_keys($logged));
        $this->assertStringContainsString('60 permission overrides', $events[0]->get_description());
    }

    /**
     * What a permission write does, by door.
     *
     * @return array Name, then a closure that writes to the delegations given.
     */
    public static function write_door_provider(): array {
        $change = ['moodle/user:update' => CAP_PREVENT];
        return [
            'update' => [fn(array $ids) => session_capabilities::update($ids[0], $change)],
            'update_many' => [fn(array $ids) => session_capabilities::update_many($ids, $change)],
            'copy' => [function (array $ids) use ($change): int {
                session_capabilities::update($ids[1], $change);
                return session_capabilities::copy($ids[1], [$ids[0]], false);
            }],
        ];
    }

    /**
     * A write waits for the lock of the authorised user and reads the open delegations under it: one revoked meanwhile (the
     * account deleted) gets no row, and with no concurrent revocation the write lands.
     *
     * @param \Closure $write Writes to the delegations given (the first is the target).
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('write_door_provider')]
    public function test_a_write_does_not_reach_a_delegation_revoked_while_it_waits(\Closure $write): void {
        global $CFG, $DB;

        $this->preventResetByRollback();
        require_once(__DIR__ . '/fixtures/deleting_lock_factory.php');
        [$target, $id] = $this->create_delegation();
        $source = $this->getDataGenerator()->create_user();
        manager::create_delegations([get_admin()->id], [$source->id], ['notificationmode' => 'never']);
        $sourceid = manager::get_current_delegation_id((int)get_admin()->id, (int)$source->id);
        $CFG->lock_factory = '\\local_delegateaccount\\tests\\deleting_lock_factory';
        tests\deleting_lock_factory::reset();

        // Control: nothing revokes it meanwhile, and the write lands on the delegation.
        $this->assertGreaterThan(0, $write([$id, $sourceid]));
        $this->assertSame(1, $DB->count_records(session_capabilities::TABLE, ['delegationid' => $id]));
        $this->assertContains('realuser_' . get_admin()->id, tests\deleting_lock_factory::$requested);
        $DB->delete_records(session_capabilities::TABLE, ['delegationid' => $id]);
        session_capabilities::forget([$id]);

        // The account is deleted (its delegations revoked, their rows removed) when the write asks for the lock.
        tests\deleting_lock_factory::reset();
        tests\deleting_lock_factory::$onlock = function () use ($target): void {
            manager::revoke_delegations_of_deleted_user((int)$target->id);
        };
        $write([$id, $sourceid]);
        $this->assertSame($id, (int)$DB->get_field('local_delegateaccount', 'activekey', ['id' => $id]));
        $this->assertSame(0, $DB->count_records(session_capabilities::TABLE, ['delegationid' => $id]));
    }

    /**
     * A delegation created for the erased person by another authorised user while the erasure takes its locks is erased
     * too, under that user's lock: the erasure reads the authorised users again under its locks and starts over.
     */
    public function test_erasure_takes_the_lock_of_an_authorised_user_who_appears_meanwhile(): void {
        global $CFG, $DB;

        $this->preventResetByRollback();
        require_once(__DIR__ . '/fixtures/deleting_lock_factory.php');
        [$target, $id] = $this->create_delegation();
        $other = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, \context_system::instance()->id, true);
        role_assign($roleid, $other->id, \context_system::instance()->id);
        $CFG->lock_factory = '\\local_delegateaccount\\tests\\deleting_lock_factory';
        tests\deleting_lock_factory::reset();

        // Control: with nobody else, only the person and the administrator are locked.
        local\user_cleanup::delete_user_data((int)$target->id);
        $this->assertNotContains('realuser_' . $other->id, tests\deleting_lock_factory::$requested);

        // Another authorised user delegates the same account while the erasure asks for its first lock.
        [$target, $id] = $this->create_delegation();
        tests\deleting_lock_factory::reset();
        tests\deleting_lock_factory::$onlock = function () use ($other, $target): void {
            manager::create_delegations([$other->id], [$target->id], ['notificationmode' => 'never']);
            // The creation takes its own locks: only the erasure's requests from here on count.
            tests\deleting_lock_factory::$requested = [];
        };
        local\user_cleanup::delete_user_data((int)$target->id);
        $this->assertContains('realuser_' . $other->id, tests\deleting_lock_factory::$requested);
        $this->assertSame(0, $DB->count_records('local_delegateaccount', ['delegateduserid' => $target->id]));
    }

    /**
     * The privacy erasure takes the locks the writes take, and reads the delegations under them: a permission write that
     * lands while it waits is erased with the delegation, and no row is left for an id that no longer exists.
     */
    public function test_erasure_waits_for_the_locks_and_leaves_no_caps_row(): void {
        global $CFG, $DB;

        $this->preventResetByRollback();
        require_once(__DIR__ . '/fixtures/deleting_lock_factory.php');
        [$target, $id] = $this->create_delegation();
        $CFG->lock_factory = '\\local_delegateaccount\\tests\\deleting_lock_factory';
        tests\deleting_lock_factory::reset();

        // Control: no concurrent write; the rows go and the locks of the authorised user and the person were asked for.
        session_capabilities::update($id, ['moodle/user:update' => CAP_PREVENT]);
        tests\deleting_lock_factory::reset();
        local\user_cleanup::delete_user_data((int)$target->id);
        $this->assertSame(0, $DB->count_records(session_capabilities::TABLE));
        $this->assertSame(0, $DB->count_records('local_delegateaccount', ['id' => $id]));
        $this->assertContains('realuser_' . get_admin()->id, tests\deleting_lock_factory::$requested);
        $this->assertContains('realuser_' . $target->id, tests\deleting_lock_factory::$requested);

        // A write that read the delegation as open lands while the erasure waits for its lock.
        [$target, $id] = $this->create_delegation();
        $ran = false;
        tests\deleting_lock_factory::reset();
        tests\deleting_lock_factory::$onlock = function () use ($id, &$ran): void {
            $ran = true;
            session_capabilities::update($id, ['moodle/user:update' => CAP_PREVENT]);
        };
        local\user_cleanup::delete_user_data((int)$target->id);
        $this->assertTrue($ran);
        $this->assertSame(0, $DB->count_records('local_delegateaccount', ['id' => $id]));
        $this->assertSame(0, $DB->count_records(session_capabilities::TABLE, ['delegationid' => $id]));
        $this->assertSame(0, $DB->count_records(session_capabilities::TABLE));
    }

    /**
     * A copy holds the lock of the source's authorised user too, so the revocation of a deleted account cannot remove the
     * source's overrides between the check that the source is open and the read of what it copies.
     */
    public function test_copy_holds_the_lock_of_the_source_authorised_user(): void {
        global $CFG;

        $this->preventResetByRollback();
        require_once(__DIR__ . '/fixtures/deleting_lock_factory.php');
        [, $id] = $this->create_delegation();
        $other = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $roleid, \context_system::instance()->id, true);
        role_assign($roleid, $other->id, \context_system::instance()->id);
        $source = $this->getDataGenerator()->create_user();
        manager::create_delegations([$other->id], [$source->id], ['notificationmode' => 'never']);
        $sourceid = manager::get_current_delegation_id((int)$other->id, (int)$source->id);
        session_capabilities::update($sourceid, ['moodle/user:update' => CAP_PREVENT]);
        $CFG->lock_factory = '\\local_delegateaccount\\tests\\deleting_lock_factory';
        tests\deleting_lock_factory::reset();

        $this->assertSame(1, session_capabilities::copy($sourceid, [$id], true));
        $this->assertSame(['moodle/user:update' => CAP_PREVENT], session_capabilities::get_overrides($id));
        // Control: the target's authorised user is locked as before.
        $this->assertContains('realuser_' . get_admin()->id, tests\deleting_lock_factory::$requested);
        $this->assertContains('realuser_' . $other->id, tests\deleting_lock_factory::$requested);
    }

    /**
     * A source revoked by deletion is not copied as an empty set: the targets keep their overrides; an open source lands.
     */
    public function test_copy_from_a_revoked_source_is_refused(): void {
        [$target, $id] = $this->create_delegation();
        $source = $this->getDataGenerator()->create_user();
        manager::create_delegations([get_admin()->id], [$source->id], ['notificationmode' => 'never']);
        $sourceid = manager::get_current_delegation_id((int)get_admin()->id, (int)$source->id);
        session_capabilities::update($sourceid, ['moodle/user:update' => CAP_PREVENT]);
        session_capabilities::update($id, ['moodle/user:delete' => CAP_PREVENT]);

        // Control: the open source lands, and replace removes what it does not have.
        $this->assertSame(1, session_capabilities::copy($sourceid, [$id], true));
        $this->assertSame(['moodle/user:update' => CAP_PREVENT], session_capabilities::get_overrides($id));
        session_capabilities::update($id, ['moodle/user:delete' => CAP_PREVENT]);

        // The source is revoked and its overrides deleted, as revoking an account does.
        manager::revoke_delegations_of_deleted_user((int)$source->id);
        $this->assertSame([], session_capabilities::get_overrides($sourceid));
        $before = session_capabilities::get_overrides($id);
        $this->assertSame(0, session_capabilities::copy($sourceid, [$id], true));
        $this->assertSame($before, session_capabilities::get_overrides($id));
        $this->assertNotEmpty($before);
    }

    /**
     * A renewal decides who may carry an Allow from the real person: an administrator renewing from inside a Log in as
     * session still carries it, although the account the session shows is not an administrator.
     */
    public function test_carry_over_asks_the_real_person(): void {
        [, $sourceid] = $this->create_delegation();
        [, $targetid] = $this->create_delegation();
        $overrides = ['moodle/course:update' => CAP_ALLOW, 'moodle/user:viewalldetails' => CAP_PROHIBIT];
        session_capabilities::update($sourceid, $overrides);
        $account = $this->getDataGenerator()->create_user();

        \core\session\manager::loginas((int)$account->id, \context_system::instance());
        $this->assertFalse(is_siteadmin());
        $this->assertTrue(is_siteadmin((int)\core\session\manager::get_realuser()->id));

        $this->assertSame(2, session_capabilities::carry_over($sourceid, $targetid));
        $this->assertSame($overrides, session_capabilities::get_overrides($targetid));
    }
}
