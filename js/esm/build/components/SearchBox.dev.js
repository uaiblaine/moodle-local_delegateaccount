var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The search of a list.
 *
 * @module     local_delegateaccount/components/SearchBox
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useId, useRef } from "react";
import Icon from "./Icon";
import useText from "../hooks/useText";
function SearchBox({
  value,
  onChange,
  label,
  placeholder = label,
  className = "",
  small = false,
  id,
  region = "search"
}) {
  const text = useText();
  const own = useId();
  const field = useRef(null);
  const clear = /* @__PURE__ */ __name(() => {
    onChange("");
    field.current?.focus();
  }, "clear");
  return /* @__PURE__ */ jsxDEV("div", { className: `position-relative ${className}`.trim(), role: "search", "aria-label": label, children: [
    /* @__PURE__ */ jsxDEV(Icon, { name: "a/search" }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/SearchBox.tsx",
      lineNumber: 56,
      columnNumber: 9
    }, this),
    !id && /* @__PURE__ */ jsxDEV("label", { className: "visually-hidden", htmlFor: own, children: label }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/SearchBox.tsx",
      lineNumber: 57,
      columnNumber: 17
    }, this),
    /* @__PURE__ */ jsxDEV(
      "input",
      {
        ref: field,
        className: `form-control${small ? " form-control-sm" : ""}`,
        type: "search",
        id: id ?? own,
        value,
        placeholder,
        autoComplete: "off",
        "data-region": region,
        onChange: (event) => onChange(event.target.value),
        onKeyDown: (event) => {
          if (event.key === "Enter") {
            event.preventDefault();
          }
        }
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/SearchBox.tsx",
        lineNumber: 58,
        columnNumber: 9
      },
      this
    ),
    value !== "" && /* @__PURE__ */ jsxDEV(
      "button",
      {
        type: "button",
        className: "btn btn-link btn-icon btn-sm",
        "data-action": "clear-search",
        title: text("core:clear"),
        "aria-label": text("core:clear"),
        onClick: clear,
        children: /* @__PURE__ */ jsxDEV(Icon, { name: "e/cancel" }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/SearchBox.tsx",
          lineNumber: 67,
          columnNumber: 88
        }, this)
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/SearchBox.tsx",
        lineNumber: 66,
        columnNumber: 26
      },
      this
    )
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/SearchBox.tsx",
    lineNumber: 55,
    columnNumber: 12
  }, this);
}
__name(SearchBox, "SearchBox");
export {
  SearchBox as default
};
//# sourceMappingURL=SearchBox.dev.js.map
