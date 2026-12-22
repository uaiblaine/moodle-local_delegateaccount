var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A select that opens the list of the design system.
 *
 * @module     local_delegateaccount/components/SelectMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useId, useRef, useState } from "react";
import OptionList from "./OptionList";
function SelectMenu({ id, options, value, label, className = "", region, onChange }) {
  const select = useRef(null);
  const listid = useId();
  const [open, setOpen] = useState(false);
  return /* @__PURE__ */ jsxDEV(Fragment, { children: [
    /* @__PURE__ */ jsxDEV(
      "select",
      {
        ref: select,
        id,
        className: `form-select ${className}`.trim(),
        value,
        "data-region": region,
        "aria-expanded": open,
        "aria-controls": open ? listid : void 0,
        onChange: (event) => onChange(event.target.value),
        onMouseDown: (event) => {
          event.preventDefault();
          select.current?.focus();
          setOpen(!open);
        },
        onKeyDown: (event) => {
          if (["Enter", " ", "ArrowDown", "ArrowUp"].includes(event.key)) {
            event.preventDefault();
            setOpen(true);
          }
        },
        children: options.map((option) => /* @__PURE__ */ jsxDEV("option", { value: option.value, children: option.label }, option.value, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/SelectMenu.tsx",
          lineNumber: 55,
          columnNumber: 38
        }, this))
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/SelectMenu.tsx",
        lineNumber: 41,
        columnNumber: 9
      },
      this
    ),
    open && /* @__PURE__ */ jsxDEV(
      OptionList,
      {
        id: listid,
        control: select,
        options,
        value,
        label,
        onClose: () => setOpen(false),
        onChoose: (chosen) => {
          if (chosen !== value) {
            onChange(chosen);
          }
        }
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/SelectMenu.tsx",
        lineNumber: 57,
        columnNumber: 18
      },
      this
    )
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/SelectMenu.tsx",
    lineNumber: 40,
    columnNumber: 12
  }, this);
}
__name(SelectMenu, "SelectMenu");
export {
  SelectMenu as default
};
//# sourceMappingURL=SelectMenu.dev.js.map
