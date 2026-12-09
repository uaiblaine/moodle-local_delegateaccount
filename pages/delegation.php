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
 * One delegation in depth: its details and history, and the permission overrides of the sessions it opens.
 *
 * @package    local_delegateaccount
 * @author     Hector Arrechea <hectorlazaroarrechea@gmail.com>
 * @copyright  2026 Didactika.org
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_delegateaccount\local\deleted_user;
use local_delegateaccount\manager;
use local_delegateaccount\output\permission_editor;
use local_delegateaccount\output\page;
use local_delegateaccount\permission;
use local_delegateaccount\session_capabilities;

admin_externalpage_setup('local_delegateaccount_manage');
permission::require_action(permission::VIEW);

$realuserid = required_param('realuserid', PARAM_INT);
$delegationid = required_param('delegationid', PARAM_INT);
$tab = optional_param('tab', 'summary', PARAM_ALPHA) === 'permissions' ? 'permissions' : 'summary';
$delegation = $DB->get_record('local_delegateaccount', ['id' => $delegationid, 'realuserid' => $realuserid], '*', MUST_EXIST);
// Core keeps the row of a deleted account: the delegation's history stays readable, with the person shown as deleted.
$realuser = $DB->get_record('user', ['id' => $delegation->realuserid], '*', MUST_EXIST);
$delegateduser = $DB->get_record('user', ['id' => $delegation->delegateduserid], '*', MUST_EXIST);

$params = ['realuserid' => $realuserid, 'delegationid' => $delegationid];
$url = new moodle_url('/local/delegateaccount/pages/delegation.php', $params + ($tab === 'summary' ? [] : ['tab' => $tab]));
$label = get_string('delegation_pair', 'local_delegateaccount', (object)[
    'authoriseduser' => deleted_user::name($realuser),
    'delegateduser' => deleted_user::name($delegateduser),
]);
$PAGE->set_url($url);
$PAGE->set_title($label);
$PAGE->set_heading(get_string('delegation_details', 'local_delegateaccount'));
$manageurl = new moodle_url('/local/delegateaccount/pages/manage.php');
$PAGE->navbar->add(get_string('manage_accounts', 'local_delegateaccount'), $manageurl);
$PAGE->navbar->add(deleted_user::name($realuser), new moodle_url('/local/delegateaccount/pages/delegations.php', [
    'realuserid' => $realuserid,
]));
$PAGE->navbar->add($label, $url);

$status = manager::get_delegation_status($delegation);
$open = $status !== manager::STATUS_REVOKED;
$displayend = manager::get_delegation_display_end($delegation);
$lastaccess = manager::get_last_delegated_access($delegation);
$statuslabel = match ($status) {
    manager::STATUS_ACTIVE => get_string('delegation_status_active', 'local_delegateaccount'),
    manager::STATUS_SCHEDULED => get_string('delegation_status_scheduled', 'local_delegateaccount'),
    manager::STATUS_EXPIRED => get_string('delegation_status_expired', 'local_delegateaccount'),
    default => get_string('delegation_status_revoked', 'local_delegateaccount'),
};
$notificationlabel = $delegation->notificationmode === manager::NOTIFICATION_ALWAYS
    ? get_string('delegationnotificationmode_always', 'local_delegateaccount')
    : get_string('delegationnotificationmode_never', 'local_delegateaccount');

// The people of the history, read at once.
$userids = array_filter([(int)$delegation->usercreated, (int)$delegation->usermodified, (int)$delegation->userrevoked]);
$namefields = 'id, deleted, ' . implode(', ', \core_user\fields::get_name_fields());
$people = $userids ? $DB->get_records_list('user', 'id', $userids, '', $namefields) : [];
$name = fn(int $userid): string => isset($people[$userid])
    ? deleted_user::name($people[$userid])
    : get_string('delegation_unknown_user', 'local_delegateaccount');
$history = [];
if ((int)$delegation->timerevoked > 0) {
    $history[] = [
        'title' => get_string('delegation_history_revoked', 'local_delegateaccount', $name((int)$delegation->userrevoked)),
        'meta' => userdate((int)$delegation->timerevoked),
        'tone' => 'danger',
    ];
}
if ((int)$delegation->timemodified > (int)$delegation->timecreated) {
    $history[] = [
        'title' => get_string('delegation_history_modified', 'local_delegateaccount', $name((int)$delegation->usermodified)),
        'meta' => userdate((int)$delegation->timemodified),
        'tone' => '',
    ];
}
$history[] = [
    'title' => get_string('delegation_history_created', 'local_delegateaccount', $name((int)$delegation->usercreated)),
    'meta' => userdate((int)$delegation->timecreated),
    'tone' => 'success',
];

$overrides = count(session_capabilities::get_overrides($delegationid));
$tabs = [];
foreach (['summary' => 'delegation_summary', 'permissions' => 'session_permissions'] as $key => $string) {
    $tabs[] = [
        'label' => get_string($string, 'local_delegateaccount'),
        'url' => (new moodle_url(
            '/local/delegateaccount/pages/delegation.php',
            $params + ($key === 'summary' ? [] : ['tab' => $key])
        ))
            ->out(false),
        'active' => $key === $tab,
        'count' => $key === 'permissions' ? $overrides : 0,
    ];
}

$real = deleted_user::export($realuser);
$real['url'] = empty($realuser->deleted)
    ? (new moodle_url('/local/delegateaccount/pages/delegations.php', ['realuserid' => $realuserid]))->out(false)
    : '';
$delegated = deleted_user::export($delegateduser);
$delegated['url'] = empty($delegateduser->deleted) ? $delegated['profileurl'] : '';
$tones = [
    manager::STATUS_ACTIVE => 'success',
    manager::STATUS_SCHEDULED => 'info',
    manager::STATUS_EXPIRED => 'warning',
    manager::STATUS_REVOKED => 'secondary',
];


// Moodle gives a site administrator every capability: the session permissions and the always-prohibited list do not apply.
$adminwarning = is_siteadmin((int)$delegation->delegateduserid)
    ? $OUTPUT->notification(
        get_string('admin_target_warning', 'local_delegateaccount'),
        \core\output\notification::NOTIFY_WARNING,
        false
    )
    : '';
$editor = $tab === 'permissions' ? $OUTPUT->render(new permission_editor($delegationid)) : '';


echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_delegateaccount/delegation/page', [
    'id' => $delegationid,
    'realuserid' => $realuserid,
    'label' => $label,
    'statuslabel' => $statuslabel,
    'statustone' => $tones[$status],
    'realuser' => $real,
    'headuser' => $delegated + ['size' => 50],
    'delegateduser' => $delegated,
    'canupdate' => $open && permission::has(permission::UPDATE),
    'canrevoke' => $open && permission::has(permission::REVOKE),
    'activityurl' => permission::has(permission::VIEWACTIVITY)
        ? (new moodle_url('/local/delegateaccount/pages/activity.php', $params))->out(false)
        : '',
    'actions' => \local_delegateaccount\output\page::render('DelegationActions', [
        'delegationid' => $delegationid,
        'realuserid' => $realuserid,
        'canupdate' => $open && permission::has(permission::UPDATE),
        'canrevoke' => $open && permission::has(permission::REVOKE),
        'activityurl' => permission::has(permission::VIEWACTIVITY)
            ? (new moodle_url('/local/delegateaccount/pages/activity.php', $params))->out(false)
            : '',
    ]),
    'tabs' => $tabs,
    'summary' => $tab === 'summary',
    // The editor of the permissions tab carries its own.
    'adminwarning' => $tab === 'summary' ? $adminwarning : '',
    'details' => [
        ['label' => get_string('delegation_status', 'local_delegateaccount'),
            'value' => $statuslabel],
        ['label' => get_string('delegation_start', 'local_delegateaccount'), 'value' => userdate((int)$delegation->timestart)],
        ['label' => get_string('delegation_end', 'local_delegateaccount'), 'value' => $displayend === 0
            ? get_string('delegation_no_end', 'local_delegateaccount')
            : userdate($displayend)],
        ['label' => get_string('last_access', 'local_delegateaccount'), 'value' => $lastaccess > 0
            ? userdate($lastaccess)
            : get_string('no_delegated_access', 'local_delegateaccount')],
        ['label' => get_string('delegationnotificationmode', 'local_delegateaccount'),
            'value' => $notificationlabel],
        ['label' => get_string('session_permissions', 'local_delegateaccount'),
            'value' => get_string('overridecount', 'local_delegateaccount', $overrides)],
    ],
    'history' => $history,
    'editor' => $editor,
]);
echo page::tab_scroll();
echo $OUTPUT->footer();
