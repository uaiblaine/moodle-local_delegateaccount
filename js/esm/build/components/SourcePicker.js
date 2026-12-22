import{useEffect as g,useState as s}from"react";import b from"@moodle/lms/core/pending";import S from"./ChoiceList";import{describeError as y}from"../common/feedback";import _ from"../hooks/useDebounced";import D from"../hooks/useText";import{getDelegationList as E}from"../repository";import{jsx as C}from"react/jsx-runtime";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The list of delegations to copy session permissions from: it shows delegations from the start and searches them as
 * one types.
 *
 * @module     local_delegateaccount/components/SourcePicker
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const R=300,k=30;function w({chosen:m,exclude:n=0,onChoose:p}){const r=D(),[c,f]=s(""),i=_(c.trim(),R),[a,l]=s([]),[d,u]=s("");return g(()=>{let e=!0;const o=new b("local_delegateaccount/SourcePicker:search");return E({realuserid:0,status:"",search:i},{sort:"account",page:0,perpage:k}).then(t=>(e&&(l(t.rows.filter(({id:h})=>h!==n)),u("")),t)).catch(t=>{e&&(l([]),u(y(t)))}).finally(()=>o.resolve()),()=>{e=!1}},[i,n]),C(S,{region:"sourceresults",label:r("bulk_copy_source"),placeholder:r("search_delegations"),search:c,onSearch:f,empty:d||r("empty_search_title"),choices:a.map(e=>({key:String(e.id),title:e.label,detail:`${e.statuslabel} \xB7 ${e.overrideslabel}`,selected:e.id===m})),onChoose:e=>{const o=a.find(({id:t})=>t===Number(e));o&&p(o)}})}export{w as default};
