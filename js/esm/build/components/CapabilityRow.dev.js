var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * One capability of the permission editor: its name, its technical name and risks, the permission of the site when
 * the delegation sets none or when the site prohibits it (a Prohibit of the site wins over the delegation), and the
 * control that chooses its permission.
 *
 * @module     local_delegateaccount/components/CapabilityRow
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import PermissionOptions from "./PermissionOptions";
import { ALLOW, INHERIT, PERMISSIONS, PROHIBIT } from "../common/capabilities";
import useText from "../hooks/useText";
function CapabilityRow({ capability, permission, changed, canedit, sitepermission, onChange }) {
  const text = useText();
  const { name, label, risks, canallow } = capability;
  const site = permission === INHERIT || sitepermission === PROHIBIT ? PERMISSIONS.find(({ value }) => value !== INHERIT && value === sitepermission) : void 0;
  const options = PERMISSIONS.map(({ value, key, tone }) => ({
    value,
    tone,
    label: text(key),
    // Allowing gives the capability to the session, so only who has it may allow it.
    disabled: !canedit || value === ALLOW && !canallow && permission !== ALLOW,
    hint: value === ALLOW && !canallow ? text("cannotallow_hint") : void 0
  }));
  return /* @__PURE__ */ jsxDEV("li", { className: `list-group-item${changed ? " list-group-item-primary" : ""}`, "data-capability": name, children: [
    /* @__PURE__ */ jsxDEV("span", { className: "d-flex flex-column", children: [
      /* @__PURE__ */ jsxDEV("span", { className: "fw-semibold", children: label }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/CapabilityRow.tsx",
        lineNumber: 54,
        columnNumber: 13
      }, this),
      /* @__PURE__ */ jsxDEV("span", { className: "d-flex flex-wrap align-items-center gap-1 small text-muted", children: [
        /* @__PURE__ */ jsxDEV("span", { className: "me-1", children: name }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/CapabilityRow.tsx",
          lineNumber: 56,
          columnNumber: 17
        }, this),
        risks.map((risk) => /* @__PURE__ */ jsxDEV("span", { className: "badge badge-soft rounded-pill text-bg-warning", children: text(`core:risk${risk}short`) }, risk, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/CapabilityRow.tsx",
          lineNumber: 57,
          columnNumber: 38
        }, this)),
        site && /* @__PURE__ */ jsxDEV("span", { className: "badge badge-soft rounded-pill text-bg-secondary", children: text("perm_site_value", text(site.key)) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/CapabilityRow.tsx",
          lineNumber: 60,
          columnNumber: 26
        }, this)
      ] }, void 0, true, {
        fileName: "public/local/delegateaccount/js/esm/src/components/CapabilityRow.tsx",
        lineNumber: 55,
        columnNumber: 13
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/CapabilityRow.tsx",
      lineNumber: 53,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV(PermissionOptions, { label: text("perm_permission_for", label), options, value: permission, onChange }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/CapabilityRow.tsx",
      lineNumber: 65,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/CapabilityRow.tsx",
    lineNumber: 52,
    columnNumber: 12
  }, this);
}
__name(CapabilityRow, "CapabilityRow");
export {
  CapabilityRow as default
};
//# sourceMappingURL=CapabilityRow.dev.js.map
