/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The box of a list, as tall as the window leaves it: its rows, the empty state, or the error that did not let them
 * load, with the way to try again.
 *
 * @module     local_delegateaccount/components/ListBox
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useImperativeHandle, useRef} from 'react';
import type {ReactNode, Ref} from 'react';
import Empty from './Empty';
import Icon from './Icon';
import {describeError} from '../common/feedback';
import useFitHeight from '../hooks/useFitHeight';
import useText from '../hooks/useText';

/** The empty state of a list the first time. */
export interface FirstTime {
    icon: string;
    title: string;
    message: string;
}

/**
 * The box.
 *
 * @param props The list.
 * @param props.ref Gets the box.
 * @param props.region Name of the box for the page.
 * @param props.table Name of the table, when it has columns of its own.
 * @param props.busy Whether it is loading.
 * @param props.error What failed, or null.
 * @param props.onRetry Loads the list again.
 * @param props.isEmpty Whether there is no row.
 * @param props.empty The empty state of the first time.
 * @param props.onClear Clears the search and the filters; only given when there is any.
 * @param props.surface Class of the states that take the place of the rows.
 * @param props.children The rows.
 * @returns The box.
 */
export default function ListBox({
    ref,
    region = 'tablewrap',
    table,
    busy,
    error,
    onRetry,
    isEmpty,
    empty,
    onClear,
    surface,
    children,
}: {
    ref?: Ref<HTMLDivElement>;
    region?: 'tablewrap' | 'cardwrap' | 'capabilities';
    table?: string;
    busy: boolean;
    error: unknown;
    onRetry: () => void;
    isEmpty: boolean;
    empty: FirstTime;
    onClear?: () => void;
    surface?: string;
    children: ReactNode;
}) {
    const text = useText();
    const box = useRef<HTMLDivElement>(null);
    useImperativeHandle(ref, () => box.current as HTMLDivElement, []);
    useFitHeight(box);
    let body = <div data-region="table">{children}</div>;
    if (error !== null) {
        body = <div data-region="error" className={surface}>
            <div className="d-flex flex-column align-items-center gap-3 p-3">
                <div className="alert alert-danger" role="alert">{text('error_loading', describeError(error))}</div>
                <button type="button" className="btn btn-outline-secondary btn-sm" data-action="retry" onClick={onRetry}>
                    <Icon name="i/reload" /> {text('try_again')}
                </button>
            </div>
        </div>;
    } else if (isEmpty) {
        const state = onClear
            ? {icon: 'i/search', title: text('empty_search_title'), message: text('empty_search_text'), onClear}
            : empty;
        body = <div data-region="empty" className={surface}><Empty {...state} /></div>;
    }
    return <div ref={box} className={region === 'tablewrap' ? 'table-responsive' : undefined} data-region={region}
        data-table={table}
        aria-busy={busy || undefined}>{body}</div>;
}
