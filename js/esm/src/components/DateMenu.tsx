/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The menu of a date: the usual periods and, under them, the two days for any other one, which never go the wrong way
 * round.
 *
 * @module     local_delegateaccount/components/DateMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useState} from 'react';
import FilterMenu from './FilterMenu';
import {PRESETS, orderedDays, periodOf, periods} from '../common/period';
import type {Days, Preset} from '../common/period';
import useText from '../hooks/useText';

/**
 * The menu.
 *
 * @param props The menu.
 * @param props.label What it filters.
 * @param props.from The first day chosen, or empty.
 * @param props.to The last day chosen, or empty.
 * @param props.min The first day that can be chosen.
 * @param props.max The last day that can be chosen.
 * @param props.onChange Called with the two days.
 * @returns The menu.
 */
export default function DateMenu({label, from, to, min, max, onChange}: {
    label: string;
    from: string;
    to: string;
    min: string;
    max: string;
    onChange: (days: Days) => void;
}) {
    const text = useText();
    const [chosen, setChosen] = useState<Preset | ''>('');
    const preset = periodOf(from, to, chosen);
    let value = '';
    if (preset) {
        value = text(`filter_date_${preset}`);
    } else if (from && to) {
        value = text('filter_date_range', {from, to});
    } else if (from || to) {
        value = text(from ? 'filter_date_since' : 'filter_date_until', from || to);
    }
    return <FilterMenu name="date" label={label} value={value} onClear={() => onChange(['', ''])}>
        {({id, close}) => <div id={id} data-region="menu" role="group" aria-label={label}>
            {PRESETS.map((key) => <button key={key} type="button" className="dropdown-item" data-preset={key} onClick={() => {
                close();
                setChosen(key);
                onChange(periods()[key]);
            }}>{text(`filter_date_${key}`)}</button>)}
            <hr />
            <div className="d-flex flex-wrap gap-2 px-3 pt-2 pb-3">
                <div className="flex-fill">
                    <label className="form-label mb-1" htmlFor={`${id}-from`}>{text('activity_filter_datefrom')}</label>
                    <input className="form-control form-control-sm" type="date" id={`${id}-from`} value={from} min={min} max={max}
                        onChange={(event) => onChange(orderedDays(event.target.value, to, 'from'))} />
                </div>
                <div className="flex-fill">
                    <label className="form-label mb-1" htmlFor={`${id}-to`}>{text('activity_filter_dateto')}</label>
                    <input className="form-control form-control-sm" type="date" id={`${id}-to`} value={to} min={min} max={max}
                        onChange={(event) => onChange(orderedDays(from, event.target.value, 'to'))} />
                </div>
            </div>
        </div>}
    </FilterMenu>;
}
