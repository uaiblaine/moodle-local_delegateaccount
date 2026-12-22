/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The forms that create delegations and that change their period.
 *
 * @module     local_delegateaccount/common/delegations
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {notifyDelegationsChanged} from './events';
import {toast} from './feedback';
import {openForm} from './forms';
import type {FormResult} from './forms';
import type {Text} from './strings';

/**
 * Show what a form says of its result, if it says anything.
 *
 * @param result The result of the form.
 * @returns Resolves when it is shown.
 */
export const showResult = async({message, type}: FormResult): Promise<void> => {
    if (message) {
        await toast(message, type);
    }
};

/**
 * Open the form that creates delegations.
 *
 * @param realuserid The authorised user they are for, or zero to choose several.
 * @param trigger Element that gets the focus back.
 * @param text Looks the texts up.
 * @returns Resolves when the form is open.
 */
export const openCreate = (realuserid: number, trigger: HTMLElement, text: Text): Promise<void> => openForm(
    'local_delegateaccount\\form\\assign_dynamic_form',
    {realuserid},
    text('create_delegations'),
    trigger,
    (result) => {
        notifyDelegationsChanged();
        void showResult(result);
    },
);

/**
 * Open the form that changes the period of one or several delegations.
 *
 * @param realuserid The authorised user of the list, or zero for everyone.
 * @param ids The delegations.
 * @param trigger Element that gets the focus back.
 * @param text Looks the texts up.
 * @param onDone Called with the result of the form.
 * @returns Resolves when the form is open.
 */
export const openPeriod = (
    realuserid: number,
    ids: number[],
    trigger: HTMLElement,
    text: Text,
    onDone: (result: FormResult) => void,
): Promise<void> => openForm(
    'local_delegateaccount\\form\\bulk_edit_dynamic_form',
    {realuserid, delegationids: ids.join(',')},
    text(ids.length === 1 ? 'edit_period' : 'edit_selected_delegations'),
    trigger,
    onDone,
);
