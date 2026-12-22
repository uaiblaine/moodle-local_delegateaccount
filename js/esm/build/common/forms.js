import E from"@moodle/lms/core/pending";import{loadAmd as c}from"./amd";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The dialogs of the Moodle forms of the plugin, which have no native ESM module yet. The forms that create and edit
 * delegations stay Moodle forms, as the design system asks.
 *
 * @module     local_delegateaccount/common/forms
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const R=["mform","moodle-form-dateselector"],g=500;let m=!1;const f=(r,a)=>{const{events:t,modal:o}=r,d=o.getRoot(),l=o.destroy.bind(o);let s=!1,n=!1,e=0;const i=()=>{s=!0,n&&d.remove()};o.destroy=()=>{s&&!n?l():n||(n=!0,o.hide())},d.on(a,()=>window.Y?.use(...R,()=>{e=window.setTimeout(i,g)})),r.addEventListener(t.SUBMIT_BUTTON_PRESSED,()=>{window.clearTimeout(e),s=!1}),[t.CLIENT_VALIDATION_ERROR,t.FORM_SUBMITTED,t.ERROR].forEach(v=>{r.addEventListener(v,i)})},M=async(r,a,t,o,d)=>{if(m)return;m=!0;const l=new E("local_delegateaccount/forms:open");try{const[s,n]=await Promise.all([c("core_form/modalform"),c("core/modal_events")]),e=new s({modalConfig:{title:t,large:!0},formClass:r,args:a,returnFocus:o});e.addEventListener(e.events.LOADED,()=>f(e,n.bodyRendered)),e.addEventListener(e.events.FORM_SUBMITTED,i=>d(i.detail||{})),await e.show()}finally{m=!1,l.resolve()}};export{M as openForm};
