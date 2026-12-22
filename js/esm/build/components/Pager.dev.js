var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The foot of a list: the rows per page, which rows are shown and the arrows.
 *
 * @module     local_delegateaccount/components/Pager
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useId } from "react";
import Icon from "./Icon";
import SelectMenu from "./SelectMenu";
import { fitPageSizes, pageRange } from "../common/paging";
import useText from "../hooks/useText";
function Pager({ page, perpage, total, onChange }) {
  const text = useText();
  const id = useId();
  const { from, to, lastpage } = pageRange(page, perpage, total);
  const { sizes, shown } = fitPageSizes(perpage, total);
  const arrows = [
    { action: "first", icon: "t/angles-left", label: text("core:firstpage"), target: 0, disabled: page === 0 },
    { action: "prev", icon: "i/previous", label: text("previous_page"), target: page - 1, disabled: page === 0 },
    { action: "next", icon: "i/next", label: text("next_page"), target: page + 1, disabled: page >= lastpage },
    { action: "last", icon: "t/angles-right", label: text("core:lastpage"), target: lastpage, disabled: page >= lastpage }
  ];
  return /* @__PURE__ */ jsxDEV("div", { className: "table-foot", "data-region": "foot", children: /* @__PURE__ */ jsxDEV("div", { "data-region": "pager", className: "d-flex flex-wrap align-items-center justify-content-between gap-3", children: [
    /* @__PURE__ */ jsxDEV("div", { className: "d-flex align-items-center gap-2", children: [
      /* @__PURE__ */ jsxDEV("label", { htmlFor: id, children: text("rows_per_page") }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/Pager.tsx",
        lineNumber: 47,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV(
        SelectMenu,
        {
          id,
          className: "form-select-sm",
          region: "perpage",
          label: text("rows_per_page"),
          value: String(shown),
          options: sizes.map((size) => ({ value: String(size), label: String(size) })),
          onChange: (size) => onChange({ perpage: Number(size), page: 0 })
        },
        void 0,
        false,
        {
          fileName: "public/local/delegateaccount/js/esm/src/components/Pager.tsx",
          lineNumber: 48,
          columnNumber: 17
        },
        this
      )
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Pager.tsx",
      lineNumber: 46,
      columnNumber: 13
    }, this),
    /* @__PURE__ */ jsxDEV("div", { className: "d-flex flex-wrap align-items-center gap-3", children: [
      /* @__PURE__ */ jsxDEV("span", { className: "text-nowrap", role: "status", "data-region": "range", children: text("pager_range", { from, to, total }) }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/Pager.tsx",
        lineNumber: 53,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV("div", { className: "btn-group", role: "group", "aria-label": text("core:pagedcontentnavigation"), children: arrows.map(({ action, icon, label, target, disabled }) => /* @__PURE__ */ jsxDEV(
        "button",
        {
          type: "button",
          className: "btn btn-outline-secondary btn-sm btn-icon",
          "data-action": action,
          title: label,
          "aria-label": label,
          disabled,
          onClick: () => onChange({ page: target }),
          children: /* @__PURE__ */ jsxDEV(Icon, { name: icon }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/components/Pager.tsx",
            lineNumber: 57,
            columnNumber: 86
          }, this)
        },
        action,
        false,
        {
          fileName: "public/local/delegateaccount/js/esm/src/components/Pager.tsx",
          lineNumber: 55,
          columnNumber: 78
        },
        this
      )) }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/Pager.tsx",
        lineNumber: 54,
        columnNumber: 17
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Pager.tsx",
      lineNumber: 52,
      columnNumber: 13
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/Pager.tsx",
    lineNumber: 45,
    columnNumber: 9
  }, this) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/Pager.tsx",
    lineNumber: 44,
    columnNumber: 12
  }, this);
}
__name(Pager, "Pager");
export {
  Pager as default
};
//# sourceMappingURL=Pager.dev.js.map
