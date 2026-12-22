import{useLayoutEffect as s}from"react";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The height of the box of a list: what is left of the window from where the box starts, less what comes under it in its card (the
 * pager), so on a computer the filters, the rows and the pager fit the window without scrolling the page.
 *
 * @module     local_delegateaccount/hooks/useFitHeight
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const d=288,a=24;function c(e){if(!e.offsetParent)return;const{top:t,bottom:n}=e.getBoundingClientRect(),o=(e.closest(".card")??e).getBoundingClientRect().bottom-n,i=Math.max(d,Math.floor(window.innerHeight-(t+window.scrollY)-o-a));e.style.setProperty("--dd-table-h",`${i}px`)}function f(e){s(()=>{const t=e.current;if(!t)return;let n=0;const o=()=>{window.cancelAnimationFrame(n),n=window.requestAnimationFrame(()=>c(t))};c(t),window.addEventListener("resize",o);const i=new ResizeObserver(o);return[document.body,t,t.closest(".card")].forEach(r=>r&&i.observe(r)),()=>{window.cancelAnimationFrame(n),window.removeEventListener("resize",o),i.disconnect()}},[e])}export{f as default};
