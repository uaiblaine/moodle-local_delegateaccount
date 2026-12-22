import{useId as d,useRef as m,useState as g}from"react";import v from"./OptionList";import{Fragment as D,jsx as r,jsxs as O}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A select that opens the list of the design system.
 *
 * @module     local_delegateaccount/components/SelectMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function w({id:u,options:i,value:n,label:p,className:f="",region:c,onChange:s}){const o=m(null),a=d(),[t,l]=g(!1);return O(D,{children:[r("select",{ref:o,id:u,className:`form-select ${f}`.trim(),value:n,"data-region":c,"aria-expanded":t,"aria-controls":t?a:void 0,onChange:e=>s(e.target.value),onMouseDown:e=>{e.preventDefault(),o.current?.focus(),l(!t)},onKeyDown:e=>{["Enter"," ","ArrowDown","ArrowUp"].includes(e.key)&&(e.preventDefault(),l(!0))},children:i.map(e=>r("option",{value:e.value,children:e.label},e.value))}),t&&r(v,{id:a,control:o,options:i,value:n,label:p,onClose:()=>l(!1),onChoose:e=>{e!==n&&s(e)}})]})}export{w as default};
