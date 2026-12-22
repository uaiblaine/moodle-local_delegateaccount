var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Loads the modules of Moodle that are still AMD.
 *
 * @module     local_delegateaccount/common/amd
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { requireAsync } from "@moodle/lms/core/amd";
const loadAmd = /* @__PURE__ */ __name(async (id) => {
  const module = await requireAsync(id);
  return typeof module === "object" && module !== null && "default" in module ? module.default : module;
}, "loadAmd");
export {
  loadAmd
};
//# sourceMappingURL=amd.dev.js.map
