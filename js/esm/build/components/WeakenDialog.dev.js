var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The second confirmation asked before lifting restrictions of the site for some delegations, with a box to tick.
 *
 * @module     local_delegateaccount/components/WeakenDialog
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import ConfirmDialog from "./ConfirmDialog";
import useText from "../hooks/useText";
function WeakenDialog({ message, onConfirm, onClose }) {
  const text = useText();
  return /* @__PURE__ */ jsxDEV(
    ConfirmDialog,
    {
      tone: "warning",
      icon: "i/warning",
      title: text("weaken_title"),
      message,
      button: text("weaken_confirm"),
      acknowledge: text("weaken_acknowledge"),
      onConfirm,
      onClose
    },
    void 0,
    false,
    {
      fileName: "public/local/delegateaccount/js/esm/src/components/WeakenDialog.tsx",
      lineNumber: 29,
      columnNumber: 12
    },
    this
  );
}
__name(WeakenDialog, "WeakenDialog");
export {
  WeakenDialog as default
};
//# sourceMappingURL=WeakenDialog.dev.js.map
