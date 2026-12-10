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

use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_delegateaccount\manager;
use local_delegateaccount\permission;

/**
 * Resolves one or more target accounts to their currently active, authorised real users.
 *
 * @package    local_delegateaccount
 * @category   external
 * @author     Miguel Rivas Morantes <miguelrivasmorantes@gmail.com>
 * @copyright  2026 Didactika.org
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class get_real_users_for_delegated_accounts extends delegation_service {
    /** Most account identifiers one call may name; the page is cut from them, so the whole list is read every time. */
    private const MAX_ACCOUNTS = 1000;

    /**
     * Describes the function parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'delegateduserids' => new external_multiple_structure(
                new external_value(PARAM_INT, 'Target account identifier.')
            ),
            'page' => new external_value(PARAM_INT, 'Zero-based page number.', VALUE_DEFAULT, 0),
            'perpage' => new external_value(PARAM_INT, 'Records per page, from 1 to 100.', VALUE_DEFAULT, 25),
        ]);
    }

    /**
     * Executes the function.
     *
     * @param array $delegateduserids One or more target delegated account identifiers.
     * @param int $page Zero-based page number.
     * @param int $perpage Records per page.
     * @return array Paginated target account resolutions.
     * @throws \invalid_parameter_exception When an identifier is not positive, the page is out of range or too many are named.
     */
    public static function execute(array $delegateduserids, int $page = 0, int $perpage = 25): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'delegateduserids' => $delegateduserids,
            'page' => $page,
            'perpage' => $perpage,
        ]);
        self::require_permission(permission::VIEW);
        self::validate_page($params['page'], $params['perpage']);
        if (count($params['delegateduserids']) > self::MAX_ACCOUNTS) {
            throw new \invalid_parameter_exception('At most ' . self::MAX_ACCOUNTS . ' account identifiers per call.');
        }

        $uniqueids = [];
        foreach ($params['delegateduserids'] as $delegateduserid) {
            $delegateduserid = (int)$delegateduserid;
            if ($delegateduserid <= 0) {
                throw new \invalid_parameter_exception('Delegated account identifiers must be positive integers.');
            }
            $uniqueids[$delegateduserid] = $delegateduserid;
        }

        $allids = array_values($uniqueids);
        $total = count($allids);
        $pageids = array_slice($allids, $params['page'] * $params['perpage'], $params['perpage']);
        if (empty($pageids)) {
            return ['total' => $total, 'accounts' => []];
        }

        $realusersbydelegated = manager::get_real_users_for_delegated_accounts($pageids);
        $accounts = [];
        foreach ($pageids as $delegateduserid) {
            $users = array_values($realusersbydelegated[$delegateduserid] ?? []);
            $isdelegated = !empty($users);
            $accounts[] = [
                'delegateduserid' => $delegateduserid,
                'isdelegated' => $isdelegated,
                'outcome' => $isdelegated ? 'delegated' : 'notdelegated',
                'realusers' => array_map(
                    static fn(\stdClass $user): array => [
                        'id' => (int)$user->id,
                        // Held plain, as the other services return names: PARAM_TEXT refuses a bare '<'.
                        'fullname' => format_string(fullname($user), true, [
                            'context' => \context_system::instance(),
                            'escape' => false,
                        ]),
                    ],
                    $users
                ),
            ];
        }

        return ['total' => $total, 'accounts' => $accounts];
    }

    /**
     * Describes the function result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'total' => new external_value(PARAM_INT, 'Total unique target account count.'),
            'accounts' => new external_multiple_structure(new external_single_structure([
                'delegateduserid' => new external_value(PARAM_INT, 'Target account identifier.'),
                'isdelegated' => new external_value(PARAM_BOOL, 'Whether the account currently has active authorised real users.'),
                'outcome' => new external_value(PARAM_ALPHA, 'Delegated or notdelegated.'),
                'realusers' => new external_multiple_structure(new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'Authorised user identifier.'),
                    'fullname' => new external_value(PARAM_TEXT, 'Authorised user full name.'),
                ])),
            ])),
        ]);
    }
}
