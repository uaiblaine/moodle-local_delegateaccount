import{requireAsync as a}from"@moodle/lms/core/amd";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Loads the modules of Moodle that are still AMD.
 *
 * @module     local_delegateaccount/common/amd
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const r=async e=>{const t=await a(e);return typeof t=="object"&&t!==null&&"default"in t?t.default:t};export{r as loadAmd};
