import{useImperativeHandle as g,useRef as y}from"react";import x from"./Empty";import N from"./Icon";import{describeError as E}from"../common/feedback";import R from"../hooks/useFitHeight";import T from"../hooks/useText";import{jsx as e,jsxs as l}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The box of a list, as tall as the window leaves it: its rows, the empty state, or the error that did not let them
 * load, with the way to try again.
 *
 * @module     local_delegateaccount/components/ListBox
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function _({ref:d,region:r="tablewrap",table:m,busy:c,error:o,onRetry:p,isEmpty:b,empty:f,onClear:n,surface:s,children:u}){const t=T(),a=y(null);g(d,()=>a.current,[]),R(a);let i=e("div",{"data-region":"table",children:u});if(o!==null)i=e("div",{"data-region":"error",className:s,children:l("div",{className:"d-flex flex-column align-items-center gap-3 p-3",children:[e("div",{className:"alert alert-danger",role:"alert",children:t("error_loading",E(o))}),l("button",{type:"button",className:"btn btn-outline-secondary btn-sm","data-action":"retry",onClick:p,children:[e(N,{name:"i/reload"})," ",t("try_again")]})]})});else if(b){const v=n?{icon:"i/search",title:t("empty_search_title"),message:t("empty_search_text"),onClear:n}:f;i=e("div",{"data-region":"empty",className:s,children:e(x,{...v})})}return e("div",{ref:a,className:r==="tablewrap"?"table-responsive":void 0,"data-region":r,"data-table":m,"aria-busy":c||void 0,children:i})}export{_ as default};
