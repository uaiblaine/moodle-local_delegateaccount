import{jsx as i}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The picture of a person.
 *
 * @module     local_delegateaccount/components/Avatar
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function r({user:a,size:e=35}){return a.hasimage?i("img",{src:a.imageurl,className:"userpicture",width:e,height:e,alt:""}):i("span",{className:`userinitials size-${e}`,"aria-hidden":"true",children:a.initials})}export{r as default};
