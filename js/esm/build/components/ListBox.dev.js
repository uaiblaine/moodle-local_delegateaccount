var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The box of a list, as tall as the window leaves it: its rows, the empty state, or the error that did not let them
 * load, with the way to try again.
 *
 * @module     local_delegateaccount/components/ListBox
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useImperativeHandle, useRef } from "react";
import Empty from "./Empty";
import Icon from "./Icon";
import { describeError } from "../common/feedback";
import useFitHeight from "../hooks/useFitHeight";
import useText from "../hooks/useText";
function ListBox({
  ref,
  region = "tablewrap",
  table,
  busy,
  error,
  onRetry,
  isEmpty,
  empty,
  onClear,
  surface,
  children
}) {
  const text = useText();
  const box = useRef(null);
  useImperativeHandle(ref, () => box.current, []);
  useFitHeight(box);
  let body = /* @__PURE__ */ jsxDEV("div", { "data-region": "table", children }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ListBox.tsx",
    lineNumber: 73,
    columnNumber: 16
  }, this);
  if (error !== null) {
    body = /* @__PURE__ */ jsxDEV("div", { "data-region": "error", className: surface, children: /* @__PURE__ */ jsxDEV("div", { className: "d-flex flex-column align-items-center gap-3 p-3", children: [
      /* @__PURE__ */ jsxDEV("div", { className: "alert alert-danger", role: "alert", children: text("error_loading", describeError(error)) }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ListBox.tsx",
        lineNumber: 77,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-outline-secondary btn-sm", "data-action": "retry", onClick: onRetry, children: [
        /* @__PURE__ */ jsxDEV(Icon, { name: "i/reload" }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/ListBox.tsx",
          lineNumber: 79,
          columnNumber: 21
        }, this),
        " ",
        text("try_again")
      ] }, void 0, true, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ListBox.tsx",
        lineNumber: 78,
        columnNumber: 17
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ListBox.tsx",
      lineNumber: 76,
      columnNumber: 13
    }, this) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ListBox.tsx",
      lineNumber: 75,
      columnNumber: 16
    }, this);
  } else if (isEmpty) {
    const state = onClear ? { icon: "i/search", title: text("empty_search_title"), message: text("empty_search_text"), onClear } : empty;
    body = /* @__PURE__ */ jsxDEV("div", { "data-region": "empty", className: surface, children: /* @__PURE__ */ jsxDEV(Empty, { ...state }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ListBox.tsx",
      lineNumber: 87,
      columnNumber: 61
    }, this) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ListBox.tsx",
      lineNumber: 87,
      columnNumber: 16
    }, this);
  }
  return /* @__PURE__ */ jsxDEV(
    "div",
    {
      ref: box,
      className: region === "tablewrap" ? "table-responsive" : void 0,
      "data-region": region,
      "data-table": table,
      "aria-busy": busy || void 0,
      children: body
    },
    void 0,
    false,
    {
      fileName: "public/local/delegateaccount/js/esm/src/components/ListBox.tsx",
      lineNumber: 89,
      columnNumber: 12
    },
    this
  );
}
__name(ListBox, "ListBox");
export {
  ListBox as default
};
//# sourceMappingURL=ListBox.dev.js.map
