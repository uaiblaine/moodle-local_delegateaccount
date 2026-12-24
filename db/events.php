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
 * Event observers of the local_delegateaccount plugin.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\core\event\user_deleted',
        'callback' => '\local_delegateaccount\observer::user_deleted',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\user_enrolment_created',
        'callback' => '\local_delegateaccount\observer::user_enrolled',
        'internal' => true,
    ],
    [
        'eventname' => '\core\event\role_assigned',
        'callback' => '\local_delegateaccount\observer::role_assigned',
        'internal' => true,
    ],
];

// Core rebuilds the access data of the session, without the overrides of a delegated session, after these changes.
foreach (['role_assigned', 'role_unassigned', 'role_capabilities_updated', 'role_deleted'] as $eventname) {
    $observers[] = [
        'eventname' => '\\core\\event\\' . $eventname,
        'callback' => '\local_delegateaccount\observer::access_changed',
        'internal' => true,
    ];
}
