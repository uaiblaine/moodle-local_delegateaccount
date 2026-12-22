import{useRef as m}from"react";import{jsx as u}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The segmented control that chooses the permission of a capability: a radio group, which the arrow keys move through.
 *
 * @module     local_delegateaccount/components/PermissionOptions
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const b={ArrowRight:1,ArrowDown:1,ArrowLeft:-1,ArrowUp:-1};function p({label:c,options:o,value:s,onChange:i}){const l=m(null);return u("span",{ref:l,className:"btn-group",role:"radiogroup","aria-label":c,onKeyDown:e=>{const t=b[e.key];if(!t)return;e.preventDefault();const n=o.filter(({disabled:a})=>!a),d=n.findIndex(a=>a.value===s),r=n[(d+t+n.length)%n.length];r&&(l.current?.querySelector(`[data-permission="${r.value}"]`)?.focus(),i(r.value))},children:o.map(e=>{const t=e.value===s;return u("button",{type:"button",role:"radio","data-permission":e.value,"data-tone":e.tone,className:`btn btn-sm btn-outline-${t?`${e.tone} active`:"secondary"}`,"aria-checked":t,tabIndex:t?0:-1,disabled:e.disabled,title:e.hint,onClick:()=>i(e.value),children:e.label},e.value)})})}export{p as default};
