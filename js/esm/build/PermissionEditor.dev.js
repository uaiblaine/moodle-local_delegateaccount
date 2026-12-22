var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The permission editor: every capability of the site in one flat, paged list with Not set, Allow, Prevent and
 * Prohibit, found by typing or narrowed by component and by permission, never folded away.
 *
 * Changes are kept until they are saved from the floating bar, which saves them through a web service and refreshes
 * the list in place, for the site as for one delegation.
 *
 * @module     local_delegateaccount/PermissionEditor
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { Fragment, useEffect, useMemo, useRef, useState } from "react";
import Pending from "@moodle/lms/core/pending";
import { INHERIT, changesBetween, matches, passes, toMap, words } from "./common/capabilities";
import { notifyPermissionsSaved } from "./common/events";
import { describeError, needsWeakenConfirmation, toast } from "./common/feedback";
import { DEFAULT_PAGE_SIZE, pageRange } from "./common/paging";
import CapabilityRow from "./components/CapabilityRow";
import ComponentMenu from "./components/ComponentMenu";
import CopyDialog from "./components/CopyDialog";
import Icon from "./components/Icon";
import ListBox from "./components/ListBox";
import Pager from "./components/Pager";
import PermissionMenu from "./components/PermissionMenu";
import Screen from "./components/Screen";
import { NameBars, skeletonRows } from "./components/Skeleton";
import Toolbar from "./components/Toolbar";
import WeakenDialog from "./components/WeakenDialog";
import useDebounced from "./hooks/useDebounced";
import useText from "./hooks/useText";
import { getPermissions, savePermissions } from "./repository";
const SEARCH_DELAY = 200;
const LEGEND = [
  { name: "perm_notset", description: "perm_notset_desc" },
  { name: "permissionallow", description: "perm_allow_desc" },
  { name: "perm_prevent", description: "perm_prevent_desc" },
  { name: "permissionprohibit", description: "perm_prohibit_desc" }
];
const FIRST_VIEW = { component: "", permission: "", page: 0, perpage: DEFAULT_PAGE_SIZE };
function Editor({ delegationid, site, targetisadmin, first }) {
  const text = useText();
  const root = useRef(null);
  const box = useRef(null);
  const [data, setData] = useState(null);
  const [saved, setSaved] = useState(/* @__PURE__ */ new Map());
  const [current, setCurrent] = useState(/* @__PURE__ */ new Map());
  const [error, setError] = useState(null);
  const [attempt, setAttempt] = useState(0);
  const [view, setView] = useState(FIRST_VIEW);
  const [search, setSearch] = useState("");
  const typed = useDebounced(search.trim(), SEARCH_DELAY);
  const [saving, setSaving] = useState(false);
  const [copying, setCopying] = useState(false);
  const [notice, setNotice] = useState("");
  const [weaken, setWeaken] = useState("");
  useEffect(() => {
    const pending = new Pending("local_delegateaccount/PermissionEditor:load");
    (attempt === 0 ? first : getPermissions(delegationid)).then((permissions) => {
      setData(permissions);
      setSaved(toMap(permissions.overrides));
      setCurrent(toMap(permissions.overrides));
      setError(null);
      return permissions;
    }).catch(setError).finally(() => pending.resolve());
  }, [delegationid, attempt, first]);
  useEffect(() => {
    const pane = root.current?.closest(".tab-pane");
    const submit = root.current?.closest("form")?.querySelector('[type="submit"]');
    const row = submit?.closest(".row, .form-buttons, div") ?? submit;
    if (!pane || !row) {
      return void 0;
    }
    const sync = /* @__PURE__ */ __name(() => {
      row.hidden = pane.classList.contains("active");
    }, "sync");
    const observer = new MutationObserver(sync);
    observer.observe(pane, { attributes: true, attributeFilter: ["class"] });
    sync();
    return () => observer.disconnect();
  }, []);
  const { component, permission, page, perpage } = view;
  useEffect(() => {
    if (box.current) {
      box.current.scrollTop = 0;
    }
  }, [component, permission, page, perpage, typed]);
  useEffect(() => setView((before) => ({ ...before, page: 0 })), [typed]);
  const capabilities = useMemo(() => data?.capabilities ?? [], [data]);
  const siteoverrides = useMemo(() => toMap(data?.site ?? []), [data]);
  const components = useMemo(
    () => Array.from(new Set(capabilities.map(({ componentlabel }) => componentlabel))).sort((a, b) => a.localeCompare(b)),
    [capabilities]
  );
  const found = useMemo(() => {
    const searched = words(typed);
    return capabilities.filter((capability) => (component === "" || capability.componentlabel === component) && matches(capability, searched));
  }, [capabilities, component, typed]);
  const left = /* @__PURE__ */ __name((filter) => found.filter((capability) => passes(capability, current.get(capability.name) ?? INHERIT, filter)), "left");
  const shown = left(permission);
  const { lastpage, start, end } = pageRange(page, perpage, shown.length);
  const rows = shown.slice(start, end);
  const changes = changesBetween(saved, current);
  const canedit = data?.canedit ?? false;
  const narrow = /* @__PURE__ */ __name((filters) => setView({ ...view, page: 0, ...filters }), "narrow");
  const reset = /* @__PURE__ */ __name(() => {
    setSearch("");
    narrow({ component: "", permission: "" });
  }, "reset");
  const store = /* @__PURE__ */ __name(async (confirmweaken) => {
    const { overrides } = await savePermissions(delegationid, changes, confirmweaken);
    setSaved(toMap(overrides));
    setCurrent(toMap(overrides));
    setNotice("");
    notifyPermissionsSaved(overrides.length);
    await toast(text("perm_saved"));
  }, "store");
  const save = /* @__PURE__ */ __name(async () => {
    setSaving(true);
    try {
      await store(false);
    } catch (failure) {
      if (needsWeakenConfirmation(failure)) {
        setWeaken(describeError(failure));
      } else {
        await toast(describeError(failure), "danger");
      }
    } finally {
      setSaving(false);
    }
  }, "save");
  const copy = /* @__PURE__ */ __name(async (source) => {
    try {
      const { overrides } = await getPermissions(source.id);
      setCurrent(toMap(overrides));
      narrow({});
      setNotice(text("copy_loaded", source.label));
    } catch (failure) {
      await toast(describeError(failure), "danger");
    }
  }, "copy");
  return /* @__PURE__ */ jsxDEV("div", { ref: root, className: "local-delegateaccount ignoredirty", "data-region": "permission-editor", children: [
    /* @__PURE__ */ jsxDEV("div", { className: "d-flex flex-wrap align-items-start justify-content-between gap-3", children: [
      /* @__PURE__ */ jsxDEV("p", { className: "text-muted mb-0", children: text(site ? "perm_intro_site" : "perm_intro_delegation") }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
        lineNumber: 188,
        columnNumber: 13
      }, this),
      !site && canedit && /* @__PURE__ */ jsxDEV(
        "button",
        {
          type: "button",
          className: "btn btn-outline-secondary btn-sm",
          "data-action": "copyfrom",
          onClick: () => setCopying(true),
          children: [
            /* @__PURE__ */ jsxDEV(Icon, { name: "t/copy" }, void 0, false, {
              fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
              lineNumber: 190,
              columnNumber: 50
            }, this),
            " ",
            text("copy_from_delegation")
          ]
        },
        void 0,
        true,
        {
          fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
          lineNumber: 189,
          columnNumber: 34
        },
        this
      )
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
      lineNumber: 187,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("ul", { className: "small text-muted", "data-region": "legend", "aria-label": text("perm_legend"), children: LEGEND.map(({ name, description }) => /* @__PURE__ */ jsxDEV("li", { children: [
      /* @__PURE__ */ jsxDEV("b", { className: "d-block text-body", children: text(name) }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
        lineNumber: 194,
        columnNumber: 17
      }, this),
      text(description)
    ] }, name, true, {
      fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
      lineNumber: 193,
      columnNumber: 50
    }, this)) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
      lineNumber: 192,
      columnNumber: 9
    }, this),
    targetisadmin && /* @__PURE__ */ jsxDEV("div", { className: "alert alert-warning mb-0", role: "alert", "data-region": "admintarget", children: text("admin_target_warning") }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
      lineNumber: 197,
      columnNumber: 27
    }, this),
    /* @__PURE__ */ jsxDEV("p", { className: "small text-muted mb-0", children: [
      /* @__PURE__ */ jsxDEV(Icon, { name: "i/circleinfo" }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
        lineNumber: 200,
        columnNumber: 46
      }, this),
      " ",
      text("perm_lists_note")
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
      lineNumber: 200,
      columnNumber: 9
    }, this),
    data && !canedit && /* @__PURE__ */ jsxDEV("div", { className: "alert alert-info", "data-region": "readonly", children: text("perm_readonly") }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
      lineNumber: 201,
      columnNumber: 30
    }, this),
    notice && /* @__PURE__ */ jsxDEV("div", { className: "alert alert-info", role: "status", "data-region": "notice", children: notice }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
      lineNumber: 202,
      columnNumber: 20
    }, this),
    /* @__PURE__ */ jsxDEV("div", { className: "d-grid gap-3", children: [
      /* @__PURE__ */ jsxDEV(
        Toolbar,
        {
          search,
          onSearch: setSearch,
          label: text("perm_search"),
          placeholder: text("perm_search_placeholder"),
          filtered: search !== "" || component !== "" || permission !== "",
          onClear: reset,
          children: [
            /* @__PURE__ */ jsxDEV(ComponentMenu, { components, chosen: component, onChange: (chosen) => narrow({ component: chosen }) }, void 0, false, {
              fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
              lineNumber: 206,
              columnNumber: 17
            }, this),
            /* @__PURE__ */ jsxDEV(
              PermissionMenu,
              {
                chosen: permission,
                count: (filter) => left(filter).length,
                onChange: (chosen) => narrow({ permission: chosen })
              },
              void 0,
              false,
              {
                fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
                lineNumber: 207,
                columnNumber: 17
              },
              this
            )
          ]
        },
        void 0,
        true,
        {
          fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
          lineNumber: 204,
          columnNumber: 13
        },
        this
      ),
      /* @__PURE__ */ jsxDEV("div", { className: "card", children: [
        /* @__PURE__ */ jsxDEV(
          ListBox,
          {
            ref: box,
            region: "capabilities",
            busy: data === null && error === null,
            error,
            onRetry: () => setAttempt(attempt + 1),
            isEmpty: data !== null && shown.length === 0,
            onClear: reset,
            empty: { icon: "i/search", title: text("perm_empty_title"), message: text("perm_empty_text") },
            children: /* @__PURE__ */ jsxDEV("ul", { className: "list-group list-group-flush", children: [
              data === null && skeletonRows(perpage).map((index) => /* @__PURE__ */ jsxDEV(
                "li",
                {
                  className: "list-group-item",
                  "aria-hidden": "true",
                  children: /* @__PURE__ */ jsxDEV(NameBars, {}, void 0, false, {
                    fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
                    lineNumber: 216,
                    columnNumber: 48
                  }, this)
                },
                index,
                false,
                {
                  fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
                  lineNumber: 215,
                  columnNumber: 80
                },
                this
              )),
              rows.map((capability, index) => /* @__PURE__ */ jsxDEV(Fragment, { children: [
                capability.componentlabel !== rows[index - 1]?.componentlabel && /* @__PURE__ */ jsxDEV("li", { className: "list-group-item list-group-item-light", children: capability.componentlabel }, void 0, false, {
                  fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
                  lineNumber: 219,
                  columnNumber: 36
                }, this),
                /* @__PURE__ */ jsxDEV(
                  CapabilityRow,
                  {
                    capability,
                    canedit,
                    permission: current.get(capability.name) ?? INHERIT,
                    changed: (current.get(capability.name) ?? INHERIT) !== (saved.get(capability.name) ?? INHERIT),
                    sitepermission: siteoverrides.get(capability.name),
                    onChange: (value) => setCurrent(new Map(current).set(capability.name, value))
                  },
                  void 0,
                  false,
                  {
                    fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
                    lineNumber: 220,
                    columnNumber: 29
                  },
                  this
                )
              ] }, capability.name, true, {
                fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
                lineNumber: 217,
                columnNumber: 58
              }, this))
            ] }, void 0, true, {
              fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
              lineNumber: 214,
              columnNumber: 21
            }, this)
          },
          void 0,
          false,
          {
            fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
            lineNumber: 211,
            columnNumber: 17
          },
          this
        ),
        /* @__PURE__ */ jsxDEV(
          Pager,
          {
            page: Math.min(page, lastpage),
            perpage,
            total: shown.length,
            onChange: (changed) => setView({ ...view, ...changed })
          },
          void 0,
          false,
          {
            fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
            lineNumber: 228,
            columnNumber: 17
          },
          this
        )
      ] }, void 0, true, {
        fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
        lineNumber: 210,
        columnNumber: 13
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
      lineNumber: 203,
      columnNumber: 9
    }, this),
    changes.length > 0 && /* @__PURE__ */ jsxDEV(
      "div",
      {
        className: "card",
        role: "region",
        "aria-live": "polite",
        "aria-label": text("session_permissions"),
        "data-region": "savebar",
        children: [
          /* @__PURE__ */ jsxDEV("span", { className: "fw-semibold text-nowrap", "data-region": "unsaved", children: text("perm_unsaved", changes.length) }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
            lineNumber: 234,
            columnNumber: 13
          }, this),
          /* @__PURE__ */ jsxDEV("span", { className: "d-flex flex-wrap gap-2", children: [
            /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-link", "data-action": "discard", onClick: () => {
              setCurrent(new Map(saved));
              setNotice("");
            }, children: text("perm_discard") }, void 0, false, {
              fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
              lineNumber: 236,
              columnNumber: 17
            }, this),
            /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-primary", "data-action": "save", disabled: saving, onClick: () => void save(), children: text(saving ? "perm_saving" : "core:savechanges") }, void 0, false, {
              fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
              lineNumber: 240,
              columnNumber: 17
            }, this)
          ] }, void 0, true, {
            fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
            lineNumber: 235,
            columnNumber: 13
          }, this)
        ]
      },
      void 0,
      true,
      {
        fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
        lineNumber: 232,
        columnNumber: 32
      },
      this
    ),
    copying && /* @__PURE__ */ jsxDEV(
      CopyDialog,
      {
        exclude: delegationid,
        onChoose: (source) => void copy(source),
        onClose: () => setCopying(false)
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
        lineNumber: 245,
        columnNumber: 21
      },
      this
    ),
    weaken && /* @__PURE__ */ jsxDEV(WeakenDialog, { message: weaken, onConfirm: () => store(true), onClose: () => setWeaken("") }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
      lineNumber: 247,
      columnNumber: 20
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
    lineNumber: 186,
    columnNumber: 12
  }, this);
}
__name(Editor, "Editor");
function PermissionEditor({ icons, placeholder, ...editor }) {
  const [first] = useState(() => {
    const permissions = getPermissions(editor.delegationid);
    permissions.catch(() => void 0);
    return permissions;
  });
  return /* @__PURE__ */ jsxDEV(Screen, { icons, placeholder, children: /* @__PURE__ */ jsxDEV(Editor, { ...editor, first }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
    lineNumber: 265,
    columnNumber: 60
  }, this) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/PermissionEditor.tsx",
    lineNumber: 265,
    columnNumber: 12
  }, this);
}
__name(PermissionEditor, "PermissionEditor");
export {
  PermissionEditor as default
};
//# sourceMappingURL=PermissionEditor.dev.js.map
