var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The table of the people of the management page: the accounts each one is using now and the next change of their
 * delegations.
 *
 * @module     local_delegateaccount/components/PeopleTable
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import Avatar from "./Avatar";
import Icon from "./Icon";
import Person from "./Person";
import { Bar, NameBars, skeletonRows } from "./Skeleton";
import SortHeader from "./SortHeader";
import useText from "../hooks/useText";
function Accounts({ row }) {
  const text = useText();
  if (row.accounts.length === 0) {
    return /* @__PURE__ */ jsxDEV("span", { className: "text-muted", children: text("current_accounts_none") }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
      lineNumber: 31,
      columnNumber: 16
    }, this);
  }
  return /* @__PURE__ */ jsxDEV("span", { "data-region": "avatars", children: [
    row.accounts.map((account) => /* @__PURE__ */ jsxDEV("span", { role: "img", "aria-label": account.fullname, title: account.fullname, children: /* @__PURE__ */ jsxDEV(Avatar, { user: account, size: account.size }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
      lineNumber: 35,
      columnNumber: 13
    }, this) }, account.id, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
      lineNumber: 34,
      columnNumber: 40
    }, this)),
    row.moreaccounts > 0 && /* @__PURE__ */ jsxDEV("a", { className: "userinitials size-30", href: row.url, title: row.morelabel, children: [
      text("current_accounts_more", row.moreaccounts),
      /* @__PURE__ */ jsxDEV("span", { className: "visually-hidden", children: [
        " ",
        row.morelabel
      ] }, void 0, true, {
        fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
        lineNumber: 38,
        columnNumber: 62
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
      lineNumber: 37,
      columnNumber: 34
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
    lineNumber: 33,
    columnNumber: 12
  }, this);
}
__name(Accounts, "Accounts");
function PeopleTable({ rows, perpage, sorting, onCreate }) {
  const text = useText();
  return /* @__PURE__ */ jsxDEV("table", { className: "table table-hover", children: [
    /* @__PURE__ */ jsxDEV("caption", { className: "visually-hidden", children: text("list_caption_people") }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
      lineNumber: 61,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("colgroup", { children: [
      /* @__PURE__ */ jsxDEV("col", { "data-column": "name" }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
        lineNumber: 62,
        columnNumber: 19
      }, this),
      /* @__PURE__ */ jsxDEV("col", {}, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
        lineNumber: 62,
        columnNumber: 45
      }, this),
      /* @__PURE__ */ jsxDEV("col", {}, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
        lineNumber: 62,
        columnNumber: 52
      }, this),
      /* @__PURE__ */ jsxDEV("col", { "data-column": "actions" }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
        lineNumber: 62,
        columnNumber: 59
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
      lineNumber: 62,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("thead", { children: /* @__PURE__ */ jsxDEV("tr", { children: [
      /* @__PURE__ */ jsxDEV(SortHeader, { column: "name", label: text("authoriseduser"), sorting }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
        lineNumber: 65,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV(SortHeader, { column: "accounts", label: text("current_accounts"), sorting }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
        lineNumber: 66,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV(SortHeader, { column: "next", label: text("next_change"), sorting }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
        lineNumber: 67,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV("th", { scope: "col", className: "table-actions", children: /* @__PURE__ */ jsxDEV("span", { className: "visually-hidden", children: text("core:actions") }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
        lineNumber: 68,
        columnNumber: 59
      }, this) }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
        lineNumber: 68,
        columnNumber: 17
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
      lineNumber: 64,
      columnNumber: 13
    }, this) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
      lineNumber: 63,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("tbody", { children: [
      rows === null && skeletonRows(perpage).map((index) => /* @__PURE__ */ jsxDEV("tr", { "aria-hidden": "true", children: [
        /* @__PURE__ */ jsxDEV("th", { children: /* @__PURE__ */ jsxDEV(NameBars, {}, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
          lineNumber: 73,
          columnNumber: 21
        }, this) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
          lineNumber: 73,
          columnNumber: 17
        }, this),
        /* @__PURE__ */ jsxDEV("td", { children: /* @__PURE__ */ jsxDEV(Bar, { width: 50 }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
          lineNumber: 74,
          columnNumber: 21
        }, this) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
          lineNumber: 74,
          columnNumber: 17
        }, this),
        /* @__PURE__ */ jsxDEV("td", { children: /* @__PURE__ */ jsxDEV(Bar, {}, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
          lineNumber: 75,
          columnNumber: 21
        }, this) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
          lineNumber: 75,
          columnNumber: 17
        }, this),
        /* @__PURE__ */ jsxDEV("td", { className: "table-actions", children: /* @__PURE__ */ jsxDEV("span", { className: "placeholder" }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
          lineNumber: 76,
          columnNumber: 47
        }, this) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
          lineNumber: 76,
          columnNumber: 17
        }, this)
      ] }, index, true, {
        fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
        lineNumber: 72,
        columnNumber: 68
      }, this)),
      rows?.map((row) => /* @__PURE__ */ jsxDEV("tr", { children: [
        /* @__PURE__ */ jsxDEV("th", { scope: "row", children: /* @__PURE__ */ jsxDEV(Person, { user: row.user }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
          lineNumber: 79,
          columnNumber: 33
        }, this) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
          lineNumber: 79,
          columnNumber: 17
        }, this),
        /* @__PURE__ */ jsxDEV("td", { children: /* @__PURE__ */ jsxDEV(Accounts, { row }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
          lineNumber: 80,
          columnNumber: 21
        }, this) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
          lineNumber: 80,
          columnNumber: 17
        }, this),
        /* @__PURE__ */ jsxDEV("td", { children: row.next.kind ? /* @__PURE__ */ jsxDEV("span", { className: "d-flex flex-column align-items-start gap-1", children: [
          /* @__PURE__ */ jsxDEV("span", { className: `badge badge-soft rounded-pill text-bg-${row.next.tone}`, children: row.next.label }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
            lineNumber: 84,
            columnNumber: 29
          }, this),
          /* @__PURE__ */ jsxDEV("span", { className: "small text-muted", children: row.next.relative }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
            lineNumber: 85,
            columnNumber: 29
          }, this)
        ] }, void 0, true, {
          fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
          lineNumber: 83,
          columnNumber: 27
        }, this) : /* @__PURE__ */ jsxDEV("span", { className: "text-muted", children: row.next.label }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
          lineNumber: 87,
          columnNumber: 27
        }, this) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
          lineNumber: 81,
          columnNumber: 17
        }, this),
        /* @__PURE__ */ jsxDEV("td", { className: "table-actions", children: /* @__PURE__ */ jsxDEV(
          "button",
          {
            type: "button",
            className: "btn btn-primary btn-tonal btn-icon btn-sm",
            "data-action": "create",
            title: row.cancreate ? row.addlabel : void 0,
            "aria-label": row.addlabel,
            disabled: !row.cancreate,
            onClick: (event) => onCreate(row.user.id, event.currentTarget),
            children: /* @__PURE__ */ jsxDEV(Icon, { name: "t/add" }, void 0, false, {
              fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
              lineNumber: 92,
              columnNumber: 89
            }, this)
          },
          void 0,
          false,
          {
            fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
            lineNumber: 90,
            columnNumber: 21
          },
          this
        ) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
          lineNumber: 89,
          columnNumber: 17
        }, this)
      ] }, row.user.id, true, {
        fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
        lineNumber: 78,
        columnNumber: 33
      }, this))
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
      lineNumber: 71,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/PeopleTable.tsx",
    lineNumber: 60,
    columnNumber: 12
  }, this);
}
__name(PeopleTable, "PeopleTable");
export {
  PeopleTable as default
};
//# sourceMappingURL=PeopleTable.dev.js.map
