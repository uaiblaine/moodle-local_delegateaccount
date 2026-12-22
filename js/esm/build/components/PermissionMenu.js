import b from"./FilterMenu";import y from"../hooks/useText";import{jsx as t,jsxs as u}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The menu that narrows the capabilities by their permission, or to the ones with risks.
 *
 * @module     local_delegateaccount/components/PermissionMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const p=[{key:"overridden",label:"perm_filter_overridden"},{key:"1",label:"permissionallow"},{key:"-1",label:"perm_prevent"},{key:"-1000",label:"permissionprohibit"},{key:"risky",label:"perm_filter_risky"}];function d({chosen:a,count:s,onChange:r}){const i=y(),o=i("perm_filter"),n=p.find(({key:l})=>l===a);return t(b,{name:"permission",label:o,value:n?i(n.label):"",popup:"listbox",onClear:()=>r(""),children:({id:l,close:m})=>t("span",{id:l,"data-region":"menu",role:"listbox","aria-label":o,children:p.map(e=>u("button",{type:"button",className:"dropdown-item",role:"option","data-filter":e.key,"aria-selected":e.key===a,onClick:()=>{m(),r(e.key)},children:[t("span",{"data-region":"menu-option",children:i(e.label)})," ",t("span",{className:"badge rounded-pill text-bg-secondary",children:s(e.key)})]},e.key))})})}export{d as default};
