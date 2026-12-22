import{notifyDelegationsChanged as n}from"./events";import{toast as s}from"./feedback";import{openForm as i}from"./forms";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The forms that create delegations and that change their period.
 *
 * @module     local_delegateaccount/common/delegations
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const l=async({message:e,type:o})=>{e&&await s(e,o)},p=(e,o,t)=>i("local_delegateaccount\\form\\assign_dynamic_form",{realuserid:e},t("create_delegations"),o,r=>{n(),l(r)}),f=(e,o,t,r,m)=>i("local_delegateaccount\\form\\bulk_edit_dynamic_form",{realuserid:e,delegationids:o.join(",")},r(o.length===1?"edit_period":"edit_selected_delegations"),t,m);export{p as openCreate,f as openPeriod,l as showResult};
