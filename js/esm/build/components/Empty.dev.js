var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The empty state of a list: the one of the first time, or the one of a search or a filter, with the way to clear them.
 *
 * @module     local_delegateaccount/components/Empty
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import Icon from "./Icon";
import useText from "../hooks/useText";
function Empty({ icon, title, message, onClear }) {
  const text = useText();
  return /* @__PURE__ */ jsxDEV("div", { className: "d-flex flex-column align-items-center text-center gap-2 p-5", children: [
    /* @__PURE__ */ jsxDEV("span", { className: `icon-box p-3${onClear ? " text-info" : ""}`, children: /* @__PURE__ */ jsxDEV(Icon, { name: icon }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Empty.tsx",
      lineNumber: 32,
      columnNumber: 72
    }, this) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Empty.tsx",
      lineNumber: 32,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("h3", { className: "h6 fw-bold mb-0", children: title }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Empty.tsx",
      lineNumber: 33,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("p", { className: "text-muted mb-0", children: message }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Empty.tsx",
      lineNumber: 34,
      columnNumber: 9
    }, this),
    onClear && /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-outline-secondary mt-2", "data-action": "clearfilters", onClick: onClear, children: [
      /* @__PURE__ */ jsxDEV(Icon, { name: "i/reload" }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/Empty.tsx",
        lineNumber: 36,
        columnNumber: 13
      }, this),
      " ",
      text("clear_filters")
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Empty.tsx",
      lineNumber: 35,
      columnNumber: 21
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/Empty.tsx",
    lineNumber: 31,
    columnNumber: 12
  }, this);
}
__name(Empty, "Empty");
export {
  Empty as default
};
//# sourceMappingURL=Empty.dev.js.map
