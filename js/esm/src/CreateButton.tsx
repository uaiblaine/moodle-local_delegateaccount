/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The button that creates delegations, for several people or for one.
 *
 * @module     local_delegateaccount/CreateButton
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {openCreate} from './common/delegations';
import Icon from './components/Icon';
import Screen from './components/Screen';
import useText from './hooks/useText';
import type {CreateButtonProps} from './types';

/**
 * The button itself, once its text is read.
 *
 * @param props The button.
 * @param props.realuserid The authorised user the delegations are for, or zero to choose several.
 * @returns The button.
 */
function Button({realuserid}: {realuserid: number}) {
    const text = useText();
    return <button type="button" className="btn btn-primary" data-action="local-delegateaccount-create"
        onClick={(event) => void openCreate(realuserid, event.currentTarget, text)}>
        <Icon name="t/add" /> {text('create_delegations')}
    </button>;
}

/**
 * The button.
 *
 * @param props The authorised user, or zero, and the icons.
 * @returns The button.
 */
export default function CreateButton({icons, placeholder, realuserid}: CreateButtonProps) {
    return <Screen icons={icons} placeholder={placeholder}><Button realuserid={realuserid} /></Screen>;
}
