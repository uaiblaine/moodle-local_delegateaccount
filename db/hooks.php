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
 * Hooks definition for the local_delegateaccount plugin.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core\hook\after_config::class,
        'callback' => [\local_delegateaccount\hook\after_config::class, 'execute'],
        // Before the other plugins, so that what they check here already has the permissions of a delegated session.
        'priority' => 1000,
    ],
    [
        'hook' => \core_user\hook\extend_user_menu::class,
        'callback' => [\local_delegateaccount\hook\extend_user_menu::class, 'execute'],
    ],
    [
        'hook' => \core\hook\output\before_standard_top_of_body_html_generation::class,
        'callback' => [\local_delegateaccount\hook\before_top_of_body::class, 'execute'],
    ],
    [
        'hook' => \core_enrol\hook\after_user_enrolled::class,
        'callback' => [\local_delegateaccount\hook\after_user_enrolled::class, 'execute'],
        // Before the other plugins, so that none of them acts on an enrolment that was taken back.
        'priority' => 1000,
    ],
    [
        'hook' => \core_enrol\hook\before_user_enrolment_updated::class,
        'callback' => [\local_delegateaccount\hook\before_user_enrolment_updated::class, 'execute'],
        'priority' => 1000,
    ],
    [
        'hook' => \core_user\hook\before_user_deleted::class,
        'callback' => [\local_delegateaccount\hook\before_user_deleted::class, 'execute'],
    ],
];
