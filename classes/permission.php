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
 * Resolves management permissions, where local/delegateaccount:manage grants every management action.
 *
 * A management action is allowed when the user has its own capability, or has
 * local/delegateaccount:manage and none of their system roles sets the action's
 * capability to Prevent or Prohibit. Using delegated accounts (local/delegateaccount:use)
 * is never granted through :manage.
 *
 * No management action runs inside a Log in as session: there $USER is the account that was opened, so a person
 * delegated to an account that may manage could grant themselves new accounts, extend their own delegations or remove
 * the overrides that restrict them, and every record would name the opened account as the actor. has(),
 * require_action() and require_real_session() hold that rule for every door.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class permission {
    /** View delegations. */
    public const VIEW = 'view';

    /** Create delegations. */
    public const CREATE = 'create';

    /** Change the lifecycle of delegations. */
    public const UPDATE = 'update';

    /** Revoke delegations. */
    public const REVOKE = 'revoke';

    /** View the activity recorded through a delegation. */
    public const VIEWACTIVITY = 'viewactivity';

    /** Capability that grants every management action. */
    public const MANAGE_CAPABILITY = 'local/delegateaccount:manage';

    /**
     * Returns whether a user may perform a management action.
     *
     * @param string $action One of the action constants.
     * @param int|null $userid User identifier, or null for the current user.
     * @return bool Whether the action is allowed.
     */
    public static function has(string $action, ?int $userid = null): bool {
        global $USER;

        $context = \context_system::instance();
        $capability = self::get_capability($action);
        // The session decides only for its own user: a question about someone else is about their roles.
        if (($userid === null || $userid === (int)$USER->id) && !self::in_real_session()) {
            return false;
        }

        if (has_capability($capability, $context, $userid)) {
            return true;
        }
        if (!has_capability(self::MANAGE_CAPABILITY, $context, $userid)) {
            return false;
        }

        return !self::is_explicitly_denied($capability, $userid);
    }

    /**
     * Throws when the current user may not perform a management action.
     *
     * @param string $action One of the action constants.
     * @throws \moodle_exception Inside a Log in as session.
     * @throws \required_capability_exception When the action is not allowed.
     */
    public static function require_action(string $action): void {
        self::require_real_session();
        if (!self::has($action)) {
            // Not allowed through the specific capability or manage: let core report the missing capability.
            require_capability(self::get_capability($action), \context_system::instance());
        }
    }

    /**
     * Whether the current session is the person's own, not a Log in as session (core's or a delegated one).
     *
     * @return bool False inside any Log in as session.
     */
    public static function in_real_session(): bool {
        return !\core\session\manager::is_loggedinas();
    }

    /**
     * Throws inside any Log in as session, where every management action and every permission change is refused.
     *
     * @throws \moodle_exception error_delegatedsession inside a Log in as session.
     */
    public static function require_real_session(): void {
        if (!self::in_real_session()) {
            throw new \moodle_exception('error_delegatedsession', 'local_delegateaccount');
        }
    }

    /**
     * Returns the capability that represents a management action.
     *
     * @param string $action One of the action constants.
     * @return string Capability name.
     */
    public static function get_capability(string $action): string {
        if (!in_array($action, [self::VIEW, self::CREATE, self::UPDATE, self::REVOKE, self::VIEWACTIVITY], true)) {
            throw new \coding_exception('Unknown delegated account management action: ' . $action);
        }

        return 'local/delegateaccount:' . $action;
    }

    /**
     * Returns whether one of the user's system roles sets a capability to Prevent or Prohibit.
     *
     * Moodle reports Not set, Prevent and Prohibit identically, so the role definitions
     * are read to tell an explicit refusal apart from a capability that was simply not granted.
     *
     * @param string $capability Capability name.
     * @param int|null $userid User identifier, or null for the current user.
     * @return bool Whether the capability is explicitly refused.
     */
    private static function is_explicitly_denied(string $capability, ?int $userid): bool {
        global $CFG, $DB, $USER;

        $userid = $userid ?? (int)$USER->id;
        $context = \context_system::instance();

        $roleids = array_map(
            static fn(\stdClass $role): int => (int)$role->roleid,
            get_user_roles($context, $userid, false)
        );
        if (!empty($CFG->defaultuserroleid) && !isguestuser($userid)) {
            $roleids[] = (int)$CFG->defaultuserroleid;
        }
        if (empty($roleids)) {
            return false;
        }

        [$rolesql, $params] = $DB->get_in_or_equal(array_unique($roleids), SQL_PARAMS_NAMED, 'role');
        [$permissionsql, $permissionparams] = $DB->get_in_or_equal([CAP_PREVENT, CAP_PROHIBIT], SQL_PARAMS_NAMED, 'permission');
        $params += $permissionparams + [
            'contextid' => $context->id,
            'capability' => $capability,
        ];

        return $DB->record_exists_select(
            'role_capabilities',
            "contextid = :contextid AND capability = :capability AND roleid $rolesql AND permission $permissionsql",
            $params
        );
    }
}
