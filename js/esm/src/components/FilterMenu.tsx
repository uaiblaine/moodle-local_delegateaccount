/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A menu that filters a list: a button with the shape of a select that opens its own menu. It closes with a click
 * outside it or with Escape, and once a value is chosen the button says it and a cross that clears it takes the place
 * of its arrow.
 *
 * @module     local_delegateaccount/components/FilterMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useEffect, useId, useRef, useState} from 'react';
import type {ReactNode, RefObject} from 'react';
import Icon from './Icon';
import useText from '../hooks/useText';

/** What the menu gets from its button. */
export interface OpenMenu {
    /** Identifier of the menu, which its button names. */
    id: string;
    button: RefObject<HTMLButtonElement | null>;
    /** Closes the menu and gives the focus back to its button. */
    close: () => void;
}

/**
 * The menu.
 *
 * @param props The menu.
 * @param props.name What it filters, for the page.
 * @param props.label What it filters, for the person.
 * @param props.value What is chosen, empty for nothing.
 * @param props.popup What opens: a group of boxes or a list.
 * @param props.onClear Called to choose nothing.
 * @param props.children Draws the open menu.
 * @returns The menu.
 */
export default function FilterMenu({name, label, value, popup = 'true', onClear, children}: {
    name: string;
    label: string;
    value: string;
    popup?: 'true' | 'listbox';
    onClear: () => void;
    children: (menu: OpenMenu) => ReactNode;
}) {
    const text = useText();
    const id = useId();
    const root = useRef<HTMLSpanElement>(null);
    const button = useRef<HTMLButtonElement>(null);
    const [open, setOpen] = useState(false);
    const close = (): void => {
        setOpen(false);
        button.current?.focus();
    };
    useEffect(() => {
        if (!open) {
            return undefined;
        }
        const outside = (event: PointerEvent): void => {
            const target = event.target instanceof Element ? event.target : null;
            // A list that this menu opened lives at the end of the screen, not inside the menu.
            if (!root.current?.contains(target) && !target?.closest('[data-region="select-menu"]')) {
                setOpen(false);
            }
        };
        const escape = (event: KeyboardEvent): void => {
            if (event.key === 'Escape') {
                event.preventDefault();
                setOpen(false);
                button.current?.focus();
            }
        };
        document.addEventListener('pointerdown', outside, true);
        document.addEventListener('keydown', escape);
        return () => {
            document.removeEventListener('pointerdown', outside, true);
            document.removeEventListener('keydown', escape);
        };
    }, [open]);

    const active = value !== '';
    const clear = `${text('core:clear')}: ${label}`;
    return <span ref={root} data-region="select-filter" data-menu={name}>
        <button ref={button} type="button" className={`form-select${active ? ' border-primary' : ''}`} data-action="toggle-menu"
            aria-haspopup={popup} aria-expanded={open} aria-controls={open ? id : undefined}
            aria-label={active ? `${label}: ${value}` : label} onClick={() => setOpen(!open)}>{value || label}</button>
        {active && <button type="button" className="btn btn-link" data-action="clear-menu" data-menu-clear title={clear}
            aria-label={clear} onClick={() => {
                close();
                onClear();
            }}><Icon name="e/cancel" /></button>}
        {open && children({id, button, close})}
    </span>;
}
