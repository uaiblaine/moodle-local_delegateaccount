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
 * Behat step definitions for local_delegateaccount.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// No MOODLE_INTERNAL check: Behat includes this file before config.php, and the guard would end the whole run silently.

use local_delegateaccount\session_capabilities;

/**
 * Behat step definitions for local_delegateaccount.
 *
 * @package    local_delegateaccount
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_delegateaccount extends behat_base {
    /**
     * Makes the per-page check of every delegated session throw on the next request.
     *
     * Stores, under the current revision, a site-wide override whose permission is not a number: the check reads it from
     * the shared cache and fails with a TypeError, the way a broken read would, and
     * {@see \local_delegateaccount\hook\after_config::check()} must then end the session.
     *
     * @Given /^the delegated session check fails on the next request$/
     */
    public function the_delegated_session_check_fails_on_the_next_request(): void {
        $revision = (string)get_config('local_delegateaccount', session_capabilities::REVISION);
        \cache::make('local_delegateaccount', 'overrides')->set(session_capabilities::SITE, [
            'revision' => $revision,
            'overrides' => ['moodle/user:viewdetails' => 'broken'],
        ]);
    }

    /**
     * Reloads the page of a delegated session that is being ended, and follows the redirect it asks for.
     *
     * The ending traces the failed check with debugging() first. Where debugging messages are displayed (every Behat site),
     * core's redirect() then prints a page with the link instead of sending the header, and this step follows that link,
     * so the next step reads the page the redirect leads to. On a site that displays no debugging messages the header
     * redirects at once and there is no link to follow.
     *
     * @When /^I reload the page of the delegated session that is being ended$/
     */
    public function i_reload_the_page_of_the_delegated_session_that_is_being_ended(): void {
        $this->getSession()->reload();
        $link = $this->getSession()->getPage()->find('xpath', "//a[contains(@href, 'delegatedsessionended=1')]");
        if ($link !== null) {
            $this->getSession()->visit($link->getAttribute('href'));
        }
    }
}
