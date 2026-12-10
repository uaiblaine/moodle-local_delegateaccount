var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The pieces every screen of the plugin is made of, drawn with the classes of Bootstrap, Moodle and the Didactika design
 * system: a person, the search, the pager, the states of a list, sortable headers, the menu of a select, a segmented
 * control, the floating bar of a selection, dialogs, and hooks that size a table to the window and keep its columns still.
 *
 * @module     local_delegateaccount/components/ui
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useId, useLayoutEffect, useRef, useState } from "react";
import { createPortal } from "react-dom";
import { fitPageSizes, pageRange } from "../engine/paging";
function Icon({ name, strings }) {
  return /* @__PURE__ */ jsxDEV("span", { className: "d-inline-flex", "aria-hidden": "true", dangerouslySetInnerHTML: { __html: strings[`pix:${name}`] ?? "" } }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 26,
    columnNumber: 12
  }, this);
}
__name(Icon, "Icon");
function Avatar({ user, size = 35 }) {
  return user.hasimage ? /* @__PURE__ */ jsxDEV("img", { src: user.imageurl, className: "userpicture", width: size, height: size, alt: "" }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 37,
    columnNumber: 11
  }, this) : /* @__PURE__ */ jsxDEV("span", { className: `userinitials size-${size}`, "aria-hidden": "true", children: user.initials }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 38,
    columnNumber: 11
  }, this);
}
__name(Avatar, "Avatar");
function Person({ user }) {
  return /* @__PURE__ */ jsxDEV("span", { className: "d-flex align-items-center", children: [
    /* @__PURE__ */ jsxDEV(Avatar, { user }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 49,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("span", { className: "d-flex flex-column", children: [
      user.url ? /* @__PURE__ */ jsxDEV("a", { href: user.url, title: user.linklabel || void 0, children: user.fullname }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 51,
        columnNumber: 25
      }, this) : /* @__PURE__ */ jsxDEV("b", { children: user.fullname }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 51,
        columnNumber: 102
      }, this),
      user.email && /* @__PURE__ */ jsxDEV("span", { className: "small text-muted text-truncate", children: user.email }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 52,
        columnNumber: 28
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 50,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 48,
    columnNumber: 12
  }, this);
}
__name(Person, "Person");
function SearchBox({ value, onChange, label, placeholder, strings, wide = false }) {
  const id = useId();
  const field = useRef(null);
  return /* @__PURE__ */ jsxDEV("div", { className: `position-relative d-flex align-items-center${wide ? " mw-100" : ""}`, role: "search", children: [
    /* @__PURE__ */ jsxDEV(Icon, { name: "a/search", strings }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 74,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("label", { className: "visually-hidden", htmlFor: id, children: label }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 75,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV(
      "input",
      {
        ref: field,
        className: "form-control",
        type: "search",
        id,
        value,
        placeholder: placeholder ?? label,
        autoComplete: "off",
        onChange: (event) => onChange(event.target.value),
        onKeyDown: (event) => event.key === "Enter" && event.preventDefault()
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 76,
        columnNumber: 9
      },
      this
    ),
    value !== "" && /* @__PURE__ */ jsxDEV(ClearSearch, { strings, onClear: () => {
      onChange("");
      field.current?.focus();
    } }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 79,
      columnNumber: 26
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 73,
    columnNumber: 12
  }, this);
}
__name(SearchBox, "SearchBox");
function ClearSearch({ strings, onClear }) {
  const label = strings["core:clear"] ?? "";
  return /* @__PURE__ */ jsxDEV(
    "button",
    {
      type: "button",
      className: "btn btn-link btn-icon btn-sm",
      "data-action": "clear-search",
      title: label,
      "aria-label": label,
      onClick: onClear,
      children: /* @__PURE__ */ jsxDEV(Icon, { name: "e/cancel", strings }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 97,
        columnNumber: 9
      }, this)
    },
    void 0,
    false,
    {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 95,
      columnNumber: 12
    },
    this
  );
}
__name(ClearSearch, "ClearSearch");
const fold = /* @__PURE__ */ __name((value) => value.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase(), "fold");
const listedOptions = /* @__PURE__ */ __name((all, words, clearable) => (clearable ? all.filter((option) => option.value !== "") : all).filter((option) => words.every((word) => fold(option.label).includes(word))), "listedOptions");
const menuStyle = /* @__PURE__ */ __name((place) => {
  if (!place) {
    return { visibility: "hidden" };
  }
  const vertical = place.bottom === null ? { top: place.top } : { top: "auto", bottom: place.bottom };
  return { ...vertical, left: place.left, minWidth: place.width, maxHeight: place.height };
}, "menuStyle");
const menuFocus = /* @__PURE__ */ __name((menu) => menu.querySelector("input") ?? menu.querySelector('[aria-selected="true"]') ?? menu.querySelector('[role="option"]'), "menuFocus");
const menuScope = /* @__PURE__ */ __name((select) => select?.closest(".local-delegateaccount, .modal") ?? document.body, "menuScope");
function SelectMenu({
  options: all,
  value,
  onChange,
  label,
  className = "",
  small = false,
  clearable = false,
  searchable = false,
  text,
  strings
}) {
  const [query, setQuery] = useState("");
  const words = fold(query).split(/\s+/).filter(Boolean);
  const options = listedOptions(all, words, clearable);
  const set = clearable && value !== "";
  const select = useRef(null);
  const menu = useRef(null);
  const [open, setOpen] = useState(false);
  const [active, setActive] = useState(0);
  const [place, setPlace] = useState(null);
  const id = useId();
  useLayoutEffect(() => {
    if (!open || !select.current || !menu.current) {
      return;
    }
    const box = select.current.getBoundingClientRect();
    const below = window.innerHeight - box.bottom - 8;
    const above = box.top - 8;
    const height = menu.current.scrollHeight;
    const up = height > below && above > below;
    const max = Math.max(120, Math.min(272, up ? above : below));
    setPlace({
      top: box.bottom + 2,
      bottom: up ? window.innerHeight - box.top + 2 : null,
      left: Math.max(8, Math.min(box.left, window.innerWidth - Math.max(box.width, 160) - 8)),
      width: box.width,
      height: max
    });
  }, [open]);
  useEffect(() => {
    if (!open || !place || !menu.current) {
      return;
    }
    menuFocus(menu.current)?.focus({ preventScroll: true });
  }, [open, place]);
  useEffect(() => {
    if (!open) {
      setQuery("");
      setActive(0);
    }
  }, [open]);
  useEffect(() => {
    if (!open) {
      return void 0;
    }
    const close = /* @__PURE__ */ __name((event) => {
      const target = event.target instanceof Node ? event.target : null;
      if (!menu.current?.contains(target) && !select.current?.contains(target)) {
        setOpen(false);
      }
    }, "close");
    const node = menu.current;
    const escape = /* @__PURE__ */ __name((event) => {
      if (event.key === "Escape" && node && event.composedPath().includes(node)) {
        event.preventDefault();
        event.stopPropagation();
        setOpen(false);
        select.current?.focus();
      }
    }, "escape");
    window.addEventListener("keydown", escape, true);
    window.addEventListener("resize", close);
    window.addEventListener("scroll", close, { capture: true, passive: true });
    document.addEventListener("mousedown", close);
    return () => {
      window.removeEventListener("keydown", escape, true);
      window.removeEventListener("resize", close);
      window.removeEventListener("scroll", close, { capture: true });
      document.removeEventListener("mousedown", close);
    };
  }, [open]);
  const choose = /* @__PURE__ */ __name((index) => {
    setOpen(false);
    select.current?.focus();
    if (options[index] && options[index].value !== value) {
      onChange(options[index].value);
    }
  }, "choose");
  const focus = /* @__PURE__ */ __name((index) => {
    const at = (index + options.length) % options.length;
    setActive(at);
    menu.current?.querySelectorAll('[role="option"]')[at]?.focus();
  }, "focus");
  const keys = /* @__PURE__ */ __name((event) => {
    const entries = Array.from(menu.current?.querySelectorAll('[role="option"]') ?? []);
    const at = entries.indexOf(document.activeElement);
    if (event.target instanceof HTMLInputElement && !["ArrowDown", "Escape", "Tab", "Enter"].includes(event.key)) {
      return;
    }
    if (event.target instanceof HTMLInputElement && event.key === "Enter") {
      event.preventDefault();
      if (options.length > 0) {
        choose(0);
      }
      return;
    }
    if (event.key === "ArrowUp" && at === 0 && searchable) {
      event.preventDefault();
      menu.current?.querySelector("input")?.focus();
      return;
    }
    if (event.key === "ArrowDown") {
      event.preventDefault();
      focus(at + 1);
    } else if (event.key === "ArrowUp") {
      event.preventDefault();
      focus(at - 1);
    } else if (event.key === "Home") {
      event.preventDefault();
      focus(0);
    } else if (event.key === "End") {
      event.preventDefault();
      focus(-1);
    } else if (event.key === "Escape") {
      event.preventDefault();
      event.stopPropagation();
      setOpen(false);
      select.current?.focus();
    } else if (event.key === "Tab") {
      setOpen(false);
    } else if (event.key.length === 1 && /\S/.test(event.key)) {
      const letter = event.key.toLowerCase();
      const order = [...options.slice(at + 1), ...options.slice(0, at + 1)];
      const found = order.find((option) => option.label.toLowerCase().startsWith(letter));
      if (found) {
        focus(options.indexOf(found));
      }
    }
  }, "keys");
  const scope = menuScope(select.current);
  const position = menuStyle(place);
  const classes = ["form-select", small ? "form-select-sm" : "", set ? "border-primary" : "", className].filter(Boolean).join(" ");
  const control = /* @__PURE__ */ jsxDEV(Fragment, { children: [
    /* @__PURE__ */ jsxDEV(
      "select",
      {
        ref: select,
        className: classes,
        value,
        "aria-label": label,
        "aria-expanded": open || void 0,
        "aria-controls": open ? id : void 0,
        onChange: (event) => onChange(event.target.value),
        onMouseDown: (event) => {
          event.preventDefault();
          select.current?.focus();
          setOpen(!open);
        },
        onKeyDown: (event) => {
          if (["Enter", " ", "ArrowDown", "ArrowUp"].includes(event.key)) {
            event.preventDefault();
            setOpen(true);
          }
        },
        children: all.map((option) => /* @__PURE__ */ jsxDEV("option", { value: option.value, children: option.label }, option.value, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
          lineNumber: 358,
          columnNumber: 34
        }, this))
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 344,
        columnNumber: 9
      },
      this
    ),
    open && createPortal(/* @__PURE__ */ jsxDEV(
      "div",
      {
        ref: menu,
        id,
        className: "dropdown-menu show",
        role: "listbox",
        tabIndex: -1,
        onKeyDown: keys,
        style: position,
        children: [
          searchable && /* @__PURE__ */ jsxDEV("div", { className: "position-relative d-flex align-items-center p-1", role: "search", children: [
            strings && /* @__PURE__ */ jsxDEV(Icon, { name: "a/search", strings }, void 0, false, {
              fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
              lineNumber: 363,
              columnNumber: 29
            }, this),
            /* @__PURE__ */ jsxDEV(
              "input",
              {
                className: "form-control form-control-sm",
                type: "search",
                value: query,
                autoComplete: "off",
                "aria-label": text ? `${text("core:search")}: ${label}` : label,
                placeholder: text ? text("core:search") : label,
                onChange: (event) => {
                  setQuery(event.target.value);
                  setActive(0);
                }
              },
              void 0,
              false,
              {
                fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
                lineNumber: 364,
                columnNumber: 17
              },
              this
            ),
            query !== "" && strings && /* @__PURE__ */ jsxDEV(ClearSearch, { strings, onClear: () => {
              setQuery("");
              setActive(0);
              menu.current?.querySelector("input")?.focus();
            } }, void 0, false, {
              fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
              lineNumber: 370,
              columnNumber: 45
            }, this)
          ] }, void 0, true, {
            fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
            lineNumber: 362,
            columnNumber: 28
          }, this),
          options.map((option, index) => /* @__PURE__ */ jsxDEV(
            "button",
            {
              type: "button",
              role: "option",
              className: `dropdown-item${index === active ? " active" : ""}`,
              "aria-selected": option.value === value,
              onClick: () => choose(index),
              children: option.label
            },
            option.value,
            false,
            {
              fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
              lineNumber: 376,
              columnNumber: 45
            },
            this
          )),
          searchable && options.length === 0 && /* @__PURE__ */ jsxDEV("p", { className: "text-muted small px-3 py-2 mb-0", role: "status", children: text ? text("core:noresults") : "" }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
            lineNumber: 379,
            columnNumber: 52
          }, this)
        ]
      },
      void 0,
      true,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 360,
        columnNumber: 31
      },
      this
    ), scope)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 343,
    columnNumber: 21
  }, this);
  if (!clearable) {
    return control;
  }
  const clear = text ? `${text("core:clear")}: ${label}` : label;
  return /* @__PURE__ */ jsxDEV("span", { className: "dropdown d-inline-flex", children: [
    control,
    set && /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-link p-0", "data-menu-clear": true, title: clear, "aria-label": clear, onClick: () => {
      onChange("");
      select.current?.focus();
    }, children: strings && /* @__PURE__ */ jsxDEV(Icon, { name: "e/cancel", strings }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 394,
      columnNumber: 25
    }, this) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 390,
      columnNumber: 17
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 388,
    columnNumber: 12
  }, this);
}
__name(SelectMenu, "SelectMenu");
function Pager({ page, perpage, total, onChange, text, strings }) {
  const { from, to } = pageRange(page, perpage, total);
  const { sizes, shown } = fitPageSizes(perpage, total);
  return /* @__PURE__ */ jsxDEV("div", { className: "px-3 py-2 border-top", "data-region": "foot", children: /* @__PURE__ */ jsxDEV("div", { className: "d-flex flex-wrap align-items-center justify-content-between gap-3 small text-muted", children: [
    /* @__PURE__ */ jsxDEV("div", { className: "d-none d-sm-flex align-items-center gap-2", children: [
      /* @__PURE__ */ jsxDEV("span", { children: text("rows_per_page") }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 419,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV(
        SelectMenu,
        {
          small: true,
          label: text("rows_per_page"),
          value: String(shown),
          options: sizes.map((size) => ({ value: String(size), label: String(size) })),
          onChange: (size) => onChange({ perpage: Number(size), page: 0 })
        },
        void 0,
        false,
        {
          fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
          lineNumber: 420,
          columnNumber: 17
        },
        this
      )
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 418,
      columnNumber: 13
    }, this),
    /* @__PURE__ */ jsxDEV("div", { className: "d-flex flex-wrap align-items-center gap-3 ms-auto", children: [
      /* @__PURE__ */ jsxDEV("span", { className: "text-body text-nowrap", role: "status", children: text("pager_range", { from, to, total }) }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 425,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV("div", { className: "d-flex gap-1", children: [
        /* @__PURE__ */ jsxDEV(
          "button",
          {
            type: "button",
            className: "btn btn-outline-secondary btn-sm btn-icon",
            disabled: page === 0,
            title: text("previous_page"),
            "aria-label": text("previous_page"),
            onClick: () => onChange({ page: page - 1 }),
            children: /* @__PURE__ */ jsxDEV(Icon, { name: "i/previous", strings }, void 0, false, {
              fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
              lineNumber: 429,
              columnNumber: 25
            }, this)
          },
          void 0,
          false,
          {
            fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
            lineNumber: 427,
            columnNumber: 21
          },
          this
        ),
        /* @__PURE__ */ jsxDEV(
          "button",
          {
            type: "button",
            className: "btn btn-outline-secondary btn-sm btn-icon",
            disabled: to >= total,
            title: text("next_page"),
            "aria-label": text("next_page"),
            onClick: () => onChange({ page: page + 1 }),
            children: /* @__PURE__ */ jsxDEV(Icon, { name: "i/next", strings }, void 0, false, {
              fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
              lineNumber: 433,
              columnNumber: 25
            }, this)
          },
          void 0,
          false,
          {
            fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
            lineNumber: 431,
            columnNumber: 21
          },
          this
        )
      ] }, void 0, true, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 426,
        columnNumber: 17
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 424,
      columnNumber: 13
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 417,
    columnNumber: 9
  }, this) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 416,
    columnNumber: 12
  }, this);
}
__name(Pager, "Pager");
function Empty({ filtered, icon, title, message, onClear, text, strings }) {
  return /* @__PURE__ */ jsxDEV("div", { className: "d-flex flex-column align-items-center gap-2 px-4 py-5 text-center", "data-region": "empty", children: [
    /* @__PURE__ */ jsxDEV("span", { className: "icon-box", children: /* @__PURE__ */ jsxDEV(Icon, { name: filtered ? "a/search" : icon, strings }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 457,
      columnNumber: 36
    }, this) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 457,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("p", { className: "fw-bold mb-0", children: filtered ? text("empty_search_title") : title }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 458,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("p", { className: "text-muted mb-0", children: filtered ? text("empty_search_text") : message }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 459,
      columnNumber: 9
    }, this),
    filtered && onClear && /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-outline-secondary", onClick: onClear, children: text("clear_filters") }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 460,
      columnNumber: 33
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 456,
    columnNumber: 12
  }, this);
}
__name(Empty, "Empty");
function ListError({ message, onRetry, text }) {
  return /* @__PURE__ */ jsxDEV("div", { className: "alert alert-danger d-flex flex-wrap align-items-center justify-content-between", role: "status", children: [
    /* @__PURE__ */ jsxDEV("span", { children: text("error_loading", message) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 474,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-outline-danger btn-sm", onClick: onRetry, children: text("try_again") }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 475,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 473,
    columnNumber: 12
  }, this);
}
__name(ListError, "ListError");
function ListBody({ error, empty, isEmpty, onRetry, text, children }) {
  if (error) {
    const message = error instanceof Error ? error.message : String(error?.message ?? error);
    return /* @__PURE__ */ jsxDEV(ListError, { message, onRetry, text }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 495,
      columnNumber: 16
    }, this);
  }
  return /* @__PURE__ */ jsxDEV(Fragment, { children: isEmpty ? empty : children }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 497,
    columnNumber: 12
  }, this);
}
__name(ListBody, "ListBody");
function SortHeader({ column, label, sort, direction, onSort, numeric = false }) {
  const sorted = sort === column;
  const ariasort = direction === "desc" ? "descending" : "ascending";
  return /* @__PURE__ */ jsxDEV("th", { scope: "col", className: numeric ? "text-end" : void 0, "aria-sort": sorted ? ariasort : void 0, children: /* @__PURE__ */ jsxDEV(
    "button",
    {
      type: "button",
      className: "btn btn-link",
      onClick: () => onSort(column, sorted && direction === "asc" ? "desc" : "asc"),
      children: label
    },
    void 0,
    false,
    {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 517,
      columnNumber: 9
    },
    this
  ) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 516,
    columnNumber: 12
  }, this);
}
__name(SortHeader, "SortHeader");
function SkeletonRows({ columns, rows = 5 }) {
  return /* @__PURE__ */ jsxDEV(Fragment, { children: Array.from({ length: rows }, (_, row) => /* @__PURE__ */ jsxDEV("tr", { "aria-hidden": "true", children: Array.from({ length: columns }, (__, cell) => /* @__PURE__ */ jsxDEV("td", { children: /* @__PURE__ */ jsxDEV("span", { className: "placeholder" }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 530,
    columnNumber: 69
  }, this) }, cell, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 530,
    columnNumber: 54
  }, this)) }, row, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 529,
    columnNumber: 54
  }, this)) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 529,
    columnNumber: 12
  }, this);
}
__name(SkeletonRows, "SkeletonRows");
function Segmented({ options, value, onChange, label }) {
  const group = useRef(null);
  const keys = /* @__PURE__ */ __name((event) => {
    if (!["ArrowRight", "ArrowDown", "ArrowLeft", "ArrowUp"].includes(event.key)) {
      return;
    }
    event.preventDefault();
    const enabled = options.filter((option) => !option.disabled);
    const at = enabled.findIndex((option) => option.value === value);
    const step = ["ArrowRight", "ArrowDown"].includes(event.key) ? 1 : -1;
    const next = enabled[(at + step + enabled.length) % enabled.length];
    onChange(next.value);
    window.requestAnimationFrame(() => group.current?.querySelector('[aria-checked="true"]')?.focus());
  }, "keys");
  return /* @__PURE__ */ jsxDEV("span", { ref: group, className: "btn-group btn-group-sm", role: "radiogroup", "aria-label": label, onKeyDown: keys, children: options.map((option) => /* @__PURE__ */ jsxDEV(
    "button",
    {
      type: "button",
      role: "radio",
      className: `btn btn-${option.tone ?? "light"}`,
      "data-permission": option.value,
      "aria-checked": option.value === value,
      tabIndex: option.value === value ? 0 : -1,
      disabled: option.disabled,
      title: option.title,
      onClick: () => onChange(option.value),
      children: option.label
    },
    String(option.value),
    false,
    {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 560,
      columnNumber: 34
    },
    this
  )) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 559,
    columnNumber: 12
  }, this);
}
__name(Segmented, "Segmented");
function FloatBar({ count, offerAll, total, onAll, onClear, label, children, text }) {
  if (count === 0) {
    return null;
  }
  return /* @__PURE__ */ jsxDEV("div", { className: "card", role: "region", "aria-label": label, "data-region": "floatbar", children: [
    /* @__PURE__ */ jsxDEV("span", { className: "fw-bold text-nowrap", role: "status", children: text("selected_count", count) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 589,
      columnNumber: 9
    }, this),
    offerAll && /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-link btn-sm fw-bold text-nowrap p-0", onClick: onAll, children: text("select_all_matching", total) }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 590,
      columnNumber: 22
    }, this),
    /* @__PURE__ */ jsxDEV("div", { className: "d-flex flex-wrap gap-2", children }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 593,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV(
      "button",
      {
        type: "button",
        className: "btn-close",
        title: text("clear_selection"),
        "aria-label": text("clear_selection"),
        onClick: onClear
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 594,
        columnNumber: 9
      },
      this
    )
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 588,
    columnNumber: 12
  }, this);
}
__name(FloatBar, "FloatBar");
function Dialog({ title, children, footer, onClose, size = "lg", initialFocus }) {
  const root = useRef(null);
  const titleid = useId();
  useEffect(() => {
    const previous = document.activeElement;
    document.body.classList.add("modal-open");
    const first = initialFocus ? root.current?.querySelector(initialFocus) : null;
    (first ?? root.current?.querySelector('input, button:not(.btn-close), [tabindex="0"]'))?.focus();
    return () => {
      document.body.classList.remove("modal-open");
      previous?.focus();
    };
  }, []);
  const keys = /* @__PURE__ */ __name((event) => {
    if (event.key === "Escape") {
      event.stopPropagation();
      onClose();
      return;
    }
    if (event.key !== "Tab" || !root.current) {
      return;
    }
    const focusable = Array.from(root.current.querySelectorAll(
      'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex="0"]'
    ));
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last?.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first?.focus();
    }
  }, "keys");
  return createPortal(/* @__PURE__ */ jsxDEV(Fragment, { children: [
    /* @__PURE__ */ jsxDEV(
      "div",
      {
        ref: root,
        className: "modal show d-block",
        role: "dialog",
        "aria-modal": "true",
        "aria-labelledby": titleid,
        tabIndex: -1,
        onKeyDown: keys,
        onMouseDown: (event) => event.target === event.currentTarget && onClose(),
        children: /* @__PURE__ */ jsxDEV("div", { className: `modal-dialog${size === "md" ? "" : ` modal-${size}`} modal-dialog-scrollable`, children: /* @__PURE__ */ jsxDEV("div", { className: "modal-content", children: [
          /* @__PURE__ */ jsxDEV("div", { className: "modal-header", children: [
            /* @__PURE__ */ jsxDEV("h5", { className: "modal-title", id: titleid, children: title }, void 0, false, {
              fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
              lineNumber: 655,
              columnNumber: 25
            }, this),
            /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn-close", "aria-label": "\xD7", onClick: onClose }, void 0, false, {
              fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
              lineNumber: 656,
              columnNumber: 25
            }, this)
          ] }, void 0, true, {
            fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
            lineNumber: 654,
            columnNumber: 21
          }, this),
          /* @__PURE__ */ jsxDEV("div", { className: "modal-body", children }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
            lineNumber: 658,
            columnNumber: 21
          }, this),
          /* @__PURE__ */ jsxDEV("div", { className: "modal-footer", children: footer }, void 0, false, {
            fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
            lineNumber: 659,
            columnNumber: 21
          }, this)
        ] }, void 0, true, {
          fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
          lineNumber: 653,
          columnNumber: 17
        }, this) }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
          lineNumber: 652,
          columnNumber: 13
        }, this)
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 650,
        columnNumber: 9
      },
      this
    ),
    /* @__PURE__ */ jsxDEV("div", { className: "modal-backdrop show" }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 663,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 649,
    columnNumber: 25
  }, this), document.body);
}
__name(Dialog, "Dialog");
function ConfirmDialog({ title, message, button, onConfirm, onClose, text, strings }) {
  const [error, setError] = useState("");
  const [working, setWorking] = useState(false);
  const confirm = /* @__PURE__ */ __name(async () => {
    setWorking(true);
    setError("");
    try {
      await onConfirm();
      onClose();
    } catch (failure) {
      setError(failure instanceof Error ? failure.message : String(failure?.message ?? failure));
      setWorking(false);
    }
  }, "confirm");
  return /* @__PURE__ */ jsxDEV(Dialog, { title, size: "md", onClose, initialFocus: "[data-action='cancel']", footer: /* @__PURE__ */ jsxDEV(Fragment, { children: [
    /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-secondary", "data-action": "cancel", onClick: onClose, children: text("core:cancel") }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 697,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-danger", disabled: working, onClick: confirm, children: button }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 698,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 696,
    columnNumber: 108
  }, this), children: [
    /* @__PURE__ */ jsxDEV("div", { className: "d-flex align-items-start", children: [
      /* @__PURE__ */ jsxDEV("span", { className: "icon-box text-danger me-3", children: /* @__PURE__ */ jsxDEV(Icon, { name: "t/delete", strings }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 701,
        columnNumber: 57
      }, this) }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 701,
        columnNumber: 13
      }, this),
      /* @__PURE__ */ jsxDEV("p", { className: "mb-0", children: message }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 702,
        columnNumber: 13
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 700,
      columnNumber: 9
    }, this),
    error && /* @__PURE__ */ jsxDEV("div", { className: "alert alert-danger mt-3 mb-0", role: "alert", children: error }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 704,
      columnNumber: 19
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 696,
    columnNumber: 12
  }, this);
}
__name(ConfirmDialog, "ConfirmDialog");
function WeakenDialog({ message, onConfirm, onClose, text, strings }) {
  const [understood, setUnderstood] = useState(false);
  const [error, setError] = useState("");
  const [working, setWorking] = useState(false);
  const checkboxid = useId();
  const confirm = /* @__PURE__ */ __name(async () => {
    setWorking(true);
    setError("");
    try {
      await onConfirm();
      onClose();
    } catch (failure) {
      setError(failure instanceof Error ? failure.message : String(failure?.message ?? failure));
      setWorking(false);
    }
  }, "confirm");
  return /* @__PURE__ */ jsxDEV(Dialog, { title: text("weaken_title"), size: "md", onClose, initialFocus: "[data-action='cancel']", footer: /* @__PURE__ */ jsxDEV(Fragment, { children: [
    /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-secondary", "data-action": "cancel", onClick: onClose, children: text("core:cancel") }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 739,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV(
      "button",
      {
        type: "button",
        className: "btn btn-warning",
        "data-action": "confirm",
        disabled: !understood || working,
        onClick: confirm,
        children: text("weaken_confirm")
      },
      void 0,
      false,
      {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 740,
        columnNumber: 9
      },
      this
    )
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 738,
    columnNumber: 123
  }, this), children: [
    /* @__PURE__ */ jsxDEV("div", { className: "d-flex align-items-start", children: [
      /* @__PURE__ */ jsxDEV("span", { className: "icon-box text-warning me-3", children: /* @__PURE__ */ jsxDEV(Icon, { name: "i/warning", strings }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 744,
        columnNumber: 58
      }, this) }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 744,
        columnNumber: 13
      }, this),
      /* @__PURE__ */ jsxDEV("p", { className: "mb-0", children: message }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 745,
        columnNumber: 13
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 743,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("div", { className: "form-check mt-3", children: [
      /* @__PURE__ */ jsxDEV(
        "input",
        {
          className: "form-check-input",
          type: "checkbox",
          id: checkboxid,
          checked: understood,
          onChange: (event) => setUnderstood(event.target.checked)
        },
        void 0,
        false,
        {
          fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
          lineNumber: 748,
          columnNumber: 13
        },
        this
      ),
      /* @__PURE__ */ jsxDEV("label", { className: "form-check-label", htmlFor: checkboxid, children: text("weaken_acknowledge") }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
        lineNumber: 750,
        columnNumber: 13
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 747,
      columnNumber: 9
    }, this),
    error && /* @__PURE__ */ jsxDEV("div", { className: "alert alert-danger mt-3 mb-0", role: "alert", children: error }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
      lineNumber: 752,
      columnNumber: 19
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/ui.tsx",
    lineNumber: 738,
    columnNumber: 12
  }, this);
}
__name(WeakenDialog, "WeakenDialog");
const TABLE_MIN = 288;
const TABLE_ROOM = 24;
function useFitHeight(box) {
  useLayoutEffect(() => {
    const fit = /* @__PURE__ */ __name(() => {
      const element = box.current;
      if (!element) {
        return;
      }
      const rect = element.getBoundingClientRect();
      const top = rect.top + window.scrollY;
      const card2 = element.closest(".card")?.getBoundingClientRect();
      const below = card2 ? Math.max(0, card2.bottom - rect.bottom) : 0;
      const height = Math.max(TABLE_MIN, window.innerHeight - top - below - TABLE_ROOM);
      const holder = element.closest(".card") ?? element;
      holder.style.setProperty("--dd-table-h", height + "px");
      holder.style.setProperty("--dd-foot-h", below + "px");
    }, "fit");
    fit();
    const observer = new ResizeObserver(() => fit());
    observer.observe(document.body);
    const card = box.current?.closest(".card");
    if (card) {
      observer.observe(card);
    }
    window.addEventListener("resize", fit);
    return () => {
      observer.disconnect();
      window.removeEventListener("resize", fit);
    };
  }, []);
}
__name(useFitHeight, "useFitHeight");
function useStableColumns(table, ready) {
  useLayoutEffect(() => {
    const element = table.current;
    const box = element?.parentElement;
    if (!element || !box || !ready) {
      return void 0;
    }
    const freeze = /* @__PURE__ */ __name(() => {
      const heads = Array.from(element.tHead?.rows[0]?.cells ?? []);
      element.style.tableLayout = "";
      heads.forEach((head) => {
        head.style.width = "";
      });
      const widths = heads.map((head) => head.getBoundingClientRect().width);
      heads.forEach((head, index) => {
        head.style.width = `${widths[index]}px`;
      });
      element.style.tableLayout = "fixed";
    }, "freeze");
    freeze();
    let width = box.clientWidth;
    const observer = new ResizeObserver(() => {
      if (Math.abs(box.clientWidth - width) > 1) {
        width = box.clientWidth;
        freeze();
      }
    });
    observer.observe(box);
    return () => observer.disconnect();
  }, [ready]);
}
__name(useStableColumns, "useStableColumns");
export {
  Avatar,
  ClearSearch,
  ConfirmDialog,
  Dialog,
  Empty,
  FloatBar,
  Icon,
  ListBody,
  ListError,
  Pager,
  Person,
  SearchBox,
  Segmented,
  SelectMenu,
  SkeletonRows,
  SortHeader,
  WeakenDialog,
  useFitHeight,
  useStableColumns
};
//# sourceMappingURL=ui.dev.js.map
