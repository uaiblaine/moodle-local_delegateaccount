var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The tooltip of a title. What has a title in the screens and the dialogs of the plugin shows it in the tooltip of the theme,
 * as the buttons of Moodle do, instead of in the box the browser draws.
 *
 * One listener serves the whole page, so the rows a list draws later have their tooltip too. The tooltip has the markup of
 * Bootstrap but not its script, which takes the titles away for good and leaves the tooltip open when its element goes. It opens
 * at once under the pointer and where the keyboard brings the focus, and a click or Escape closes it.
 *
 * @module     local_delegateaccount/common/tips
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
const OWN = ".local-delegateaccount, :is(.path-local-delegateaccount, .path-admin-local-delegateaccount, #page-admin-setting-local_delegateaccount_settings) .modal";
const APART = 'iframe, [data-toggle="popover"], [data-bs-toggle="popover"]';
const ID = "local-delegateaccount-tip";
const MARGIN = 8;
const FADE = 150;
let installed = false;
let owner = null;
let title = "";
let tip = null;
const hide = /* @__PURE__ */ __name(() => {
  if (!tip) {
    return;
  }
  const closing = tip;
  tip = null;
  redrawn.disconnect();
  if (owner?.getAttribute("aria-describedby") === ID) {
    owner.removeAttribute("aria-describedby");
  }
  closing.removeAttribute("id");
  closing.classList.remove("show");
  setTimeout(() => closing.remove(), FADE);
}, "hide");
const place = /* @__PURE__ */ __name(() => {
  if (!owner || !tip) {
    return;
  }
  const box = owner.getBoundingClientRect();
  const { width, height } = tip.getBoundingClientRect();
  const arrow = tip.firstElementChild;
  const { width: arrowWidth, height: arrowHeight } = arrow.getBoundingClientRect();
  const gap = arrowHeight - parseFloat(getComputedStyle(tip).paddingBottom);
  const above = box.top - height - gap >= 0;
  tip.classList.toggle("bs-tooltip-top", above);
  tip.classList.toggle("bs-tooltip-bottom", !above);
  const middle = box.left + box.width / 2;
  const room = document.documentElement.clientWidth - width - MARGIN;
  const left = Math.max(MARGIN, Math.min(middle - width / 2, room));
  tip.style.left = `${left}px`;
  tip.style.top = `${above ? box.top - height - gap : box.bottom + gap}px`;
  arrow.style.left = `${middle - left - arrowWidth / 2}px`;
}, "place");
const isRead = /* @__PURE__ */ __name((element, words) => title === words && [element, ...element.querySelectorAll("*")].every((part) => part.scrollWidth <= part.clientWidth || getComputedStyle(part).overflowX === "visible"), "isRead");
const show = /* @__PURE__ */ __name(() => {
  if (!owner || tip || title === "") {
    return;
  }
  const words = (owner.textContent ?? "").trim().replace(/\s+/g, " ");
  if (isRead(owner, words)) {
    return;
  }
  tip = document.createElement("div");
  tip.id = ID;
  tip.className = "tooltip fade bs-tooltip-top";
  tip.setAttribute("role", "tooltip");
  Object.assign(tip.style, { position: "fixed", top: "0", left: "0", pointerEvents: "none" });
  const arrow = document.createElement("div");
  arrow.className = "tooltip-arrow";
  arrow.style.position = "absolute";
  const inner = document.createElement("div");
  inner.className = "tooltip-inner";
  inner.textContent = title;
  tip.append(arrow, inner);
  document.body.append(tip);
  place();
  tip.classList.add("show");
  redrawn.observe(document.body, { childList: true, subtree: true });
  if (title !== (owner.getAttribute("aria-label") || words) && !owner.hasAttribute("aria-describedby")) {
    owner.setAttribute("aria-describedby", ID);
  }
}, "show");
const empty = /* @__PURE__ */ __name(() => {
  const found = owner?.getAttribute("title");
  if (!owner || found === "") {
    return;
  }
  const open = tip !== null;
  hide();
  title = (found ?? "").trim();
  if (typeof found === "string") {
    owner.setAttribute("title", "");
  }
  if (open) {
    show();
  }
}, "empty");
const retitled = new MutationObserver(empty);
const release = /* @__PURE__ */ __name(() => {
  if (!owner) {
    return;
  }
  hide();
  retitled.disconnect();
  if (owner.getAttribute("title") === "") {
    owner.setAttribute("title", title);
  }
  owner = null;
}, "release");
const redrawn = new MutationObserver(() => {
  if (owner && !owner.isConnected) {
    release();
  }
});
const take = /* @__PURE__ */ __name((element) => {
  release();
  owner = element;
  empty();
  retitled.observe(owner, { attributes: true, attributeFilter: ["title"] });
}, "take");
const titled = /* @__PURE__ */ __name((event) => {
  if (!(event.target instanceof Element)) {
    return null;
  }
  const element = event.target.closest('[title]:not([title=""])');
  if (owner && owner.contains(event.target) && (!element || element.contains(owner))) {
    return owner;
  }
  return element && element.closest(OWN) && !element.matches(APART) ? element : null;
}, "titled");
const installTips = /* @__PURE__ */ __name(() => {
  if (installed) {
    return;
  }
  installed = true;
  document.addEventListener("pointermove", (event) => {
    const element = event.pointerType === "touch" ? null : titled(event);
    if (element && element !== owner) {
      take(element);
      show();
    }
  }, { passive: true });
  document.addEventListener("pointerover", (event) => {
    if (owner && !owner.matches(":focus-visible") && titled(event) !== owner) {
      release();
    }
  });
  document.documentElement.addEventListener("pointerleave", release);
  document.addEventListener("focusin", (event) => {
    const element = titled(event);
    if (element && element.matches(":focus-visible")) {
      if (element !== owner) {
        take(element);
      }
      show();
    }
  });
  document.addEventListener("focusout", (event) => {
    if (owner && event.target === owner && !owner.matches(":hover")) {
      release();
    }
  });
  document.addEventListener("pointerdown", hide, true);
  document.addEventListener("click", hide, true);
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      hide();
    }
  }, true);
  document.addEventListener("scroll", place, { capture: true, passive: true });
}, "installTips");
export {
  installTips
};
//# sourceMappingURL=tips.dev.js.map
