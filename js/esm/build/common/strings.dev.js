var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The texts of the screens, read once with the strings API of Moodle, which keeps them in the browser.
 *
 * @module     local_delegateaccount/common/strings
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { getStrings } from "@moodle/lms/core/stringUtils";
const PLUGIN = [
  "activity_context",
  "activity_empty_text",
  "activity_empty_title",
  "activity_event",
  "activity_filter_date",
  "activity_filter_datefrom",
  "activity_filter_dateto",
  "activity_ip",
  "activity_nolog",
  "activity_related",
  "activity_search",
  "admin_target_warning",
  "apply_to_count",
  "apply_to_one",
  "authoriseduser",
  "bulk_add",
  "bulk_add_capability",
  "bulk_added",
  "bulk_applied",
  "bulk_applied_one",
  "bulk_changes",
  "bulk_changes_empty",
  "bulk_copy_how",
  "bulk_copy_merge",
  "bulk_copy_merge_desc",
  "bulk_copy_replace",
  "bulk_copy_replace_desc",
  "bulk_copy_source",
  "bulk_mode",
  "bulk_mode_change",
  "bulk_mode_copy",
  "bulk_permissions_title",
  "bulk_permissions_title_one",
  "bulk_region",
  "bulk_remove",
  "bulk_search_noresults",
  "cannotallow_hint",
  "clear_filters",
  "clear_selection",
  "copy_from_delegation",
  "copy_loaded",
  "create_delegations",
  "current_accounts",
  "current_accounts_more",
  "current_accounts_none",
  "delegateduser",
  "delegation_end",
  "delegation_period",
  "delegation_status",
  "delegation_status_active",
  "delegation_status_expired",
  "delegation_status_revoked",
  "delegation_status_scheduled",
  "edit_period",
  "edit_period_of",
  "edit_selected_delegations",
  "empty_authorised_text",
  "empty_authorised_title",
  "empty_delegations_text",
  "empty_delegations_title",
  "empty_historical_text",
  "empty_historical_title",
  "empty_mine_text",
  "empty_mine_title",
  "empty_search_text",
  "empty_search_title",
  "error_loading",
  "filter_date_last30",
  "filter_date_month",
  "filter_date_range",
  "filter_date_since",
  "filter_date_today",
  "filter_date_until",
  "filter_date_week",
  "last_access",
  "list_caption_activity",
  "list_caption_delegations",
  "list_caption_people",
  "next_change",
  "next_page",
  "no_delegations",
  "open_account",
  "overrides_none",
  "pager_range",
  "perm_allow_desc",
  "perm_component_all",
  "perm_discard",
  "perm_empty_text",
  "perm_empty_title",
  "perm_filter",
  "perm_filter_overridden",
  "perm_filter_risky",
  "perm_intro_delegation",
  "perm_intro_site",
  "perm_legend",
  "perm_lists_note",
  "perm_notset",
  "perm_notset_desc",
  "perm_permission_for",
  "perm_prevent",
  "perm_prevent_desc",
  "perm_prohibit_desc",
  "perm_readonly",
  "perm_saved",
  "perm_saving",
  "perm_search",
  "perm_search_placeholder",
  "perm_site_value",
  "perm_unsaved",
  "permissionallow",
  "permissionprohibit",
  "previous_page",
  "revoke",
  "revoke_confirm_button",
  "revoke_confirm_button_one",
  "revoke_confirm_text",
  "revoke_confirm_title",
  "revoke_confirm_title_one",
  "revoke_of",
  "revoked_count",
  "rows_per_page",
  "search_accounts",
  "search_delegations",
  "search_people",
  "select_all_matching",
  "select_page",
  "select_row",
  "selected_count",
  "session_permissions",
  "session_permissions_of",
  "try_again",
  "view_activity_of",
  "view_delegated_activity",
  "weaken_acknowledge",
  "weaken_confirm",
  "weaken_title"
];
const CORE = {
  actions: "core",
  cancel: "core",
  clear: "core",
  closebuttontitle: "core",
  firstpage: "core",
  lastpage: "core",
  noresults: "core",
  pagedcontentnavigation: "core",
  remove: "core",
  savechanges: "core",
  search: "core",
  status: "core",
  time: "core",
  riskmanagetrustshort: "admin",
  riskconfigshort: "admin",
  riskxssshort: "admin",
  riskpersonalshort: "admin",
  riskspamshort: "admin",
  riskdatalossshort: "admin"
};
const format = /* @__PURE__ */ __name((text, value = null) => {
  if (value === null) {
    return text;
  }
  if (typeof value === "object") {
    return Object.entries(value).reduce((result, [name, part]) => result.split(`{$a->${name}}`).join(String(part)), text);
  }
  return text.split("{$a}").join(String(value));
}, "format");
let texts = null;
const loadTexts = /* @__PURE__ */ __name(() => {
  texts ??= (async () => {
    const core = Object.entries(CORE);
    const values = await getStrings([
      ...PLUGIN.map((key) => ({ key, component: "local_delegateaccount" })),
      ...core.map(([key, component]) => ({ key, component }))
    ]);
    const names = [...PLUGIN, ...core.map(([key]) => `core:${key}`)];
    const found = new Map(names.map((name, index) => [name, values[index]]));
    return (name, value = null) => format(found.get(name) ?? name, value);
  })();
  return texts;
}, "loadTexts");
export {
  format,
  loadTexts
};
//# sourceMappingURL=strings.dev.js.map
