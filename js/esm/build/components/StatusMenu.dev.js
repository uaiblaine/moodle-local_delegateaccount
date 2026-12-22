var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The menu of the statuses of a list, where several can be chosen.
 *
 * @module     local_delegateaccount/components/StatusMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import FilterMenu from "./FilterMenu";
import useText from "../hooks/useText";
function StatusMenu({ statuses, chosen, counts = {}, onChange }) {
  const text = useText();
  const keys = chosen.split(",").filter(Boolean);
  const toggle = /* @__PURE__ */ __name((status) => onChange(statuses.filter(({ key }) => keys.includes(key) !== (key === status)).map(({ key }) => key).join(",")), "toggle");
  const label = text("core:status");
  const value = statuses.filter(({ key }) => keys.includes(key)).map((status) => status.label).join(", ");
  return /* @__PURE__ */ jsxDEV(FilterMenu, { name: "status", label, value, onClear: () => onChange(""), children: ({ id }) => /* @__PURE__ */ jsxDEV("span", { id, "data-region": "menu", role: "group", "aria-label": label, children: statuses.map((status) => /* @__PURE__ */ jsxDEV("label", { className: "dropdown-item", htmlFor: `${id}-${status.key}`, children: [
    /* @__PURE__ */ jsxDEV(
      "input",
      {
        type: "checkbox",
        className: "form-check-input",
        id: `${id}-${status.key}`,
        "data-status": status.key,
        checked: keys.includes(status.key),
        onChange: () => toggle(status.key)
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/StatusMenu.tsx",
        lineNumber: 48,
        columnNumber: 17
      },
      this
    ),
    /* @__PURE__ */ jsxDEV("span", { "data-region": "menu-option", children: status.label }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/StatusMenu.tsx",
      lineNumber: 50,
      columnNumber: 17
    }, this),
    /* @__PURE__ */ jsxDEV("span", { className: "badge rounded-pill text-bg-secondary", children: counts[status.key] }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/StatusMenu.tsx",
      lineNumber: 51,
      columnNumber: 17
    }, this)
  ] }, status.key, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/StatusMenu.tsx",
    lineNumber: 47,
    columnNumber: 39
  }, this)) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/StatusMenu.tsx",
    lineNumber: 46,
    columnNumber: 20
  }, this) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/StatusMenu.tsx",
    lineNumber: 45,
    columnNumber: 12
  }, this);
}
__name(StatusMenu, "StatusMenu");
export {
  StatusMenu as default
};
//# sourceMappingURL=StatusMenu.dev.js.map
