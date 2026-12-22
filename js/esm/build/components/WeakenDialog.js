import t from"./ConfirmDialog";import r from"../hooks/useText";import{jsx as m}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The second confirmation asked before lifting restrictions of the site for some delegations, with a box to tick.
 *
 * @module     local_delegateaccount/components/WeakenDialog
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function a({message:e,onConfirm:n,onClose:i}){const o=r();return m(t,{tone:"warning",icon:"i/warning",title:o("weaken_title"),message:e,button:o("weaken_confirm"),acknowledge:o("weaken_acknowledge"),onConfirm:n,onClose:i})}export{a as default};
