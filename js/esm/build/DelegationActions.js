import{useState as u}from"react";import g from"@moodle/lms/core/pending";import{openPeriod as f}from"./common/delegations";import a from"./components/Icon";import b from"./components/RevokeDialog";import v from"./components/Screen";import k from"./hooks/useText";import{jsx as o,jsxs as n}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The actions of the page of one delegation: see its activity, change its period and revoke it. The page is drawn
 * again afterwards, so its details and its history say what changed.
 *
 * @module     local_delegateaccount/DelegationActions
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const l=()=>{const e=new g("local_delegateaccount/DelegationActions:reload");return window.location.reload(),e};function y({delegationid:e,realuserid:i,canupdate:r,canrevoke:d,activityurl:c}){const t=k(),[m,s]=u(!1);return n("div",{className:"d-flex flex-wrap align-items-center gap-2",children:[c&&n("a",{className:"btn btn-outline-secondary",href:c,children:[o(a,{name:"i/log"})," ",t("view_delegated_activity")]}),r&&n("button",{type:"button",className:"btn btn-outline-secondary","data-action":"edit",onClick:p=>void f(i,[e],p.currentTarget,t,l),children:[o(a,{name:"t/edit"})," ",t("edit_period")]}),d&&n("button",{type:"button",className:"btn btn-outline-danger","data-action":"revoke",onClick:()=>s(!0),children:[o(a,{name:"t/delete"})," ",t("revoke")]}),m&&o(b,{ids:[e],onClose:()=>s(!1),onRevoked:()=>void l()})]})}function A({icons:e,placeholder:i,...r}){return o(v,{icons:e,placeholder:i,children:o(y,{...r})})}export{A as default};
