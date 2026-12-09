/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The sizes a page of a list may have, and which rows a page shows.
 *
 * @module     local_delegateaccount/engine/paging
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const m=[12,24,48,96],i=12,b=(e,s=i)=>m.includes(e)?e:s,c=(e,s,n)=>{const r=s>0?s:Math.max(n,1),t=Math.max(0,Math.ceil(n/r)-1),u=Math.min(e,t)*r,o=Math.min(n,u+r);return{from:n?u+1:0,to:o,lastpage:t,start:u,end:o}},h=(e,s)=>{const n=m.filter(t=>t<s),r=m.find(t=>t>=s);return r!==void 0&&n.push(r),e>=s&&r!==void 0?{sizes:n,shown:r}:{sizes:n,shown:n.includes(e)?e:n[n.length-1]}};export{i as DEFAULT_PAGE_SIZE,m as PAGE_SIZES,h as fitPageSizes,c as pageRange,b as pageSize};
