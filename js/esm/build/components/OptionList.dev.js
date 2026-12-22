var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The list that a select, or a menu that filters, opens. The browser draws its own for a select and a page cannot
 * style it, so the screens open a menu of the design system instead, below its control or above it, wherever it fits.
 *
 * Keyboard: the arrows, Home and End move, Enter and Space choose, a letter jumps to the next option that starts with
 * it, Escape and Tab close it. The arrow down goes from the search to the options, and Enter chooses the first one
 * shown.
 *
 * @module     local_delegateaccount/components/OptionList
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useLayoutEffect, useRef, useState } from "react";
import { createPortal } from "react-dom";
import SearchBox from "./SearchBox";
import useText from "../hooks/useText";
const MARGIN = 8;
const TALLEST = 272;
const fold = /* @__PURE__ */ __name((value) => value.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase(), "fold");
const narrow = /* @__PURE__ */ __name((options, typed) => {
  const words = fold(typed).split(/\s+/).filter(Boolean);
  return options.filter(({ label }) => words.every((word) => fold(label).includes(word)));
}, "narrow");
const place = /* @__PURE__ */ __name((list, control) => {
  const box = control.getBoundingClientRect();
  list.style.minWidth = `${box.width}px`;
  const below = window.innerHeight - box.bottom - MARGIN;
  const above = box.top - MARGIN;
  const up = Math.min(list.scrollHeight, TALLEST) > below && above > below;
  list.style.maxHeight = `${Math.max(120, Math.min(TALLEST, up ? above : below))}px`;
  list.style.top = up ? "auto" : `${box.bottom + 2}px`;
  list.style.bottom = up ? `${window.innerHeight - box.top + 2}px` : "auto";
  list.style.left = `${Math.max(MARGIN, Math.min(box.left, window.innerWidth - list.offsetWidth - MARGIN))}px`;
}, "place");
function OptionList({ id, control, options, value, label, searchable = false, onChoose, onClose }) {
  const text = useText();
  const list = useRef(null);
  const close = useRef(onClose);
  const [search, setSearch] = useState("");
  const shown = narrow(options, search);
  useEffect(() => {
    close.current = onClose;
  });
  useLayoutEffect(() => {
    if (list.current && control.current) {
      place(list.current, control.current);
      const first = list.current.querySelector('[aria-selected="true"]') ?? list.current.querySelector('[role="option"]');
      first?.scrollIntoView?.({ block: "nearest" });
      (list.current.querySelector("input") ?? first)?.focus({ preventScroll: true });
    }
  }, [control]);
  useEffect(() => {
    const outside = /* @__PURE__ */ __name((event) => {
      const target = event.target instanceof Node ? event.target : null;
      if (!list.current?.contains(target) && !control.current?.contains(target)) {
        close.current();
      }
    }, "outside");
    const escape = /* @__PURE__ */ __name((event) => {
      if (event.key === "Escape") {
        event.preventDefault();
        event.stopPropagation();
        close.current();
        control.current?.focus();
      }
    }, "escape");
    window.addEventListener("keydown", escape, true);
    window.addEventListener("resize", outside);
    window.addEventListener("scroll", outside, { capture: true, passive: true });
    document.addEventListener("mousedown", outside);
    return () => {
      window.removeEventListener("keydown", escape, true);
      window.removeEventListener("resize", outside);
      window.removeEventListener("scroll", outside, { capture: true });
      document.removeEventListener("mousedown", outside);
    };
  }, [control]);
  const choose = /* @__PURE__ */ __name((option) => {
    if (option) {
      onClose();
      control.current?.focus();
      onChoose(option.value);
    }
  }, "choose");
  const keys = /* @__PURE__ */ __name((event) => {
    const field = list.current?.querySelector("input") ?? null;
    const typing = field !== null && event.target === field;
    const entries = Array.from(list.current?.querySelectorAll('[role="option"]') ?? []);
    const at = entries.indexOf(document.activeElement);
    const focus = /* @__PURE__ */ __name((entry) => entry?.focus(), "focus");
    const moves = {
      ArrowDown: /* @__PURE__ */ __name(() => focus(entries[(at + 1) % entries.length]), "ArrowDown"),
      ArrowUp: /* @__PURE__ */ __name(() => focus(at <= 0 && field ? field : entries.at(at <= 0 ? -1 : at - 1)), "ArrowUp"),
      Home: typing ? null : () => focus(entries[0]),
      End: typing ? null : () => focus(entries.at(-1)),
      Enter: typing ? () => choose(shown[0]) : null
    };
    const move = moves[event.key];
    if (move) {
      event.preventDefault();
      event.stopPropagation();
      move();
    } else if (event.key === "Tab") {
      onClose();
    } else if (!typing && event.key.length === 1 && /\S/.test(event.key)) {
      const order = [...entries.slice(at + 1), ...entries.slice(0, at + 1)];
      focus(order.find((entry) => fold(entry.textContent ?? "").startsWith(fold(event.key))));
    }
  }, "keys");
  const searchlabel = text("core:search");
  return createPortal(/* @__PURE__ */ jsxDEV(
    "div",
    {
      ref: list,
      id,
      "data-region": "select-menu",
      role: "listbox",
      tabIndex: -1,
      "aria-label": label,
      onKeyDown: keys,
      children: [
        searchable && /* @__PURE__ */ jsxDEV(
          SearchBox,
          {
            small: true,
            className: "mb-1",
            value: search,
            onChange: setSearch,
            label: searchlabel,
            region: "menu-search"
          },
          void 0,
          false,
          {
            fileName: "public/local/delegateaccount/js/esm/src/components/OptionList.tsx",
            lineNumber: 182,
            columnNumber: 24
          },
          this
        ),
        shown.map((option) => /* @__PURE__ */ jsxDEV(
          "button",
          {
            type: "button",
            className: "dropdown-item",
            role: "option",
            "aria-selected": option.value === value,
            onClick: () => choose(option),
            children: option.label
          },
          option.value,
          false,
          {
            fileName: "public/local/delegateaccount/js/esm/src/components/OptionList.tsx",
            lineNumber: 184,
            columnNumber: 32
          },
          this
        )),
        shown.length === 0 && /* @__PURE__ */ jsxDEV("p", { className: "text-muted small px-3 py-2 mb-0", role: "status", children: text("core:noresults") }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/OptionList.tsx",
          lineNumber: 186,
          columnNumber: 32
        }, this)
      ]
    },
    void 0,
    true,
    {
      fileName: "public/local/delegateaccount/js/esm/src/components/OptionList.tsx",
      lineNumber: 179,
      columnNumber: 25
    },
    this
  ), control.current?.closest(".local-delegateaccount, .modal") ?? document.body);
}
__name(OptionList, "OptionList");
export {
  OptionList as default,
  narrow
};
//# sourceMappingURL=OptionList.dev.js.map
