var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The changes of the dialog of many delegations: the capabilities of the site to choose from and, beside them, the
 * ones chosen with their new permission.
 *
 * @module     local_delegateaccount/components/BulkChanges
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useState } from "react";
import ChoiceList from "./ChoiceList";
import Icon from "./Icon";
import PermissionOptions from "./PermissionOptions";
import { ALLOW, INHERIT, PERMISSIONS, PROHIBIT, matches, words } from "../common/capabilities";
import useDebounced from "../hooks/useDebounced";
import useText from "../hooks/useText";
const LIMIT = 60;
const SEARCH_DELAY = 150;
const OFFERED = [...PERMISSIONS.filter(({ value }) => value !== INHERIT), ...PERMISSIONS.filter(({ value }) => value === INHERIT)];
function BulkChanges({ capabilities, changes, onChange }) {
  const text = useText();
  const [search, setSearch] = useState("");
  const typed = words(useDebounced(search, SEARCH_DELAY));
  const found = capabilities.filter((capability) => matches(capability, typed)).slice(0, LIMIT);
  const set = /* @__PURE__ */ __name((name, permission) => onChange(new Map(changes).set(name, permission)), "set");
  const toggle = /* @__PURE__ */ __name((name) => {
    const next = new Map(changes);
    if (!next.delete(name)) {
      next.set(name, PROHIBIT);
    }
    onChange(next);
  }, "toggle");
  return /* @__PURE__ */ jsxDEV("div", { "data-region": "change", children: [
    /* @__PURE__ */ jsxDEV(
      ChoiceList,
      {
        multiple: true,
        region: "capresults",
        label: text("bulk_add_capability"),
        placeholder: text("perm_search_placeholder"),
        search,
        onSearch: setSearch,
        empty: text("bulk_search_noresults"),
        onChoose: toggle,
        choices: found.map(({ name, label, componentlabel }) => ({
          key: name,
          title: label,
          detail: `${name} \xB7 ${componentlabel}`,
          selected: changes.has(name),
          mark: text(changes.has(name) ? "bulk_added" : "bulk_add")
        }))
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
        lineNumber: 57,
        columnNumber: 9
      },
      this
    ),
    /* @__PURE__ */ jsxDEV("div", { children: [
      /* @__PURE__ */ jsxDEV("p", { className: "form-label", children: [
        text("bulk_changes"),
        changes.size > 0 && /* @__PURE__ */ jsxDEV(Fragment, { children: [
          " ",
          /* @__PURE__ */ jsxDEV("span", { className: "badge rounded-pill text-bg-secondary", children: changes.size }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
            lineNumber: 69,
            columnNumber: 41
          }, this)
        ] }, void 0, true, {
          fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
          lineNumber: 69,
          columnNumber: 38
        }, this)
      ] }, void 0, true, {
        fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
        lineNumber: 67,
        columnNumber: 13
      }, this),
      /* @__PURE__ */ jsxDEV("div", { "data-region": "changes", children: [
        changes.size === 0 && /* @__PURE__ */ jsxDEV("p", { className: "text-muted mb-0", children: text("bulk_changes_empty") }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
          lineNumber: 72,
          columnNumber: 40
        }, this),
        changes.size > 0 && /* @__PURE__ */ jsxDEV("ul", { className: "list-group", children: capabilities.filter(({ name }) => changes.has(name)).map(({ name, label, canallow }) => {
          const remove = `${text("core:remove")}: ${label}`;
          return /* @__PURE__ */ jsxDEV("li", { className: "list-group-item", "data-capability": name, children: [
            /* @__PURE__ */ jsxDEV("span", { className: "d-flex flex-column", children: [
              /* @__PURE__ */ jsxDEV("span", { className: "fw-semibold", children: label }, void 0, false, {
                fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
                lineNumber: 78,
                columnNumber: 33
              }, this),
              /* @__PURE__ */ jsxDEV("span", { className: "small text-muted", children: name }, void 0, false, {
                fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
                lineNumber: 79,
                columnNumber: 33
              }, this)
            ] }, void 0, true, {
              fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
              lineNumber: 77,
              columnNumber: 29
            }, this),
            /* @__PURE__ */ jsxDEV("span", { className: "d-flex flex-wrap align-items-center gap-2", children: [
              /* @__PURE__ */ jsxDEV(
                PermissionOptions,
                {
                  label: text("perm_permission_for", label),
                  value: changes.get(name) ?? PROHIBIT,
                  onChange: (permission) => set(name, permission),
                  options: OFFERED.map(({ value, key, tone }) => ({
                    value,
                    tone,
                    label: text(value === INHERIT ? "bulk_remove" : key),
                    disabled: value === ALLOW && !canallow,
                    hint: value === ALLOW && !canallow ? text("cannotallow_hint") : void 0
                  }))
                },
                void 0,
                false,
                {
                  fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
                  lineNumber: 82,
                  columnNumber: 33
                },
                this
              ),
              /* @__PURE__ */ jsxDEV(
                "button",
                {
                  type: "button",
                  className: "btn btn-link btn-icon btn-sm",
                  "data-action": "discard-change",
                  title: remove,
                  "aria-label": remove,
                  onClick: () => toggle(name),
                  children: /* @__PURE__ */ jsxDEV(Icon, { name: "e/cancel" }, void 0, false, {
                    fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
                    lineNumber: 92,
                    columnNumber: 66
                  }, this)
                },
                void 0,
                false,
                {
                  fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
                  lineNumber: 90,
                  columnNumber: 33
                },
                this
              )
            ] }, void 0, true, {
              fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
              lineNumber: 81,
              columnNumber: 29
            }, this)
          ] }, name, true, {
            fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
            lineNumber: 76,
            columnNumber: 32
          }, this);
        }) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
          lineNumber: 73,
          columnNumber: 38
        }, this)
      ] }, void 0, true, {
        fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
        lineNumber: 71,
        columnNumber: 13
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
      lineNumber: 66,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/BulkChanges.tsx",
    lineNumber: 56,
    columnNumber: 12
  }, this);
}
__name(BulkChanges, "BulkChanges");
export {
  BulkChanges as default
};
//# sourceMappingURL=BulkChanges.dev.js.map
