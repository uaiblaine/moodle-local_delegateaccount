var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A person in a row.
 *
 * @module     local_delegateaccount/components/Person
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import Avatar from "./Avatar";
function Person({ user, size }) {
  const { fullname, email, url, linklabel } = user;
  return /* @__PURE__ */ jsxDEV("span", { className: "d-flex align-items-center gap-3", children: [
    /* @__PURE__ */ jsxDEV(Avatar, { user, size }, void 0, false, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Person.tsx",
      lineNumber: 25,
      columnNumber: 9
    }, this),
    /* @__PURE__ */ jsxDEV("span", { className: "d-flex flex-column", children: [
      url ? /* @__PURE__ */ jsxDEV("a", { className: "fw-bold text-truncate", href: url, title: linklabel || fullname, children: fullname }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/Person.tsx",
        lineNumber: 28,
        columnNumber: 19
      }, this) : /* @__PURE__ */ jsxDEV("span", { className: "fw-bold text-truncate", title: fullname, children: fullname }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/Person.tsx",
        lineNumber: 29,
        columnNumber: 19
      }, this),
      email && /* @__PURE__ */ jsxDEV("span", { className: "small fw-normal text-muted text-truncate", title: email, children: email }, void 0, false, {
        fileName: "public/local/delegateaccount/js/esm/src/components/Person.tsx",
        lineNumber: 30,
        columnNumber: 23
      }, this)
    ] }, void 0, true, {
      fileName: "public/local/delegateaccount/js/esm/src/components/Person.tsx",
      lineNumber: 26,
      columnNumber: 9
    }, this)
  ] }, void 0, true, {
    fileName: "public/local/delegateaccount/js/esm/src/components/Person.tsx",
    lineNumber: 24,
    columnNumber: 12
  }, this);
}
__name(Person, "Person");
export {
  Person as default
};
//# sourceMappingURL=Person.dev.js.map
