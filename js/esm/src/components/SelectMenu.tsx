/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A select that opens the list of the design system.
 *
 * @module     local_delegateaccount/components/SelectMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useId, useRef, useState} from 'react';
import OptionList from './OptionList';
import type {Option} from './OptionList';

/**
 * A select. It keeps the one of the browser, so its value is the one of a form field.
 *
 * @param props The select.
 * @param props.id Identifier of the select, for its label.
 * @param props.options The options.
 * @param props.value The option chosen.
 * @param props.label What is chosen.
 * @param props.className Its classes, besides the one of a select.
 * @param props.region Name of the select for the page.
 * @param props.onChange Called with the option chosen.
 * @returns The select.
 */
export default function SelectMenu({id, options, value, label, className = '', region, onChange}: {
    id: string;
    options: Option[];
    value: string;
    label: string;
    className?: string;
    region?: string;
    onChange: (value: string) => void;
}) {
    const select = useRef<HTMLSelectElement>(null);
    const listid = useId();
    const [open, setOpen] = useState(false);
    return <>
        <select ref={select} id={id} className={`form-select ${className}`.trim()} value={value} data-region={region}
            aria-expanded={open} aria-controls={open ? listid : undefined} onChange={(event) => onChange(event.target.value)}
            onMouseDown={(event) => {
                // Before the browser opens its own list.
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
            {options.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
        </select>
        {open && <OptionList id={listid} control={select} options={options} value={value} label={label}
            onClose={() => setOpen(false)} onChoose={(chosen) => {
                if (chosen !== value) {
                    onChange(chosen);
                }
            }} />}
    </>;
}
