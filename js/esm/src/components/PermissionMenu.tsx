/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The menu that narrows the capabilities by their permission, or to the ones with risks.
 *
 * @module     local_delegateaccount/components/PermissionMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import FilterMenu from './FilterMenu';
import type {CapabilityFilter} from '../common/capabilities';
import type {TextName} from '../common/strings';
import useText from '../hooks/useText';

/** The choices of the menu, in its order. */
const CHOICES: Array<{key: CapabilityFilter; label: TextName}> = [
    {key: 'overridden', label: 'perm_filter_overridden'},
    {key: '1', label: 'permissionallow'},
    {key: '-1', label: 'perm_prevent'},
    {key: '-1000', label: 'permissionprohibit'},
    {key: 'risky', label: 'perm_filter_risky'},
];

/**
 * The menu.
 *
 * @param props The menu.
 * @param props.chosen The choice, or empty for none.
 * @param props.count Says how many capabilities a choice leaves.
 * @param props.onChange Called with the choice.
 * @returns The menu.
 */
export default function PermissionMenu({chosen, count, onChange}: {
    chosen: CapabilityFilter;
    count: (choice: CapabilityFilter) => number;
    onChange: (choice: CapabilityFilter) => void;
}) {
    const text = useText();
    const label = text('perm_filter');
    const current = CHOICES.find(({key}) => key === chosen);
    return <FilterMenu name="permission" label={label} value={current ? text(current.label) : ''} popup="listbox"
        onClear={() => onChange('')}>
        {({id, close}) => <span id={id} data-region="menu" role="listbox" aria-label={label}>
            {CHOICES.map((choice) => <button key={choice.key} type="button" className="dropdown-item" role="option"
                data-filter={choice.key} aria-selected={choice.key === chosen} onClick={() => {
                    close();
                    onChange(choice.key);
                }}>
                <span data-region="menu-option">{text(choice.label)}</span>
                {' '}<span className="badge rounded-pill text-bg-secondary">{count(choice.key)}</span>
            </button>)}
        </span>}
    </FilterMenu>;
}
