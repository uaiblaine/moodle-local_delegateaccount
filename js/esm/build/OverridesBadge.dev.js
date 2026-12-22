var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * How many session permissions a delegation overrides, in its tab. It changes when they are saved in the page.
 *
 * @module     local_delegateaccount/OverridesBadge
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useState } from "react";
import { eventTypes } from "./common/events";
import useDocumentEvent from "./hooks/useDocumentEvent";
function OverridesBadge({ count }) {
  const [current, setCurrent] = useState(count);
  useDocumentEvent(eventTypes.permissionsSaved, (event) => setCurrent(event.detail.count));
  return current > 0 ? /* @__PURE__ */ jsxDEV("span", { className: "badge rounded-pill text-bg-secondary", "data-region": "tab-count", children: current }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/OverridesBadge.tsx",
    lineNumber: 27,
    columnNumber: 26
  }, this) : null;
}
__name(OverridesBadge, "OverridesBadge");
export {
  OverridesBadge as default
};
//# sourceMappingURL=OverridesBadge.dev.js.map
