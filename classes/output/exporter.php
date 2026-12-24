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

namespace local_delegateaccount\output;

use local_delegateaccount\local\deleted_user;
use local_delegateaccount\local\identity;
use local_delegateaccount\local\listing;
use local_delegateaccount\manager;
use local_delegateaccount\permission;

/**
 * Turns the records of the plugin into what its screens draw, with every text already in the language of the person.
 *
 * The web services of the lists return these arrays and the pages pass them to the templates, so every screen reads the same
 * fields whichever way it was drawn.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class exporter {
    /** The accounts of a person shown as pictures before the rest are counted. */
    private const STACK = 3;

    /** Colour of the badge of each status. */
    private const STATUS_TONES = [
        manager::STATUS_ACTIVE => 'success',
        manager::STATUS_SCHEDULED => 'info',
        manager::STATUS_EXPIRED => 'warning',
        manager::STATUS_REVOKED => 'secondary',
    ];

    /** @var string[] Names of contexts already resolved, by identifier. */
    private static array $contexts = [];

    /**
     * A person, with what is needed to draw their picture or initials and their name.
     *
     * Names are plain text for the PARAM_TEXT fields of the web services and for Mustache, which escapes them once: a bare
     * `<` would otherwise fail the whole response. The email address is empty unless the current user may see it.
     *
     * @param \stdClass $user User record with the name and picture fields.
     * @return array The person.
     */
    public static function user(\stdClass $user): array {
        global $PAGE;

        $hasimage = !empty($user->picture);
        $initials = \core_text::strtoupper(
            \core_text::substr(self::text((string)($user->firstname ?? '')), 0, 1)
            . \core_text::substr(self::text((string)($user->lastname ?? '')), 0, 1)
        );
        $showemail = in_array('email', identity::visible_fields(\context_system::instance()), true);

        return [
            'id' => (int)$user->id,
            'fullname' => self::text(fullname($user)),
            'email' => $showemail ? (string)($user->email ?? '') : '',
            'hasimage' => $hasimage,
            'imageurl' => $hasimage ? (new \user_picture($user))->get_url($PAGE)->out(false) : '',
            'initials' => $initials,
            'profileurl' => (new \moodle_url('/user/profile.php', ['id' => (int)$user->id]))->out(false),
            'url' => '',
            'linklabel' => '',
        ];
    }

    /**
     * A row of the management list of people.
     *
     * @param \stdClass $row Row of listing::users().
     * @param bool $cancreate Whether delegations can be created for the person.
     * @return array The row.
     */
    public static function user_row(\stdClass $row, bool $cancreate): array {
        $user = self::user($row);
        $user['url'] = (new \moodle_url('/local/delegateaccount/pages/delegations.php', ['realuserid' => $user['id']]))->out(false);
        $user['linklabel'] = get_string('manage_user_delegations_for', 'local_delegateaccount', $user['fullname']);

        return [
            'user' => $user,
            'activecount' => (int)$row->activecount,
            'scheduledcount' => (int)$row->scheduledcount,
            'accounts' => array_map(
                fn(\stdClass $account): array => self::user($account) + ['size' => 30],
                array_slice($row->accounts ?? [], 0, self::STACK)
            ),
            'moreaccounts' => max(0, count($row->accounts ?? []) - self::STACK),
            'morelabel' => get_string('current_accounts_viewall', 'local_delegateaccount', $user['fullname']),
            'next' => self::next_change($row),
            'url' => (new \moodle_url('/local/delegateaccount/pages/delegations.php', ['realuserid' => $user['id']]))->out(false),
            'cancreate' => $cancreate,
            'openlabel' => get_string('manage_user_delegations_for', 'local_delegateaccount', $user['fullname']),
            'addlabel' => get_string('add_delegation_for', 'local_delegateaccount', $user['fullname']),
        ];
    }

    /**
     * The next change of the delegations of a person: the nearest end of a delegation in use, or the nearest start of one that
     * is scheduled, with how long is left; an end within a week is a warning.
     *
     * @param \stdClass $row Row of listing::users().
     * @return array{kind: string, label: string, relative: string, tone: string} The change; kind is empty when none is planned.
     */
    public static function next_change(\stdClass $row): array {
        $time = (int)($row->nexttime ?? listing::NO_CHANGE);
        if ($time >= listing::NO_CHANGE) {
            $none = get_string('next_change_none', 'local_delegateaccount');
            return ['kind' => '', 'label' => $none, 'relative' => '', 'tone' => ''];
        }
        $kind = (int)($row->nextstart ?? 0) === $time ? 'starts' : 'ends';
        $left = max(0, $time - time());
        if ($left >= DAYSECS) {
            $amount = get_string('numdays', 'moodle', (int)floor($left / DAYSECS));
        } else if ($left >= HOURSECS) {
            $amount = get_string('numhours', 'moodle', (int)floor($left / HOURSECS));
        } else {
            $amount = get_string('numminutes', 'moodle', max(1, (int)floor($left / MINSECS)));
        }

        $day = userdate($time, get_string('strftimedate', 'core_langconfig'));
        return [
            'kind' => $kind,
            'label' => match ($kind) {
                'starts' => get_string('next_change_starts', 'local_delegateaccount', $day),
                'ends' => get_string('next_change_ends', 'local_delegateaccount', $day),
            },
            'relative' => get_string('time_in', 'local_delegateaccount', $amount),
            'tone' => $kind === 'starts' ? 'info' : ($left < WEEKSECS ? 'warning' : 'secondary'),
        ];
    }

    /**
     * A row of a list of delegations.
     *
     * @param \stdClass $row Row of listing::delegations().
     * @param int $overrides Number of permission overrides of the delegation.
     * @return array The row.
     */
    public static function delegation_row(\stdClass $row, int $overrides): array {
        // A deleted person is named as deleted, with no address, picture or profile link.
        $realperson = listing::user_from_row($row, 'real');
        $real = deleted_user::export($realperson);
        $delegated = deleted_user::export(listing::user_from_row($row, 'delegated'));
        $status = manager::get_delegation_status($row);
        $open = manager::is_open($row);
        $end = manager::get_delegation_display_end($row);
        $lastaccess = (int)$row->timelastused;
        $params = ['realuserid' => (int)$row->realuserid, 'delegationid' => (int)$row->id];
        $pair = (object)['authoriseduser' => $real['fullname'], 'delegateduser' => $delegated['fullname']];
        // The account opens the delegation; the authorised user opens the list of their delegations.
        $details = (new \moodle_url('/local/delegateaccount/pages/delegation.php', $params))->out(false);
        $delegated['url'] = $details;
        $delegated['linklabel'] = get_string(
            'view_details_of',
            'local_delegateaccount',
            get_string('delegation_pair', 'local_delegateaccount', $pair)
        );
        if (empty($realperson->deleted)) {
            $real['url'] = (new \moodle_url('/local/delegateaccount/pages/delegations.php', [
                'realuserid' => (int)$row->realuserid,
            ]))->out(false);
            $real['linklabel'] = get_string('manage_user_delegations_for', 'local_delegateaccount', $real['fullname']);
        }

        return [
            'id' => (int)$row->id,
            'realuser' => $real,
            'delegateduser' => $delegated,
            'status' => $status,
            'statuslabel' => self::status_label($status),
            'statustone' => self::STATUS_TONES[$status],
            'timestart' => (int)$row->timestart,
            'start' => self::date((int)$row->timestart),
            'timeend' => $end,
            'end' => $end > 0 ? self::date($end) : get_string('delegation_no_end', 'local_delegateaccount'),
            'lastaccess' => $lastaccess > 0 ? self::date($lastaccess) : get_string('last_access_never', 'local_delegateaccount'),
            'hasaccess' => $lastaccess > 0,
            'overrides' => $overrides,
            'overrideslabel' => get_string('overridecount', 'local_delegateaccount', $overrides),
            'detailsurl' => $details,
            'permissionsurl' => (new \moodle_url('/local/delegateaccount/pages/delegation.php', $params + ['tab' => 'permissions']))
                ->out(false),
            'activityurl' => (new \moodle_url('/local/delegateaccount/pages/activity.php', $params))->out(false),
            'canupdate' => $open && permission::has(permission::UPDATE),
            'canrevoke' => $open && permission::has(permission::REVOKE),
            'canviewactivity' => permission::has(permission::VIEWACTIVITY),
            'selectable' => $open,
            'label' => get_string('delegation_pair', 'local_delegateaccount', $pair),
        ];
    }

    /**
     * A row of the list of accounts a person may open.
     *
     * @param \stdClass $row Row of listing::my_accounts().
     * @return array The row.
     */
    public static function account_row(\stdClass $row): array {
        $user = self::user($row);
        $end = (int)$row->timeend;

        return [
            'user' => $user,
            'delegationid' => (int)$row->delegationid,
            'start' => self::date((int)$row->timestart),
            'end' => $end > 0 ? self::date($end) : get_string('delegation_no_end', 'local_delegateaccount'),
            'hasend' => $end > 0,
            'loginurl' => (new \moodle_url('/local/delegateaccount/pages/loginas.php', [
                'id' => $user['id'],
                'sesskey' => sesskey(),
            ]))->out(false),
            'loginlabel' => get_string('use_delegated_account', 'local_delegateaccount', $user['fullname']),
        ];
    }

    /**
     * A row of the activity of a delegation.
     *
     * @param \stdClass $event Record of manager::get_delegation_activity_page().
     * @return array The row.
     */
    public static function activity_row(\stdClass $event): array {
        global $DB;

        $restored = ($event->event ?? null) instanceof \core\event\base ? $event->event : null;
        $context = self::context((int)$event->contextid);
        $related = !empty($event->relateduserid)
            ? $DB->get_record(
                'user',
                ['id' => (int)$event->relateduserid],
                implode(',', array_merge(\core_user\fields::get_picture_fields(), ['deleted']))
            )
            : false;
        $component = (string)$event->component;
        if ($component === 'core' || $component === 'legacy') {
            $componentname = get_string('coresystem');
        } else if (get_string_manager()->string_exists('pluginname', $component)) {
            $componentname = get_string('pluginname', $component);
        } else {
            $componentname = $component;
        }
        $url = $restored ? $restored->get_url() : null;

        return [
            'id' => (int)$event->id,
            'time' => userdate((int)$event->timecreated, get_string('strftimedatetimeaccurate', 'core_langconfig')),
            'eventname' => $restored ? $restored->get_name() : (string)$event->eventname,
            'eventurl' => $url ? $url->out(false) : '',
            'description' => $restored ? self::event_description($restored) : '',
            'component' => $componentname,
            'contextname' => $context['name'],
            'contexturl' => $context['url'],
            'relateduser' => $related ? self::text(deleted_user::name($related)) : '',
            'ip' => (string)($event->ip ?? ''),
            'origin' => (string)($event->origin ?? ''),
        ];
    }

    /**
     * The description of an event, as plain text: whole, a `<` in it included, and escaped by whoever prints it.
     *
     * Core writes descriptions as text, with what people typed in them, but the antivirus events format theirs as HTML.
     *
     * @param \core\event\base $event Event.
     * @return string The description.
     */
    private static function event_description(\core\event\base $event): string {
        $description = (string)$event->get_description();

        // The wrapper format_text() puts around the plain text it formats.
        return str_starts_with($description, '<div class="text_to_html">')
            ? trim(html_to_text($description, 0, false))
            : $description;
    }

    /**
     * The name of a status, in the language of the person.
     *
     * @param string $status A status of manager::get_delegation_status().
     * @return string The name.
     */
    public static function status_label(string $status): string {
        return match ($status) {
            manager::STATUS_ACTIVE => get_string('delegation_status_active', 'local_delegateaccount'),
            manager::STATUS_SCHEDULED => get_string('delegation_status_scheduled', 'local_delegateaccount'),
            manager::STATUS_EXPIRED => get_string('delegation_status_expired', 'local_delegateaccount'),
            manager::STATUS_REVOKED => get_string('delegation_status_revoked', 'local_delegateaccount'),
        };
    }

    /**
     * A text someone wrote (a name), filtered for the site as plain text: escaped by whoever prints it, once.
     *
     * @param string $text The text.
     * @return string The text, with multi-language spans resolved and any tag taken out.
     */
    public static function text(string $text): string {
        return format_string($text, true, ['context' => \context_system::instance(), 'escape' => false]);
    }

    /**
     * A date in the short format of the language.
     *
     * @param int $time Timestamp.
     * @return string The date.
     */
    public static function date(int $time): string {
        return userdate($time, get_string('strftimedatetimeshort', 'core_langconfig'));
    }

    /**
     * The name and the address of a context, read once for every page.
     *
     * @param int $contextid Context identifier.
     * @return array{name: string, url: string} The context.
     */
    private static function context(int $contextid): array {
        if (!isset(self::$contexts[$contextid])) {
            $context = $contextid ? \context::instance_by_id($contextid, IGNORE_MISSING) : false;
            $url = $context ? $context->get_url() : null;
            self::$contexts[$contextid] = [
                // Plain text: the screens print it through React or Mustache, which escape it once.
                'name' => $context ? $context->get_context_name(true, false, false) : get_string('other'),
                'url' => $url ? $url->out(false) : '',
            ];
        }

        return self::$contexts[$contextid];
    }
}
