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

/** The screens of the plugin and the dialogs of its pages. */
const OWN = '.local-delegateaccount, :is(.path-local-delegateaccount, .path-admin-local-delegateaccount, '
    + '#page-admin-setting-local_delegateaccount_settings) .modal';

/** What keeps its title: a frame needs it as its name, and Bootstrap reads the one of a popover. */
const APART = 'iframe, [data-toggle="popover"], [data-bs-toggle="popover"]';

/** Id of the open tooltip. */
const ID = 'local-delegateaccount-tip';

/** Space left at the sides of the window, in pixels. */
const MARGIN = 8;

/** Milliseconds the tooltip takes to fade. */
const FADE = 150;

let installed = false;

/** The element the pointer or the focus is on. */
let owner: Element | null = null;

/** The title of that element, which is empty in the page meanwhile so that the browser does not draw it too. */
let title = '';

/** Its tooltip, while it is open. */
let tip: HTMLElement | null = null;

/**
 * Closes the tooltip.
 */
const hide = (): void => {
    if (!tip) {
        return;
    }
    const closing = tip;
    tip = null;
    redrawn.disconnect();
    if (owner?.getAttribute('aria-describedby') === ID) {
        owner.removeAttribute('aria-describedby');
    }
    closing.removeAttribute('id');
    closing.classList.remove('show');
    setTimeout(() => closing.remove(), FADE);
};

/**
 * Puts the tooltip above its element, or below it when it does not fit.
 */
const place = (): void => {
    if (!owner || !tip) {
        return;
    }
    const box = owner.getBoundingClientRect();
    const {width, height} = tip.getBoundingClientRect();
    const arrow = tip.firstElementChild as HTMLElement;
    const {width: arrowWidth, height: arrowHeight} = arrow.getBoundingClientRect();
    // Bootstrap draws the arrow outside of the tooltip, in the room its padding may leave.
    const gap = arrowHeight - parseFloat(getComputedStyle(tip).paddingBottom);
    const above = box.top - height - gap >= 0;
    tip.classList.toggle('bs-tooltip-top', above);
    tip.classList.toggle('bs-tooltip-bottom', !above);
    const middle = box.left + box.width / 2;
    const room = document.documentElement.clientWidth - width - MARGIN;
    const left = Math.max(MARGIN, Math.min(middle - width / 2, room));
    tip.style.left = `${left}px`;
    tip.style.top = `${above ? box.top - height - gap : box.bottom + gap}px`;
    arrow.style.left = `${middle - left - arrowWidth / 2}px`;
};

/**
 * Whether the page already shows the title whole: it is the text of the element and nothing cuts it.
 *
 * @param element The element.
 * @param words Its text.
 * @returns Whether the title only repeats it.
 */
const isRead = (element: Element, words: string): boolean => title === words
    && [element, ...element.querySelectorAll('*')].every((part) => part.scrollWidth <= part.clientWidth
        || getComputedStyle(part).overflowX === 'visible');

/**
 * Opens the tooltip, unless it would only repeat a text that is read whole.
 */
const show = (): void => {
    if (!owner || tip || title === '') {
        return;
    }
    const words = (owner.textContent ?? '').trim().replace(/\s+/g, ' ');
    if (isRead(owner, words)) {
        return;
    }
    tip = document.createElement('div');
    tip.id = ID;
    tip.className = 'tooltip fade bs-tooltip-top';
    tip.setAttribute('role', 'tooltip');
    Object.assign(tip.style, {position: 'fixed', top: '0', left: '0', pointerEvents: 'none'});
    const arrow = document.createElement('div');
    arrow.className = 'tooltip-arrow';
    arrow.style.position = 'absolute';
    const inner = document.createElement('div');
    inner.className = 'tooltip-inner';
    inner.textContent = title;
    tip.append(arrow, inner);
    document.body.append(tip);
    place();
    tip.classList.add('show');
    redrawn.observe(document.body, {childList: true, subtree: true});
    if (title !== (owner.getAttribute('aria-label') || words) && !owner.hasAttribute('aria-describedby')) {
        owner.setAttribute('aria-describedby', ID);
    }
};

/**
 * Empties the title of the element. One that the page changes meanwhile is read again.
 */
const empty = (): void => {
    const found = owner?.getAttribute('title');
    if (!owner || found === '') {
        return;
    }
    const open = tip !== null;
    hide();
    title = (found ?? '').trim();
    if (typeof found === 'string') {
        owner.setAttribute('title', '');
    }
    if (open) {
        show();
    }
};

/** Hears the page change the title of the element. */
const retitled = new MutationObserver(empty);

/**
 * Leaves the element as it was, with its title.
 */
const release = (): void => {
    if (!owner) {
        return;
    }
    hide();
    retitled.disconnect();
    if (owner.getAttribute('title') === '') {
        owner.setAttribute('title', title);
    }
    owner = null;
};

/** Hears the page take the element away, as a list does when it draws its rows again. */
const redrawn = new MutationObserver(() => {
    if (owner && !owner.isConnected) {
        release();
    }
});

/**
 * Takes the element the pointer or the focus came to.
 *
 * @param element The element.
 */
const take = (element: Element): void => {
    release();
    owner = element;
    empty();
    retitled.observe(owner, {attributes: true, attributeFilter: ['title']});
};

/**
 * The element with a title an event happened in. Moodle gives its icons an empty one, so the one of their button counts; the
 * element that is taken has its title empty too.
 *
 * @param event The event.
 * @returns The element, or null when there is none of the plugin.
 */
const titled = (event: Event): Element | null => {
    if (!(event.target instanceof Element)) {
        return null;
    }
    const element = event.target.closest('[title]:not([title=""])');
    if (owner && owner.contains(event.target) && (!element || element.contains(owner))) {
        return owner;
    }
    return element && element.closest(OWN) && !element.matches(APART) ? element : null;
};

/**
 * Give their tooltip to the titles of the plugin. It is installed once per page.
 */
export const installTips = (): void => {
    if (installed) {
        return;
    }
    installed = true;
    // Only a pointer that moves opens it: one at rest, with a list drawn again under it, does not.
    document.addEventListener('pointermove', (event) => {
        const element = event.pointerType === 'touch' ? null : titled(event);
        if (element && element !== owner) {
            take(element);
            show();
        }
    }, {passive: true});
    document.addEventListener('pointerover', (event) => {
        if (owner && !owner.matches(':focus-visible') && titled(event) !== owner) {
            release();
        }
    });
    document.documentElement.addEventListener('pointerleave', release);
    document.addEventListener('focusin', (event) => {
        const element = titled(event);
        if (element && element.matches(':focus-visible')) {
            if (element !== owner) {
                take(element);
            }
            show();
        }
    });
    document.addEventListener('focusout', (event) => {
        // A button that is disabled by its own click loses the focus with the pointer still on it.
        if (owner && event.target === owner && !owner.matches(':hover')) {
            release();
        }
    });
    document.addEventListener('pointerdown', hide, true);
    document.addEventListener('click', hide, true);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            hide();
        }
    }, true);
    // The tooltip goes with its element when a part of the page scrolls.
    document.addEventListener('scroll', place, {capture: true, passive: true});
};
