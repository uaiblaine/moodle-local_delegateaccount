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

/**
 * Upgrade steps for the local_delegateaccount plugin.
 *
 * @package    local_delegateaccount
 * @author     Hector Arrechea <hectorlazaroarrechea@gmail.com>
 * @copyright  2026 Didactika.org
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrades the local_delegateaccount database schema.
 *
 * @param int $oldversion Installed plugin version.
 * @return bool True when the upgrade completes.
 */
function xmldb_local_delegateaccount_upgrade(int $oldversion): bool {
    global $DB;

    $dbman = $DB->get_manager();
    $table = new xmldb_table('local_delegateaccount');

    if ($oldversion < 2026082100) {
        $fields = [
            new xmldb_field('timestart', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'usercreated'),
            new xmldb_field('timeend', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timestart'),
            new xmldb_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timeend'),
            new xmldb_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timemodified'),
            new xmldb_field('timerevoked', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'usermodified'),
            new xmldb_field('userrevoked', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timerevoked'),
            new xmldb_field('activekey', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'userrevoked'),
            new xmldb_field('notificationmode', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'site', 'activekey'),
            new xmldb_field('timenotified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'notificationmode'),
        ];

        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        $DB->execute('UPDATE {local_delegateaccount} SET timestart = timecreated WHERE timestart = 0');
        $DB->execute('UPDATE {local_delegateaccount} SET timemodified = timecreated WHERE timemodified = 0');
        $DB->execute('UPDATE {local_delegateaccount} SET usermodified = usercreated WHERE usermodified = 0');

        $legacyindex = new xmldb_index('real_delegated_unique', XMLDB_INDEX_UNIQUE, ['realuserid', 'delegateduserid']);
        if ($dbman->index_exists($table, $legacyindex)) {
            $dbman->drop_index($table, $legacyindex);
        }

        $indexes = [
            new xmldb_index(
                'real_delegated_active_unique',
                XMLDB_INDEX_UNIQUE,
                ['realuserid', 'delegateduserid', 'activekey']
            ),
            new xmldb_index('realuser_active', XMLDB_INDEX_NOTUNIQUE, ['realuserid', 'activekey']),
            new xmldb_index('delegated_active', XMLDB_INDEX_NOTUNIQUE, ['delegateduserid', 'activekey']),
            new xmldb_index('lifecycle', XMLDB_INDEX_NOTUNIQUE, ['activekey', 'timestart', 'timeend']),
        ];

        foreach ($indexes as $index) {
            if (!$dbman->index_exists($table, $index)) {
                $dbman->add_index($table, $index);
            }
        }

        upgrade_plugin_savepoint(true, 2026082100, 'local', 'delegateaccount');
    }

    if ($oldversion < 2026100800) {
        // Only 'always' and 'never' are stored now. Delegations saved with 'site' were notified.
        $DB->set_field('local_delegateaccount', 'notificationmode', 'always', ['notificationmode' => 'site']);
        $field = new xmldb_field('notificationmode', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'always', 'activekey');
        $dbman->change_field_default($table, $field);

        upgrade_plugin_savepoint(true, 2026100800, 'local', 'delegateaccount');
    }

    if ($oldversion < 2026110500) {
        // Adds the guided tours to sites that installed the plugin before they existed.
        require_once(__DIR__ . '/../lib.php');
        local_delegateaccount_import_tours();

        upgrade_plugin_savepoint(true, 2026110500, 'local', 'delegateaccount');
    }

    if ($oldversion < 2026110600) {
        // Permission overrides of delegated sessions, for the whole site (delegation zero) and for each delegation.
        $caps = new xmldb_table('local_delegateaccount_caps');
        $caps->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $caps->add_field('delegationid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $caps->add_field('capability', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL);
        $caps->add_field('permission', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $caps->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $caps->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $caps->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $caps->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $caps->add_index('delegation_capability', XMLDB_INDEX_UNIQUE, ['delegationid', 'capability']);
        $caps->add_index('capability', XMLDB_INDEX_NOTUNIQUE, ['capability']);
        if (!$dbman->table_exists($caps)) {
            $dbman->create_table($caps);
        }

        // The first version of the restrictions kept them in a setting, as JSON. They become site overrides.
        $saved = get_config('local_delegateaccount', 'sessioncapabilities');
        $decoded = $saved === false ? [] : json_decode($saved, true);
        $now = time();
        foreach (is_array($decoded) ? $decoded : [] as $capability => $permission) {
            if (
                in_array((int)$permission, [CAP_ALLOW, CAP_PREVENT, CAP_PROHIBIT], true) &&
                $DB->record_exists('capabilities', ['name' => $capability]) &&
                !$DB->record_exists('local_delegateaccount_caps', ['delegationid' => 0, 'capability' => $capability])
            ) {
                $DB->insert_record('local_delegateaccount_caps', (object)[
                    'delegationid' => 0,
                    'capability' => $capability,
                    'permission' => (int)$permission,
                    'timemodified' => $now,
                    'usermodified' => 0,
                ]);
            }
        }
        unset_config('sessioncapabilities', 'local_delegateaccount');

        upgrade_plugin_savepoint(true, 2026110600, 'local', 'delegateaccount');
    }

    // The next two steps have the same versions on every branch of the plugin, so a site that moves to another Moodle version
    // runs each of them once.
    if ($oldversion < 2026110701) {
        // The guided tours imported by earlier versions are fixed English text; the ones nobody edited move to language strings.
        require_once(__DIR__ . '/../lib.php');
        local_delegateaccount_update_tours();

        upgrade_plugin_savepoint(true, 2026110701, 'local', 'delegateaccount');
    }

    if ($oldversion < 2026111104) {
        // The mark of a delegated session moved from the session to the user of the session. The sessions that are open through a
        // delegation do not carry the new mark, so they end here and their people open their accounts again.
        // The sessions are only kept in a table by a later version; until then, the next request of each session ends it, since
        // end_invalid_delegated_session() treats the old mark in $SESSION as invalid.
        if ($dbman->table_exists('local_delegateaccount_sess')) {
            \local_delegateaccount\manager::end_sessions(array_map('intval', $DB->get_fieldset('local_delegateaccount', 'id')));
        }

        upgrade_plugin_savepoint(true, 2026111104, 'local', 'delegateaccount');
    }

    if ($oldversion < 2026121101) {
        // The sessions open through each delegation move from a cache, which a purge of the caches empties, to a table. The
        // sessions that are open now are added to it by their next request. Upstream numbers this step 2026121003, the
        // version this line already had: a site of this line would skip it, so it runs here, and runs harmlessly again on a
        // site that comes from upstream.
        $sessions = new xmldb_table('local_delegateaccount_sess');
        $sessions->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $sessions->add_field('delegationid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $sessions->add_field('sid', XMLDB_TYPE_CHAR, '128', null, XMLDB_NOTNULL);
        $sessions->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $sessions->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $sessions->add_key('delegationid', XMLDB_KEY_FOREIGN, ['delegationid'], 'local_delegateaccount', ['id']);
        $sessions->add_index('sid', XMLDB_INDEX_NOTUNIQUE, ['sid']);
        if (!$dbman->table_exists($sessions)) {
            $dbman->create_table($sessions);
        }

        // Delegations still open that name an account deleted before the plugin handled deletions are revoked, and their
        // overrides go, as manager::revoke_delegations_of_deleted_user() does for an account deleted now.
        $ids = array_map('intval', $DB->get_fieldset_sql(
            "SELECT da.id
               FROM {local_delegateaccount} da
              WHERE da.activekey = 0
                AND (EXISTS (SELECT 1 FROM {user} ru WHERE ru.id = da.realuserid AND ru.deleted = 1)
                     OR EXISTS (SELECT 1 FROM {user} tu WHERE tu.id = da.delegateduserid AND tu.deleted = 1))"
        ));
        $now = time();
        foreach (array_chunk($ids, 500) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'delegation');
            $DB->execute(
                "UPDATE {local_delegateaccount}
                    SET activekey = id, timerevoked = :timerevoked, timemodified = :timemodified
                  WHERE id $insql",
                $params + ['timerevoked' => $now, 'timemodified' => $now]
            );
            $DB->delete_records_select('local_delegateaccount_caps', "delegationid $insql", $params);
        }

        upgrade_plugin_savepoint(true, 2026121101, 'local', 'delegateaccount');
    }

    return true;
}
