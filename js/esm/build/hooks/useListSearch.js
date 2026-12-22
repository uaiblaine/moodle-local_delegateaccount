import{useEffect as o,useState as c}from"react";import n from"./useDebounced";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The search of a list, which answers as one types.
 *
 * @module     local_delegateaccount/hooks/useListSearch
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const a=300;function u(r,t){const[e,i]=c(r),s=n(e.trim(),a);return o(()=>t({search:s}),[s,t]),[e,i]}export{u as default};
