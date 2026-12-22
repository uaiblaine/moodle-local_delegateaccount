import m from"./FilterMenu";import d from"../hooks/useText";import{jsx as o,jsxs as y}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The menu of the statuses of a list, where several can be chosen.
 *
 * @module     local_delegateaccount/components/StatusMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function g({statuses:t,chosen:i,counts:s={},onChange:l}){const p=d(),a=i.split(",").filter(Boolean),c=n=>l(t.filter(({key:e})=>a.includes(e)!==(e===n)).map(({key:e})=>e).join(",")),r=p("core:status"),u=t.filter(({key:n})=>a.includes(n)).map(n=>n.label).join(", ");return o(m,{name:"status",label:r,value:u,onClear:()=>l(""),children:({id:n})=>o("span",{id:n,"data-region":"menu",role:"group","aria-label":r,children:t.map(e=>y("label",{className:"dropdown-item",htmlFor:`${n}-${e.key}`,children:[o("input",{type:"checkbox",className:"form-check-input",id:`${n}-${e.key}`,"data-status":e.key,checked:a.includes(e.key),onChange:()=>c(e.key)}),o("span",{"data-region":"menu-option",children:e.label}),o("span",{className:"badge rounded-pill text-bg-secondary",children:s[e.key]})]},e.key))})})}export{g as default};
