import{useState as s}from"react";import{eventTypes as n}from"./common/events";import a from"./hooks/useDocumentEvent";import{jsx as m}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * How many session permissions a delegation overrides, in its tab. It changes when they are saved in the page.
 *
 * @module     local_delegateaccount/OverridesBadge
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function i({count:r}){const[e,t]=s(r);return a(n.permissionsSaved,o=>t(o.detail.count)),e>0?m("span",{className:"badge rounded-pill text-bg-secondary","data-region":"tab-count",children:e}):null}export{i as default};
