/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The menu that narrows the capabilities to the ones of a component. A site has many, so its list has a search.
 *
 * @module     local_delegateaccount/components/ComponentMenu
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import FilterMenu from './FilterMenu';
import OptionList from './OptionList';
import useText from '../hooks/useText';

/**
 * The menu.
 *
 * @param props The menu.
 * @param props.components The names of the components.
 * @param props.chosen The component, or empty for none.
 * @param props.onChange Called with the component.
 * @returns The menu.
 */
export default function ComponentMenu({components, chosen, onChange}: {
    components: string[];
    chosen: string;
    onChange: (component: string) => void;
}) {
    const text = useText();
    const label = text('perm_component_all');
    return <FilterMenu name="component" label={label} value={chosen} popup="listbox" onClear={() => onChange('')}>
        {({id, button, close}) => <OptionList id={id} control={button} label={label} searchable value={chosen} onClose={close}
            options={components.map((name) => ({value: name, label: name}))} onChoose={onChange} />}
    </FilterMenu>;
}
