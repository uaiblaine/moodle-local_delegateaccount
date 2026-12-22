var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A list to choose from in the dialogs of the session permissions, with its search: the capabilities to change, or
 * the delegation to copy from.
 *
 * @module     local_delegateaccount/components/ChoiceList
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useId } from "react";
import SearchBox from "./SearchBox";
function ChoiceList(props) {
  const { region, label, placeholder, search, onSearch, choices, empty, multiple = false, onChoose } = props;
  const id = useId();
  return /* @__PURE__ */ jsxDEV("div", { children: [
    /* @__PURE__ */ jsxDEV("label", { className: "form-label", htmlFor: id, children: label }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ChoiceList.tsx",
      lineNumber: 54,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV(
      SearchBox,
      {
        className: "mw-100 mb-2",
        id,
        label,
        placeholder,
        value: search,
        onChange: onSearch,
        region: `${region}-search`
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/ChoiceList.tsx",
        lineNumber: 55,
        columnNumber: 9
      },
      this
    ),
    /* @__PURE__ */ jsxDEV(
      "div",
      {
        className: "list-group list-group-flush",
        role: "listbox",
        "aria-multiselectable": multiple || void 0,
        "aria-label": label,
        "data-region": region,
        children: [
          choices.map(({ key, title, detail, selected, mark }) => /* @__PURE__ */ jsxDEV(
            "button",
            {
              type: "button",
              role: "option",
              className: "list-group-item list-group-item-action",
              "data-action": "choose",
              "aria-selected": selected,
              onClick: () => onChoose(key),
              children: [
                /* @__PURE__ */ jsxDEV("span", { className: "d-flex flex-column", children: [
                  /* @__PURE__ */ jsxDEV("span", { children: title }, void 0, false, {
                    fileName: "public/local/delegateaccount/js/esm/src/components/ChoiceList.tsx",
                    lineNumber: 63,
                    columnNumber: 21
                  }, this),
                  /* @__PURE__ */ jsxDEV("span", { className: "small fw-normal text-muted", children: detail }, void 0, false, {
                    fileName: "public/local/delegateaccount/js/esm/src/components/ChoiceList.tsx",
                    lineNumber: 64,
                    columnNumber: 21
                  }, this)
                ] }, void 0, true, {
                  fileName: "public/local/delegateaccount/js/esm/src/components/ChoiceList.tsx",
                  lineNumber: 62,
                  columnNumber: 17
                }, this),
                mark && /* @__PURE__ */ jsxDEV("span", { className: "small fw-semibold text-primary", children: mark }, void 0, false, {
                  fileName: "public/local/delegateaccount/js/esm/src/components/ChoiceList.tsx",
                  lineNumber: 66,
                  columnNumber: 26
                }, this)
              ]
            },
            key,
            true,
            {
              fileName: "public/local/delegateaccount/js/esm/src/components/ChoiceList.tsx",
              lineNumber: 59,
              columnNumber: 68
            },
            this
          )),
          choices.length === 0 && /* @__PURE__ */ jsxDEV("p", { className: "text-muted text-center p-3 mb-0", role: "status", children: empty }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/components/ChoiceList.tsx",
            lineNumber: 68,
            columnNumber: 38
          }, this)
        ]
      },
      void 0,
      true,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/ChoiceList.tsx",
        lineNumber: 57,
        columnNumber: 9
      },
      this
    )
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ChoiceList.tsx",
    lineNumber: 53,
    columnNumber: 12
  }, this);
}
__name(ChoiceList, "ChoiceList");
export {
  ChoiceList as default
};
//# sourceMappingURL=ChoiceList.dev.js.map
