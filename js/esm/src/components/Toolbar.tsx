/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * What is above a list: its search, the menus that filter it and the button that clears them.
 *
 * @module     local_delegateaccount/components/Toolbar
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import type {ReactNode} from 'react';
import Icon from './Icon';
import SearchBox from './SearchBox';
import useText from '../hooks/useText';

/**
 * The toolbar.
 *
 * @param props The toolbar.
 * @param props.search What is typed in the search.
 * @param props.onSearch Called with what is typed.
 * @param props.label What is searched.
 * @param props.placeholder What the empty search says; its label by default.
 * @param props.filtered Whether a search or a filter narrows the list.
 * @param props.onClear Called to clear them.
 * @param props.children The menus that filter.
 * @returns The toolbar.
 */
export default function Toolbar({search, onSearch, label, placeholder, filtered, onClear, children}: {
    search: string;
    onSearch: (search: string) => void;
    label: string;
    placeholder?: string;
    filtered: boolean;
    onClear: () => void;
    children?: ReactNode;
}) {
    const text = useText();
    return <div className="table-toolbar" data-region="filters">
        <div className="table-toolbar-start">
            <SearchBox value={search} onChange={onSearch} label={label} placeholder={placeholder} />
            {children}
        </div>
        <div className="table-toolbar-end">
            <button type="button" className="btn btn-link btn-icon" data-action="clearfilters" disabled={!filtered}
                title={text('clear_filters')} aria-label={text('clear_filters')} onClick={onClear}><Icon name="i/reload" /></button>
        </div>
    </div>;
}
