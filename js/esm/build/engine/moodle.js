import{requireAsync as m}from"@moodle/lms/core/amd";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Typed adapters for the parts of Moodle that have no native ESM module yet: its toasts and the dialogs of its forms. The
 * forms that create and edit delegations stay Moodle forms, as the design system asks.
 *
 * @module     local_delegateaccount/engine/moodle
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const r=async e=>{const o=await m(e);return typeof o=="object"&&o!==null&&"default"in o?o.default:o},u=async(e,o="success")=>{await(await r("core/toast")).add(e,{type:o,closeButton:!0})},g=e=>e!==null&&typeof e=="object"&&e.errorcode==="error_weakensite",f=e=>e instanceof Error?e.message:e!==null&&typeof e=="object"&&"message"in e?String(e.message):String(e),c=e=>{const o=window.matchMedia("(max-width: 575.98px)").matches;e.querySelectorAll(".fdate_selector, .fdate_time_selector").forEach(t=>{t.classList.toggle("flex-wrap",o),t.classList.toggle("flex-nowrap",!o),Array.from(t.children).forEach(s=>{s.classList.remove("mx-1","mx-2","ms-1","ms-2","me-1","me-2")})})},w=async(e,o,t,s,i)=>{const l=await r("core_form/modalform"),n=new l({modalConfig:{title:t,large:!0},formClass:e,args:o,returnFocus:s});n.addEventListener(n.events.LOADED,()=>{const a=n.modal.getRoot()[0];c(a)}),n.addEventListener(n.events.FORM_SUBMITTED,a=>i(a.detail||{})),await n.show()};export{f as describeError,g as needsWeakenConfirmation,w as openForm,u as toast};
