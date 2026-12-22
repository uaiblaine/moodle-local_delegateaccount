var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A dialog with the markup of the ones of Moodle: the focus enters, stays inside and goes back to where it was on
 * closing, and Escape closes it.
 *
 * @module     local_delegateaccount/components/Dialog
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useId, useRef } from "react";
import { createPortal } from "react-dom";
import useText from "../hooks/useText";
const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex="0"]';
function Dialog({
  title,
  tile,
  size = "lg",
  initial = ".modal-body input, .modal-footer button",
  footer,
  onClose,
  children
}) {
  const text = useText();
  const root = useRef(null);
  const id = useId();
  const first = useRef(initial);
  useEffect(() => {
    const before = document.activeElement;
    const nested = document.body.classList.contains("modal-open");
    document.body.classList.add("modal-open");
    root.current?.querySelector(first.current)?.focus();
    return () => {
      if (!nested) {
        document.body.classList.remove("modal-open");
      }
      before?.focus();
    };
  }, []);
  const keys = /* @__PURE__ */ __name((event) => {
    event.stopPropagation();
    if (event.key === "Escape") {
      onClose();
    } else if (event.key === "Tab") {
      const focusable = Array.from(root.current?.querySelectorAll(FOCUSABLE) ?? []);
      const [from, to] = event.shiftKey ? [focusable[0], focusable.at(-1)] : [focusable.at(-1), focusable[0]];
      if (document.activeElement === from) {
        event.preventDefault();
        to?.focus();
      }
    }
  }, "keys");
  return createPortal(/* @__PURE__ */ jsxDEV(Fragment, { children: [
    /* @__PURE__ */ jsxDEV(
      "div",
      {
        ref: root,
        className: "modal show d-block",
        role: "dialog",
        "aria-modal": "true",
        "aria-labelledby": id,
        tabIndex: -1,
        onKeyDown: keys,
        onMouseDown: (event) => event.target === event.currentTarget && onClose(),
        children: /* @__PURE__ */ jsxDEV("div", { className: `modal-dialog modal-${size} modal-dialog-scrollable`, children: /* @__PURE__ */ jsxDEV("div", { className: "modal-content", children: [
          /* @__PURE__ */ jsxDEV("div", { className: "modal-header", children: [
            tile,
            /* @__PURE__ */ jsxDEV("h5", { className: "modal-title", id, "data-region": "title", children: title }, void 0, false, {
              fileName: "public/local/delegateaccount/js/esm/src/components/Dialog.tsx",
              lineNumber: 87,
              columnNumber: 25
            }, this),
            /* @__PURE__ */ jsxDEV(
              "button",
              {
                type: "button",
                className: "btn-close",
                "data-action": "hide",
                "aria-label": text("core:closebuttontitle"),
                onClick: onClose
              },
              void 0,
              false,
              {
                fileName: "public/local/delegateaccount/js/esm/src/components/Dialog.tsx",
                lineNumber: 88,
                columnNumber: 25
              },
              this
            )
          ] }, void 0, true, {
            fileName: "public/local/delegateaccount/js/esm/src/components/Dialog.tsx",
            lineNumber: 85,
            columnNumber: 21
          }, this),
          /* @__PURE__ */ jsxDEV("div", { className: "modal-body", children }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/components/Dialog.tsx",
            lineNumber: 91,
            columnNumber: 21
          }, this),
          /* @__PURE__ */ jsxDEV("div", { className: "modal-footer", children: footer }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/components/Dialog.tsx",
            lineNumber: 92,
            columnNumber: 21
          }, this)
        ] }, void 0, true, {
          fileName: "public/local/delegateaccount/js/esm/src/components/Dialog.tsx",
          lineNumber: 84,
          columnNumber: 17
        }, this) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/Dialog.tsx",
          lineNumber: 83,
          columnNumber: 13
        }, this)
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/Dialog.tsx",
        lineNumber: 81,
        columnNumber: 9
      },
      this
    ),
    /* @__PURE__ */ jsxDEV("div", { className: "modal-backdrop show" }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Dialog.tsx",
      lineNumber: 96,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/Dialog.tsx",
    lineNumber: 80,
    columnNumber: 25
  }, this), document.body);
}
__name(Dialog, "Dialog");
export {
  Dialog as default
};
//# sourceMappingURL=Dialog.dev.js.map
