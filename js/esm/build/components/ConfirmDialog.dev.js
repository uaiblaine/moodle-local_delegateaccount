var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The question asked before an action that takes something away: a small dialog with the tile and what is asked in
 * its title, what is lost and what is kept, Cancel with the focus and the action named in its button. It stays open
 * with the error when the action fails.
 *
 * @module     local_delegateaccount/components/ConfirmDialog
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useId, useState } from "react";
import Dialog from "./Dialog";
import Icon from "./Icon";
import { describeError } from "../common/feedback";
import useText from "../hooks/useText";
function ConfirmDialog(props) {
  const { title, message, button, tone = "danger", icon = "i/risk_xss", acknowledge, onConfirm, onClose } = props;
  const text = useText();
  const id = useId();
  const [understood, setUnderstood] = useState(!acknowledge);
  const [working, setWorking] = useState(false);
  const [error, setError] = useState("");
  const confirm = /* @__PURE__ */ __name(async () => {
    setWorking(true);
    setError("");
    try {
      await onConfirm();
      onClose();
    } catch (failure) {
      setError(describeError(failure));
      setWorking(false);
    }
  }, "confirm");
  return /* @__PURE__ */ jsxDEV(
    Dialog,
    {
      title,
      size: "sm",
      initial: '[data-action="cancel"]',
      onClose,
      tile: /* @__PURE__ */ jsxDEV("span", { className: `icon-box text-${tone}`, children: /* @__PURE__ */ jsxDEV(Icon, { name: icon }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ConfirmDialog.tsx",
        lineNumber: 61,
        columnNumber: 57
      }, this) }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ConfirmDialog.tsx",
        lineNumber: 61,
        columnNumber: 15
      }, this),
      footer: /* @__PURE__ */ jsxDEV(Fragment, { children: [
        /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-link", "data-action": "cancel", onClick: onClose, children: text("core:cancel") }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/ConfirmDialog.tsx",
          lineNumber: 62,
          columnNumber: 13
        }, this),
        /* @__PURE__ */ jsxDEV(
          "button",
          {
            type: "button",
            className: `btn btn-${tone}`,
            "data-action": "save",
            disabled: !understood || working,
            onClick: () => void confirm(),
            children: button
          },
          void 0,
          false,
          {
            fileName: "public/local/delegateaccount/js/esm/src/components/ConfirmDialog.tsx",
            lineNumber: 63,
            columnNumber: 13
          },
          this
        )
      ] }, void 0, true, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ConfirmDialog.tsx",
        lineNumber: 61,
        columnNumber: 94
      }, this),
      children: [
        /* @__PURE__ */ jsxDEV("p", { className: "mb-0", children: message }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/ConfirmDialog.tsx",
          lineNumber: 66,
          columnNumber: 9
        }, this),
        acknowledge && /* @__PURE__ */ jsxDEV("div", { className: "form-check mt-3", children: [
          /* @__PURE__ */ jsxDEV(
            "input",
            {
              className: "form-check-input",
              type: "checkbox",
              id,
              "data-region": "acknowledge",
              checked: understood,
              onChange: (event) => setUnderstood(event.target.checked)
            },
            void 0,
            false,
            {
              fileName: "public/local/delegateaccount/js/esm/src/components/ConfirmDialog.tsx",
              lineNumber: 68,
              columnNumber: 13
            },
            this
          ),
          /* @__PURE__ */ jsxDEV("label", { className: "form-check-label", htmlFor: id, children: acknowledge }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/components/ConfirmDialog.tsx",
            lineNumber: 70,
            columnNumber: 13
          }, this)
        ] }, void 0, true, {
          fileName: "public/local/delegateaccount/js/esm/src/components/ConfirmDialog.tsx",
          lineNumber: 67,
          columnNumber: 25
        }, this),
        error && /* @__PURE__ */ jsxDEV("div", { className: "alert alert-danger mt-3", role: "alert", children: error }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/ConfirmDialog.tsx",
          lineNumber: 72,
          columnNumber: 19
        }, this)
      ]
    },
    void 0,
    true,
    {
      fileName: "public/local/delegateaccount/js/esm/src/components/ConfirmDialog.tsx",
      lineNumber: 60,
      columnNumber: 12
    },
    this
  );
}
__name(ConfirmDialog, "ConfirmDialog");
export {
  ConfirmDialog as default
};
//# sourceMappingURL=ConfirmDialog.dev.js.map
