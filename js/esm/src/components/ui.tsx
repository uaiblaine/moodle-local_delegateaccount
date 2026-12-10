/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The pieces every screen of the plugin is made of, drawn with the classes of Bootstrap, Moodle and the Didactika design
 * system: a person, the search, the pager, the states of a list, sortable headers, the menu of a select, a segmented
 * control, the floating bar of a selection, dialogs, and hooks that size a table to the window and keep its columns still.
 *
 * @module     local_delegateaccount/components/ui
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useEffect, useId, useLayoutEffect, useRef, useState} from 'react';
import type {CSSProperties, KeyboardEvent as ReactKeyboardEvent, ReactNode, RefObject} from 'react';
import {createPortal} from 'react-dom';
import type {Counts, Person as PersonData, Strings, Text} from '../types';
import {fitPageSizes, pageRange} from '../engine/paging';

/**
 * A Moodle icon, drawn by the server with the icon map of the theme.
 *
 * @param props The icon and the texts of the page, where the server put the icon.
 * @returns The icon.
 */
export function Icon({name, strings}: {name: string; strings: Strings}) {
    return <span className="d-inline-flex" aria-hidden="true" dangerouslySetInnerHTML={{__html: strings[`pix:${name}`] ?? ''}} />;
}

/**
 * The picture of a person or, when there is none, their initials, as Moodle draws them.
 *
 * @param props The person and the size.
 * @returns The avatar.
 */
export function Avatar({user, size = 35}: {user: PersonData; size?: number}) {
    return user.hasimage
        ? <img src={user.imageurl} className="userpicture" width={size} height={size} alt="" />
        : <span className={`userinitials size-${size}`} aria-hidden="true">{user.initials}</span>;
}

/**
 * A person in a row: picture or initials, the name as a link and the email under it.
 *
 * @param props The person.
 * @returns The person.
 */
export function Person({user}: {user: PersonData}) {
    return <span className="d-flex align-items-center">
        <Avatar user={user} />
        <span className="d-flex flex-column">
            {user.url ? <a href={user.url} title={user.linklabel || undefined}>{user.fullname}</a> : <b>{user.fullname}</b>}
            {user.email && <span className="small text-muted text-truncate">{user.email}</span>}
        </span>
    </span>;
}

/**
 * The search of a list: the magnifier inside the field.
 *
 * @param props The text, what to do as it changes, the label and the texts of the page.
 * @returns The search.
 */
export function SearchBox({value, onChange, label, placeholder, strings, wide = false}: {
    value: string;
    onChange: (value: string) => void;
    label: string;
    placeholder?: string;
    strings: Strings;
    wide?: boolean;
}) {
    const id = useId();
    const field = useRef<HTMLInputElement>(null);
    return <div className={`position-relative d-flex align-items-center${wide ? ' mw-100' : ''}`} role="search">
        <Icon name="a/search" strings={strings} />
        <label className="visually-hidden" htmlFor={id}>{label}</label>
        <input ref={field} className="form-control" type="search" id={id} value={value} placeholder={placeholder ?? label}
            autoComplete="off" onChange={(event) => onChange(event.target.value)}
            onKeyDown={(event) => event.key === 'Enter' && event.preventDefault()} />
        {value !== '' && <ClearSearch strings={strings} onClear={() => {
            onChange('');
            field.current?.focus();
        }} />}
    </div>;
}

/**
 * The button that empties a search field: a round icon button, as the actions of a row, and not the cross the browser draws,
 * which neither looks like a button nor follows the theme.
 *
 * @param props The texts of the page and what to do.
 * @returns The button.
 */
export function ClearSearch({strings, onClear}: {strings: Strings; onClear: () => void}) {
    const label = strings['core:clear'] ?? '';
    return <button type="button" className="btn btn-link btn-icon btn-sm" data-action="clear-search" title={label}
        aria-label={label} onClick={onClear}>
        <Icon name="e/cancel" strings={strings} />
    </button>;
}

/**
 * A text as the search of a menu compares it: in small letters and without accents.
 *
 * @param value The text.
 * @returns The text to compare.
 */
const fold = (value: string): string => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

/** An option of a select. */
export interface Option {
    value: string;
    label: string;
}

/** Where a select's menu sits: from the top, or held by its foot, with its left edge, width and height. */
type MenuPlace = {top: number; bottom: number | null; left: number; width: number; height: number};

/**
 * The options a select's menu lists: without the base state when it filters, and only those holding every word typed.
 *
 * @param all Every option of the select.
 * @param words The words typed in the search field, folded.
 * @param clearable Whether the select filters a list.
 * @returns The options to list.
 */
const listedOptions = (all: Option[], words: string[], clearable: boolean): Option[] => (clearable
    ? all.filter((option) => option.value !== '')
    : all).filter((option) => words.every((word) => fold(option.label).includes(word)));

/**
 * The style of a select's menu once it is placed; hidden until then.
 *
 * @param place Where the menu sits, or null before it is measured.
 * @returns The style.
 */
const menuStyle = (place: MenuPlace | null): CSSProperties => {
    if (!place) {
        return {visibility: 'hidden'};
    }
    const vertical = place.bottom === null ? {top: place.top} : {top: 'auto', bottom: place.bottom};
    return {...vertical, left: place.left, minWidth: place.width, maxHeight: place.height};
};

/**
 * Where the focus goes when a menu opens: its search field, else the chosen option, else the first one.
 *
 * @param menu The menu.
 * @returns The element, or null when the menu has none.
 */
const menuFocus = (menu: HTMLElement): HTMLElement | null =>
    menu.querySelector<HTMLElement>('input')
    ?? menu.querySelector<HTMLElement>('[aria-selected="true"]')
    ?? menu.querySelector<HTMLElement>('[role="option"]');

/**
 * Where a menu is put: in the screen or dialog of the plugin that holds the select, so it takes their styles, else the body.
 *
 * @param select The select.
 * @returns The element the menu goes in.
 */
const menuScope = (select: HTMLElement | null): Element =>
    select?.closest('.local-delegateaccount, .modal') ?? document.body;

/**
 * A select that opens the menu of the design system instead of the list the browser draws, below the select or above it,
 * wherever it fits. It keeps a native select underneath, so the value is the one of a form field.
 *
 * Keyboard: Enter, Space and the arrows open it; the arrows, Home and End move, Enter chooses, a letter jumps to the next
 * option that starts with it, Escape and Tab close it.
 *
 * A select that filters a list (clearable) does not offer its base state, the option with the empty value, as one more
 * choice: the select says it while nothing is chosen, and once something is, its arrow becomes a cross that goes back to it.
 *
 * A select with many options (searchable) opens with a search field at the top of its menu, which keeps the options that hold
 * every word typed, whatever their case and accents; the arrow down goes from the field to the options.
 *
 * @param props The options, the value, what to do when it changes, the label, the classes and whether it filters.
 * @returns The select.
 */
export function SelectMenu({options: all, value, onChange, label, className = '', small = false, clearable = false,
    searchable = false, text, strings}: {
    options: Option[];
    value: string;
    onChange: (value: string) => void;
    label: string;
    className?: string;
    small?: boolean;
    clearable?: boolean;
    searchable?: boolean;
    text?: Text;
    strings?: Strings;
}) {
    const [query, setQuery] = useState('');
    const words = fold(query).split(/\s+/).filter(Boolean);
    const options = listedOptions(all, words, clearable);
    const set = clearable && value !== '';
    const select = useRef<HTMLSelectElement>(null);
    const menu = useRef<HTMLDivElement>(null);
    const [open, setOpen] = useState(false);
    const [active, setActive] = useState(0);
    const [place, setPlace] = useState<MenuPlace | null>(null);
    const id = useId();

    useLayoutEffect(() => {
        if (!open || !select.current || !menu.current) {
            return;
        }
        const box = select.current.getBoundingClientRect();
        const below = window.innerHeight - box.bottom - 8;
        const above = box.top - 8;
        const height = menu.current.scrollHeight;
        const up = height > below && above > below;
        const max = Math.max(120, Math.min(272, up ? above : below));
        // A menu that opens above is held by its foot, next to the select, so it stays there when a search makes it shorter.
        setPlace({
            top: box.bottom + 2,
            bottom: up ? window.innerHeight - box.top + 2 : null,
            left: Math.max(8, Math.min(box.left, window.innerWidth - Math.max(box.width, 160) - 8)),
            width: box.width,
            height: max,
        });
    }, [open]);

    // Once the menu is in its place, the focus goes to its search field or to the chosen option, without scrolling the page:
    // a scroll closes the menu.
    useEffect(() => {
        if (!open || !place || !menu.current) {
            return;
        }
        menuFocus(menu.current)?.focus({preventScroll: true});
    }, [open, place]);

    // Each time the menu opens it shows every option again.
    useEffect(() => {
        if (!open) {
            setQuery('');
            setActive(0);
        }
    }, [open]);

    useEffect(() => {
        if (!open) {
            return undefined;
        }
        // The select opens and closes the menu by itself; the press that opened it reaches the document too, and is not a press
        // outside the menu.
        const close = (event: Event): void => {
            // A resize or a scroll of the page comes from the window, which is no node and is never inside the menu.
            const target = event.target instanceof Node ? event.target : null;
            if (!menu.current?.contains(target) && !select.current?.contains(target)) {
                setOpen(false);
            }
        };
        // Escape in the menu closes it here, on the window and before anything else: Bootstrap listens to the keys of every
        // dropdown menu on the document, before the menu, takes this one for a dropdown of its own and fails to find its button.
        const node = menu.current;
        const escape = (event: KeyboardEvent): void => {
            if (event.key === 'Escape' && node && event.composedPath().includes(node)) {
                event.preventDefault();
                event.stopPropagation();
                setOpen(false);
                select.current?.focus();
            }
        };
        window.addEventListener('keydown', escape, true);
        window.addEventListener('resize', close);
        window.addEventListener('scroll', close, {capture: true, passive: true});
        document.addEventListener('mousedown', close);
        return () => {
            window.removeEventListener('keydown', escape, true);
            window.removeEventListener('resize', close);
            window.removeEventListener('scroll', close, {capture: true});
            document.removeEventListener('mousedown', close);
        };
    }, [open]);

    const choose = (index: number): void => {
        setOpen(false);
        select.current?.focus();
        if (options[index] && options[index].value !== value) {
            onChange(options[index].value);
        }
    };

    const focus = (index: number): void => {
        const at = (index + options.length) % options.length;
        setActive(at);
        menu.current?.querySelectorAll<HTMLElement>('[role="option"]')[at]?.focus();
    };

    const keys = (event: ReactKeyboardEvent): void => {
        const entries = Array.from(menu.current?.querySelectorAll('[role="option"]') ?? []);
        const at = entries.indexOf(document.activeElement as HTMLButtonElement);
        // In the search field the keys write; the arrow down goes to the options and Enter chooses the first one.
        if (event.target instanceof HTMLInputElement && !['ArrowDown', 'Escape', 'Tab', 'Enter'].includes(event.key)) {
            return;
        }
        if (event.target instanceof HTMLInputElement && event.key === 'Enter') {
            event.preventDefault();
            if (options.length > 0) {
                choose(0);
            }
            return;
        }
        if (event.key === 'ArrowUp' && at === 0 && searchable) {
            event.preventDefault();
            menu.current?.querySelector<HTMLElement>('input')?.focus();
            return;
        }
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            focus(at + 1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            focus(at - 1);
        } else if (event.key === 'Home') {
            event.preventDefault();
            focus(0);
        } else if (event.key === 'End') {
            event.preventDefault();
            focus(-1);
        } else if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            setOpen(false);
            select.current?.focus();
        } else if (event.key === 'Tab') {
            setOpen(false);
        } else if (event.key.length === 1 && /\S/.test(event.key)) {
            const letter = event.key.toLowerCase();
            const order = [...options.slice(at + 1), ...options.slice(0, at + 1)];
            const found = order.find((option) => option.label.toLowerCase().startsWith(letter));
            if (found) {
                focus(options.indexOf(found));
            }
        }
    };

    const scope = menuScope(select.current);
    const position = menuStyle(place);
    const classes = ['form-select', small ? 'form-select-sm' : '', set ? 'border-primary' : '', className]
        .filter(Boolean).join(' ');
    const control = <>
        <select ref={select} className={classes} value={value}
            aria-label={label} aria-expanded={open || undefined} aria-controls={open ? id : undefined}
            onChange={(event) => onChange(event.target.value)}
            onMouseDown={(event) => {
                event.preventDefault();
                select.current?.focus();
                setOpen(!open);
            }}
            onKeyDown={(event) => {
                if (['Enter', ' ', 'ArrowDown', 'ArrowUp'].includes(event.key)) {
                    event.preventDefault();
                    setOpen(true);
                }
            }}>
            {all.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
        </select>
        {open && createPortal(<div ref={menu} id={id} className="dropdown-menu show" role="listbox" tabIndex={-1}
            onKeyDown={keys} style={position}>
            {searchable && <div className="position-relative d-flex align-items-center p-1" role="search">
                {strings && <Icon name="a/search" strings={strings} />}
                <input className="form-control form-control-sm" type="search" value={query} autoComplete="off"
                    aria-label={text ? `${text('core:search')}: ${label}` : label} placeholder={text ? text('core:search') : label}
                    onChange={(event) => {
                        setQuery(event.target.value);
                        setActive(0);
                    }} />
                {query !== '' && strings && <ClearSearch strings={strings} onClear={() => {
                    setQuery('');
                    setActive(0);
                    menu.current?.querySelector<HTMLElement>('input')?.focus();
                }} />}
            </div>}
            {options.map((option, index) => <button key={option.value} type="button" role="option"
                className={`dropdown-item${index === active ? ' active' : ''}`} aria-selected={option.value === value}
                onClick={() => choose(index)}>{option.label}</button>)}
            {searchable && options.length === 0 && <p className="text-muted small px-3 py-2 mb-0" role="status">
                {text ? text('core:noresults') : ''}
            </p>}
        </div>, scope)}
    </>;
    if (!clearable) {
        return control;
    }
    const clear = text ? `${text('core:clear')}: ${label}` : label;
    return <span className="dropdown d-inline-flex">
        {control}
        {set && <button type="button" className="btn btn-link p-0" data-menu-clear title={clear} aria-label={clear} onClick={() => {
            onChange('');
            select.current?.focus();
        }}>
            {strings && <Icon name="e/cancel" strings={strings} />}
        </button>}
    </span>;
}

/**
 * The foot of a list: rows per page, which rows are shown, and the arrows.
 *
 * @param props The page, the rows per page, the total, what to do and the text.
 * @returns The pager.
 */
export function Pager({page, perpage, total, onChange, text, strings}: {
    page: number;
    perpage: number;
    total: number;
    onChange: (changes: {page?: number; perpage?: number}) => void;
    text: Text;
    strings: Strings;
}) {
    const {from, to} = pageRange(page, perpage, total);
    // Only the sizes smaller than the list are offered, besides the first that holds it, and the select shows one of them.
    const {sizes, shown} = fitPageSizes(perpage, total);
    return <div className="px-3 py-2 border-top" data-region="foot">
        <div className="d-flex flex-wrap align-items-center justify-content-between gap-3 small text-muted">
            <div className="d-none d-sm-flex align-items-center gap-2">
                <span>{text('rows_per_page')}</span>
                <SelectMenu small label={text('rows_per_page')} value={String(shown)}
                    options={sizes.map((size) => ({value: String(size), label: String(size)}))}
                    onChange={(size) => onChange({perpage: Number(size), page: 0})} />
            </div>
            <div className="d-flex flex-wrap align-items-center gap-3 ms-auto">
                <span className="text-body text-nowrap" role="status">{text('pager_range', {from, to, total})}</span>
                <div className="d-flex gap-1">
                    <button type="button" className="btn btn-outline-secondary btn-sm btn-icon" disabled={page === 0}
                        title={text('previous_page')} aria-label={text('previous_page')} onClick={() => onChange({page: page - 1})}>
                        <Icon name="i/previous" strings={strings} />
                    </button>
                    <button type="button" className="btn btn-outline-secondary btn-sm btn-icon" disabled={to >= total}
                        title={text('next_page')} aria-label={text('next_page')} onClick={() => onChange({page: page + 1})}>
                        <Icon name="i/next" strings={strings} />
                    </button>
                </div>
            </div>
        </div>
    </div>;
}

/**
 * The empty state of a list: the first time, or after a search or a filter with the way to clear them.
 *
 * @param props What is missing and what to do.
 * @returns The empty state.
 */
export function Empty({filtered, icon, title, message, onClear, text, strings}: {
    filtered: boolean;
    icon: string;
    title: string;
    message: string;
    onClear?: () => void;
    text: Text;
    strings: Strings;
}) {
    return <div className="d-flex flex-column align-items-center gap-2 px-4 py-5 text-center" data-region="empty">
        <span className="icon-box"><Icon name={filtered ? 'a/search' : icon} strings={strings} /></span>
        <p className="fw-bold mb-0">{filtered ? text('empty_search_title') : title}</p>
        <p className="text-muted mb-0">{filtered ? text('empty_search_text') : message}</p>
        {filtered && onClear && <button type="button" className="btn btn-outline-secondary" onClick={onClear}>
            {text('clear_filters')}
        </button>}
    </div>;
}

/**
 * The alert of a list that did not load, where its rows were, with the way to try again.
 *
 * @param props What failed and what to do.
 * @returns The alert.
 */
export function ListError({message, onRetry, text}: {message: string; onRetry: () => void; text: Text}) {
    return <div className="alert alert-danger d-flex flex-wrap align-items-center justify-content-between" role="status">
        <span>{text('error_loading', message)}</span>
        <button type="button" className="btn btn-outline-danger btn-sm" onClick={onRetry}>{text('try_again')}</button>
    </div>;
}

/**
 * What a list shows below its toolbar: the alert when it did not load, the empty state when there is nothing, or its rows.
 *
 * @param props What failed, the empty state, whether the list is empty, and the rows.
 * @returns The body of the list.
 */
export function ListBody({error, empty, isEmpty, onRetry, text, children}: {
    error: unknown;
    empty: ReactNode;
    isEmpty: boolean;
    onRetry: () => void;
    text: Text;
    children: ReactNode;
}) {
    if (error) {
        const message = error instanceof Error ? error.message : String((error as {message?: string})?.message ?? error);
        return <ListError message={message} onRetry={onRetry} text={text} />;
    }
    return <>{isEmpty ? empty : children}</>;
}

/**
 * A header that sorts its column, with the arrow that says how.
 *
 * @param props The column, its label, the sorted column and its direction, and what to do on a click.
 * @returns The header.
 */
export function SortHeader({column, label, sort, direction, onSort, numeric = false}: {
    column: string;
    label: string;
    sort: string;
    direction: string;
    onSort: (column: string, direction: string) => void;
    numeric?: boolean;
}) {
    const sorted = sort === column;
    const ariasort = direction === 'desc' ? 'descending' : 'ascending';
    return <th scope="col" className={numeric ? 'text-end' : undefined} aria-sort={sorted ? ariasort : undefined}>
        <button type="button" className="btn btn-link"
            onClick={() => onSort(column, sorted && direction === 'asc' ? 'desc' : 'asc')}>{label}</button>
    </th>;
}

/**
 * Rows of the right height while a page loads.
 *
 * @param props How many columns and rows.
 * @returns The rows.
 */
export function SkeletonRows({columns, rows = 5}: {columns: number; rows?: number}) {
    return <>{Array.from({length: rows}, (_, row) => <tr key={row} aria-hidden="true">
        {Array.from({length: columns}, (__, cell) => <td key={cell}><span className="placeholder" /></td>)}
    </tr>)}</>;
}

/**
 * A segmented control: one choice among a few, as a radio group the arrow keys move through.
 *
 * @param props The options, the value, what to do when it changes and the label.
 * @returns The control.
 */
export function Segmented<T extends string | number>({options, value, onChange, label}: {
    options: Array<{value: T; label: string; disabled?: boolean; title?: string; tone?: string}>;
    value: T;
    onChange: (value: T) => void;
    label: string;
}) {
    const group = useRef<HTMLSpanElement>(null);
    const keys = (event: ReactKeyboardEvent): void => {
        if (!['ArrowRight', 'ArrowDown', 'ArrowLeft', 'ArrowUp'].includes(event.key)) {
            return;
        }
        event.preventDefault();
        const enabled = options.filter((option) => !option.disabled);
        const at = enabled.findIndex((option) => option.value === value);
        const step = ['ArrowRight', 'ArrowDown'].includes(event.key) ? 1 : -1;
        const next = enabled[(at + step + enabled.length) % enabled.length];
        onChange(next.value);
        window.requestAnimationFrame(() => group.current?.querySelector<HTMLElement>('[aria-checked="true"]')?.focus());
    };
    return <span ref={group} className="btn-group btn-group-sm" role="radiogroup" aria-label={label} onKeyDown={keys}>
        {options.map((option) => <button key={String(option.value)} type="button" role="radio"
            className={`btn btn-${option.tone ?? 'light'}`}
            data-permission={option.value}
            aria-checked={option.value === value} tabIndex={option.value === value ? 0 : -1} disabled={option.disabled}
            title={option.title} onClick={() => onChange(option.value)}>{option.label}</button>)}
    </span>;
}

/**
 * The floating bar of a selection: how many rows are chosen, the way to choose every row that matches, what to do with them
 * and a button that clears the choice.
 *
 * @param props The count, the offer to choose them all, the actions and the text.
 * @returns The bar, or nothing when nothing is chosen.
 */
export function FloatBar({count, offerAll, total, onAll, onClear, label, children, text}: {
    count: number;
    offerAll: boolean;
    total: number;
    onAll: () => void;
    onClear: () => void;
    label: string;
    children: ReactNode;
    text: Text;
}) {
    if (count === 0) {
        return null;
    }
    return <div className="card" role="region" aria-label={label} data-region="floatbar">
        <span className="fw-bold text-nowrap" role="status">{text('selected_count', count)}</span>
        {offerAll && <button type="button" className="btn btn-link btn-sm fw-bold text-nowrap p-0" onClick={onAll}>
            {text('select_all_matching', total)}
        </button>}
        <div className="d-flex flex-wrap gap-2">{children}</div>
        <button type="button" className="btn-close" title={text('clear_selection')} aria-label={text('clear_selection')}
            onClick={onClear} />
    </div>;
}

/**
 * A dialog as Moodle and Bootstrap draw it: the focus enters, stays inside, goes back to where it was on closing, and
 * Escape closes it.
 *
 * @param props The title, the body, the buttons and what to do on closing.
 * @returns The dialog.
 */
export function Dialog({title, children, footer, onClose, size = 'lg', initialFocus}: {
    title: string;
    children: ReactNode;
    footer: ReactNode;
    onClose: () => void;
    size?: 'sm' | 'md' | 'lg';
    initialFocus?: string;
}) {
    const root = useRef<HTMLDivElement>(null);
    const titleid = useId();
    useEffect(() => {
        const previous = document.activeElement as HTMLElement | null;
        document.body.classList.add('modal-open');
        const first = initialFocus ? root.current?.querySelector<HTMLElement>(initialFocus) : null;
        (first ?? root.current?.querySelector<HTMLElement>('input, button:not(.btn-close), [tabindex="0"]'))?.focus();
        return () => {
            document.body.classList.remove('modal-open');
            previous?.focus();
        };
        // The dialog takes the focus once, when it opens.
    }, []);
    const keys = (event: ReactKeyboardEvent): void => {
        if (event.key === 'Escape') {
            event.stopPropagation();
            onClose();
            return;
        }
        if (event.key !== 'Tab' || !root.current) {
            return;
        }
        const focusable = Array.from(root.current.querySelectorAll<HTMLElement>(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex="0"]'
        ));
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last?.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first?.focus();
        }
    };
    return createPortal(<>
        <div ref={root} className="modal show d-block" role="dialog" aria-modal="true" aria-labelledby={titleid} tabIndex={-1}
            onKeyDown={keys} onMouseDown={(event) => event.target === event.currentTarget && onClose()}>
            <div className={`modal-dialog${size === 'md' ? '' : ` modal-${size}`} modal-dialog-scrollable`}>
                <div className="modal-content">
                    <div className="modal-header">
                        <h5 className="modal-title" id={titleid}>{title}</h5>
                        <button type="button" className="btn-close" aria-label="×" onClick={onClose} />
                    </div>
                    <div className="modal-body">{children}</div>
                    <div className="modal-footer">{footer}</div>
                </div>
            </div>
        </div>
        <div className="modal-backdrop show" />
    </>, document.body);
}

/**
 * The question asked before a destructive action: the danger tile, what is lost and what is kept, Cancel with the focus
 * and the danger button named by the action. It stays open with the error when the action fails.
 *
 * @param props The question, the action and the text.
 * @returns The dialog.
 */
export function ConfirmDialog({title, message, button, onConfirm, onClose, text, strings}: {
    title: string;
    message: string;
    button: string;
    onConfirm: () => Promise<void>;
    onClose: () => void;
    text: Text;
    strings: Strings;
}) {
    const [error, setError] = useState('');
    const [working, setWorking] = useState(false);
    const confirm = async(): Promise<void> => {
        setWorking(true);
        setError('');
        try {
            await onConfirm();
            onClose();
        } catch (failure) {
            setError(failure instanceof Error ? failure.message : String((failure as {message?: string})?.message ?? failure));
            setWorking(false);
        }
    };
    return <Dialog title={title} size="md" onClose={onClose} initialFocus="[data-action='cancel']" footer={<>
        <button type="button" className="btn btn-secondary" data-action="cancel" onClick={onClose}>{text('core:cancel')}</button>
        <button type="button" className="btn btn-danger" disabled={working} onClick={confirm}>{button}</button>
    </>}>
        <div className="d-flex align-items-start">
            <span className="icon-box text-danger me-3"><Icon name="t/delete" strings={strings} /></span>
            <p className="mb-0">{message}</p>
        </div>
        {error && <div className="alert alert-danger mt-3 mb-0" role="alert">{error}</div>}
    </Dialog>;
}

/**
 * The second confirmation asked before lifting restrictions of the site for some delegations: the warning tile, what the
 * server said is lifted, and a box to tick before the warning button can be pressed. It stays open with the error when the
 * action fails.
 *
 * @param props What is lifted, the action and the text.
 * @returns The dialog.
 */
export function WeakenDialog({message, onConfirm, onClose, text, strings}: {
    message: string;
    onConfirm: () => Promise<void>;
    onClose: () => void;
    text: Text;
    strings: Strings;
}) {
    const [understood, setUnderstood] = useState(false);
    const [error, setError] = useState('');
    const [working, setWorking] = useState(false);
    const checkboxid = useId();
    const confirm = async(): Promise<void> => {
        setWorking(true);
        setError('');
        try {
            await onConfirm();
            onClose();
        } catch (failure) {
            setError(failure instanceof Error ? failure.message : String((failure as {message?: string})?.message ?? failure));
            setWorking(false);
        }
    };
    return <Dialog title={text('weaken_title')} size="md" onClose={onClose} initialFocus="[data-action='cancel']" footer={<>
        <button type="button" className="btn btn-secondary" data-action="cancel" onClick={onClose}>{text('core:cancel')}</button>
        <button type="button" className="btn btn-warning" data-action="confirm" disabled={!understood || working}
            onClick={confirm}>{text('weaken_confirm')}</button>
    </>}>
        <div className="d-flex align-items-start">
            <span className="icon-box text-warning me-3"><Icon name="i/warning" strings={strings} /></span>
            <p className="mb-0">{message}</p>
        </div>
        <div className="form-check mt-3">
            <input className="form-check-input" type="checkbox" id={checkboxid} checked={understood}
                onChange={(event) => setUnderstood(event.target.checked)} />
            <label className="form-check-label" htmlFor={checkboxid}>{text('weaken_acknowledge')}</label>
        </div>
        {error && <div className="alert alert-danger mt-3 mb-0" role="alert">{error}</div>}
    </Dialog>;
}

/** The least height of the box of a table, in pixels (18rem), however short the window is. */
const TABLE_MIN = 288;

/** The room left under the box of a table, in pixels, for the margin of the page. */
const TABLE_ROOM = 24;

/**
 * The height of the box of a table: what is left of the window from where the box starts, less what comes under it in its card
 * (the pager), so on a computer the filters, the table and the pager fit the window without scrolling the page. It is one height
 * whatever the table holds, measured again when the window changes size or what is above it moves it.
 *
 * @param box The box of the table.
 */
export function useFitHeight(box: RefObject<HTMLElement | null>): void {
    useLayoutEffect(() => {
        const fit = (): void => {
            const element = box.current;
            if (!element) {
                return;
            }
            const rect = element.getBoundingClientRect();
            const top = rect.top + window.scrollY;
            // What comes under the box inside its card, such as the pager, wherever it sits.
            const card = element.closest('.card')?.getBoundingClientRect();
            const below = card ? Math.max(0, card.bottom - rect.bottom) : 0;
            const height = Math.max(TABLE_MIN, window.innerHeight - top - below - TABLE_ROOM);
            // On the card, so the empty state that may take the place of the table and of its pager has the same height.
            const holder = (element.closest('.card') as HTMLElement | null) ?? element;
            holder.style.setProperty('--dd-table-h', height + 'px');
            holder.style.setProperty('--dd-foot-h', below + 'px');
        };
        fit();
        // Measured again when the window changes size, or when what is above the box finishes drawing and moves it.
        const observer = new ResizeObserver(() => fit());
        observer.observe(document.body);
        const card = box.current?.closest('.card');
        if (card) {
            observer.observe(card);
        }
        window.addEventListener('resize', fit);
        return () => {
            observer.disconnect();
            window.removeEventListener('resize', fit);
        };
    }, []);
}

/**
 * Keeps the columns of a table still: once the table has rows, the width the browser gives each column is measured and kept, so a
 * filter, a sort or another page never moves them. They are measured again only when the box of the table changes width.
 *
 * @param table The table.
 * @param ready Whether the table has its first rows.
 */
export function useStableColumns(table: RefObject<HTMLTableElement | null>, ready: boolean): void {
    useLayoutEffect(() => {
        const element = table.current;
        const box = element?.parentElement;
        if (!element || !box || !ready) {
            return undefined;
        }
        const freeze = (): void => {
            const heads = Array.from(element.tHead?.rows[0]?.cells ?? []);
            element.style.tableLayout = '';
            heads.forEach((head) => {
                head.style.width = '';
            });
            const widths = heads.map((head) => head.getBoundingClientRect().width);
            heads.forEach((head, index) => {
                head.style.width = `${widths[index]}px`;
            });
            element.style.tableLayout = 'fixed';
        };
        freeze();
        let width = box.clientWidth;
        const observer = new ResizeObserver(() => {
            if (Math.abs(box.clientWidth - width) > 1) {
                width = box.clientWidth;
                freeze();
            }
        });
        observer.observe(box);
        return () => observer.disconnect();
    }, [ready]);
}
