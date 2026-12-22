import{useState as c}from"react";import r from"./Dialog";import d from"./SourcePicker";import u from"../hooks/useText";import{Fragment as m,jsx as o,jsxs as p}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The dialog that chooses one delegation to copy its session permissions from.
 *
 * @module     local_delegateaccount/components/CopyDialog
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function s({exclude:i,onChoose:a,onClose:e}){const n=u(),[t,l]=c(null);return o(r,{title:n("copy_from_delegation"),onClose:e,footer:p(m,{children:[o("button",{type:"button",className:"btn btn-secondary","data-action":"cancel",onClick:e,children:n("core:cancel")}),o("button",{type:"button",className:"btn btn-primary","data-action":"save",disabled:t===null,onClick:()=>{t&&(e(),a(t))},children:n("bulk_mode_copy")})]}),children:o("div",{"data-region":"bulk",children:o("div",{"data-region":"copy",children:o(d,{chosen:t?.id??0,exclude:i,onChoose:l})})})})}export{s as default};
