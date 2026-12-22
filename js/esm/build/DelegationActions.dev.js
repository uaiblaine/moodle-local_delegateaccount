var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The actions of the page of one delegation: see its activity, change its period and revoke it. The page is drawn
 * again afterwards, so its details and its history say what changed.
 *
 * @module     local_delegateaccount/DelegationActions
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useState } from "react";
import Pending from "@moodle/lms/core/pending";
import { openPeriod } from "./common/delegations";
import Icon from "./components/Icon";
import RevokeDialog from "./components/RevokeDialog";
import Screen from "./components/Screen";
import useText from "./hooks/useText";
const reload = /* @__PURE__ */ __name(() => {
  const pending = new Pending("local_delegateaccount/DelegationActions:reload");
  window.location.reload();
  return pending;
}, "reload");
function Actions({ delegationid, realuserid, canupdate, canrevoke, activityurl }) {
  const text = useText();
  const [revoking, setRevoking] = useState(false);
  return /* @__PURE__ */ jsxDEV("div", { className: "d-flex flex-wrap align-items-center gap-2", children: [
    activityurl && /* @__PURE__ */ jsxDEV("a", { className: "btn btn-outline-secondary", href: activityurl, children: [
      /* @__PURE__ */ jsxDEV(Icon, { name: "i/log" }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/DelegationActions.tsx",
        lineNumber: 43,
        columnNumber: 13
      }, this),
      " ",
      text("view_delegated_activity")
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/DelegationActions.tsx",
      lineNumber: 42,
      columnNumber: 25
    }, this),
    canupdate && /* @__PURE__ */ jsxDEV(
      "button",
      {
        type: "button",
        className: "btn btn-outline-secondary",
        "data-action": "edit",
        onClick: (event) => void openPeriod(realuserid, [delegationid], event.currentTarget, text, reload),
        children: [
          /* @__PURE__ */ jsxDEV(Icon, { name: "t/edit" }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/DelegationActions.tsx",
            lineNumber: 47,
            columnNumber: 13
          }, this),
          " ",
          text("edit_period")
        ]
      },
      void 0,
      true,
      {
        fileName: "public/local/delegateaccount/js/esm/src/DelegationActions.tsx",
        lineNumber: 45,
        columnNumber: 23
      },
      this
    ),
    canrevoke && /* @__PURE__ */ jsxDEV(
      "button",
      {
        type: "button",
        className: "btn btn-outline-danger",
        "data-action": "revoke",
        onClick: () => setRevoking(true),
        children: [
          /* @__PURE__ */ jsxDEV(Icon, { name: "t/delete" }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/DelegationActions.tsx",
            lineNumber: 51,
            columnNumber: 13
          }, this),
          " ",
          text("revoke")
        ]
      },
      void 0,
      true,
      {
        fileName: "public/local/delegateaccount/js/esm/src/DelegationActions.tsx",
        lineNumber: 49,
        columnNumber: 23
      },
      this
    ),
    revoking && /* @__PURE__ */ jsxDEV(RevokeDialog, { ids: [delegationid], onClose: () => setRevoking(false), onRevoked: () => void reload() }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/DelegationActions.tsx",
      lineNumber: 53,
      columnNumber: 22
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/DelegationActions.tsx",
    lineNumber: 41,
    columnNumber: 12
  }, this);
}
__name(Actions, "Actions");
function DelegationActions({ icons, placeholder, ...actions }) {
  return /* @__PURE__ */ jsxDEV(Screen, { icons, placeholder, children: /* @__PURE__ */ jsxDEV(Actions, { ...actions }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/DelegationActions.tsx",
    lineNumber: 64,
    columnNumber: 60
  }, this) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/DelegationActions.tsx",
    lineNumber: 64,
    columnNumber: 12
  }, this);
}
__name(DelegationActions, "DelegationActions");
export {
  DelegationActions as default
};
//# sourceMappingURL=DelegationActions.dev.js.map
