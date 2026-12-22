/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The search of a list.
 *
 * @module     local_delegateaccount/components/SearchBox
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useId, useRef} from 'react';
import Icon from './Icon';
import useText from '../hooks/useText';

/**
 * The search: the magnifier inside the field and, while something is typed, a button that empties it.
 *
 * @param props The search.
 * @param props.value What is typed.
 * @param props.onChange Called with what is typed.
 * @param props.label What is searched.
 * @param props.placeholder What the empty field says; its label by default.
 * @param props.className Classes of its box.
 * @param props.small Whether it is the small field of a menu.
 * @param props.id Identifier of the field, when its label is outside.
 * @param props.region Name of the field for the page.
 * @returns The search.
 */
export default function SearchBox({
    value,
    onChange,
    label,
    placeholder = label,
    className = '',
    small = false,
    id,
    region = 'search',
}: {
    value: string;
    onChange: (value: string) => void;
    label: string;
    placeholder?: string;
    className?: string;
    small?: boolean;
    id?: string;
    region?: string;
}) {
    const text = useText();
    const own = useId();
    const field = useRef<HTMLInputElement>(null);
    const clear = (): void => {
        onChange('');
        field.current?.focus();
    };
    return <div className={`position-relative ${className}`.trim()} role="search" aria-label={label}>
        <Icon name="a/search" />
        {!id && <label className="visually-hidden" htmlFor={own}>{label}</label>}
        <input ref={field} className={`form-control${small ? ' form-control-sm' : ''}`} type="search" id={id ?? own} value={value}
            placeholder={placeholder} autoComplete="off" data-region={region} onChange={(event) => onChange(event.target.value)}
            onKeyDown={(event) => {
                // Inside a form, Enter would send it.
                if (event.key === 'Enter') {
                    event.preventDefault();
                }
            }} />
        {value !== '' && <button type="button" className="btn btn-link btn-icon btn-sm" data-action="clear-search"
            title={text('core:clear')} aria-label={text('core:clear')} onClick={clear}><Icon name="e/cancel" /></button>}
    </div>;
}
