/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A list to choose from in the dialogs of the session permissions, with its search: the capabilities to change, or
 * the delegation to copy from.
 *
 * @module     local_delegateaccount/components/ChoiceList
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useId} from 'react';
import SearchBox from './SearchBox';

/** One option of the list. */
export interface Choice {
    key: string;
    title: string;
    detail: string;
    selected: boolean;
    /** What choosing it does, if it has to be said. */
    mark?: string;
}

/**
 * The list.
 *
 * @param props The list.
 * @param props.region Name of the list for the page.
 * @param props.label What is chosen.
 * @param props.placeholder What the empty search says.
 * @param props.search What is typed.
 * @param props.onSearch Called with what is typed.
 * @param props.choices The options.
 * @param props.empty Text when there are none.
 * @param props.multiple Whether several can be chosen.
 * @param props.onChoose Called with the key of the option chosen.
 * @returns The list.
 */
export default function ChoiceList(props: {
    region: string;
    label: string;
    placeholder: string;
    search: string;
    onSearch: (search: string) => void;
    choices: Choice[];
    empty: string;
    multiple?: boolean;
    onChoose: (key: string) => void;
}) {
    const {region, label, placeholder, search, onSearch, choices, empty, multiple = false, onChoose} = props;
    const id = useId();
    return <div>
        <label className="form-label" htmlFor={id}>{label}</label>
        <SearchBox className="mw-100 mb-2" id={id} label={label} placeholder={placeholder} value={search} onChange={onSearch}
            region={`${region}-search`} />
        <div className="list-group list-group-flush" role="listbox" aria-multiselectable={multiple || undefined} aria-label={label}
            data-region={region}>
            {choices.map(({key, title, detail, selected, mark}) => <button key={key} type="button" role="option"
                className="list-group-item list-group-item-action" data-action="choose" aria-selected={selected}
                onClick={() => onChoose(key)}>
                <span className="d-flex flex-column">
                    <span>{title}</span>
                    <span className="small fw-normal text-muted">{detail}</span>
                </span>
                {mark && <span className="small fw-semibold text-primary">{mark}</span>}
            </button>)}
            {choices.length === 0 && <p className="text-muted text-center p-3 mb-0" role="status">{empty}</p>}
        </div>
    </div>;
}
