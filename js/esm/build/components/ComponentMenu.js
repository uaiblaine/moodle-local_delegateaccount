import m from"./FilterMenu";import s from"./OptionList";import u from"../hooks/useText";import{jsx as l}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The menu that narrows the capabilities to the ones of a component. A site has many, so its list has a search.
 *
 * @module     local_delegateaccount/components/ComponentMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function c({components:p,chosen:o,onChange:e}){const t=u()("perm_component_all");return l(m,{name:"component",label:t,value:o,popup:"listbox",onClear:()=>e(""),children:({id:r,button:i,close:a})=>l(s,{id:r,control:i,label:t,searchable:!0,value:o,onClose:a,options:p.map(n=>({value:n,label:n})),onChoose:e})})}export{c as default};
