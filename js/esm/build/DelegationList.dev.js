var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A list of delegations, of one person or of everyone, and what can be done to one or to many of them: change their
 * period, change or copy their session permissions, and revoke them.
 *
 * @module     local_delegateaccount/DelegationList
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useState } from "react";
import { openPeriod, showResult } from "./common/delegations";
import { eventTypes } from "./common/events";
import { describeError, toast } from "./common/feedback";
import { DEFAULT_PAGE_SIZE } from "./common/paging";
import BulkPermissions from "./components/BulkPermissions";
import DelegationsTable from "./components/DelegationsTable";
import FloatBar from "./components/FloatBar";
import Icon from "./components/Icon";
import ListBox from "./components/ListBox";
import Pager from "./components/Pager";
import RevokeDialog from "./components/RevokeDialog";
import Screen from "./components/Screen";
import StatusMenu from "./components/StatusMenu";
import Toolbar from "./components/Toolbar";
import useDocumentEvent from "./hooks/useDocumentEvent";
import useList from "./hooks/useList";
import useListSearch from "./hooks/useListSearch";
import useText from "./hooks/useText";
import { getDelegationIds, getDelegationList } from "./repository";
const matchingIds = /* @__PURE__ */ __name(async (filters) => {
  const { ids, error } = await getDelegationIds(filters);
  if (error) {
    throw new Error(error);
  }
  return ids;
}, "matchingIds");
function Delegations(props) {
  const { realuserid, status, canbulk, canupdate, canrevoke, canpermissions, initial } = props;
  const text = useText();
  const list = useList(
    { search: "", status, sort: "account", direction: "asc", page: 0, perpage: DEFAULT_PAGE_SIZE },
    (state2) => getDelegationList({ realuserid, status: String(state2.status), search: String(state2.search) }, {
      sort: String(state2.sort),
      direction: String(state2.direction),
      page: Number(state2.page),
      perpage: Number(state2.perpage)
    }),
    initial
  );
  const { state, page, update, selected, all } = list;
  const [search, setSearch] = useListSearch(String(state.search), update);
  const [revoking, setRevoking] = useState([]);
  const [bulk, setBulk] = useState(false);
  useDocumentEvent(eventTypes.delegationsChanged, list.refresh);
  const filters = { realuserid, status: String(state.status), search: String(state.search) };
  const filtered = state.search !== "" || state.status !== "";
  const reset = /* @__PURE__ */ __name(() => {
    setSearch("");
    update({ search: "", status: "" });
  }, "reset");
  const rows = list.skeleton || !page ? null : page.rows;
  const total = page?.total ?? 0;
  const count = all ? total : selected.size;
  const selectable = (page?.rows ?? []).filter((row) => row.selectable);
  const full = selectable.length > 0 && selectable.every(({ id }) => selected.has(id));
  const done = /* @__PURE__ */ __name(() => {
    list.clear();
    list.refresh();
  }, "done");
  const act = /* @__PURE__ */ __name(async (id, action) => {
    try {
      if (id) {
        await action([id]);
      } else {
        await action(all ? await matchingIds(filters) : Array.from(selected));
      }
    } catch (error) {
      await toast(describeError(error), "danger");
    }
  }, "act");
  const edit = /* @__PURE__ */ __name((id, trigger) => act(
    id,
    (ids) => openPeriod(realuserid, ids, trigger, text, (result) => {
      done();
      void showResult(result);
    })
  ), "edit");
  const revoke = /* @__PURE__ */ __name((id) => act(id, setRevoking), "revoke");
  return /* @__PURE__ */ jsxDEV("section", { "data-region": "list", className: "d-grid gap-3", children: [
    /* @__PURE__ */ jsxDEV(
      Toolbar,
      {
        search,
        onSearch: setSearch,
        label: text(realuserid ? "search_accounts" : "search_delegations"),
        filtered,
        onClear: reset,
        children: /* @__PURE__ */ jsxDEV(StatusMenu, { chosen: String(state.status), counts: page?.counts, statuses: [
          { key: "active", label: text("delegation_status_active") },
          { key: "scheduled", label: text("delegation_status_scheduled") },
          { key: "expired", label: text("delegation_status_expired") },
          { key: "revoked", label: text("delegation_status_revoked") }
        ], onChange: (chosen) => update({ status: chosen }) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
          lineNumber: 118,
          columnNumber: 13
        }, this)
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
        lineNumber: 116,
        columnNumber: 9
      },
      this
    ),
    /* @__PURE__ */ jsxDEV("div", { className: "card", children: [
      /* @__PURE__ */ jsxDEV(
        ListBox,
        {
          table: "delegations",
          busy: list.busy,
          error: list.error,
          onRetry: list.refresh,
          isEmpty: rows?.length === 0,
          onClear: filtered ? reset : void 0,
          empty: { icon: "i/users", title: text("empty_delegations_title"), message: text("empty_delegations_text") },
          children: /* @__PURE__ */ jsxDEV(
            DelegationsTable,
            {
              rows,
              perpage: Number(state.perpage),
              showrealuser: !realuserid,
              canselect: canbulk,
              isSelected: (id) => all || selected.has(id),
              onSelect: list.select,
              actions: { onEdit: /* @__PURE__ */ __name((id, trigger) => void edit(id, trigger), "onEdit"), onRevoke: /* @__PURE__ */ __name((id) => void revoke(id), "onRevoke") },
              sorting: {
                sort: String(state.sort),
                direction: String(state.direction),
                onSort: /* @__PURE__ */ __name((sort, direction) => update({ sort, direction, page: 0 }), "onSort")
              }
            },
            void 0,
            false,
            {
              fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
              lineNumber: 129,
              columnNumber: 17
            },
            this
          )
        },
        void 0,
        false,
        {
          fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
          lineNumber: 126,
          columnNumber: 13
        },
        this
      ),
      /* @__PURE__ */ jsxDEV(Pager, { page: Number(state.page), perpage: Number(state.perpage), total, onChange: update }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
        lineNumber: 138,
        columnNumber: 13
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
      lineNumber: 125,
      columnNumber: 9
    }, this),
    canbulk && /* @__PURE__ */ jsxDEV(
      FloatBar,
      {
        count,
        total,
        label: text("bulk_region"),
        onClear: list.clear,
        onAll: !all && full && total > selectable.length ? () => list.setAll(true) : void 0,
        children: [
          canupdate && /* @__PURE__ */ jsxDEV(
            "button",
            {
              type: "button",
              className: "btn btn-primary btn-tonal btn-sm",
              "data-action": "bulk-edit",
              onClick: (event) => void edit(0, event.currentTarget),
              children: [
                /* @__PURE__ */ jsxDEV(Icon, { name: "t/edit" }, void 0, false, {
                  fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
                  lineNumber: 143,
                  columnNumber: 72
                }, this),
                " ",
                text("edit_period")
              ]
            },
            void 0,
            true,
            {
              fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
              lineNumber: 142,
              columnNumber: 27
            },
            this
          ),
          canpermissions && /* @__PURE__ */ jsxDEV(
            "button",
            {
              type: "button",
              className: "btn btn-info btn-tonal btn-sm",
              "data-action": "bulk-permissions",
              onClick: () => setBulk(true),
              children: [
                /* @__PURE__ */ jsxDEV(Icon, { name: "i/permissions" }, void 0, false, {
                  fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
                  lineNumber: 145,
                  columnNumber: 47
                }, this),
                " ",
                text("session_permissions")
              ]
            },
            void 0,
            true,
            {
              fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
              lineNumber: 144,
              columnNumber: 32
            },
            this
          ),
          canrevoke && /* @__PURE__ */ jsxDEV(
            "button",
            {
              type: "button",
              className: "btn btn-danger btn-tonal btn-sm",
              "data-action": "bulk-revoke",
              onClick: () => void revoke(0),
              children: [
                /* @__PURE__ */ jsxDEV(Icon, { name: "t/delete" }, void 0, false, {
                  fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
                  lineNumber: 147,
                  columnNumber: 48
                }, this),
                " ",
                text("revoke")
              ]
            },
            void 0,
            true,
            {
              fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
              lineNumber: 146,
              columnNumber: 27
            },
            this
          )
        ]
      },
      void 0,
      true,
      {
        fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
        lineNumber: 140,
        columnNumber: 21
      },
      this
    ),
    revoking.length > 0 && /* @__PURE__ */ jsxDEV(RevokeDialog, { ids: revoking, onClose: () => setRevoking([]), onRevoked: async (revoked) => {
      done();
      await toast(text("revoked_count", revoked));
    } }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
      lineNumber: 149,
      columnNumber: 33
    }, this),
    bulk && /* @__PURE__ */ jsxDEV(
      BulkPermissions,
      {
        selection: { delegationids: all ? [] : Array.from(selected), all, filters },
        count,
        onApplied: done,
        onClose: () => setBulk(false)
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
        lineNumber: 153,
        columnNumber: 18
      },
      this
    )
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
    lineNumber: 115,
    columnNumber: 12
  }, this);
}
__name(Delegations, "Delegations");
function DelegationList({ icons, placeholder, ...list }) {
  return /* @__PURE__ */ jsxDEV(Screen, { icons, placeholder, children: /* @__PURE__ */ jsxDEV(Delegations, { ...list }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
    lineNumber: 165,
    columnNumber: 60
  }, this) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/DelegationList.tsx",
    lineNumber: 165,
    columnNumber: 12
  }, this);
}
__name(DelegationList, "DelegationList");
export {
  DelegationList as default
};
//# sourceMappingURL=DelegationList.dev.js.map
