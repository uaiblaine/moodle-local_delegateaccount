var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The forms that create delegations and that change their period.
 *
 * @module     local_delegateaccount/common/delegations
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { notifyDelegationsChanged } from "./events";
import { toast } from "./feedback";
import { openForm } from "./forms";
const showResult = /* @__PURE__ */ __name(async ({ message, type }) => {
  if (message) {
    await toast(message, type);
  }
}, "showResult");
const openCreate = /* @__PURE__ */ __name((realuserid, trigger, text) => openForm(
  "local_delegateaccount\\form\\assign_dynamic_form",
  { realuserid },
  text("create_delegations"),
  trigger,
  (result) => {
    notifyDelegationsChanged();
    void showResult(result);
  }
), "openCreate");
const openPeriod = /* @__PURE__ */ __name((realuserid, ids, trigger, text, onDone) => openForm(
  "local_delegateaccount\\form\\bulk_edit_dynamic_form",
  { realuserid, delegationids: ids.join(",") },
  text(ids.length === 1 ? "edit_period" : "edit_selected_delegations"),
  trigger,
  onDone
), "openPeriod");
export {
  openCreate,
  openPeriod,
  showResult
};
//# sourceMappingURL=delegations.dev.js.map
