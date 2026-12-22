import{DEFAULT_PAGE_SIZE as n}from"../common/paging";import{jsx as a,jsxs as l}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The shape of what is loading: bars in the place of the texts of a row.
 *
 * @module     local_delegateaccount/components/Skeleton
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const d=e=>Array.from({length:Math.min(e,n)},(o,s)=>s);function r({width:e=75}){return a("span",{className:`placeholder w-${e}`})}function t(){return l("span",{className:"d-flex flex-column",children:[a("span",{className:"placeholder w-75"}),a("span",{className:"placeholder w-50 small"})]})}function m(){return a("div",{className:"card h-100",children:l("div",{className:"card-body d-flex flex-column gap-3",children:[a(r,{}),a(r,{width:50}),a(r,{width:25})]})})}export{r as Bar,m as CardBars,t as NameBars,d as skeletonRows};
