var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The shape of what is loading: bars in the place of the texts of a row.
 *
 * @module     local_delegateaccount/components/Skeleton
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { DEFAULT_PAGE_SIZE } from "../common/paging";
const skeletonRows = /* @__PURE__ */ __name((perpage) => Array.from({ length: Math.min(perpage, DEFAULT_PAGE_SIZE) }, (_, index) => index), "skeletonRows");
function Bar({ width = 75 }) {
  return /* @__PURE__ */ jsxDEV("span", { className: `placeholder w-${width}` }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/Skeleton.tsx",
    lineNumber: 30,
    columnNumber: 12
  }, this);
}
__name(Bar, "Bar");
function NameBars() {
  return /* @__PURE__ */ jsxDEV("span", { className: "d-flex flex-column", children: [
    /* @__PURE__ */ jsxDEV("span", { className: "placeholder w-75" }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Skeleton.tsx",
      lineNumber: 40,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("span", { className: "placeholder w-50 small" }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Skeleton.tsx",
      lineNumber: 41,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/Skeleton.tsx",
    lineNumber: 39,
    columnNumber: 12
  }, this);
}
__name(NameBars, "NameBars");
function CardBars() {
  return /* @__PURE__ */ jsxDEV("div", { className: "card h-100", children: /* @__PURE__ */ jsxDEV("div", { className: "card-body d-flex flex-column gap-3", children: [
    /* @__PURE__ */ jsxDEV(Bar, {}, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Skeleton.tsx",
      lineNumber: 52,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV(Bar, { width: 50 }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Skeleton.tsx",
      lineNumber: 52,
      columnNumber: 16
    }, this),
    /* @__PURE__ */ jsxDEV(Bar, { width: 25 }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Skeleton.tsx",
      lineNumber: 52,
      columnNumber: 34
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/Skeleton.tsx",
    lineNumber: 51,
    columnNumber: 40
  }, this) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/Skeleton.tsx",
    lineNumber: 51,
    columnNumber: 12
  }, this);
}
__name(CardBars, "CardBars");
export {
  Bar,
  CardBars,
  NameBars,
  skeletonRows
};
//# sourceMappingURL=Skeleton.dev.js.map
