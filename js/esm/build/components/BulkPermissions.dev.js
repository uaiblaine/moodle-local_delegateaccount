var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The session permissions of many delegations at once: add, change or remove overrides on all of them, or copy the
 * overrides of one delegation to all of them. The server writes them in bounded batches, so the selection can be
 * every delegation that matches.
 *
 * @module     local_delegateaccount/components/BulkPermissions
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useId, useState } from "react";
import Pending from "@moodle/lms/core/pending";
import BulkChanges from "./BulkChanges";
import Dialog from "./Dialog";
import SourcePicker from "./SourcePicker";
import WeakenDialog from "./WeakenDialog";
import { describeError, needsWeakenConfirmation, toast } from "../common/feedback";
import useText from "../hooks/useText";
import { getDelegationIds, getPermissions, updatePermissions } from "../repository";
const MODES = [{ key: "change", label: "bulk_mode_change" }, { key: "copy", label: "bulk_mode_copy" }];
const WAYS = [
  { replace: false, label: "bulk_copy_merge", description: "bulk_copy_merge_desc" },
  { replace: true, label: "bulk_copy_replace", description: "bulk_copy_replace_desc" }
];
function BulkPermissions({ selection, count, onApplied, onClose }) {
  const text = useText();
  const id = useId();
  const [mode, setMode] = useState("change");
  const [capabilities, setCapabilities] = useState([]);
  const [changes, setChanges] = useState(/* @__PURE__ */ new Map());
  const [source, setSource] = useState(0);
  const [replace, setReplace] = useState(false);
  const [working, setWorking] = useState(false);
  const [error, setError] = useState("");
  const [weaken, setWeaken] = useState("");
  useEffect(() => {
    const pending = new Pending("local_delegateaccount/BulkPermissions:load");
    const load = /* @__PURE__ */ __name(async () => {
      let delegationid = selection.delegationids[0] ?? 0;
      if (!delegationid) {
        const matching = await getDelegationIds(selection.filters);
        if (matching.error) {
          throw new Error(matching.error);
        }
        delegationid = matching.ids[0] ?? 0;
      }
      if (delegationid) {
        setCapabilities((await getPermissions(delegationid)).capabilities);
      }
    }, "load");
    load().catch((failure) => setError(describeError(failure))).finally(() => pending.resolve());
  }, []);
  const send = /* @__PURE__ */ __name(async (confirmweaken) => {
    const what = mode === "copy" ? { copyfrom: source, replace } : { changes: Array.from(changes, ([capability, permission]) => ({ capability, permission })) };
    const result = await updatePermissions({ selection, ...what, confirmweaken });
    onClose();
    onApplied();
    await toast(text(result.count === 1 ? "bulk_applied_one" : "bulk_applied", result.count));
  }, "send");
  const apply = /* @__PURE__ */ __name(async () => {
    setWorking(true);
    setError("");
    try {
      await send(false);
    } catch (failure) {
      if (needsWeakenConfirmation(failure)) {
        setWeaken(describeError(failure));
      } else {
        setError(describeError(failure));
      }
      setWorking(false);
    }
  }, "apply");
  const ready = mode === "change" ? changes.size > 0 : source > 0;
  const title = text(count === 1 ? "bulk_permissions_title_one" : "bulk_permissions_title", count);
  return /* @__PURE__ */ jsxDEV(Dialog, { title, initial: '[type="search"]', onClose, footer: /* @__PURE__ */ jsxDEV(Fragment, { children: [
    /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-secondary", "data-action": "cancel", onClick: onClose, children: text("core:cancel") }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
      lineNumber: 110,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV(
      "button",
      {
        type: "button",
        className: "btn btn-primary",
        "data-action": "save",
        disabled: !ready || working,
        onClick: () => void apply(),
        children: text(count === 1 ? "apply_to_one" : "apply_to_count", count)
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
        lineNumber: 111,
        columnNumber: 9
      },
      this
    )
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
    lineNumber: 109,
    columnNumber: 86
  }, this), children: [
    /* @__PURE__ */ jsxDEV("div", { "data-region": "bulk", children: [
      /* @__PURE__ */ jsxDEV("div", { className: "btn-group align-self-start mb-3", role: "group", "aria-label": text("bulk_mode"), children: MODES.map(({ key, label }) => /* @__PURE__ */ jsxDEV(
        "button",
        {
          type: "button",
          "data-mode": key,
          "aria-pressed": mode === key,
          className: `btn btn-outline-secondary${mode === key ? " active" : ""}`,
          onClick: () => setMode(key),
          children: text(label)
        },
        key,
        false,
        {
          fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
          lineNumber: 118,
          columnNumber: 46
        },
        this
      )) }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
        lineNumber: 117,
        columnNumber: 13
      }, this),
      mode === "change" && /* @__PURE__ */ jsxDEV(BulkChanges, { capabilities, changes, onChange: setChanges }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
        lineNumber: 123,
        columnNumber: 35
      }, this),
      mode === "copy" && /* @__PURE__ */ jsxDEV("div", { "data-region": "copy", children: [
        /* @__PURE__ */ jsxDEV(SourcePicker, { chosen: source, onChoose: (delegation) => setSource(delegation.id) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
          lineNumber: 125,
          columnNumber: 17
        }, this),
        /* @__PURE__ */ jsxDEV("div", { children: [
          /* @__PURE__ */ jsxDEV("p", { className: "form-label", children: text("bulk_copy_how") }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
            lineNumber: 127,
            columnNumber: 21
          }, this),
          /* @__PURE__ */ jsxDEV("div", { "data-region": "cards", children: WAYS.map((way) => /* @__PURE__ */ jsxDEV("label", { className: "card card-body flex-row mb-0", children: [
            /* @__PURE__ */ jsxDEV(
              "input",
              {
                type: "radio",
                className: "form-check-input position-static m-0",
                name: `${id}-replace`,
                checked: replace === way.replace,
                onChange: () => setReplace(way.replace)
              },
              void 0,
              false,
              {
                fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
                lineNumber: 130,
                columnNumber: 29
              },
              this
            ),
            /* @__PURE__ */ jsxDEV("span", { className: "ms-3", children: [
              /* @__PURE__ */ jsxDEV("b", { className: "d-block", children: text(way.label) }, void 0, false, {
                fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
                lineNumber: 133,
                columnNumber: 33
              }, this),
              /* @__PURE__ */ jsxDEV("small", { className: "text-muted", children: text(way.description) }, void 0, false, {
                fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
                lineNumber: 134,
                columnNumber: 33
              }, this)
            ] }, void 0, true, {
              fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
              lineNumber: 132,
              columnNumber: 29
            }, this)
          ] }, way.label, true, {
            fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
            lineNumber: 129,
            columnNumber: 44
          }, this)) }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
            lineNumber: 128,
            columnNumber: 21
          }, this)
        ] }, void 0, true, {
          fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
          lineNumber: 126,
          columnNumber: 17
        }, this)
      ] }, void 0, true, {
        fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
        lineNumber: 124,
        columnNumber: 33
      }, this),
      error && /* @__PURE__ */ jsxDEV("div", { className: "alert alert-danger mt-3", role: "alert", children: error }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
        lineNumber: 140,
        columnNumber: 23
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
      lineNumber: 116,
      columnNumber: 9
    }, this),
    weaken && /* @__PURE__ */ jsxDEV(WeakenDialog, { message: weaken, onConfirm: () => send(true), onClose: () => setWeaken("") }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
      lineNumber: 142,
      columnNumber: 20
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/BulkPermissions.tsx",
    lineNumber: 109,
    columnNumber: 12
  }, this);
}
__name(BulkPermissions, "BulkPermissions");
export {
  BulkPermissions as default
};
//# sourceMappingURL=BulkPermissions.dev.js.map
