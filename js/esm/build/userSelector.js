import{getUserOptions as p}from"./repository";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The source of the user pickers of the forms that create delegations: only the people who may use delegations, and
 * only the accounts that can be delegated to them. Moodle's autocomplete loads it through core/esm, as the transport
 * of the field.
 *
 * @module     local_delegateaccount/userSelector
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const l=t=>t.replace(/[&<>"']/g,e=>`&#${e.charCodeAt(0)};`),m=async(t,e,o,a)=>{const n=document.querySelector(t),c=Number(n?.dataset.realuserid??0),i=n?.dataset.ws||"local_delegateaccount_get_delegated_account_options";try{const r=await p(i,e,c);o(r.map(s=>({...s,label:`<span>${l(s.name)}</span>`})))}catch(r){a(r)}},g=(t,e)=>Array.isArray(e)?e.map(o=>({value:o.id,label:o.label})):e;export{g as processResults,m as transport};
