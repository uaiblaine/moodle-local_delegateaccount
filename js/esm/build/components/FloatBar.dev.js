var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The floating bar of a selection: how many rows are chosen, the way to choose every row that matches, what to do
 * with them and a button that clears the choice.
 *
 * @module     local_delegateaccount/components/FloatBar
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import Icon from "./Icon";
import useText from "../hooks/useText";
function FloatBar({ count, total, label, onAll, onClear, children }) {
  const text = useText();
  if (count === 0) {
    return null;
  }
  return /* @__PURE__ */ jsxDEV("div", { className: "card", role: "region", "aria-label": label, "data-region": "floatbar", children: [
    /* @__PURE__ */ jsxDEV("span", { className: "fw-semibold text-nowrap", role: "status", "data-region": "selectedcount", children: text("selected_count", count) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/FloatBar.tsx",
      lineNumber: 41,
      columnNumber: 9
    }, this),
    onAll && /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-link btn-sm", "data-action": "selectall", onClick: onAll, children: text("select_all_matching", total) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/FloatBar.tsx",
      lineNumber: 42,
      columnNumber: 19
    }, this),
    /* @__PURE__ */ jsxDEV("div", { className: "d-flex flex-wrap gap-2", children }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/FloatBar.tsx",
      lineNumber: 45,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV(
      "button",
      {
        type: "button",
        className: "btn btn-link btn-icon btn-sm",
        "data-action": "clearselection",
        title: text("clear_selection"),
        "aria-label": text("clear_selection"),
        onClick: onClear,
        children: /* @__PURE__ */ jsxDEV(Icon, { name: "e/cancel" }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/FloatBar.tsx",
          lineNumber: 47,
          columnNumber: 68
        }, this)
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/FloatBar.tsx",
        lineNumber: 46,
        columnNumber: 9
      },
      this
    )
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/FloatBar.tsx",
    lineNumber: 40,
    columnNumber: 12
  }, this);
}
__name(FloatBar, "FloatBar");
export {
  FloatBar as default
};
//# sourceMappingURL=FloatBar.dev.js.map
