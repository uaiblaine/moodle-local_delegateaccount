import{useEffect as r,useRef as v}from"react";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * An event of the document, heard while a component is on the page.
 *
 * @module     local_delegateaccount/hooks/useDocumentEvent
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function c(e,t){const n=v(t);r(()=>{n.current=t}),r(()=>{const o=u=>n.current(u);return document.addEventListener(e,o),()=>document.removeEventListener(e,o)},[e])}export{c as default};
