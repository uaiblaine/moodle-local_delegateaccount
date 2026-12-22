var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Asks before revoking delegations, and revokes them.
 *
 * @module     local_delegateaccount/components/RevokeDialog
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import ConfirmDialog from "./ConfirmDialog";
import useText from "../hooks/useText";
import { revokeDelegations } from "../repository";
function RevokeDialog({ ids, onRevoked, onClose }) {
  const text = useText();
  const one = ids.length === 1;
  return /* @__PURE__ */ jsxDEV(
    ConfirmDialog,
    {
      onClose,
      title: one ? text("revoke_confirm_title_one") : text("revoke_confirm_title", ids.length),
      message: text("revoke_confirm_text"),
      button: one ? text("revoke_confirm_button_one") : text("revoke_confirm_button", ids.length),
      onConfirm: async () => {
        const { revokedcount } = await revokeDelegations(ids);
        await onRevoked(revokedcount);
      }
    },
    void 0,
    false,
    {
      fileName: "public/local/delegateaccount/js/esm/src/components/RevokeDialog.tsx",
      lineNumber: 31,
      columnNumber: 12
    },
    this
  );
}
__name(RevokeDialog, "RevokeDialog");
export {
  RevokeDialog as default
};
//# sourceMappingURL=RevokeDialog.dev.js.map
