var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The menu of a date: the usual periods and, under them, the two days for any other one, which never go the wrong way
 * round.
 *
 * @module     local_delegateaccount/components/DateMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useState } from "react";
import FilterMenu from "./FilterMenu";
import { PRESETS, orderedDays, periodOf, periods } from "../common/period";
import useText from "../hooks/useText";
function DateMenu({ label, from, to, min, max, onChange }) {
  const text = useText();
  const [chosen, setChosen] = useState("");
  const preset = periodOf(from, to, chosen);
  let value = "";
  if (preset) {
    value = text(`filter_date_${preset}`);
  } else if (from && to) {
    value = text("filter_date_range", { from, to });
  } else if (from || to) {
    value = text(from ? "filter_date_since" : "filter_date_until", from || to);
  }
  return /* @__PURE__ */ jsxDEV(FilterMenu, { name: "date", label, value, onClear: () => onChange(["", ""]), children: ({ id, close }) => /* @__PURE__ */ jsxDEV("div", { id, "data-region": "menu", role: "group", "aria-label": label, children: [
    PRESETS.map((key) => /* @__PURE__ */ jsxDEV("button", { type: "button", className: "dropdown-item", "data-preset": key, onClick: () => {
      close();
      setChosen(key);
      onChange(periods()[key]);
    }, children: text(`filter_date_${key}`) }, key, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/DateMenu.tsx",
      lineNumber: 51,
      columnNumber: 35
    }, this)),
    /* @__PURE__ */ jsxDEV("hr", {}, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/DateMenu.tsx",
      lineNumber: 56,
      columnNumber: 13
    }, this),
    /* @__PURE__ */ jsxDEV("div", { className: "d-flex flex-wrap gap-2 px-3 pt-2 pb-3", children: [
      /* @__PURE__ */ jsxDEV("div", { className: "flex-fill", children: [
        /* @__PURE__ */ jsxDEV("label", { className: "form-label mb-1", htmlFor: `${id}-from`, children: text("activity_filter_datefrom") }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/DateMenu.tsx",
          lineNumber: 59,
          columnNumber: 21
        }, this),
        /* @__PURE__ */ jsxDEV(
          "input",
          {
            className: "form-control form-control-sm",
            type: "date",
            id: `${id}-from`,
            value: from,
            min,
            max,
            onChange: (event) => onChange(orderedDays(event.target.value, to, "from"))
          },
          void 0,
          false,
          {
            fileName: "public/local/delegateaccount/js/esm/src/components/DateMenu.tsx",
            lineNumber: 60,
            columnNumber: 21
          },
          this
        )
      ] }, void 0, true, {
        fileName: "public/local/delegateaccount/js/esm/src/components/DateMenu.tsx",
        lineNumber: 58,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV("div", { className: "flex-fill", children: [
        /* @__PURE__ */ jsxDEV("label", { className: "form-label mb-1", htmlFor: `${id}-to`, children: text("activity_filter_dateto") }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/DateMenu.tsx",
          lineNumber: 64,
          columnNumber: 21
        }, this),
        /* @__PURE__ */ jsxDEV(
          "input",
          {
            className: "form-control form-control-sm",
            type: "date",
            id: `${id}-to`,
            value: to,
            min,
            max,
            onChange: (event) => onChange(orderedDays(from, event.target.value, "to"))
          },
          void 0,
          false,
          {
            fileName: "public/local/delegateaccount/js/esm/src/components/DateMenu.tsx",
            lineNumber: 65,
            columnNumber: 21
          },
          this
        )
      ] }, void 0, true, {
        fileName: "public/local/delegateaccount/js/esm/src/components/DateMenu.tsx",
        lineNumber: 63,
        columnNumber: 17
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/DateMenu.tsx",
      lineNumber: 57,
      columnNumber: 13
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/DateMenu.tsx",
    lineNumber: 50,
    columnNumber: 27
  }, this) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/DateMenu.tsx",
    lineNumber: 49,
    columnNumber: 12
  }, this);
}
__name(DateMenu, "DateMenu");
export {
  DateMenu as default
};
//# sourceMappingURL=DateMenu.dev.js.map
