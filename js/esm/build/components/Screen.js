import{Suspense as r,useEffect as s}from"react";import{installTips as c}from"../common/tips";import{Icons as l}from"./Icon";import{jsx as e}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * What every screen of the plugin needs around it: its icons, and its skeleton while its texts are read.
 *
 * @module     local_delegateaccount/components/Screen
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const p={display:"contents"};function a({icons:t,placeholder:o="",children:n}){return s(c,[]),e(l,{value:t,children:e(r,{fallback:o?e("div",{style:p,dangerouslySetInnerHTML:{__html:o}}):null,children:n})})}export{a as default};
