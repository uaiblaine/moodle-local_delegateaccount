var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The accounts a person may open now, as cards, searched as they type.
 *
 * @module     local_delegateaccount/MyAccounts
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { DEFAULT_PAGE_SIZE } from "./common/paging";
import Icon from "./components/Icon";
import ListBox from "./components/ListBox";
import Pager from "./components/Pager";
import Person from "./components/Person";
import Screen from "./components/Screen";
import { CardBars, skeletonRows } from "./components/Skeleton";
import Toolbar from "./components/Toolbar";
import useList from "./hooks/useList";
import useListSearch from "./hooks/useListSearch";
import useText from "./hooks/useText";
import { getMyAccounts } from "./repository";
const DEFAULTS = { search: "", page: 0, perpage: DEFAULT_PAGE_SIZE };
function Accounts({ initial }) {
  const text = useText();
  const list = useList(
    DEFAULTS,
    (state2) => getMyAccounts(String(state2.search), { page: Number(state2.page), perpage: Number(state2.perpage) }),
    initial
  );
  const { state, page, update } = list;
  const [search, setSearch] = useListSearch(String(state.search), update);
  const filtered = state.search !== "";
  const reset = /* @__PURE__ */ __name(() => {
    setSearch("");
    update({ search: "" });
  }, "reset");
  const loading = list.skeleton || !page;
  return /* @__PURE__ */ jsxDEV("section", { "data-region": "list", className: "d-grid gap-3", children: [
    /* @__PURE__ */ jsxDEV(Toolbar, { search, onSearch: setSearch, label: text("search_accounts"), filtered, onClear: reset }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
      lineNumber: 51,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV(
      ListBox,
      {
        region: "cardwrap",
        surface: "card",
        busy: list.busy,
        error: list.error,
        onRetry: list.refresh,
        isEmpty: !loading && page.total === 0,
        onClear: filtered ? reset : void 0,
        empty: { icon: "i/switch", title: text("empty_mine_title"), message: text("empty_mine_text") },
        children: /* @__PURE__ */ jsxDEV("ul", { "data-region": "account-cards", children: [
          loading && skeletonRows(Number(state.perpage)).map((index) => /* @__PURE__ */ jsxDEV("li", { "aria-hidden": "true", children: /* @__PURE__ */ jsxDEV(CardBars, {}, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
            lineNumber: 57,
            columnNumber: 21
          }, this) }, index, false, {
            fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
            lineNumber: 56,
            columnNumber: 80
          }, this)),
          !loading && page.rows.map((row) => /* @__PURE__ */ jsxDEV("li", { children: /* @__PURE__ */ jsxDEV("div", { className: "card card-hover h-100", children: /* @__PURE__ */ jsxDEV("div", { className: "card-body d-flex flex-column gap-3", children: [
            /* @__PURE__ */ jsxDEV(Person, { user: row.user, size: 50 }, void 0, false, {
              fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
              lineNumber: 61,
              columnNumber: 25
            }, this),
            /* @__PURE__ */ jsxDEV("span", { className: "d-flex flex-column", children: [
              /* @__PURE__ */ jsxDEV("span", { className: "small text-muted", children: text("delegation_end") }, void 0, false, {
                fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
                lineNumber: 63,
                columnNumber: 29
              }, this),
              row.end
            ] }, void 0, true, {
              fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
              lineNumber: 62,
              columnNumber: 25
            }, this),
            /* @__PURE__ */ jsxDEV("a", { className: "btn btn-outline-primary mt-auto align-self-start", href: row.loginurl, title: row.loginlabel, children: [
              /* @__PURE__ */ jsxDEV(Icon, { name: "i/switch" }, void 0, false, {
                fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
                lineNumber: 66,
                columnNumber: 29
              }, this),
              " ",
              text("open_account")
            ] }, void 0, true, {
              fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
              lineNumber: 65,
              columnNumber: 25
            }, this)
          ] }, void 0, true, {
            fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
            lineNumber: 60,
            columnNumber: 60
          }, this) }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
            lineNumber: 60,
            columnNumber: 21
          }, this) }, row.delegationid, false, {
            fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
            lineNumber: 59,
            columnNumber: 53
          }, this))
        ] }, void 0, true, {
          fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
          lineNumber: 55,
          columnNumber: 13
        }, this)
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
        lineNumber: 52,
        columnNumber: 9
      },
      this
    ),
    /* @__PURE__ */ jsxDEV(Pager, { page: Number(state.page), perpage: Number(state.perpage), total: page?.total ?? 0, onChange: update }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
      lineNumber: 72,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
    lineNumber: 50,
    columnNumber: 12
  }, this);
}
__name(Accounts, "Accounts");
function MyAccounts({ icons, placeholder, initial }) {
  return /* @__PURE__ */ jsxDEV(Screen, { icons, placeholder, children: /* @__PURE__ */ jsxDEV(Accounts, { initial }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
    lineNumber: 83,
    columnNumber: 60
  }, this) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/MyAccounts.tsx",
    lineNumber: 83,
    columnNumber: 12
  }, this);
}
__name(MyAccounts, "MyAccounts");
export {
  MyAccounts as default
};
//# sourceMappingURL=MyAccounts.dev.js.map
