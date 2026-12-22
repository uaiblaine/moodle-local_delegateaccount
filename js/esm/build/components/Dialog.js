import{useEffect as N,useId as g,useRef as i}from"react";import{createPortal as E}from"react-dom";import h from"../hooks/useText";import{Fragment as T,jsx as o,jsxs as d}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A dialog with the markup of the ones of Moodle: the focus enters, stays inside and goes back to where it was on
 * closing, and Escape closes it.
 *
 * @module     local_delegateaccount/components/Dialog
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const L='a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex="0"]';function k({title:n,tile:c,size:r="lg",initial:m=".modal-body input, .modal-footer button",footer:u,onClose:a,children:b}){const f=h(),l=i(null),s=g(),y=i(m);return N(()=>{const e=document.activeElement,t=document.body.classList.contains("modal-open");return document.body.classList.add("modal-open"),l.current?.querySelector(y.current)?.focus(),()=>{t||document.body.classList.remove("modal-open"),e?.focus()}},[]),E(d(T,{children:[o("div",{ref:l,className:"modal show d-block",role:"dialog","aria-modal":"true","aria-labelledby":s,tabIndex:-1,onKeyDown:e=>{if(e.stopPropagation(),e.key==="Escape")a();else if(e.key==="Tab"){const t=Array.from(l.current?.querySelectorAll(L)??[]),[p,v]=e.shiftKey?[t[0],t.at(-1)]:[t.at(-1),t[0]];document.activeElement===p&&(e.preventDefault(),v?.focus())}},onMouseDown:e=>e.target===e.currentTarget&&a(),children:o("div",{className:`modal-dialog modal-${r} modal-dialog-scrollable`,children:d("div",{className:"modal-content",children:[d("div",{className:"modal-header",children:[c,o("h5",{className:"modal-title",id:s,"data-region":"title",children:n}),o("button",{type:"button",className:"btn-close","data-action":"hide","aria-label":f("core:closebuttontitle"),onClick:a})]}),o("div",{className:"modal-body",children:b}),o("div",{className:"modal-footer",children:u})]})})}),o("div",{className:"modal-backdrop show"})]}),document.body)}export{k as default};
