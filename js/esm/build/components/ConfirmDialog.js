import{useId as w,useState as a}from"react";import x from"./Dialog";import y from"./Icon";import{describeError as D}from"../common/feedback";import E from"../hooks/useText";import{Fragment as P,jsx as t,jsxs as i}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The question asked before an action that takes something away: a small dialog with the tile and what is asked in
 * its title, what is lost and what is kept, Cancel with the focus and the action named in its button. It stays open
 * with the error when the action fails.
 *
 * @module     local_delegateaccount/components/ConfirmDialog
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function I(g){const{title:b,message:f,button:u,tone:s="danger",icon:k="i/risk_xss",acknowledge:o,onConfirm:p,onClose:e}=g,h=E(),r=w(),[c,v]=a(!o),[C,l]=a(!1),[m,d]=a(""),N=async()=>{l(!0),d("");try{await p(),e()}catch(n){d(D(n)),l(!1)}};return i(x,{title:b,size:"sm",initial:'[data-action="cancel"]',onClose:e,tile:t("span",{className:`icon-box text-${s}`,children:t(y,{name:k})}),footer:i(P,{children:[t("button",{type:"button",className:"btn btn-link","data-action":"cancel",onClick:e,children:h("core:cancel")}),t("button",{type:"button",className:`btn btn-${s}`,"data-action":"save",disabled:!c||C,onClick:()=>void N(),children:u})]}),children:[t("p",{className:"mb-0",children:f}),o&&i("div",{className:"form-check mt-3",children:[t("input",{className:"form-check-input",type:"checkbox",id:r,"data-region":"acknowledge",checked:c,onChange:n=>v(n.target.checked)}),t("label",{className:"form-check-label",htmlFor:r,children:o})]}),m&&t("div",{className:"alert alert-danger mt-3",role:"alert",children:m})]})}export{I as default};
