/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The actions of the page of one delegation: see its activity, change its period and revoke it. The page is drawn
 * again afterwards, so its details and its history say what changed.
 *
 * @module     local_delegateaccount/DelegationActions
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useState} from 'react';
import Pending from '@moodle/lms/core/pending';
import {openPeriod} from './common/delegations';
import Icon from './components/Icon';
import RevokeDialog from './components/RevokeDialog';
import Screen from './components/Screen';
import useText from './hooks/useText';
import type {DelegationActionsProps} from './types';

/**
 * Draw the page again.
 *
 * @returns What anyone waiting for the scripts of the page, such as Behat, waits for until the new page is there.
 */
const reload = (): Pending => {
    const pending = new Pending('local_delegateaccount/DelegationActions:reload');
    window.location.reload();
    return pending;
};

/**
 * The actions themselves, once their texts are read.
 *
 * @param props The delegation and what may be done to it.
 * @returns The actions.
 */
function Actions({delegationid, realuserid, canupdate, canrevoke, activityurl}: Omit<DelegationActionsProps, 'icons'>) {
    const text = useText();
    const [revoking, setRevoking] = useState(false);
    return <div className="d-flex flex-wrap align-items-center gap-2">
        {activityurl && <a className="btn btn-outline-secondary" href={activityurl}>
            <Icon name="i/log" /> {text('view_delegated_activity')}
        </a>}
        {canupdate && <button type="button" className="btn btn-outline-secondary" data-action="edit"
            onClick={(event) => void openPeriod(realuserid, [delegationid], event.currentTarget, text, reload)}>
            <Icon name="t/edit" /> {text('edit_period')}
        </button>}
        {canrevoke && <button type="button" className="btn btn-outline-danger" data-action="revoke"
            onClick={() => setRevoking(true)}>
            <Icon name="t/delete" /> {text('revoke')}
        </button>}
        {revoking && <RevokeDialog ids={[delegationid]} onClose={() => setRevoking(false)} onRevoked={() => void reload()} />}
    </div>;
}

/**
 * The actions.
 *
 * @param props The delegation, what may be done to it and the icons.
 * @returns The actions.
 */
export default function DelegationActions({icons, placeholder, ...actions}: DelegationActionsProps) {
    return <Screen icons={icons} placeholder={placeholder}><Actions {...actions} /></Screen>;
}
