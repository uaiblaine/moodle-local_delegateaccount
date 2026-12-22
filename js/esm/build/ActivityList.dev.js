var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * What was done through one delegation, newest first, narrowed by a search (words of the component, the action or the
 * event) and by a menu of the date.
 *
 * @module     local_delegateaccount/ActivityList
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { DEFAULT_PAGE_SIZE } from "./common/paging";
import DateMenu from "./components/DateMenu";
import ListBox from "./components/ListBox";
import Pager from "./components/Pager";
import Screen from "./components/Screen";
import { Bar, NameBars, skeletonRows } from "./components/Skeleton";
import Toolbar from "./components/Toolbar";
import useList from "./hooks/useList";
import useListSearch from "./hooks/useListSearch";
import useText from "./hooks/useText";
import { getActivityList } from "./repository";
const DEFAULTS = { datefrom: "", dateto: "", search: "", page: 0, perpage: DEFAULT_PAGE_SIZE };
function Events({ rows, perpage }) {
  const text = useText();
  return /* @__PURE__ */ jsxDEV("table", { className: "table table-hover", children: [
    /* @__PURE__ */ jsxDEV("caption", { className: "visually-hidden", children: text("list_caption_activity") }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
      lineNumber: 39,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("colgroup", { children: [
      /* @__PURE__ */ jsxDEV("col", { "data-column": "datetime" }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
        lineNumber: 40,
        columnNumber: 19
      }, this),
      /* @__PURE__ */ jsxDEV("col", { "data-column": "name" }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
        lineNumber: 40,
        columnNumber: 49
      }, this),
      /* @__PURE__ */ jsxDEV("col", {}, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
        lineNumber: 40,
        columnNumber: 75
      }, this),
      /* @__PURE__ */ jsxDEV("col", {}, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
        lineNumber: 40,
        columnNumber: 82
      }, this),
      /* @__PURE__ */ jsxDEV("col", { "data-column": "date" }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
        lineNumber: 40,
        columnNumber: 89
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
      lineNumber: 40,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("thead", { children: /* @__PURE__ */ jsxDEV("tr", { children: [
      /* @__PURE__ */ jsxDEV("th", { scope: "col", children: text("core:time") }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
        lineNumber: 43,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV("th", { scope: "col", children: text("activity_event") }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
        lineNumber: 44,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV("th", { scope: "col", children: text("activity_context") }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
        lineNumber: 45,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV("th", { scope: "col", children: text("activity_related") }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
        lineNumber: 46,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV("th", { scope: "col", children: text("activity_ip") }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
        lineNumber: 47,
        columnNumber: 17
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
      lineNumber: 42,
      columnNumber: 13
    }, this) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
      lineNumber: 41,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("tbody", { children: [
      rows === null && skeletonRows(perpage).map((index) => /* @__PURE__ */ jsxDEV("tr", { "aria-hidden": "true", children: [
        /* @__PURE__ */ jsxDEV("td", { children: /* @__PURE__ */ jsxDEV(Bar, {}, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 52,
          columnNumber: 21
        }, this) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 52,
          columnNumber: 17
        }, this),
        /* @__PURE__ */ jsxDEV("th", { children: /* @__PURE__ */ jsxDEV(NameBars, {}, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 53,
          columnNumber: 21
        }, this) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 53,
          columnNumber: 17
        }, this),
        /* @__PURE__ */ jsxDEV("td", { children: /* @__PURE__ */ jsxDEV(Bar, {}, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 54,
          columnNumber: 21
        }, this) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 54,
          columnNumber: 17
        }, this),
        /* @__PURE__ */ jsxDEV("td", { children: /* @__PURE__ */ jsxDEV(Bar, { width: 50 }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 55,
          columnNumber: 21
        }, this) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 55,
          columnNumber: 17
        }, this),
        /* @__PURE__ */ jsxDEV("td", { children: /* @__PURE__ */ jsxDEV(Bar, {}, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 56,
          columnNumber: 21
        }, this) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 56,
          columnNumber: 17
        }, this)
      ] }, index, true, {
        fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
        lineNumber: 51,
        columnNumber: 68
      }, this)),
      rows?.map((row) => /* @__PURE__ */ jsxDEV("tr", { children: [
        /* @__PURE__ */ jsxDEV("td", { className: "text-wrap", children: row.time }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 59,
          columnNumber: 17
        }, this),
        /* @__PURE__ */ jsxDEV("th", { scope: "row", children: /* @__PURE__ */ jsxDEV("span", { className: "d-flex flex-column", children: [
          row.eventurl ? /* @__PURE__ */ jsxDEV("a", { className: "text-truncate", href: row.eventurl, title: row.eventname, children: row.eventname }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
            lineNumber: 63,
            columnNumber: 31
          }, this) : /* @__PURE__ */ jsxDEV("span", { className: "text-truncate", title: row.eventname, children: row.eventname }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
            lineNumber: 64,
            columnNumber: 31
          }, this),
          /* @__PURE__ */ jsxDEV("span", { className: "small fw-normal text-muted text-truncate", title: `${row.component} \xB7 ${row.description}`, children: [
            row.component,
            " \xB7 ",
            row.description
          ] }, void 0, true, {
            fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
            lineNumber: 65,
            columnNumber: 25
          }, this)
        ] }, void 0, true, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 61,
          columnNumber: 21
        }, this) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 60,
          columnNumber: 17
        }, this),
        /* @__PURE__ */ jsxDEV("td", { className: "text-truncate", title: row.contextname, children: row.contexturl ? /* @__PURE__ */ jsxDEV("a", { href: row.contexturl, children: row.contextname }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 71,
          columnNumber: 39
        }, this) : row.contextname }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 70,
          columnNumber: 17
        }, this),
        /* @__PURE__ */ jsxDEV("td", { className: "text-truncate", children: row.relateduser || "-" }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 73,
          columnNumber: 17
        }, this),
        /* @__PURE__ */ jsxDEV("td", { className: "text-truncate", children: row.ip || "-" }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 74,
          columnNumber: 17
        }, this)
      ] }, row.id, true, {
        fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
        lineNumber: 58,
        columnNumber: 33
      }, this))
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
      lineNumber: 50,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
    lineNumber: 38,
    columnNumber: 12
  }, this);
}
__name(Events, "Events");
function Activity({ delegationid, mindate, maxdate }) {
  const text = useText();
  const list = useList(DEFAULTS, (state2) => getActivityList({ delegationid, ...state2 }));
  const { state, page, update } = list;
  const [search, setSearch] = useListSearch(String(state.search), update);
  const filtered = state.search !== "" || state.datefrom !== "" || state.dateto !== "";
  const reset = /* @__PURE__ */ __name(() => {
    setSearch("");
    update({ search: "", datefrom: "", dateto: "" });
  }, "reset");
  const rows = list.skeleton || !page ? null : page.rows;
  return /* @__PURE__ */ jsxDEV("section", { "data-region": "list", className: "d-grid gap-3", children: [
    /* @__PURE__ */ jsxDEV(Toolbar, { search, onSearch: setSearch, label: text("activity_search"), filtered, onClear: reset, children: /* @__PURE__ */ jsxDEV(
      DateMenu,
      {
        label: text("activity_filter_date"),
        from: String(state.datefrom),
        to: String(state.dateto),
        min: mindate,
        max: maxdate,
        onChange: ([datefrom, dateto]) => update({ datefrom, dateto })
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
        lineNumber: 99,
        columnNumber: 13
      },
      this
    ) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
      lineNumber: 98,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("div", { className: "card", children: [
      /* @__PURE__ */ jsxDEV(
        ListBox,
        {
          busy: list.busy,
          error: list.error,
          onRetry: list.refresh,
          isEmpty: rows?.length === 0,
          onClear: filtered ? reset : void 0,
          empty: {
            icon: "i/log",
            title: text("activity_empty_title"),
            message: text(page?.haslog === false ? "activity_nolog" : "activity_empty_text")
          },
          children: /* @__PURE__ */ jsxDEV(Events, { rows, perpage: Number(state.perpage) }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
            lineNumber: 109,
            columnNumber: 17
          }, this)
        },
        void 0,
        false,
        {
          fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
          lineNumber: 103,
          columnNumber: 13
        },
        this
      ),
      /* @__PURE__ */ jsxDEV(Pager, { page: Number(state.page), perpage: Number(state.perpage), total: page?.total ?? 0, onChange: update }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
        lineNumber: 111,
        columnNumber: 13
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
      lineNumber: 102,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
    lineNumber: 97,
    columnNumber: 12
  }, this);
}
__name(Activity, "Activity");
function ActivityList({ icons, placeholder, ...report }) {
  return /* @__PURE__ */ jsxDEV(Screen, { icons, placeholder, children: /* @__PURE__ */ jsxDEV(Activity, { ...report }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
    lineNumber: 123,
    columnNumber: 60
  }, this) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/ActivityList.tsx",
    lineNumber: 123,
    columnNumber: 12
  }, this);
}
__name(ActivityList, "ActivityList");
export {
  ActivityList as default
};
//# sourceMappingURL=ActivityList.dev.js.map
