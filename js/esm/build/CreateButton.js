import{openCreate as n}from"./common/delegations";import a from"./components/Icon";import u from"./components/Screen";import c from"./hooks/useText";import{jsx as o,jsxs as m}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The button that creates delegations, for several people or for one.
 *
 * @module     local_delegateaccount/CreateButton
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function i({realuserid:e}){const t=c();return m("button",{type:"button",className:"btn btn-primary","data-action":"local-delegateaccount-create",onClick:r=>void n(e,r.currentTarget,t),children:[o(a,{name:"t/add"})," ",t("create_delegations")]})}function p({icons:e,placeholder:t,realuserid:r}){return o(u,{icons:e,placeholder:t,children:o(i,{realuserid:r})})}export{p as default};
