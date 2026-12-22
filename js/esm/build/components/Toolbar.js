import s from"./Icon";import b from"./SearchBox";import m from"../hooks/useText";import{jsx as e,jsxs as a}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * What is above a list: its search, the menus that filter it and the button that clears them.
 *
 * @module     local_delegateaccount/components/Toolbar
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function f({search:o,onSearch:l,label:r,placeholder:i,filtered:n,onClear:c,children:d}){const t=m();return a("div",{className:"table-toolbar","data-region":"filters",children:[a("div",{className:"table-toolbar-start",children:[e(b,{value:o,onChange:l,label:r,placeholder:i}),d]}),e("div",{className:"table-toolbar-end",children:e("button",{type:"button",className:"btn btn-link btn-icon","data-action":"clearfilters",disabled:!n,title:t("clear_filters"),"aria-label":t("clear_filters"),onClick:c,children:e(s,{name:"i/reload"})})})]})}export{f as default};
