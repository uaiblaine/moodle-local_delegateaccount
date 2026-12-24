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
 * Library functions for the local_delegateaccount plugin.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Imports the guided tours shipped in the plugin's tours folder into Moodle's User Tours.
 *
 * The texts of the tours are references to this plugin's language strings (`identifier,component`), which User Tours
 * resolves in the language of each user. A tour is left untouched when one with the same name already exists, either as
 * the reference or as the English text that earlier versions stored, so tours that administrators edited, renamed or
 * disabled are never overwritten and running this twice creates no duplicates.
 *
 * @return int Number of tours imported.
 */
function local_delegateaccount_import_tours(): int {
    global $DB;

    if (!class_exists(\tool_usertours\manager::class)) {
        return 0;
    }

    $imported = 0;
    foreach (glob(__DIR__ . '/tours/*.json') as $file) {
        $json = file_get_contents($file);
        $tour = json_decode($json);
        if (!is_object($tour) || empty($tour->name) || empty($tour->steps)) {
            debugging('Skipping invalid tour file ' . basename($file), DEBUG_DEVELOPER);
            continue;
        }

        $names = [$tour->name];
        if (
            preg_match('/^([a-zA-Z][a-zA-Z0-9_]*),local_delegateaccount$/', $tour->name, $matches)
            && get_string_manager()->string_exists($matches[1], 'local_delegateaccount')
        ) {
            $names[] = get_string_manager()->get_string($matches[1], 'local_delegateaccount', null, 'en');
        }
        [$insql, $params] = $DB->get_in_or_equal($names);
        if ($DB->record_exists_select('tool_usertours_tours', 'name ' . $insql, $params)) {
            continue;
        }

        \tool_usertours\manager::import_tour_from_json($json);
        $imported++;
    }

    return $imported;
}

/**
 * Fingerprints of the texts the guided tours had when they were fixed English text, from version 1.1.0.
 *
 * A tour still has exactly these texts when nobody edited it, which is what allows the upgrade to move it to language strings.
 *
 * @return array<string, string> Fingerprint of each tour, indexed by the identifier of the string that names it.
 */
function local_delegateaccount_legacy_tour_fingerprints(): array {
    return [
        'tour_use_name' => '95460f0d87e609d404310ef5918e2b3f',
        'tour_my_name' => '22c8e577b0b3ed512752b5e3931585e9',
    ];
}

/**
 * Fingerprint of the texts of a tour, used to tell whether an administrator edited it.
 *
 * @param string $name Name of the tour.
 * @param string $description Description of the tour.
 * @param array $steps Title and content of each step, in the order of the tour, as [title, content].
 * @return string Fingerprint.
 */
function local_delegateaccount_tour_fingerprint(string $name, string $description, array $steps): string {
    return md5(json_encode([$name, $description, array_values($steps)]));
}

/**
 * Moves the guided tours that earlier versions imported as fixed English text to language strings.
 *
 * Only a tour whose name and texts are still the ones shipped is changed, and it is changed where it is, so its identifier,
 * whether it is enabled and what each person has already seen of it are kept. A tour that an administrator edited, or
 * that was deleted, is left as it is, and no tour is created.
 *
 * @return int Number of tours moved to language strings.
 */
function local_delegateaccount_update_tours(): int {
    global $DB;

    if (!class_exists(\tool_usertours\manager::class)) {
        return 0;
    }

    $legacy = local_delegateaccount_legacy_tour_fingerprints();

    // The tours of the plugin that earlier versions imported, by the English name they were given.
    $shipped = [];
    foreach (glob(__DIR__ . '/tours/*.json') as $file) {
        $tour = json_decode(file_get_contents($file));
        if (
            !is_object($tour) || empty($tour->steps)
            || !preg_match('/^([a-zA-Z][a-zA-Z0-9_]*),local_delegateaccount$/', (string)($tour->name ?? ''), $matches)
            || !isset($legacy[$matches[1]])
        ) {
            continue;
        }
        $english = get_string_manager()->get_string($matches[1], 'local_delegateaccount', null, 'en');
        $steps = $tour->steps;
        usort($steps, fn(\stdClass $a, \stdClass $b): int => (int)$a->sortorder <=> (int)$b->sortorder);
        $shipped[$english] = ['key' => $matches[1], 'tour' => $tour, 'steps' => $steps];
    }
    if (!$shipped) {
        return 0;
    }

    // The tours and the steps that may be one of them, in two queries for all of them.
    $records = $DB->get_records_list('tool_usertours_tours', 'name', array_keys($shipped), 'id ASC');
    $stored = [];
    if ($records) {
        $steprecords = $DB->get_records_list('tool_usertours_steps', 'tourid', array_keys($records), 'sortorder ASC, id ASC');
        foreach ($steprecords as $step) {
            $stored[$step->tourid][] = $step;
        }
    }

    $updated = 0;
    foreach ($records as $record) {
        // A case-insensitive collation (MariaDB, MySQL) also returns a tour whose name differs by case only, which no
        // shipped tour has: it was renamed, so it is left as it is.
        if (!isset($shipped[$record->name])) {
            continue;
        }
        $ship = $shipped[$record->name];
        $tour = $ship['tour'];
        $steps = $ship['steps'];
        $current = $stored[$record->id] ?? [];
        $fingerprint = local_delegateaccount_tour_fingerprint(
            $record->name,
            $record->description,
            array_map(fn(\stdClass $step): array => [$step->title, $step->content], $current)
        );
        if (count($current) !== count($steps) || $fingerprint !== $legacy[$ship['key']]) {
            continue;
        }

        \tool_usertours\tour::instance($record->id)->set_name($tour->name)->set_description($tour->description)->persist();
        foreach ($current as $index => $step) {
            \tool_usertours\step::instance($step->id)
                ->set_title($steps[$index]->title)
                ->set_content($steps[$index]->content, (int)$steps[$index]->contentformat)
                ->persist();
        }
        $updated++;
    }

    return $updated;
}

/**
 * Applies the overrides of a delegated session again before each external function, then lets core run it.
 *
 * Core's AJAX service runs several functions in one request. One of them that marks the session's account or a context
 * dirty (an unenrolment, a role change) makes the next capability check reload the access data from the database, which
 * drops the overrides, the Prohibits of {@see \local_delegateaccount\session_capabilities::ALWAYS_PROHIBITED} included,
 * for the rest of the request. Core calls this after the parameters are validated and before the function runs, so
 * apply() reloads what is dirty now and then applies the overrides again. A function that marks the account dirty and
 * checks a capability after it, within its own run, is not covered: core offers no point between the two.
 *
 * @param \stdClass $function Description of the external function, from external_api::external_function_info().
 * @param array $params Its validated parameters.
 * @return false Core runs the function itself.
 */
function local_delegateaccount_override_webservice_execution($function, $params) {
    if (\local_delegateaccount\session_capabilities::is_delegated_session()) {
        \local_delegateaccount\session_capabilities::apply();
    }

    return false;
}

/**
 * Applies the overrides of a delegated session again once core has let the account into a course.
 *
 * Inside require_login() core may give the account the guest role of a course with guest access: it writes the role into the
 * access data of the session with no event, so a Prevent, which is set on each role the account has, would miss it until the
 * next request. Core calls this at the end of require_login(), and so for validate_context() of a course or an activity too.
 */
function local_delegateaccount_after_require_login() {
    \local_delegateaccount\session_capabilities::refresh();
}
