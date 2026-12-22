var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * What the screens say after an action: the toast of its result, and the words of a failure.
 *
 * @module     local_delegateaccount/common/feedback
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { loadAmd } from "./amd";
const toast = /* @__PURE__ */ __name(async (message, type = "success") => {
  const module = await loadAmd("core/toast");
  await module.add(message, { type, closeButton: true });
}, "toast");
const describeError = /* @__PURE__ */ __name((error) => {
  if (error !== null && typeof error === "object" && "message" in error) {
    return String(error.message);
  }
  return String(error);
}, "describeError");
const needsWeakenConfirmation = /* @__PURE__ */ __name((error) => error !== null && typeof error === "object" && "errorcode" in error && error.errorcode === "error_weakensite", "needsWeakenConfirmation");
export {
  describeError,
  needsWeakenConfirmation,
  toast
};
//# sourceMappingURL=feedback.dev.js.map
