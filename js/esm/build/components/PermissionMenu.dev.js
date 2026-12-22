var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The menu that narrows the capabilities by their permission, or to the ones with risks.
 *
 * @module     local_delegateaccount/components/PermissionMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import FilterMenu from "./FilterMenu";
import useText from "../hooks/useText";
const CHOICES = [
  { key: "overridden", label: "perm_filter_overridden" },
  { key: "1", label: "permissionallow" },
  { key: "-1", label: "perm_prevent" },
  { key: "-1000", label: "permissionprohibit" },
  { key: "risky", label: "perm_filter_risky" }
];
function PermissionMenu({ chosen, count, onChange }) {
  const text = useText();
  const label = text("perm_filter");
  const current = CHOICES.find(({ key }) => key === chosen);
  return /* @__PURE__ */ jsxDEV(
    FilterMenu,
    {
      name: "permission",
      label,
      value: current ? text(current.label) : "",
      popup: "listbox",
      onClear: () => onChange(""),
      children: ({ id, close }) => /* @__PURE__ */ jsxDEV("span", { id, "data-region": "menu", role: "listbox", "aria-label": label, children: CHOICES.map((choice) => /* @__PURE__ */ jsxDEV(
        "button",
        {
          type: "button",
          className: "dropdown-item",
          role: "option",
          "data-filter": choice.key,
          "aria-selected": choice.key === chosen,
          onClick: () => {
            close();
            onChange(choice.key);
          },
          children: [
            /* @__PURE__ */ jsxDEV("span", { "data-region": "menu-option", children: text(choice.label) }, void 0, false, {
              fileName: "public/local/delegateaccount/js/esm/src/components/PermissionMenu.tsx",
              lineNumber: 50,
              columnNumber: 17
            }, this),
            " ",
            /* @__PURE__ */ jsxDEV("span", { className: "badge rounded-pill text-bg-secondary", children: count(choice.key) }, void 0, false, {
              fileName: "public/local/delegateaccount/js/esm/src/components/PermissionMenu.tsx",
              lineNumber: 51,
              columnNumber: 22
            }, this)
          ]
        },
        choice.key,
        true,
        {
          fileName: "public/local/delegateaccount/js/esm/src/components/PermissionMenu.tsx",
          lineNumber: 45,
          columnNumber: 38
        },
        this
      )) }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/PermissionMenu.tsx",
        lineNumber: 44,
        columnNumber: 27
      }, this)
    },
    void 0,
    false,
    {
      fileName: "public/local/delegateaccount/js/esm/src/components/PermissionMenu.tsx",
      lineNumber: 42,
      columnNumber: 12
    },
    this
  );
}
__name(PermissionMenu, "PermissionMenu");
export {
  PermissionMenu as default
};
//# sourceMappingURL=PermissionMenu.dev.js.map
