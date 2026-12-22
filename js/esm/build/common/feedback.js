import{loadAmd as n}from"./amd";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * What the screens say after an action: the toast of its result, and the words of a failure.
 *
 * @module     local_delegateaccount/common/feedback
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const a=async(e,o="success")=>{await(await n("core/toast")).add(e,{type:o,closeButton:!0})},i=e=>e!==null&&typeof e=="object"&&"message"in e?String(e.message):String(e),c=e=>e!==null&&typeof e=="object"&&"errorcode"in e&&e.errorcode==="error_weakensite";export{i as describeError,c as needsWeakenConfirmation,a as toast};
