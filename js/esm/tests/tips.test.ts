/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Tests of the tooltip of a title.
 *
 * @module     local_delegateaccount/tests/tips
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {installTips} from '../src/common/tips';

const tip = (): string | null => document.querySelector('.tooltip.show .tooltip-inner')?.textContent ?? null;
const find = (selector: string): Element => document.querySelector(selector) as Element;
const move = (selector: string): void => {
    ['pointerover', 'pointermove'].forEach((name) => find(selector).dispatchEvent(new MouseEvent(name, {bubbles: true})));
};

describe('tips', () => {
    beforeAll(installTips);

    beforeEach(() => {
        document.body.innerHTML = `<div class="local-delegateaccount">
            <button id="edit" title="Edit" aria-label="Edit"><i id="icon" title=""></i></button>
            <span id="name" title="Ada Authorised">Ada Authorised</span>
            <button id="grey" aria-label="Revoke" disabled></button>
        </div><button id="other" title="Not of the plugin"></button>`;
    });

    afterEach(() => move('#grey'));

    it('opens at once, also over the icon of the button, and gives the title back', () => {
        move('#icon');
        expect(tip()).toBe('Edit');
        expect(find('#edit').getAttribute('title')).toBe('');
        move('#grey');
        expect(tip()).toBeNull();
        expect(find('#edit').getAttribute('title')).toBe('Edit');
    });

    it('does not repeat a text that is read whole, and says one that is cut', () => {
        move('#name');
        expect(tip()).toBeNull();
        move('#grey');
        const name = find('#name') as HTMLElement;
        name.style.overflowX = 'hidden';
        Object.defineProperty(name, 'scrollWidth', {value: 100});
        move('#name');
        expect(tip()).toBe('Ada Authorised');
    });

    it('closes with a click and with Escape', () => {
        move('#edit');
        find('#edit').dispatchEvent(new MouseEvent('click', {bubbles: true}));
        expect(tip()).toBeNull();
        move('#grey');
        move('#edit');
        expect(tip()).toBe('Edit');
        document.dispatchEvent(new KeyboardEvent('keydown', {key: 'Escape'}));
        expect(tip()).toBeNull();
    });

    it('goes with its element when the page is drawn again', async() => {
        move('#edit');
        find('#edit').remove();
        await Promise.resolve();
        expect(tip()).toBeNull();
    });

    it('leaves the rest of the page alone', () => {
        move('#other');
        expect(tip()).toBeNull();
        expect(find('#other').getAttribute('title')).toBe('Not of the plugin');
    });
});
