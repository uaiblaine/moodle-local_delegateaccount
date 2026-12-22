var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The menus of the Messages tab of the settings, which choose the subject and the message the page shows. Nothing of
 * them is saved. Moodle draws the settings, so this component draws nothing: it only shows the rows that the menus
 * choose.
 *
 * The messages are hidden too when the site never notifies, as the menus are. The browser tab remembers the choice,
 * so the page shows the same message after it is saved, and choosing is not an unsaved change of the form.
 *
 * @module     local_delegateaccount/MessageChooser
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect } from "react";
import { sessionStore } from "@moodle/lms/core/Storage";
const ROW = /^admin-notification(?:subject|template)_((?:granted|revoked)_(?:authorised|target))_([a-z0-9_]+)$/;
const NEVER = "never";
const isShown = /* @__PURE__ */ __name((id, variant, language, policy) => {
  const match = ROW.exec(id);
  return match && policy !== NEVER && match[1] === variant && match[2] === language;
}, "isShown");
function MessageChooser() {
  useEffect(() => {
    const form = document.querySelector("#adminsettings");
    const [variant, language, policy] = ["messagevariant", "messagelanguage", "notificationpolicy"].map((name) => form?.querySelector(`[name="s_local_delegateaccount_${name}"]`) ?? null);
    if (!form || !variant || !language) {
      return void 0;
    }
    const key = /* @__PURE__ */ __name((menu) => `local_delegateaccount/${menu.name}`, "key");
    const update = /* @__PURE__ */ __name((event) => {
      const menu = event?.currentTarget;
      if (menu instanceof HTMLSelectElement && menu !== policy) {
        sessionStore.set(key(menu), menu.value);
      }
      form.querySelectorAll('[id^="admin-notification"]').forEach((row) => {
        const shown = isShown(row.id, variant.value, language.value, policy?.value);
        if (shown !== null) {
          row.classList.toggle("d-none", !shown);
        }
      });
    }, "update");
    [variant, language].forEach((menu) => {
      menu.classList.add("ignoredirty");
      const chosen = sessionStore.get(key(menu));
      if (Array.from(menu.options).some((option) => option.value === chosen)) {
        menu.value = String(chosen);
      }
    });
    const menus = [variant, language, policy].filter((menu) => menu !== null);
    menus.forEach((menu) => menu.addEventListener("change", update));
    update();
    return () => menus.forEach((menu) => menu.removeEventListener("change", update));
  }, []);
  return null;
}
__name(MessageChooser, "MessageChooser");
export {
  MessageChooser as default,
  isShown
};
//# sourceMappingURL=MessageChooser.dev.js.map
