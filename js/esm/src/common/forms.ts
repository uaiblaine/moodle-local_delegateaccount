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
import Pending from '@moodle/lms/core/pending';
import {loadAmd} from './amd';
import type {Tone} from './feedback';

interface ModalFormEvents {
    CLIENT_VALIDATION_ERROR: string;
    ERROR: string;
    FORM_SUBMITTED: string;
    LOADED: string;
    SUBMIT_BUTTON_PRESSED: string;
}

interface ModalRoot {
    on(name: string, callback: () => void): void;
    remove(): void;
}

interface ModalFormInstance {
    events: ModalFormEvents;
    modal: {destroy(): void; getRoot(): ModalRoot; hide(): void};
    addEventListener(name: string, callback: (event: CustomEvent) => void): void;
    show(): Promise<void>;
}

type ModalFormClass = new (config: Record<string, unknown>) => ModalFormInstance;

type YuiWindow = Window & {Y?: {use(...args: (string | (() => void))[]): void}};

/** YUI modules that the scripts of a Moodle form with dates load once the form is in the page. */
const FORM_MODULES = ['mform', 'moodle-form-dateselector'];

/** Milliseconds given to the scripts of the form to start, once their modules are loaded. */
const SETTLE_DELAY = 500;

/** Whether a dialog is on its way, so that a double click opens only one. */
let opening = false;

/**
 * Keep a dialog that is closed early in the page, hidden, until the scripts of its form have run: Moodle runs them when the
 * form arrives even if the dialog is gone, and they fail without it.
 *
 * @param form The form, with its dialog already created.
 * @param bodyRendered Name of the event that tells that the form is in the page.
 */
const removeWhenSettled = (form: ModalFormInstance, bodyRendered: string): void => {
    const {events, modal} = form;
    const root = modal.getRoot();
    const destroy = modal.destroy.bind(modal);
    let settled = false;
    let closed = false;
    let timer = 0;

    const settle = (): void => {
        settled = true;
        if (closed) {
            root.remove();
        }
    };

    modal.destroy = (): void => {
        if (settled && !closed) {
            destroy();
        } else if (!closed) {
            closed = true;
            modal.hide();
        }
    };

    root.on(bodyRendered, () => (window as YuiWindow).Y?.use(...FORM_MODULES, () => {
        timer = window.setTimeout(settle, SETTLE_DELAY);
    }));
    form.addEventListener(events.SUBMIT_BUTTON_PRESSED, () => {
        window.clearTimeout(timer);
        settled = false;
    });
    [events.CLIENT_VALIDATION_ERROR, events.FORM_SUBMITTED, events.ERROR].forEach((name) => {
        form.addEventListener(name, settle);
    });
};

/** What a form of the plugin answers once it is saved. */
export interface FormResult {
    type?: Tone;
    message?: string;
}

/**
 * Open one of the Moodle forms of the plugin in a dialog.
 *
 * @param formClass Class of the dynamic form.
 * @param args Arguments of the form.
 * @param title Title of the dialog, the same words as the button that opens it.
 * @param trigger Element that gets the focus back.
 * @param onSubmitted Called with what the form answered.
 * @returns Resolves when the dialog is open.
 */
export const openForm = async(
    formClass: string,
    args: Record<string, string | number>,
    title: string,
    trigger: HTMLElement | null,
    onSubmitted: (result: FormResult) => void,
): Promise<void> => {
    if (opening) {
        return;
    }
    opening = true;
    const pending = new Pending('local_delegateaccount/forms:open');
    try {
        const [ModalForm, ModalEvents] = await Promise.all([
            loadAmd<ModalFormClass>('core_form/modalform'),
            loadAmd<{bodyRendered: string}>('core/modal_events'),
        ]);
        const form = new ModalForm({modalConfig: {title, large: true}, formClass, args, returnFocus: trigger});
        form.addEventListener(form.events.LOADED, () => removeWhenSettled(form, ModalEvents.bodyRendered));
        form.addEventListener(form.events.FORM_SUBMITTED, (event) => onSubmitted((event.detail || {}) as FormResult));
        await form.show();
    } finally {
        opening = false;
        pending.resolve();
    }
};
