/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The menu of the statuses of a list, where several can be chosen.
 *
 * @module     local_delegateaccount/components/StatusMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import FilterMenu from './FilterMenu';
import useText from '../hooks/useText';
import type {Counts} from '../types';

/** A status a list can be narrowed to. */
export interface Status {
    key: string;
    label: string;
}

/**
 * The menu.
 *
 * @param props The menu.
 * @param props.statuses The statuses.
 * @param props.chosen The ones chosen, joined by commas as the address and the web services write them.
 * @param props.counts How many rows there are in each one, once they are known.
 * @param props.onChange Called with the ones chosen, joined by commas.
 * @returns The menu.
 */
export default function StatusMenu({statuses, chosen, counts = {}, onChange}: {
    statuses: Status[];
    chosen: string;
    counts?: Counts;
    onChange: (chosen: string) => void;
}) {
    const text = useText();
    const keys = chosen.split(',').filter(Boolean);
    const toggle = (status: string): void => onChange(statuses
        .filter(({key}) => keys.includes(key) !== (key === status))
        .map(({key}) => key)
        .join(','));
    const label = text('core:status');
    const value = statuses.filter(({key}) => keys.includes(key)).map((status) => status.label).join(', ');
    return <FilterMenu name="status" label={label} value={value} onClear={() => onChange('')}>
        {({id}) => <span id={id} data-region="menu" role="group" aria-label={label}>
            {statuses.map((status) => <label key={status.key} className="dropdown-item" htmlFor={`${id}-${status.key}`}>
                <input type="checkbox" className="form-check-input" id={`${id}-${status.key}`} data-status={status.key}
                    checked={keys.includes(status.key)} onChange={() => toggle(status.key)} />
                <span data-region="menu-option">{status.label}</span>
                <span className="badge rounded-pill text-bg-secondary">{counts[status.key]}</span>
            </label>)}
        </span>}
    </FilterMenu>;
}
