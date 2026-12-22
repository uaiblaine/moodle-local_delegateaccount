/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The period a list is narrowed to: the usual ones, and two days in order.
 *
 * @module     local_delegateaccount/common/period
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const g=["today","week","month","last30"],o=t=>[t.getFullYear(),String(t.getMonth()+1).padStart(2,"0"),String(t.getDate()).padStart(2,"0")].join("-"),p=(t=new Date)=>{const e=s=>o(new Date(t.getFullYear(),t.getMonth(),t.getDate()-s)),n=o(t);return{today:[n,n],week:[e(6),n],month:[o(new Date(t.getFullYear(),t.getMonth(),1)),n],last30:[e(29),n]}},u=(t,e,n,s=new Date)=>{const a=p(s),i=g.filter(r=>a[r][0]===t&&a[r][1]===e);return i.find(r=>r===n)??i[0]},c=(t,e,n)=>t===""||e===""||t<=e?[t,e]:n==="from"?[t,t]:[e,e];export{g as PRESETS,c as orderedDays,u as periodOf,p as periods};
