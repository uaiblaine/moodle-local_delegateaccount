import{createContext as r,createElement as o,useContext as a,useMemo as c}from"react";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A Moodle icon. The theme decides how its icons are drawn and only the server can ask it, so each icon comes drawn
 * from there and is written here as an element, without a wrapper that would change how it is laid out.
 *
 * @module     local_delegateaccount/components/Icon
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const m=r({}),l=n=>{const t=document.createElement("template");t.innerHTML=n;const e=t.content.firstElementChild;return e?o(e.localName,{className:e.className,"aria-hidden":!0,...e instanceof HTMLImageElement?{src:e.src,alt:""}:{},...e.innerHTML?{dangerouslySetInnerHTML:{__html:e.innerHTML}}:{}}):null};function s({name:n}){const t=a(m)[n]??"";return c(()=>l(t),[t])}export{m as Icons,s as default};
