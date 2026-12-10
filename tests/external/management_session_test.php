<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_delegateaccount\external;

use core_external\external_api;
use core_external\external_description;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_delegateaccount\manager;
use local_delegateaccount\permission;
use local_delegateaccount\session_capabilities;

/**
 * Tests that no management action runs inside a Log in as session, at every door that reaches one.
 *
 * Inside a delegated session $USER is the account that was opened: when that account may manage delegations, the
 * person who opened it must still not be able to grant themselves accounts, extend their own delegation or lift the
 * overrides that restrict them.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_delegateaccount\permission::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(list_service::class)]
final class management_session_test extends \advanced_testcase {
    /** @var \stdClass Person who opens the delegated account. */
    private \stdClass $realuser;

    /** @var \stdClass Delegated account, which holds every management capability. */
    private \stdClass $target;

    /** @var \stdClass Another account, which nobody may open yet. */
    private \stdClass $other;

    /** @var int Delegation from the real user to the target. */
    private int $delegationid;

    /**
     * Creates the people, the delegation and a Prohibit override on it.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('notificationpolicy', manager::NOTIFICATION_NEVER, 'local_delegateaccount');

        $generator = $this->getDataGenerator();
        $this->realuser = $generator->create_user();
        $this->target = $generator->create_user();
        $this->other = $generator->create_user();
        $system = \context_system::instance();

        $useroleid = $generator->create_role();
        assign_capability('local/delegateaccount:use', CAP_ALLOW, $useroleid, $system->id, true);
        role_assign($useroleid, $this->realuser->id, $system->id);

        $manageroleid = $generator->create_role();
        foreach (['local/delegateaccount:manage', 'local/delegateaccount:managepermissions'] as $capability) {
            assign_capability($capability, CAP_ALLOW, $manageroleid, $system->id, true);
        }
        role_assign($manageroleid, $this->target->id, $system->id);
        accesslib_clear_all_caches_for_unit_testing();

        manager::create_delegations([(int)$this->realuser->id], [(int)$this->target->id], [
            'timestart' => time() - HOURSECS,
            'timeend' => time() + HOURSECS,
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);
        $this->delegationid = manager::get_current_delegation_id((int)$this->realuser->id, (int)$this->target->id);
        session_capabilities::update($this->delegationid, ['moodle/user:editownprofile' => CAP_PROHIBIT]);
    }

    /**
     * Inside the delegated session, creating, extending and lifting overrides are refused and change nothing; the same
     * calls from the account's own session are accepted.
     */
    public function test_management_is_refused_inside_a_delegated_session(): void {
        global $DB;

        $this->open_delegated_session();
        // What the pages read to offer an action.
        $this->assertFalse(permission::has(permission::CREATE));
        $this->assertFalse(permission::has(permission::UPDATE));
        $before = $DB->get_records('local_delegateaccount', null, 'id');
        $timeend = time() + DAYSECS;

        $create = $this->call('local_delegateaccount_create_delegations', [
            'realuserids' => [(int)$this->realuser->id],
            'delegateduserids' => [(int)$this->other->id],
            'timestart' => time(),
            'timeend' => $timeend,
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);
        $update = $this->call('local_delegateaccount_update_delegations', [
            'delegationids' => [$this->delegationid],
            'realuserid' => (int)$this->realuser->id,
            'timestart' => time() - HOURSECS,
            'timeend' => $timeend,
        ]);
        $save = $this->call('local_delegateaccount_save_session_permissions', [
            'delegationid' => $this->delegationid,
            'changes' => [['capability' => 'moodle/user:editownprofile', 'permission' => CAP_INHERIT]],
        ]);

        foreach ([$create, $update, $save] as $response) {
            $this->assertTrue($response['error']);
            $this->assertSame('error_delegatedsession', $response['exception']->errorcode);
        }
        $this->assertEquals($before, $DB->get_records('local_delegateaccount', null, 'id'));
        $this->assertSame(['moodle/user:editownprofile' => CAP_PROHIBIT], session_capabilities::get_overrides($this->delegationid));

        // Control: the same account, in its own session, may do all three.
        $this->setUser($this->target);
        $this->assertFalse(\core\session\manager::is_loggedinas());
        $this->assertTrue(permission::has(permission::CREATE));
        $this->assertTrue(permission::has(permission::UPDATE));
        $create = $this->call('local_delegateaccount_create_delegations', [
            'realuserids' => [(int)$this->realuser->id],
            'delegateduserids' => [(int)$this->other->id],
            'timestart' => time(),
            'timeend' => $timeend,
            'notificationmode' => manager::NOTIFICATION_NEVER,
        ]);
        $update = $this->call('local_delegateaccount_update_delegations', [
            'delegationids' => [$this->delegationid],
            'realuserid' => (int)$this->realuser->id,
            'timestart' => time() - HOURSECS,
            'timeend' => $timeend,
        ]);
        $save = $this->call('local_delegateaccount_save_session_permissions', [
            'delegationid' => $this->delegationid,
            'changes' => [['capability' => 'moodle/user:editownprofile', 'permission' => CAP_INHERIT]],
        ]);

        $this->assertFalse($create['error']);
        $this->assertSame(1, $create['data']['createdcount']);
        $this->assertFalse($update['error']);
        $this->assertSame(1, $update['data']['updatedcount']);
        $this->assertSame($timeend, (int)$DB->get_field('local_delegateaccount', 'timeend', ['id' => $this->delegationid]));
        $this->assertFalse($save['error']);
        $this->assertSame([], session_capabilities::get_overrides($this->delegationid));
    }

    /**
     * Every external function of db/services.php refuses inside the session, before it reads anything, and none
     * refuses for that reason outside it; get_my_accounts, the one that is not a management action, lists nothing.
     */
    public function test_every_external_function_reaches_the_rule(): void {
        $functions = self::service_definitions();
        $this->assertCount(18, $functions);

        $this->open_delegated_session();
        foreach ($functions as $name => $definition) {
            $response = $this->call($name, self::minimal_arguments($definition['classname']));
            if ($name === 'local_delegateaccount_get_my_accounts') {
                $this->assertFalse($response['error'], $name);
                $this->assertSame(0, $response['data']['total'], $name);
                $this->assertSame([], $response['data']['rows'], $name);
                continue;
            }
            $this->assertTrue($response['error'], $name);
            $this->assertSame('error_delegatedsession', $response['exception']->errorcode, $name);
        }

        // Control: the same calls from the account's own session meet other rules, never this one.
        $this->setUser($this->target);
        foreach ($functions as $name => $definition) {
            $response = $this->call($name, self::minimal_arguments($definition['classname']));
            if ($response['error']) {
                $this->assertNotSame('error_delegatedsession', $response['exception']->errorcode, $name);
            }
        }
    }

    /**
     * Every external class of the plugin is a registered function, so the test above calls all of them.
     */
    public function test_every_external_class_is_registered(): void {
        $registered = array_map(
            static fn(array $definition): string => ltrim($definition['classname'], '\\'),
            self::service_definitions()
        );

        foreach (glob(__DIR__ . '/../../classes/external/*.php') as $file) {
            $classname = 'local_delegateaccount\\external\\' . basename($file, '.php');
            if ((new \ReflectionClass($classname))->isAbstract()) {
                continue;
            }
            $this->assertContains($classname, $registered, basename($file));
        }
    }

    /**
     * Every dynamic form refuses inside the session through core's door, and not outside it.
     */
    public function test_every_dynamic_form_reaches_the_rule(): void {
        $forms = glob(__DIR__ . '/../../classes/form/*_dynamic_form.php');
        $this->assertCount(2, $forms);
        // What the screens open each form with; the bulk form loads the first delegation chosen.
        $formdata = http_build_query(['delegationids' => $this->delegationid, 'realuserid' => (int)$this->realuser->id]);

        $this->open_delegated_session();
        foreach ($forms as $file) {
            $response = $this->call('core_form_dynamic_form', [
                'form' => 'local_delegateaccount\\form\\' . basename($file, '.php'),
                'formdata' => $formdata,
            ]);
            $this->assertTrue($response['error'], basename($file));
            $this->assertSame('error_delegatedsession', $response['exception']->errorcode, basename($file));
        }

        // Control: from the account's own session the forms are built past their access check. (Rendering two forms in
        // one PHPUnit process trips over the page's JavaScript collection, which is no part of the rule.)
        $this->setUser($this->target);
        foreach ($forms as $file) {
            $response = $this->call('core_form_dynamic_form', [
                'form' => 'local_delegateaccount\\form\\' . basename($file, '.php'),
                'formdata' => $formdata,
            ]);
            if ($response['error']) {
                $this->assertNotSame('error_delegatedsession', $response['exception']->errorcode, basename($file));
            }
        }
    }

    /**
     * Every entry script under pages/ asks the rule before it acts: a management page through permission::require_action()
     * or require_real_session(), and the pages of the accounts a person opens through in_real_session().
     */
    public function test_every_page_reaches_the_rule(): void {
        $pages = glob(__DIR__ . '/../../pages/*.php');
        $this->assertNotEmpty($pages);

        foreach ($pages as $file) {
            $source = file_get_contents($file);
            $this->assertMatchesRegularExpression(
                '/permission::(require_action|require_real_session|in_real_session)\(/',
                $source,
                basename($file) . ' does not reach the Log in as rule.'
            );
        }
    }

    /**
     * Opens the target's account through core's Log in as, with the account's management capabilities intact.
     *
     * A delegated session also prohibits the plugin's own capabilities (session_capabilities::ALWAYS_PROHIBITED, held by
     * its own test), so a session opened through pages/loginas.php would be refused twice. Core's Log in as keeps them,
     * and only the rule that refuses any Log in as session can refuse here.
     */
    private function open_delegated_session(): void {
        $this->setAdminUser();
        \core\session\manager::loginas((int)$this->target->id, \context_system::instance());
        $this->assertTrue(\core\session\manager::is_loggedinas());
        $this->assertTrue(has_capability('local/delegateaccount:manage', \context_system::instance()));
    }

    /**
     * Calls an external function through core's door, with a valid session key.
     *
     * @param string $name Function name.
     * @param array $args Arguments.
     * @return array The response of external_api::call_external_function().
     */
    private function call(string $name, array $args): array {
        $_POST['sesskey'] = sesskey();

        return external_api::call_external_function($name, $args);
    }

    /**
     * The functions of db/services.php.
     *
     * @return array Definitions by function name.
     */
    private static function service_definitions(): array {
        return (static function (): array {
            require(__DIR__ . '/../../db/services.php');

            return $functions;
        })();
    }

    /**
     * The smallest arguments that pass a function's parameter validation: zero, false, empty text and empty lists.
     *
     * @param string $classname External class.
     * @return array Arguments by name.
     */
    private static function minimal_arguments(string $classname): array {
        return self::minimal_value($classname::execute_parameters());
    }

    /**
     * The smallest value a parameter description accepts, as minimal_arguments() describes it.
     *
     * @param external_description $description Parameter description.
     * @return mixed The value.
     */
    private static function minimal_value(external_description $description): mixed {
        if ($description instanceof external_value) {
            return match ($description->type) {
                PARAM_INT => 0,
                PARAM_BOOL => false,
                default => '',
            };
        }
        if ($description instanceof external_multiple_structure) {
            return [];
        }
        $values = [];
        if ($description instanceof external_single_structure) {
            foreach ($description->keys as $key => $child) {
                if ($child->required === VALUE_REQUIRED) {
                    $values[$key] = self::minimal_value($child);
                }
            }
        }

        return $values;
    }
}
