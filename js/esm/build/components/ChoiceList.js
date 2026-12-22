import{useId as x}from"react";import N from"./SearchBox";import{jsx as e,jsxs as a}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A list to choose from in the dialogs of the session permissions, with its search: the capabilities to change, or
 * the delegation to copy from.
 *
 * @module     local_delegateaccount/components/ChoiceList
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function v(r){const{region:t,label:l,placeholder:c,search:m,onSearch:p,choices:s,empty:d,multiple:h=!1,onChoose:g}=r,o=x();return a("div",{children:[e("label",{className:"form-label",htmlFor:o,children:l}),e(N,{className:"mw-100 mb-2",id:o,label:l,placeholder:c,value:m,onChange:p,region:`${t}-search`}),a("div",{className:"list-group list-group-flush",role:"listbox","aria-multiselectable":h||void 0,"aria-label":l,"data-region":t,children:[s.map(({key:i,title:u,detail:b,selected:f,mark:n})=>a("button",{type:"button",role:"option",className:"list-group-item list-group-item-action","data-action":"choose","aria-selected":f,onClick:()=>g(i),children:[a("span",{className:"d-flex flex-column",children:[e("span",{children:u}),e("span",{className:"small fw-normal text-muted",children:b})]}),n&&e("span",{className:"small fw-semibold text-primary",children:n})]},i)),s.length===0&&e("p",{className:"text-muted text-center p-3 mb-0",role:"status",children:d})]})]})}export{v as default};
