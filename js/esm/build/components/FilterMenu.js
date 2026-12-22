import{useEffect as k,useId as M,useRef as b,useState as x}from"react";import O from"./Icon";import R from"../hooks/useText";import{jsx as s,jsxs as w}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A menu that filters a list: a button with the shape of a select that opens its own menu. It closes with a click
 * outside it or with Escape, and once a value is chosen the button says it and a cross that clears it takes the place
 * of its arrow.
 *
 * @module     local_delegateaccount/components/FilterMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function $({name:v,label:n,value:a,popup:E="true",onClear:g,children:y}){const L=R(),i=M(),u=b(null),o=b(null),[e,r]=x(!1),l=()=>{r(!1),o.current?.focus()};k(()=>{if(!e)return;const f=t=>{const p=t.target instanceof Element?t.target:null;!u.current?.contains(p)&&!p?.closest('[data-region="select-menu"]')&&r(!1)},m=t=>{t.key==="Escape"&&(t.preventDefault(),r(!1),o.current?.focus())};return document.addEventListener("pointerdown",f,!0),document.addEventListener("keydown",m),()=>{document.removeEventListener("pointerdown",f,!0),document.removeEventListener("keydown",m)}},[e]);const c=a!=="",d=`${L("core:clear")}: ${n}`;return w("span",{ref:u,"data-region":"select-filter","data-menu":v,children:[s("button",{ref:o,type:"button",className:`form-select${c?" border-primary":""}`,"data-action":"toggle-menu","aria-haspopup":E,"aria-expanded":e,"aria-controls":e?i:void 0,"aria-label":c?`${n}: ${a}`:n,onClick:()=>r(!e),children:a||n}),c&&s("button",{type:"button",className:"btn btn-link","data-action":"clear-menu","data-menu-clear":!0,title:d,"aria-label":d,onClick:()=>{l(),g()},children:s(O,{name:"e/cancel"})}),e&&y({id:i,button:o,close:l})]})}export{$ as default};
