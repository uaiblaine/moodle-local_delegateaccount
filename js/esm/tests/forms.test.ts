/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Tests of the dialogs of the Moodle forms: when a dialog that is closed leaves the page.
 *
 * @module     local_delegateaccount/tests/forms
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {loadAmd} from '../src/common/amd';
import {openForm} from '../src/common/forms';

jest.mock('../src/common/amd');

const events = {
    CLIENT_VALIDATION_ERROR: 'clientvalidation',
    ERROR: 'error',
    FORM_SUBMITTED: 'submitted',
    LOADED: 'loaded',
    SUBMIT_BUTTON_PRESSED: 'submit',
};

/** What the form of Moodle does, with a dialog that records how it is closed. */
class FakeForm {
    static last: FakeForm;

    events = events;

    listeners: Record<string, Array<(event: CustomEvent) => void>> = {};

    rendered: () => void = () => undefined;

    remove = jest.fn();

    hide = jest.fn();

    destroyed = jest.fn();

    modal = {
        destroy: (): void => this.destroyed(),
        getRoot: () => ({on: (name: string, callback: () => void) => {
            this.rendered = callback;
        }, remove: this.remove}),
        hide: this.hide,
    };

    constructor() {
        FakeForm.last = this;
    }

    addEventListener(name: string, callback: (event: CustomEvent) => void): void {
        (this.listeners[name] ??= []).push(callback);
    }

    fire(name: string): void {
        this.listeners[name]?.forEach((callback) => callback(new CustomEvent(name)));
    }

    show(): Promise<void> {
        this.fire(events.LOADED);
        return Promise.resolve();
    }
}

const open = () => openForm('form', {}, 'Edit period', null, jest.fn());

describe('openForm', () => {
    beforeEach(() => {
        jest.useFakeTimers();
        jest.mocked(loadAmd).mockImplementation(async(id) => (id === 'core/modal_events' ? {bodyRendered: 'rendered'} : FakeForm) as never);
        Object.assign(window, {Y: {use: (...args: unknown[]) => (args.pop() as () => void)()}});
    });

    afterEach(() => jest.useRealTimers());

    it('hides a dialog closed while it loads, and removes it once the scripts of the form have run', async() => {
        await open();
        const form = FakeForm.last;
        form.modal.destroy();
        form.modal.destroy();
        expect(form.hide).toHaveBeenCalledTimes(1);
        expect(form.remove).not.toHaveBeenCalled();

        form.rendered();
        jest.runAllTimers();
        expect(form.remove).toHaveBeenCalledTimes(1);
        expect(form.destroyed).not.toHaveBeenCalled();
    });

    it('removes a dialog at once when its form is ready', async() => {
        await open();
        const form = FakeForm.last;
        form.rendered();
        jest.runAllTimers();
        form.modal.destroy();
        expect(form.destroyed).toHaveBeenCalledTimes(1);
    });

    it('waits for the answer when it is closed while it saves', async() => {
        await open();
        const form = FakeForm.last;
        form.rendered();
        jest.runAllTimers();
        form.fire(events.SUBMIT_BUTTON_PRESSED);
        form.modal.destroy();
        expect(form.remove).not.toHaveBeenCalled();
        form.fire(events.FORM_SUBMITTED);
        expect(form.remove).toHaveBeenCalledTimes(1);
    });

    it('opens one dialog on a double click', async() => {
        const show = jest.spyOn(FakeForm.prototype, 'show');
        await Promise.all([open(), open()]);
        expect(show).toHaveBeenCalledTimes(1);
    });
});
