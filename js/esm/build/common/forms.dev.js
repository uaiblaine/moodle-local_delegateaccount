var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The dialogs of the Moodle forms of the plugin, which have no native ESM module yet. The forms that create and edit
 * delegations stay Moodle forms, as the design system asks.
 *
 * @module     local_delegateaccount/common/forms
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import Pending from "@moodle/lms/core/pending";
import { loadAmd } from "./amd";
const FORM_MODULES = ["mform", "moodle-form-dateselector"];
const SETTLE_DELAY = 500;
let opening = false;
const removeWhenSettled = /* @__PURE__ */ __name((form, bodyRendered) => {
  const { events, modal } = form;
  const root = modal.getRoot();
  const destroy = modal.destroy.bind(modal);
  let settled = false;
  let closed = false;
  let timer = 0;
  const settle = /* @__PURE__ */ __name(() => {
    settled = true;
    if (closed) {
      root.remove();
    }
  }, "settle");
  modal.destroy = () => {
    if (settled && !closed) {
      destroy();
    } else if (!closed) {
      closed = true;
      modal.hide();
    }
  };
  root.on(bodyRendered, () => window.Y?.use(...FORM_MODULES, () => {
    timer = window.setTimeout(settle, SETTLE_DELAY);
  }));
  form.addEventListener(events.SUBMIT_BUTTON_PRESSED, () => {
    window.clearTimeout(timer);
    settled = false;
  });
  [events.CLIENT_VALIDATION_ERROR, events.FORM_SUBMITTED, events.ERROR].forEach((name) => {
    form.addEventListener(name, settle);
  });
}, "removeWhenSettled");
const openForm = /* @__PURE__ */ __name(async (formClass, args, title, trigger, onSubmitted) => {
  if (opening) {
    return;
  }
  opening = true;
  const pending = new Pending("local_delegateaccount/forms:open");
  try {
    const [ModalForm, ModalEvents] = await Promise.all([
      loadAmd("core_form/modalform"),
      loadAmd("core/modal_events")
    ]);
    const form = new ModalForm({ modalConfig: { title, large: true }, formClass, args, returnFocus: trigger });
    form.addEventListener(form.events.LOADED, () => removeWhenSettled(form, ModalEvents.bodyRendered));
    form.addEventListener(form.events.FORM_SUBMITTED, (event) => onSubmitted(event.detail || {}));
    await form.show();
  } finally {
    opening = false;
    pending.resolve();
  }
}, "openForm");
export {
  openForm
};
//# sourceMappingURL=forms.dev.js.map
