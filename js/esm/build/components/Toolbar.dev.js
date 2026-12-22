var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * What is above a list: its search, the menus that filter it and the button that clears them.
 *
 * @module     local_delegateaccount/components/Toolbar
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import Icon from "./Icon";
import SearchBox from "./SearchBox";
import useText from "../hooks/useText";
function Toolbar({ search, onSearch, label, placeholder, filtered, onClear, children }) {
  const text = useText();
  return /* @__PURE__ */ jsxDEV("div", { className: "table-toolbar", "data-region": "filters", children: [
    /* @__PURE__ */ jsxDEV("div", { className: "table-toolbar-start", children: [
      /* @__PURE__ */ jsxDEV(SearchBox, { value: search, onChange: onSearch, label, placeholder }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/Toolbar.tsx",
        lineNumber: 41,
        columnNumber: 13
      }, this),
      children
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Toolbar.tsx",
      lineNumber: 40,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("div", { className: "table-toolbar-end", children: /* @__PURE__ */ jsxDEV(
      "button",
      {
        type: "button",
        className: "btn btn-link btn-icon",
        "data-action": "clearfilters",
        disabled: !filtered,
        title: text("clear_filters"),
        "aria-label": text("clear_filters"),
        onClick: onClear,
        children: /* @__PURE__ */ jsxDEV(Icon, { name: "i/reload" }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/Toolbar.tsx",
          lineNumber: 46,
          columnNumber: 100
        }, this)
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/Toolbar.tsx",
        lineNumber: 45,
        columnNumber: 13
      },
      this
    ) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Toolbar.tsx",
      lineNumber: 44,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/Toolbar.tsx",
    lineNumber: 39,
    columnNumber: 12
  }, this);
}
__name(Toolbar, "Toolbar");
export {
  Toolbar as default
};
//# sourceMappingURL=Toolbar.dev.js.map
