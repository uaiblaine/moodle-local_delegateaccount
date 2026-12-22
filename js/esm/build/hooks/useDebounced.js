import{useEffect as u,useState as i}from"react";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A value that follows another one once it stops changing.
 *
 * @module     local_delegateaccount/hooks/useDebounced
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function s(t,e){const[o,n]=i(t);return u(()=>{const r=window.setTimeout(()=>n(t),e);return()=>window.clearTimeout(r)},[t,e]),o}export{s as default};
