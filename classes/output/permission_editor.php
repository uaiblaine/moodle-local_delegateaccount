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

use local_delegateaccount\session_capabilities;

/**
 * The permission editor: every capability of the site with Not set, Allow, Prevent and Prohibit, searchable, filtered and
 * paged, and a floating bar that saves what changed. It is the React component local_delegateaccount/PermissionEditor.
 *
 * It edits the overrides of the whole site, in its tab of the settings page, or the overrides of one delegation.
 *
 * @package    local_delegateaccount
 * @copyright  2026 Didactika.org
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class permission_editor extends component {
    /**
     * Creates the editor.
     *
     * @param int $delegationid Delegation whose overrides are edited, or session_capabilities::SITE.
     */
    public function __construct(int $delegationid) {
        global $DB;

        $site = $delegationid === session_capabilities::SITE;
        // Moodle gives a site administrator every capability, whatever the overrides say: the editor says so.
        $delegateduserid = $site ? false : $DB->get_field('local_delegateaccount', 'delegateduserid', ['id' => $delegationid]);
        parent::__construct('PermissionEditor', [
            'id' => 'lda-permissions-' . random_string(10),
            'delegationid' => $delegationid,
            'site' => $site,
            'targetisadmin' => $delegateduserid !== false && is_siteadmin((int)$delegateduserid),
        ]);
    }
}
