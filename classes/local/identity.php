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

namespace local_delegateaccount\local;

/**
 * Which identity fields of a person the current user may see and search, by core's rule.
 *
 * Core shows the fields of "Show user identity" only to holders of moodle/site:viewuseridentity, and leaves out those of
 * "Hide user fields" for a viewer without the capability that shows them ({@see \core_user\fields::get_identity_fields()}).
 * Username counts as an identity field when it is in "Show user identity", as in core's own lists; it is never searched
 * otherwise, since a search that matches a hidden field tells the searcher its value one fragment at a time.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class identity {
    /** The identity fields of the user table the plugin's lists can show or search. */
    private const FIELDS = ['username', 'email', 'idnumber'];

    /**
     * The fields of self::FIELDS a search of the current user may match, besides the full name.
     *
     * The same fields as visible_fields(): core's user searches match the identity fields the searcher sees and no other
     * ({@see users_search_sql()}).
     *
     * @param \context $context Context the people are listed in.
     * @return string[] Field names of the user table, in the order of self::FIELDS.
     */
    public static function search_fields(\context $context): array {
        return self::visible_fields($context);
    }

    /**
     * The fields of self::FIELDS the current user may see of other people.
     *
     * @param \context $context Context the people are shown in.
     * @return string[] Field names of the user table, in the order of self::FIELDS.
     */
    public static function visible_fields(\context $context): array {
        return array_values(array_intersect(self::FIELDS, \core_user\fields::get_identity_fields($context, false)));
    }
}
