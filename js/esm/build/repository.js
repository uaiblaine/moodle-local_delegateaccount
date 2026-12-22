import{fetchOne as t}from"@moodle/lms/core/ajax";/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Every web service call of the plugin, in one place.
 *
 * @module     local_delegateaccount/repository
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const i=(e,o,s,r)=>t({methodname:"local_delegateaccount_get_user_list",args:{scope:e,search:o,status:s,...r}}),a=(e,o)=>t({methodname:"local_delegateaccount_get_delegation_list",args:{filters:e,...o}}),g=e=>t({methodname:"local_delegateaccount_get_delegation_ids",args:{filters:e}}),c=e=>t({methodname:"local_delegateaccount_get_activity_list",args:e}),m=(e,o)=>t({methodname:"local_delegateaccount_get_my_accounts",args:{search:e,page:o.page,perpage:o.perpage}}),l=e=>t({methodname:"local_delegateaccount_revoke_delegations",args:{delegationids:e,confirm:!0}}),d=e=>t({methodname:"local_delegateaccount_get_session_permissions",args:{delegationid:e}}),_=(e,o,s=!1)=>t({methodname:"local_delegateaccount_save_session_permissions",args:{delegationid:e,changes:o,confirmweaken:s}}),p=e=>t({methodname:"local_delegateaccount_update_session_permissions",args:e}),u=(e,o,s)=>t({methodname:e,args:{query:o,realuserid:s}});export{c as getActivityList,g as getDelegationIds,a as getDelegationList,m as getMyAccounts,d as getPermissions,i as getUserList,u as getUserOptions,l as revokeDelegations,_ as savePermissions,p as updatePermissions};
