import{useState as c}from"react";import d from"./DelegationList";import m from"./PeopleList";import{Fragment as h,jsx as t,jsxs as i}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The tabs of the management page: the people who may use delegated accounts, the ones who lost the permission and
 * every delegation. Each tab puts its list in the page without loading it again, and only the list of the open tab
 * lives in the page, so the lists never read the filters of one another from the address.
 *
 * @module     local_delegateaccount/ManageTabs
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const g=["search","status","sort","direction","page","perpage"],u=(l,o)=>{const n=new URL(l);g.forEach(r=>n.searchParams.delete(r));const e=new URL(o.url,l).searchParams.get("tab");return e===null?n.searchParams.delete("tab"):n.searchParams.set("tab",e),n};function f({label:l,tabs:o,icons:n}){const[e,r]=c(o.find(({active:a})=>a)??o[0]),p=(a,s)=>{a.preventDefault(),s!==e&&(window.history.replaceState(window.history.state,"",u(window.location.href,s)),r(s))};return i(h,{children:[t("nav",{"aria-label":l,children:t("ul",{className:"nav nav-tabs",role:"tablist",children:o.map(a=>t("li",{className:"nav-item",role:"presentation",children:t("a",{className:`nav-link${a===e?" active":""}`,href:a.url,role:"tab","data-action":"open-tab","data-tab":a.key,"aria-controls":"local-delegateaccount-tabpanel","aria-selected":a===e,onClick:s=>p(s,a),children:t("span",{children:a.label})})},a.key))})}),i("div",{id:"local-delegateaccount-tabpanel",className:"d-grid gap-3",role:"tabpanel","data-region":"tabpanel",children:[i("p",{className:"text-muted mb-0",children:[e.description," ",t("span",{dangerouslySetInnerHTML:{__html:e.helpicon}})]}),e.people&&t(m,{icons:n,...e.people}),e.delegations&&t(d,{icons:n,...e.delegations})]},e.key)]})}export{f as default,u as tabAddress};
