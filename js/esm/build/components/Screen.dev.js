var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * What every screen of the plugin needs around it: its icons, and its skeleton while its texts are read.
 *
 * @module     local_delegateaccount/components/Screen
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { Suspense, useEffect } from "react";
import { installTips } from "../common/tips";
import { Icons } from "./Icon";
const CONTENTS = { display: "contents" };
function Screen({ icons, placeholder = "", children }) {
  useEffect(installTips, []);
  const fallback = placeholder ? /* @__PURE__ */ jsxDEV("div", { style: CONTENTS, dangerouslySetInnerHTML: { __html: placeholder } }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/Screen.tsx",
    lineNumber: 36,
    columnNumber: 36
  }, this) : null;
  return /* @__PURE__ */ jsxDEV(Icons, { value: icons, children: /* @__PURE__ */ jsxDEV(Suspense, { fallback, children }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/Screen.tsx",
    lineNumber: 38,
    columnNumber: 9
  }, this) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/components/Screen.tsx",
    lineNumber: 37,
    columnNumber: 12
  }, this);
}
__name(Screen, "Screen");
export {
  Screen as default
};
//# sourceMappingURL=Screen.dev.js.map
