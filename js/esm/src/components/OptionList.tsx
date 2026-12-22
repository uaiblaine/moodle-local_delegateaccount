/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The list that a select, or a menu that filters, opens. The browser draws its own for a select and a page cannot
 * style it, so the screens open a menu of the design system instead, below its control or above it, wherever it fits.
 *
 * Keyboard: the arrows, Home and End move, Enter and Space choose, a letter jumps to the next option that starts with
 * it, Escape and Tab close it. The arrow down goes from the search to the options, and Enter chooses the first one
 * shown.
 *
 * @module     local_delegateaccount/components/OptionList
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useEffect, useLayoutEffect, useRef, useState} from 'react';
import type {KeyboardEvent, RefObject} from 'react';
import {createPortal} from 'react-dom';
import SearchBox from './SearchBox';
import useText from '../hooks/useText';

/** An option of a list. */
export interface Option {
    value: string;
    label: string;
}

/** Room kept between the list and the edge of the window, in pixels. */
const MARGIN = 8;

/** The tallest a list gets, in pixels (17rem). */
const TALLEST = 272;

/**
 * A text as the search of a list compares it: in small letters and without accents.
 *
 * @param value The text.
 * @returns The text to compare.
 */
const fold = (value: string): string => value.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

/**
 * The options that hold every word typed, whatever their case and accents.
 *
 * @param options The options.
 * @param typed What was typed.
 * @returns The options left.
 */
export const narrow = (options: Option[], typed: string): Option[] => {
    const words = fold(typed).split(/\s+/).filter(Boolean);
    return options.filter(({label}) => words.every((word) => fold(label).includes(word)));
};

/**
 * Put a list under its control, or over it when there is more room above. A list that opens above is held by its
 * foot, so it stays next to its control when a search makes it shorter.
 *
 * @param list The list.
 * @param control Its control.
 */
const place = (list: HTMLElement, control: HTMLElement): void => {
    const box = control.getBoundingClientRect();
    list.style.minWidth = `${box.width}px`;
    const below = window.innerHeight - box.bottom - MARGIN;
    const above = box.top - MARGIN;
    const up = Math.min(list.scrollHeight, TALLEST) > below && above > below;
    list.style.maxHeight = `${Math.max(120, Math.min(TALLEST, up ? above : below))}px`;
    list.style.top = up ? 'auto' : `${box.bottom + 2}px`;
    list.style.bottom = up ? `${window.innerHeight - box.top + 2}px` : 'auto';
    list.style.left = `${Math.max(MARGIN, Math.min(box.left, window.innerWidth - list.offsetWidth - MARGIN))}px`;
};

/**
 * The list, open from the moment it is drawn.
 *
 * @param props The list.
 * @param props.id Identifier of the list.
 * @param props.control The control that opens it; it gets the focus back.
 * @param props.options The options.
 * @param props.value The option chosen.
 * @param props.label What is chosen.
 * @param props.searchable Whether it has a search, for a list with many options.
 * @param props.onChoose Called with the option chosen.
 * @param props.onClose Called when it closes.
 * @returns The list.
 */
export default function OptionList({id, control, options, value, label, searchable = false, onChoose, onClose}: {
    id: string;
    control: RefObject<HTMLElement | null>;
    options: Option[];
    value: string;
    label: string;
    searchable?: boolean;
    onChoose: (value: string) => void;
    onClose: () => void;
}) {
    const text = useText();
    const list = useRef<HTMLDivElement>(null);
    const close = useRef(onClose);
    const [search, setSearch] = useState('');
    const shown = narrow(options, search);
    useEffect(() => {
        close.current = onClose;
    });

    useLayoutEffect(() => {
        if (list.current && control.current) {
            place(list.current, control.current);
            const first = list.current.querySelector<HTMLElement>('[aria-selected="true"]')
                ?? list.current.querySelector<HTMLElement>('[role="option"]');
            first?.scrollIntoView?.({block: 'nearest'});
            (list.current.querySelector<HTMLElement>('input') ?? first)?.focus({preventScroll: true});
        }
    }, [control]);

    useEffect(() => {
        // The control opens and closes the list by itself, so a press on it is not a press outside.
        const outside = (event: Event): void => {
            const target = event.target instanceof Node ? event.target : null;
            if (!list.current?.contains(target) && !control.current?.contains(target)) {
                close.current();
            }
        };
        // Escape closes the list before it reaches the dialog that may be under it, which would close too.
        const escape = (event: globalThis.KeyboardEvent): void => {
            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                close.current();
                control.current?.focus();
            }
        };
        window.addEventListener('keydown', escape, true);
        window.addEventListener('resize', outside);
        window.addEventListener('scroll', outside, {capture: true, passive: true});
        document.addEventListener('mousedown', outside);
        return () => {
            window.removeEventListener('keydown', escape, true);
            window.removeEventListener('resize', outside);
            window.removeEventListener('scroll', outside, {capture: true});
            document.removeEventListener('mousedown', outside);
        };
    }, [control]);

    const choose = (option?: Option): void => {
        if (option) {
            onClose();
            control.current?.focus();
            onChoose(option.value);
        }
    };
    const keys = (event: KeyboardEvent): void => {
        const field = list.current?.querySelector('input') ?? null;
        const typing = field !== null && event.target === field;
        const entries = Array.from(list.current?.querySelectorAll<HTMLElement>('[role="option"]') ?? []);
        const at = entries.indexOf(document.activeElement as HTMLElement);
        const focus = (entry?: HTMLElement): void => entry?.focus();
        const moves: Record<string, (() => void) | null> = {
            ArrowDown: () => focus(entries[(at + 1) % entries.length]),
            ArrowUp: () => focus(at <= 0 && field ? field : entries.at(at <= 0 ? -1 : at - 1)),
            Home: typing ? null : () => focus(entries[0]),
            End: typing ? null : () => focus(entries.at(-1)),
            Enter: typing ? () => choose(shown[0]) : null,
        };
        const move = moves[event.key];
        if (move) {
            event.preventDefault();
            event.stopPropagation();
            move();
        } else if (event.key === 'Tab') {
            onClose();
        } else if (!typing && event.key.length === 1 && /\S/.test(event.key)) {
            const order = [...entries.slice(at + 1), ...entries.slice(0, at + 1)];
            focus(order.find((entry) => fold(entry.textContent ?? '').startsWith(fold(event.key))));
        }
    };

    const searchlabel = text('core:search');
    return createPortal(<div ref={list} id={id} data-region="select-menu" role="listbox"
        tabIndex={-1}
        aria-label={label} onKeyDown={keys}>
        {searchable && <SearchBox small className="mb-1" value={search} onChange={setSearch} label={searchlabel}
            region="menu-search" />}
        {shown.map((option) => <button key={option.value} type="button" className="dropdown-item" role="option"
            aria-selected={option.value === value} onClick={() => choose(option)}>{option.label}</button>)}
        {shown.length === 0 && <p className="text-muted small px-3 py-2 mb-0" role="status">{text('core:noresults')}</p>}
    </div>, control.current?.closest('.local-delegateaccount, .modal') ?? document.body);
}
