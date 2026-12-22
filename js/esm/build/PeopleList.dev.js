var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The people of the management page: the ones who may use delegated accounts, or the ones who lost the permission but
 * keep delegations.
 *
 * @module     local_delegateaccount/PeopleList
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { openCreate } from "./common/delegations";
import { eventTypes } from "./common/events";
import { DEFAULT_PAGE_SIZE } from "./common/paging";
import ListBox from "./components/ListBox";
import Pager from "./components/Pager";
import PeopleTable from "./components/PeopleTable";
import Screen from "./components/Screen";
import StatusMenu from "./components/StatusMenu";
import Toolbar from "./components/Toolbar";
import useDocumentEvent from "./hooks/useDocumentEvent";
import useList from "./hooks/useList";
import useListSearch from "./hooks/useListSearch";
import useText from "./hooks/useText";
import { getUserList } from "./repository";
const DEFAULTS = { search: "", status: "", sort: "name", direction: "asc", page: 0, perpage: DEFAULT_PAGE_SIZE };
function People({ scope, initial }) {
  const text = useText();
  const list = useList(
    DEFAULTS,
    (state2) => getUserList(scope, String(state2.search), String(state2.status), {
      sort: String(state2.sort),
      direction: String(state2.direction),
      page: Number(state2.page),
      perpage: Number(state2.perpage)
    }),
    initial
  );
  const { state, page, update } = list;
  const [search, setSearch] = useListSearch(String(state.search), update);
  useDocumentEvent(eventTypes.delegationsChanged, list.refresh);
  const filtered = state.search !== "" || state.status !== "";
  const reset = /* @__PURE__ */ __name(() => {
    setSearch("");
    update({ search: "", status: "" });
  }, "reset");
  const rows = list.skeleton || !page ? null : page.rows;
  const statuses = [
    { key: "active", label: text("delegation_status_active") },
    { key: "scheduled", label: text("delegation_status_scheduled") },
    { key: "expired", label: text("delegation_status_expired") },
    { key: "revoked", label: text("delegation_status_revoked") },
    { key: "none", label: text("no_delegations") }
  ];
  const empty = scope === "historical" ? { title: text("empty_historical_title"), message: text("empty_historical_text") } : { title: text("empty_authorised_title"), message: text("empty_authorised_text") };
  return /* @__PURE__ */ jsxDEV("section", { "data-region": "list", className: "d-grid gap-3", children: [
    /* @__PURE__ */ jsxDEV(Toolbar, { search, onSearch: setSearch, label: text("search_people"), filtered, onClear: reset, children: /* @__PURE__ */ jsxDEV(
      StatusMenu,
      {
        statuses,
        chosen: String(state.status),
        counts: page?.counts,
        onChange: (status) => update({ status })
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/PeopleList.tsx",
        lineNumber: 70,
        columnNumber: 13
      },
      this
    ) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/PeopleList.tsx",
      lineNumber: 69,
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
          empty: { icon: "i/users", ...empty },
          children: /* @__PURE__ */ jsxDEV(
            PeopleTable,
            {
              rows,
              perpage: Number(state.perpage),
              onCreate: (id, trigger) => void openCreate(id, trigger, text),
              sorting: {
                sort: String(state.sort),
                direction: String(state.direction),
                onSort: /* @__PURE__ */ __name((sort, direction) => update({ sort, direction, page: 0 }), "onSort")
              }
            },
            void 0,
            false,
            {
              fileName: "public/local/delegateaccount/js/esm/src/PeopleList.tsx",
              lineNumber: 76,
              columnNumber: 17
            },
            this
          )
        },
        void 0,
        false,
        {
          fileName: "public/local/delegateaccount/js/esm/src/PeopleList.tsx",
          lineNumber: 74,
          columnNumber: 13
        },
        this
      ),
      /* @__PURE__ */ jsxDEV(Pager, { page: Number(state.page), perpage: Number(state.perpage), total: page?.total ?? 0, onChange: update }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/PeopleList.tsx",
        lineNumber: 84,
        columnNumber: 13
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/PeopleList.tsx",
      lineNumber: 73,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/PeopleList.tsx",
    lineNumber: 68,
    columnNumber: 12
  }, this);
}
__name(People, "People");
function PeopleList({ icons, placeholder, ...list }) {
  return /* @__PURE__ */ jsxDEV(Screen, { icons, placeholder, children: /* @__PURE__ */ jsxDEV(People, { ...list }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/PeopleList.tsx",
    lineNumber: 96,
    columnNumber: 60
  }, this) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/PeopleList.tsx",
    lineNumber: 96,
    columnNumber: 12
  }, this);
}
__name(PeopleList, "PeopleList");
export {
  PeopleList as default
};
//# sourceMappingURL=PeopleList.dev.js.map
