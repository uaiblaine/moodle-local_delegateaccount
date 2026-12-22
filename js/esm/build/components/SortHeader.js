import{jsx as r}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The header of a column that sorts its list.
 *
 * @module     local_delegateaccount/components/SortHeader
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function d({column:t,label:s,sorting:e}){const{sort:i,direction:o,onSort:c}=e,n=i===t;return r("th",{scope:"col","data-sort":t,"aria-sort":n?o==="desc"?"descending":"ascending":void 0,children:r("button",{type:"button",className:"table-sort","data-action":"sort",onClick:()=>c(t,n&&o==="asc"?"desc":"asc"),children:s})})}export{d as default};
