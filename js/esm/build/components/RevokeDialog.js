import m from"./ConfirmDialog";import f from"../hooks/useText";import{revokeDelegations as l}from"../repository";import{jsx as _}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Asks before revoking delegations, and revokes them.
 *
 * @module     local_delegateaccount/components/RevokeDialog
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function v({ids:e,onRevoked:n,onClose:r}){const o=f(),t=e.length===1;return _(m,{onClose:r,title:t?o("revoke_confirm_title_one"):o("revoke_confirm_title",e.length),message:o("revoke_confirm_text"),button:t?o("revoke_confirm_button_one"):o("revoke_confirm_button",e.length),onConfirm:async()=>{const{revokedcount:i}=await l(e);await n(i)}})}export{v as default};
