var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The dialog that chooses one delegation to copy its session permissions from.
 *
 * @module     local_delegateaccount/components/CopyDialog
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useState } from "react";
import Dialog from "./Dialog";
import SourcePicker from "./SourcePicker";
import useText from "../hooks/useText";
function CopyDialog({ exclude, onChoose, onClose }) {
  const text = useText();
  const [chosen, setChosen] = useState(null);
  return /* @__PURE__ */ jsxDEV(Dialog, { title: text("copy_from_delegation"), onClose, footer: /* @__PURE__ */ jsxDEV(Fragment, { children: [
    /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-secondary", "data-action": "cancel", onClick: onClose, children: text("core:cancel") }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/CopyDialog.tsx",
      lineNumber: 34,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-primary", "data-action": "save", disabled: chosen === null, onClick: () => {
      if (chosen) {
        onClose();
        onChoose(chosen);
      }
    }, children: text("bulk_mode_copy") }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/CopyDialog.tsx",
      lineNumber: 35,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/CopyDialog.tsx",
    lineNumber: 33,
    columnNumber: 83
  }, this), children: /* @__PURE__ */ jsxDEV("div", { "data-region": "bulk", children: /* @__PURE__ */ jsxDEV("div", { "data-region": "copy", children: /* @__PURE__ */ jsxDEV(SourcePicker, { chosen: chosen?.id ?? 0, exclude, onChoose: setChosen }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/CopyDialog.tsx",
    lineNumber: 43,
    columnNumber: 37
  }, this) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/CopyDialog.tsx",
    lineNumber: 43,
    columnNumber: 13
  }, this) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/CopyDialog.tsx",
    lineNumber: 42,
    columnNumber: 9
  }, this) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/CopyDialog.tsx",
    lineNumber: 33,
    columnNumber: 12
  }, this);
}
__name(CopyDialog, "CopyDialog");
export {
  CopyDialog as default
};
//# sourceMappingURL=CopyDialog.dev.js.map
