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
import {useLayoutEffect} from 'react';
import type {RefObject} from 'react';

/** The least height of a box, in pixels (18rem), however short the window is. */
const LEAST = 288;

/** The room left under a box, in pixels, for the margin of the page. */
const ROOM = 24;

/**
 * Gives a box the height the window leaves it, whatever it holds.
 *
 * @param box The box.
 */
function fit(box: HTMLElement): void {
    // A box in a tab that is not open has no place yet: it is measured when the tab opens.
    if (!box.offsetParent) {
        return;
    }
    const {top, bottom} = box.getBoundingClientRect();
    const below = (box.closest('.card') ?? box).getBoundingClientRect().bottom - bottom;
    const height = Math.max(LEAST, Math.floor(window.innerHeight - (top + window.scrollY) - below - ROOM));
    box.style.setProperty('--dd-table-h', `${height}px`);
}

/**
 * Fits a box to the window, and again when the window changes size or what is above or under the box moves it.
 *
 * @param ref The box.
 */
export default function useFitHeight(ref: RefObject<HTMLElement | null>): void {
    useLayoutEffect(() => {
        const box = ref.current;
        if (!box) {
            return undefined;
        }
        let frame = 0;
        const refit = () => {
            window.cancelAnimationFrame(frame);
            frame = window.requestAnimationFrame(() => fit(box));
        };
        fit(box);
        window.addEventListener('resize', refit);
        const observer = new ResizeObserver(refit);
        [document.body, box, box.closest('.card')].forEach((element) => element && observer.observe(element));
        return () => {
            window.cancelAnimationFrame(frame);
            window.removeEventListener('resize', refit);
            observer.disconnect();
        };
    }, [ref]);
}
