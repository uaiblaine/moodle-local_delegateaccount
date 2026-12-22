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

use core_external\external_api;
use local_delegateaccount\external\get_delegation_list;
use local_delegateaccount\external\get_user_list;
use local_delegateaccount\external\list_service;
use local_delegateaccount\local\listing;
use local_delegateaccount\permission;

/**
 * The parts the pages of the plugin are made of: what each list starts from and may do, and the components that draw them.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class page {
    /** Rows of a skeleton, at most: as many as the first page of a list shows. */
    private const SKELETON_ROWS = 12;

    /** Columns of the list of people: what fills each one in the skeleton, and the width the table gives it. */
    private const PEOPLE_COLUMNS = [['name', 'name'], ['short', ''], ['bar', ''], ['actions1', 'actions']];

    /** Columns of the activity report. */
    private const ACTIVITY_COLUMNS = [['bar', 'datetime'], ['name', 'name'], ['bar', ''], ['short', ''], ['bar', 'date']];

    /**
     * What the list of people of the management page starts from.
     *
     * @param string $scope authorised or historical.
     * @return array Properties of local_delegateaccount/PeopleList.
     */
    public static function people_list(string $scope): array {
        $initial = self::first(get_user_list::class, ['scope' => $scope]);

        return [
            'scope' => $scope,
            'initial' => $initial,
            'placeholder' => self::list_skeleton(self::PEOPLE_COLUMNS, 1, $initial),
        ];
    }

    /**
     * What a list of delegations, of one person or of everyone, starts from and may do.
     *
     * @param int $realuserid The authorised user, or zero for everyone.
     * @return array Properties of local_delegateaccount/DelegationList.
     */
    public static function delegation_list(int $realuserid): array {
        $status = listing::initial_status($realuserid);
        $canupdate = permission::has(permission::UPDATE);
        $canrevoke = permission::has(permission::REVOKE);
        $canpermissions = has_capability(list_service::MANAGE_PERMISSIONS, \context_system::instance());

        $canbulk = $canupdate || $canrevoke || $canpermissions;
        $initial = self::first(get_delegation_list::class, ['filters' => [
            'realuserid' => $realuserid,
            'status' => $status,
            'search' => '',
        ]]);
        // The same columns as the table: the authorised user only in the list of everyone, the checkboxes only with an action.
        $columns = array_merge(
            $canbulk ? [['select', 'select']] : [],
            [['name', '']],
            $realuserid ? [] : [['name', '']],
            [['bar', 'status'], ['bar', 'date'], ['bar', 'lastused'], ['bar', 'count'], ['actions4', 'actions']],
        );

        return [
            'realuserid' => $realuserid,
            'status' => $status,
            'canbulk' => $canbulk,
            'canupdate' => $canupdate,
            'canrevoke' => $canrevoke,
            'canpermissions' => $canpermissions,
            'initial' => $initial,
            'placeholder' => self::list_skeleton($columns, 1, $initial),
        ];
    }

    /**
     * The first page of a list, as its web service returns it, so the page shows its rows without waiting for a request.
     *
     * @param string $service Class of the web service of the list.
     * @param array $args Its arguments for the first page; the rest take their defaults.
     * @return array|null The response, or null when it cannot be had here and the list asks for its rows itself.
     */
    private static function first(string $service, array $args): ?array {
        try {
            return external_api::clean_returnvalue($service::execute_returns(), $service::execute(...$args));
        } catch (\moodle_exception $e) {
            return null;
        }
    }

    /**
     * The button that creates delegations, for several people or for one.
     *
     * @param int $realuserid The authorised user, or zero to choose several.
     * @return string HTML.
     */
    public static function create_button(int $realuserid): string {
        return self::render('CreateButton', ['realuserid' => $realuserid], self::buttons([
            ['t/add', get_string('create_delegations', 'local_delegateaccount'), 'btn-primary'],
        ]));
    }

    /**
     * The tabs of the management page, with the list of the open one.
     *
     * @param array $tabs The tabs, with what the list of each one starts from.
     * @return string HTML.
     */
    public static function manage_tabs(array $tabs): string {
        $open = array_values(array_filter($tabs, fn(array $tab): bool => $tab['active']))[0] ?? $tabs[0];
        $placeholder = self::skeleton('tabs', [
            'tabs' => array_map(
                fn(array $tab): array => ['label' => $tab['label'], 'active' => $tab['key'] === $open['key']],
                $tabs
            ),
            'description' => $open['description'],
            'list' => ($open['people'] ?? $open['delegations'])['placeholder'],
        ]);

        return self::render('ManageTabs', [
            'label' => get_string('manage_accounts', 'local_delegateaccount'),
            'tabs' => $tabs,
        ], $placeholder);
    }

    /**
     * The actions of the page of a delegation.
     *
     * @param array $props Properties of local_delegateaccount/DelegationActions.
     * @return string HTML.
     */
    public static function delegation_actions(array $props): string {
        return self::render('DelegationActions', $props, self::buttons(array_merge(
            $props['activityurl'] ? [[
                'i/log',
                get_string('view_delegated_activity', 'local_delegateaccount'),
                'btn-outline-secondary',
            ]] : [],
            $props['canupdate'] ? [['t/edit', get_string('edit_period', 'local_delegateaccount'), 'btn-outline-secondary']] : [],
            $props['canrevoke'] ? [['t/delete', get_string('revoke', 'local_delegateaccount'), 'btn-outline-danger']] : [],
        )));
    }

    /**
     * The delegated accounts of the person.
     *
     * @param array $initial Their first page.
     * @return string HTML.
     */
    public static function my_accounts(array $initial): string {
        return self::render('MyAccounts', ['initial' => $initial], self::skeleton('cards', [
            'rows' => self::rows(count($initial['rows'])),
        ]));
    }

    /**
     * The activity report of a delegation.
     *
     * @param array $props Properties of local_delegateaccount/ActivityList.
     * @return string HTML.
     */
    public static function activity_list(array $props): string {
        return self::render('ActivityList', $props, self::list_skeleton(self::ACTIVITY_COLUMNS, 1, null));
    }

    /**
     * The skeleton of the permission editor.
     *
     * @return string HTML.
     */
    public static function editor_skeleton(): string {
        return self::skeleton('editor', [
            'legend' => array_fill(0, 4, ['entry' => true]),
            'rows' => self::rows(self::SKELETON_ROWS),
        ]);
    }

    /**
     * Draws one React component of the plugin, with the icons it needs.
     *
     * @param string $name Name of the component.
     * @param array $props Its properties.
     * @param string $placeholder HTML shown until it is drawn; by default the one of its properties, if they have one.
     * @return string HTML.
     */
    public static function render(string $name, array $props, string $placeholder = ''): string {
        global $OUTPUT;

        $placeholder = $placeholder !== '' ? $placeholder : ($props['placeholder'] ?? '');
        unset($props['placeholder']);

        return (new component($name, $props, true, $placeholder))->html($OUTPUT);
    }

    /**
     * The skeleton of a list: its filters, and a table with the columns of the real one.
     *
     * @param array $columns What fills each column and the width the table gives it: name, bar, short, select or actionsN.
     * @param int $filters How many menus filter the list.
     * @param array|null $initial The first page of the list, if it is known, for as many rows as it has.
     * @return string HTML.
     */
    private static function list_skeleton(array $columns, int $filters, ?array $initial): string {
        return self::skeleton('list', [
            'filters' => array_fill(0, $filters, ['filter' => true]),
            'columns' => array_map(function (array $column): array {
                [$kind, $col] = $column;
                $actions = str_starts_with($kind, 'actions') ? (int)substr($kind, strlen('actions')) : 0;
                return [
                    'col' => $col,
                    'label' => $kind !== 'select' && !$actions,
                    'select' => $kind === 'select',
                    'name' => $kind === 'name',
                    'bar' => $kind === 'bar',
                    'short' => $kind === 'short',
                    'isactions' => $actions > 0,
                    'actions' => array_fill(0, $actions, ['action' => true]),
                ];
            }, $columns),
            'rows' => self::rows($initial === null ? self::SKELETON_ROWS : count($initial['rows'])),
        ]);
    }

    /**
     * Buttons as they will look, that cannot be used until the component takes their place.
     *
     * @param array $buttons The icon, the text and the style of each one.
     * @return string HTML.
     */
    private static function buttons(array $buttons): string {
        global $OUTPUT;

        return self::skeleton('buttons', ['buttons' => array_map(fn(array $button): array => [
            'icon' => $OUTPUT->pix_icon($button[0], '', 'core'),
            'label' => $button[1],
            'style' => $button[2],
        ], $buttons)]);
    }

    /**
     * The rows of a skeleton: one for each row of the first page, at least one and at most a page.
     *
     * @param int $count Rows of the first page.
     * @return array Context of the rows.
     */
    private static function rows(int $count): array {
        return array_fill(0, max(1, min(self::SKELETON_ROWS, $count)), ['row' => true]);
    }

    /**
     * Draws a skeleton without the spaces between its tags, as it also travels in the properties of its component.
     *
     * @param string $name Name of the template in local_delegateaccount/skeleton.
     * @param array $context Its context.
     * @return string HTML.
     */
    private static function skeleton(string $name, array $context): string {
        global $OUTPUT;

        $html = $OUTPUT->render_from_template('local_delegateaccount/skeleton/' . $name, $context);

        return trim(preg_replace('/>\s+</', '><', $html));
    }
}
