var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A Moodle icon. The theme decides how its icons are drawn and only the server can ask it, so each icon comes drawn
 * from there and is written here as an element, without a wrapper that would change how it is laid out.
 *
 * @module     local_delegateaccount/components/Icon
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { createContext, createElement, useContext, useMemo } from "react";
const Icons = createContext({});
const parse = /* @__PURE__ */ __name((html) => {
  const template = document.createElement("template");
  template.innerHTML = html;
  const icon = template.content.firstElementChild;
  if (!icon) {
    return null;
  }
  return createElement(icon.localName, {
    className: icon.className,
    "aria-hidden": true,
    ...icon instanceof HTMLImageElement ? { src: icon.src, alt: "" } : {},
    ...icon.innerHTML ? { dangerouslySetInnerHTML: { __html: icon.innerHTML } } : {}
  });
}, "parse");
function Icon({ name }) {
  const html = useContext(Icons)[name] ?? "";
  return useMemo(() => parse(html), [html]);
}
__name(Icon, "Icon");
export {
  Icons,
  Icon as default
};
//# sourceMappingURL=Icon.dev.js.map
