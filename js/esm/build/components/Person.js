import o from"./Avatar";import{jsx as e,jsxs as n}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A person in a row.
 *
 * @module     local_delegateaccount/components/Person
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function p({user:s,size:r}){const{fullname:a,email:t,url:l,linklabel:m}=s;return n("span",{className:"d-flex align-items-center gap-3",children:[e(o,{user:s,size:r}),n("span",{className:"d-flex flex-column",children:[l?e("a",{className:"fw-bold text-truncate",href:l,title:m||a,children:a}):e("span",{className:"fw-bold text-truncate",title:a,children:a}),t&&e("span",{className:"small fw-normal text-muted text-truncate",title:t,children:t})]})]})}export{p as default};
