import r from"./Icon";import s from"../hooks/useText";import{jsx as t,jsxs as d}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The floating bar of a selection: how many rows are chosen, the way to choose every row that matches, what to do
 * with them and a button that clears the choice.
 *
 * @module     local_delegateaccount/components/FloatBar
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function b({count:a,total:l,label:o,onAll:n,onClear:c,children:i}){const e=s();return a===0?null:d("div",{className:"card",role:"region","aria-label":o,"data-region":"floatbar",children:[t("span",{className:"fw-semibold text-nowrap",role:"status","data-region":"selectedcount",children:e("selected_count",a)}),n&&t("button",{type:"button",className:"btn btn-link btn-sm","data-action":"selectall",onClick:n,children:e("select_all_matching",l)}),t("div",{className:"d-flex flex-wrap gap-2",children:i}),t("button",{type:"button",className:"btn btn-link btn-icon btn-sm","data-action":"clearselection",title:e("clear_selection"),"aria-label":e("clear_selection"),onClick:c,children:t(r,{name:"e/cancel"})})]})}export{b as default};
