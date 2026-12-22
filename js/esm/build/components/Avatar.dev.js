var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The picture of a person.
 *
 * @module     local_delegateaccount/components/Avatar
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
function Avatar({ user, size = 35 }) {
  return user.hasimage ? /* @__PURE__ */ jsxDEV("img", { src: user.imageurl, className: "userpicture", width: size, height: size, alt: "" }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/Avatar.tsx",
    lineNumber: 23,
    columnNumber: 11
  }, this) : /* @__PURE__ */ jsxDEV("span", { className: `userinitials size-${size}`, "aria-hidden": "true", children: user.initials }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/Avatar.tsx",
    lineNumber: 24,
    columnNumber: 11
  }, this);
}
__name(Avatar, "Avatar");
export {
  Avatar as default
};
//# sourceMappingURL=Avatar.dev.js.map
