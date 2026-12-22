import w from"./PermissionOptions";import{ALLOW as t,INHERIT as d,PERMISSIONS as c,PROHIBIT as I}from"../common/capabilities";import C from"../hooks/useText";import{jsx as n,jsxs as o}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * One capability of the permission editor: its name, its technical name and risks, the permission of the site when
 * the delegation sets none or when the site prohibits it (a Prohibit of the site wins over the delegation), and the
 * control that chooses its permission.
 *
 * @module     local_delegateaccount/components/CapabilityRow
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function T({capability:b,permission:s,changed:f,canedit:g,sitepermission:i,onChange:u}){const e=C(),{name:l,label:p,risks:y,canallow:m}=b,r=s===d||i===I?c.find(({value:a})=>a!==d&&a===i):void 0,x=c.map(({value:a,key:N,tone:h})=>({value:a,tone:h,label:e(N),disabled:!g||a===t&&!m&&s!==t,hint:a===t&&!m?e("cannotallow_hint"):void 0}));return o("li",{className:`list-group-item${f?" list-group-item-primary":""}`,"data-capability":l,children:[o("span",{className:"d-flex flex-column",children:[n("span",{className:"fw-semibold",children:p}),o("span",{className:"d-flex flex-wrap align-items-center gap-1 small text-muted",children:[n("span",{className:"me-1",children:l}),y.map(a=>n("span",{className:"badge badge-soft rounded-pill text-bg-warning",children:e(`core:risk${a}short`)},a)),r&&n("span",{className:"badge badge-soft rounded-pill text-bg-secondary",children:e("perm_site_value",e(r.key))})]})]}),n(w,{label:e("perm_permission_for",p),options:x,value:s,onChange:u})]})}export{T as default};
