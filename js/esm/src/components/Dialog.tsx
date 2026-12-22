/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A dialog with the markup of the ones of Moodle: the focus enters, stays inside and goes back to where it was on
 * closing, and Escape closes it.
 *
 * @module     local_delegateaccount/components/Dialog
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useEffect, useId, useRef} from 'react';
import type {KeyboardEvent, ReactNode} from 'react';
import {createPortal} from 'react-dom';
import useText from '../hooks/useText';

/** What can have the focus in a dialog. */
const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex="0"]';

/**
 * The dialog.
 *
 * @param props The dialog.
 * @param props.title Its title.
 * @param props.tile The tile before the title, if it has one.
 * @param props.size Its width, as the classes of Bootstrap write it.
 * @param props.initial Selector of what gets the focus first; the first field by default.
 * @param props.footer Its buttons.
 * @param props.onClose Called to close it.
 * @param props.children Its body.
 * @returns The dialog.
 */
export default function Dialog({
    title,
    tile,
    size = 'lg',
    initial = '.modal-body input, .modal-footer button',
    footer,
    onClose,
    children,
}: {
    title: string;
    tile?: ReactNode;
    size?: 'sm' | 'lg';
    initial?: string;
    footer: ReactNode;
    onClose: () => void;
    children: ReactNode;
}) {
    const text = useText();
    const root = useRef<HTMLDivElement>(null);
    const id = useId();
    const first = useRef(initial);
    useEffect(() => {
        const before = document.activeElement as HTMLElement | null;
        const nested = document.body.classList.contains('modal-open');
        document.body.classList.add('modal-open');
        root.current?.querySelector<HTMLElement>(first.current)?.focus();
        return () => {
            if (!nested) {
                document.body.classList.remove('modal-open');
            }
            before?.focus();
        };
    }, []);
    const keys = (event: KeyboardEvent): void => {
        // A dialog that opened over this one is drawn elsewhere, but React passes its keys on.
        event.stopPropagation();
        if (event.key === 'Escape') {
            onClose();
        } else if (event.key === 'Tab') {
            const focusable = Array.from(root.current?.querySelectorAll<HTMLElement>(FOCUSABLE) ?? []);
            const [from, to] = event.shiftKey ? [focusable[0], focusable.at(-1)] : [focusable.at(-1), focusable[0]];
            if (document.activeElement === from) {
                event.preventDefault();
                to?.focus();
            }
        }
    };
    return createPortal(<>
        <div ref={root} className="modal show d-block" role="dialog" aria-modal="true" aria-labelledby={id} tabIndex={-1}
            onKeyDown={keys} onMouseDown={(event) => event.target === event.currentTarget && onClose()}>
            <div className={`modal-dialog modal-${size} modal-dialog-scrollable`}>
                <div className="modal-content">
                    <div className="modal-header">
                        {tile}
                        <h5 className="modal-title" id={id} data-region="title">{title}</h5>
                        <button type="button" className="btn-close" data-action="hide" aria-label={text('core:closebuttontitle')}
                            onClick={onClose} />
                    </div>
                    <div className="modal-body">{children}</div>
                    <div className="modal-footer">{footer}</div>
                </div>
            </div>
        </div>
        <div className="modal-backdrop show" />
    </>, document.body);
}
