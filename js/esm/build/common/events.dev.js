var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The events the screens of the plugin tell one another: what they list changed, or session permissions were saved.
 *
 * @module     local_delegateaccount/common/events
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
const eventTypes = {
  delegationsChanged: "local_delegateaccount/delegationsChanged",
  permissionsSaved: "local_delegateaccount/permissionsSaved"
};
const notifyDelegationsChanged = /* @__PURE__ */ __name(() => {
  document.dispatchEvent(new CustomEvent(eventTypes.delegationsChanged));
}, "notifyDelegationsChanged");
const notifyPermissionsSaved = /* @__PURE__ */ __name((count) => {
  document.dispatchEvent(new CustomEvent(eventTypes.permissionsSaved, { detail: { count } }));
}, "notifyPermissionsSaved");
export {
  eventTypes,
  notifyDelegationsChanged,
  notifyPermissionsSaved
};
//# sourceMappingURL=events.dev.js.map
