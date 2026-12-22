var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The header of a column that sorts its list.
 *
 * @module     local_delegateaccount/components/SortHeader
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
function SortHeader({ column, label, sorting }) {
  const { sort, direction, onSort } = sorting;
  const sorted = sort === column;
  const order = direction === "desc" ? "descending" : "ascending";
  return /* @__PURE__ */ jsxDEV("th", { scope: "col", "data-sort": column, "aria-sort": sorted ? order : void 0, children: /* @__PURE__ */ jsxDEV(
    "button",
    {
      type: "button",
      className: "table-sort",
      "data-action": "sort",
      onClick: () => onSort(column, sorted && direction === "asc" ? "desc" : "asc"),
      children: label
    },
    void 0,
    false,
    {
      fileName: "public/local/delegateaccount/js/esm/src/components/SortHeader.tsx",
      lineNumber: 32,
      columnNumber: 9
    },
    this
  ) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/SortHeader.tsx",
    lineNumber: 31,
    columnNumber: 12
  }, this);
}
__name(SortHeader, "SortHeader");
export {
  SortHeader as default
};
//# sourceMappingURL=SortHeader.dev.js.map
