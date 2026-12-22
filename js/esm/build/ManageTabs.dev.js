var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The tabs of the management page: the people who may use delegated accounts, the ones who lost the permission and
 * every delegation. Each tab puts its list in the page without loading it again, and only the list of the open tab
 * lives in the page, so the lists never read the filters of one another from the address.
 *
 * @module     local_delegateaccount/ManageTabs
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useState } from "react";
import DelegationList from "./DelegationList";
import PeopleList from "./PeopleList";
const LIST_STATE = ["search", "status", "sort", "direction", "page", "perpage"];
const tabAddress = /* @__PURE__ */ __name((current, tab) => {
  const url = new URL(current);
  LIST_STATE.forEach((name) => url.searchParams.delete(name));
  const key = new URL(tab.url, current).searchParams.get("tab");
  if (key === null) {
    url.searchParams.delete("tab");
  } else {
    url.searchParams.set("tab", key);
  }
  return url;
}, "tabAddress");
function ManageTabs({ label, tabs, icons }) {
  const [open, setOpen] = useState(tabs.find(({ active }) => active) ?? tabs[0]);
  const change = /* @__PURE__ */ __name((event, tab) => {
    event.preventDefault();
    if (tab !== open) {
      window.history.replaceState(window.history.state, "", tabAddress(window.location.href, tab));
      setOpen(tab);
    }
  }, "change");
  return /* @__PURE__ */ jsxDEV(Fragment, { children: [
    /* @__PURE__ */ jsxDEV("nav", { "aria-label": label, children: /* @__PURE__ */ jsxDEV("ul", { className: "nav nav-tabs", role: "tablist", children: tabs.map((tab) => /* @__PURE__ */ jsxDEV("li", { className: "nav-item", role: "presentation", children: /* @__PURE__ */ jsxDEV(
      "a",
      {
        className: `nav-link${tab === open ? " active" : ""}`,
        href: tab.url,
        role: "tab",
        "data-action": "open-tab",
        "data-tab": tab.key,
        "aria-controls": "local-delegateaccount-tabpanel",
        "aria-selected": tab === open,
        onClick: (event) => change(event, tab),
        children: /* @__PURE__ */ jsxDEV("span", { children: tab.label }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ManageTabs.tsx",
          lineNumber: 65,
          columnNumber: 65
        }, this)
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/ManageTabs.tsx",
        lineNumber: 63,
        columnNumber: 21
      },
      this
    ) }, tab.key, false, {
      fileName: "public/local/delegateaccount/js/esm/src/ManageTabs.tsx",
      lineNumber: 62,
      columnNumber: 36
    }, this)) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/ManageTabs.tsx",
      lineNumber: 61,
      columnNumber: 13
    }, this) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/ManageTabs.tsx",
      lineNumber: 60,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("div", { id: "local-delegateaccount-tabpanel", className: "d-grid gap-3", role: "tabpanel", "data-region": "tabpanel", children: [
      /* @__PURE__ */ jsxDEV("p", { className: "text-muted mb-0", children: [
        open.description,
        " ",
        /* @__PURE__ */ jsxDEV("span", { dangerouslySetInnerHTML: { __html: open.helpicon } }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ManageTabs.tsx",
          lineNumber: 71,
          columnNumber: 36
        }, this)
      ] }, void 0, true, {
        fileName: "public/local/delegateaccount/js/esm/src/ManageTabs.tsx",
        lineNumber: 70,
        columnNumber: 13
      }, this),
      open.people && /* @__PURE__ */ jsxDEV(PeopleList, { icons, ...open.people }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/ManageTabs.tsx",
        lineNumber: 73,
        columnNumber: 29
      }, this),
      open.delegations && /* @__PURE__ */ jsxDEV(DelegationList, { icons, ...open.delegations }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/ManageTabs.tsx",
        lineNumber: 74,
        columnNumber: 34
      }, this)
    ] }, open.key, true, {
      fileName: "public/local/delegateaccount/js/esm/src/ManageTabs.tsx",
      lineNumber: 69,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/ManageTabs.tsx",
    lineNumber: 59,
    columnNumber: 12
  }, this);
}
__name(ManageTabs, "ManageTabs");
export {
  ManageTabs as default,
  tabAddress
};
//# sourceMappingURL=ManageTabs.dev.js.map
