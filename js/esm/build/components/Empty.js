import n from"./Icon";import m from"../hooks/useText";import{jsx as t,jsxs as a}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The empty state of a list: the one of the first time, or the one of a search or a filter, with the way to clear them.
 *
 * @module     local_delegateaccount/components/Empty
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function c({icon:o,title:s,message:i,onClear:e}){const l=m();return a("div",{className:"d-flex flex-column align-items-center text-center gap-2 p-5",children:[t("span",{className:`icon-box p-3${e?" text-info":""}`,children:t(n,{name:o})}),t("h3",{className:"h6 fw-bold mb-0",children:s}),t("p",{className:"text-muted mb-0",children:i}),e&&a("button",{type:"button",className:"btn btn-outline-secondary mt-2","data-action":"clearfilters",onClick:e,children:[t(n,{name:"i/reload"})," ",l("clear_filters")]})]})}export{c as default};
