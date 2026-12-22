var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The height of the box of a list: what is left of the window from where the box starts, less what comes under it in its card (the
 * pager), so on a computer the filters, the rows and the pager fit the window without scrolling the page.
 *
 * @module     local_delegateaccount/hooks/useFitHeight
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useLayoutEffect } from "react";
const LEAST = 288;
const ROOM = 24;
function fit(box) {
  if (!box.offsetParent) {
    return;
  }
  const { top, bottom } = box.getBoundingClientRect();
  const below = (box.closest(".card") ?? box).getBoundingClientRect().bottom - bottom;
  const height = Math.max(LEAST, Math.floor(window.innerHeight - (top + window.scrollY) - below - ROOM));
  box.style.setProperty("--dd-table-h", `${height}px`);
}
__name(fit, "fit");
function useFitHeight(ref) {
  useLayoutEffect(() => {
    const box = ref.current;
    if (!box) {
      return void 0;
    }
    let frame = 0;
    const refit = /* @__PURE__ */ __name(() => {
      window.cancelAnimationFrame(frame);
      frame = window.requestAnimationFrame(() => fit(box));
    }, "refit");
    fit(box);
    window.addEventListener("resize", refit);
    const observer = new ResizeObserver(refit);
    [document.body, box, box.closest(".card")].forEach((element) => element && observer.observe(element));
    return () => {
      window.cancelAnimationFrame(frame);
      window.removeEventListener("resize", refit);
      observer.disconnect();
    };
  }, [ref]);
}
__name(useFitHeight, "useFitHeight");
export {
  useFitHeight as default
};
//# sourceMappingURL=useFitHeight.dev.js.map
