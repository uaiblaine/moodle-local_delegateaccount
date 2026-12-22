import{useEffect as m}from"react";import{sessionStore as g}from"@moodle/lms/core/Storage";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The menus of the Messages tab of the settings, which choose the subject and the message the page shows. Nothing of
 * them is saved. Moodle draws the settings, so this component draws nothing: it only shows the rows that the menus
 * choose.
 *
 * The messages are hidden too when the site never notifies, as the menus are. The browser tab remembers the choice,
 * so the page shows the same message after it is saved, and choosing is not an unsaved change of the form.
 *
 * @module     local_delegateaccount/MessageChooser
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const d=/^admin-notification(?:subject|template)_((?:granted|revoked)_(?:authorised|target))_([a-z0-9_]+)$/,f="never",v=(r,n,o,s)=>{const a=d.exec(r);return a&&s!==f&&a[1]===n&&a[2]===o};function E(){return m(()=>{const r=document.querySelector("#adminsettings"),[n,o,s]=["messagevariant","messagelanguage","notificationpolicy"].map(e=>r?.querySelector(`[name="s_local_delegateaccount_${e}"]`)??null);if(!r||!n||!o)return;const a=e=>`local_delegateaccount/${e.name}`,i=e=>{const t=e?.currentTarget;t instanceof HTMLSelectElement&&t!==s&&g.set(a(t),t.value),r.querySelectorAll('[id^="admin-notification"]').forEach(c=>{const u=v(c.id,n.value,o.value,s?.value);u!==null&&c.classList.toggle("d-none",!u)})};[n,o].forEach(e=>{e.classList.add("ignoredirty");const t=g.get(a(e));Array.from(e.options).some(c=>c.value===t)&&(e.value=String(t))});const l=[n,o,s].filter(e=>e!==null);return l.forEach(e=>e.addEventListener("change",i)),i(),()=>l.forEach(e=>e.removeEventListener("change",i))},[]),null}export{E as default,v as isShown};
