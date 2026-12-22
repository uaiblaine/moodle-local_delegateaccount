var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A menu that filters a list: a button with the shape of a select that opens its own menu. It closes with a click
 * outside it or with Escape, and once a value is chosen the button says it and a cross that clears it takes the place
 * of its arrow.
 *
 * @module     local_delegateaccount/components/FilterMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useId, useRef, useState } from "react";
import Icon from "./Icon";
import useText from "../hooks/useText";
function FilterMenu({ name, label, value, popup = "true", onClear, children }) {
  const text = useText();
  const id = useId();
  const root = useRef(null);
  const button = useRef(null);
  const [open, setOpen] = useState(false);
  const close = /* @__PURE__ */ __name(() => {
    setOpen(false);
    button.current?.focus();
  }, "close");
  useEffect(() => {
    if (!open) {
      return void 0;
    }
    const outside = /* @__PURE__ */ __name((event) => {
      const target = event.target instanceof Element ? event.target : null;
      if (!root.current?.contains(target) && !target?.closest('[data-region="select-menu"]')) {
        setOpen(false);
      }
    }, "outside");
    const escape = /* @__PURE__ */ __name((event) => {
      if (event.key === "Escape") {
        event.preventDefault();
        setOpen(false);
        button.current?.focus();
      }
    }, "escape");
    document.addEventListener("pointerdown", outside, true);
    document.addEventListener("keydown", escape);
    return () => {
      document.removeEventListener("pointerdown", outside, true);
      document.removeEventListener("keydown", escape);
    };
  }, [open]);
  const active = value !== "";
  const clear = `${text("core:clear")}: ${label}`;
  return /* @__PURE__ */ jsxDEV("span", { ref: root, "data-region": "select-filter", "data-menu": name, children: [
    /* @__PURE__ */ jsxDEV(
      "button",
      {
        ref: button,
        type: "button",
        className: `form-select${active ? " border-primary" : ""}`,
        "data-action": "toggle-menu",
        "aria-haspopup": popup,
        "aria-expanded": open,
        "aria-controls": open ? id : void 0,
        "aria-label": active ? `${label}: ${value}` : label,
        onClick: () => setOpen(!open),
        children: value || label
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/FilterMenu.tsx",
        lineNumber: 85,
        columnNumber: 9
      },
      this
    ),
    active && /* @__PURE__ */ jsxDEV(
      "button",
      {
        type: "button",
        className: "btn btn-link",
        "data-action": "clear-menu",
        "data-menu-clear": true,
        title: clear,
        "aria-label": clear,
        onClick: () => {
          close();
          onClear();
        },
        children: /* @__PURE__ */ jsxDEV(Icon, { name: "e/cancel" }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/FilterMenu.tsx",
          lineNumber: 92,
          columnNumber: 16
        }, this)
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/FilterMenu.tsx",
        lineNumber: 88,
        columnNumber: 20
      },
      this
    ),
    open && children({ id, button, close })
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/FilterMenu.tsx",
    lineNumber: 84,
    columnNumber: 12
  }, this);
}
__name(FilterMenu, "FilterMenu");
export {
  FilterMenu as default
};
//# sourceMappingURL=FilterMenu.dev.js.map
