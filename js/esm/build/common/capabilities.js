/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The four permissions an override can set, and the search of the capabilities of the site.
 *
 * @module     local_delegateaccount/common/capabilities
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const o=0,a=1,i=-1,p=-1e3,l=[{value:0,key:"perm_notset",tone:"secondary"},{value:1,key:"permissionallow",tone:"success"},{value:-1,key:"perm_prevent",tone:"warning"},{value:-1e3,key:"permissionprohibit",tone:"danger"}],m=e=>e.toLowerCase().split(/\s+/).filter(Boolean),s=new WeakMap,u=(e,t)=>{if(!t.length)return!0;let r=s.get(e);return r===void 0&&(r=`${e.label} ${e.name} ${e.componentlabel}`.toLowerCase(),s.set(e,r)),t.every(n=>r.includes(n))},c=e=>new Map(e.map(({capability:t,permission:r})=>[t,r])),g=(e,t,r)=>{switch(r){case"":return!0;case"overridden":return t!==0;case"risky":return e.risks.length>0;default:return t===Number(r)}},y=(e,t)=>Array.from(new Set([...e.keys(),...t.keys()])).map(r=>({capability:r,permission:t.get(r)??0})).filter(({capability:r,permission:n})=>n!==(e.get(r)??0));export{a as ALLOW,o as INHERIT,l as PERMISSIONS,i as PREVENT,p as PROHIBIT,y as changesBetween,u as matches,g as passes,c as toMap,m as words};
