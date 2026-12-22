import{useId as b,useRef as g}from"react";import i from"./Icon";import h from"../hooks/useText";import{jsx as e,jsxs as y}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The search of a list.
 *
 * @module     local_delegateaccount/components/SearchBox
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function v({value:o,onChange:n,label:a,placeholder:m=a,className:u="",small:f=!1,id:r,region:d="search"}){const l=h(),s=b(),c=g(null),p=()=>{n(""),c.current?.focus()};return y("div",{className:`position-relative ${u}`.trim(),role:"search","aria-label":a,children:[e(i,{name:"a/search"}),!r&&e("label",{className:"visually-hidden",htmlFor:s,children:a}),e("input",{ref:c,className:`form-control${f?" form-control-sm":""}`,type:"search",id:r??s,value:o,placeholder:m,autoComplete:"off","data-region":d,onChange:t=>n(t.target.value),onKeyDown:t=>{t.key==="Enter"&&t.preventDefault()}}),o!==""&&e("button",{type:"button",className:"btn btn-link btn-icon btn-sm","data-action":"clear-search",title:l("core:clear"),"aria-label":l("core:clear"),onClick:p,children:e(i,{name:"e/cancel"})})]})}export{v as default};
