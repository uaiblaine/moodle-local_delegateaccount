var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The menu that narrows the capabilities to the ones of a component. A site has many, so its list has a search.
 *
 * @module     local_delegateaccount/components/ComponentMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import FilterMenu from "./FilterMenu";
import OptionList from "./OptionList";
import useText from "../hooks/useText";
function ComponentMenu({ components, chosen, onChange }) {
  const text = useText();
  const label = text("perm_component_all");
  return /* @__PURE__ */ jsxDEV(FilterMenu, { name: "component", label, value: chosen, popup: "listbox", onClear: () => onChange(""), children: ({ id, button, close }) => /* @__PURE__ */ jsxDEV(
    OptionList,
    {
      id,
      control: button,
      label,
      searchable: true,
      value: chosen,
      onClose: close,
      options: components.map((name) => ({ value: name, label: name })),
      onChoose: onChange
    },
    void 0,
    false,
    {
      fileName: "public/local/delegateaccount/js/esm/src/components/ComponentMenu.tsx",
      lineNumber: 32,
      columnNumber: 35
    },
    this
  ) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ComponentMenu.tsx",
    lineNumber: 31,
    columnNumber: 12
  }, this);
}
__name(ComponentMenu, "ComponentMenu");
export {
  ComponentMenu as default
};
//# sourceMappingURL=ComponentMenu.dev.js.map
