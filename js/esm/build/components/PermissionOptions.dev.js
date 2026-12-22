var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The segmented control that chooses the permission of a capability: a radio group, which the arrow keys move through.
 *
 * @module     local_delegateaccount/components/PermissionOptions
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useRef } from "react";
const STEPS = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };
function PermissionOptions({ label, options, value, onChange }) {
  const group = useRef(null);
  const move = /* @__PURE__ */ __name((event) => {
    const step = STEPS[event.key];
    if (!step) {
      return;
    }
    event.preventDefault();
    const enabled = options.filter(({ disabled }) => !disabled);
    const at = enabled.findIndex((option) => option.value === value);
    const next = enabled[(at + step + enabled.length) % enabled.length];
    if (next) {
      group.current?.querySelector(`[data-permission="${next.value}"]`)?.focus();
      onChange(next.value);
    }
  }, "move");
  return /* @__PURE__ */ jsxDEV("span", { ref: group, className: "btn-group", role: "radiogroup", "aria-label": label, onKeyDown: move, children: options.map((option) => {
    const checked = option.value === value;
    return /* @__PURE__ */ jsxDEV(
      "button",
      {
        type: "button",
        role: "radio",
        "data-permission": option.value,
        "data-tone": option.tone,
        className: `btn btn-sm btn-outline-${checked ? `${option.tone} active` : "secondary"}`,
        "aria-checked": checked,
        tabIndex: checked ? 0 : -1,
        disabled: option.disabled,
        title: option.hint,
        onClick: () => onChange(option.value),
        children: option.label
      },
      option.value,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/PermissionOptions.tsx",
        lineNumber: 60,
        columnNumber: 20
      },
      this
    );
  }) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/PermissionOptions.tsx",
    lineNumber: 57,
    columnNumber: 12
  }, this);
}
__name(PermissionOptions, "PermissionOptions");
export {
  PermissionOptions as default
};
//# sourceMappingURL=PermissionOptions.dev.js.map
