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

namespace local_delegateaccount\hook;

use local_delegateaccount\environment;
use local_delegateaccount\manager;
use local_delegateaccount\session_capabilities;

/**
 * Ends delegated sessions whose delegation stopped being valid while they were open.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class after_config {
    /** URL parameter that asks the login page to explain why a delegated session ended. */
    private const ENDED_PARAM = 'delegatedsessionended';

    /** The check found the session valid, or found no delegated session: the request goes on with the overrides applied. */
    public const PASSED = 'passed';

    /** The delegated session was ended. */
    public const ENDED = 'ended';

    /** The check failed outside a delegated session, or before the plugin is installed: the request goes on. */
    public const SKIPPED = 'skipped';

    /**
     * Verifies the current delegated session on every web request, then applies its permission overrides.
     *
     * A session that is ended is sent to the login page, except in an AJAX request, which just ends: it is logged out, so
     * the request's own login check refuses it.
     *
     * @param \core\hook\after_config $hook Configuration hook.
     */
    public static function execute(\core\hook\after_config $hook): void {
        global $SCRIPT;

        if (CLI_SCRIPT || !environment::installed()) {
            return;
        }

        // The session is closed once it has been ended, so the notice is added on the login page that follows.
        if (!isloggedin() && $SCRIPT === '/login/index.php' && optional_param(self::ENDED_PARAM, false, PARAM_BOOL)) {
            \core\notification::warning(get_string('delegated_session_ended_desc', 'local_delegateaccount'));
            return;
        }

        $outcome = self::check(static function (): bool {
            if (manager::end_invalid_delegated_session()) {
                return true;
            }
            session_capabilities::apply();
            return false;
        });

        // What an open page asks for by itself is not a use of the account.
        if ($outcome === self::PASSED && !AJAX_SCRIPT) {
            manager::record_use();
        }

        if ($outcome === self::ENDED && !AJAX_SCRIPT) {
            redirect(new \moodle_url('/login/index.php', [self::ENDED_PARAM => 1]));
        }
    }

    /**
     * Runs the per-page check of a delegated session and decides what a failure of it means.
     *
     * Inside a delegated session a check that throws ends the session, as an invalid delegation does: going on would run the
     * page with no revocation check and without the overrides, the Prohibits included. A throw lets the request go on only
     * outside a delegated session, or while the plugin has no version recorded yet (it is on disk but not installed, so its
     * tables and capabilities do not exist).
     *
     * @param callable $check Ends the session when it is no longer valid, otherwise applies its overrides; returns whether
     *                        it ended the session.
     * @return string self::PASSED, self::ENDED or self::SKIPPED.
     */
    public static function check(callable $check): string {
        global $USER;

        try {
            return $check() ? self::ENDED : self::PASSED;
        } catch (\Throwable $exception) {
            $trace = 'Delegated session check failed: ' . $exception->getMessage();
            if (
                empty($USER->local_delegateaccount_delegated)
                || !\core\session\manager::is_loggedinas()
                || get_config('local_delegateaccount', 'version') === false
            ) {
                debugging($trace, DEBUG_DEVELOPER);
                return self::SKIPPED;
            }
            // Logged out before anything can be printed: core cannot end a session once output has started, and a
            // debugging message displayed on the page is output.
            require_logout();
            debugging($trace, DEBUG_DEVELOPER);
            return self::ENDED;
        }
    }
}
