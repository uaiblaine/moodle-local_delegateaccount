/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Asks before revoking delegations, and revokes them.
 *
 * @module     local_delegateaccount/components/RevokeDialog
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import ConfirmDialog from './ConfirmDialog';
import useText from '../hooks/useText';
import {revokeDelegations} from '../repository';

/**
 * The question.
 *
 * @param props The question.
 * @param props.ids The delegations.
 * @param props.onRevoked Called with how many were revoked.
 * @param props.onClose Closes the question.
 * @returns The dialog.
 */
export default function RevokeDialog({ids, onRevoked, onClose}: {
    ids: number[];
    onRevoked: (count: number) => Promise<void> | void;
    onClose: () => void;
}) {
    const text = useText();
    const one = ids.length === 1;
    return <ConfirmDialog onClose={onClose}
        title={one ? text('revoke_confirm_title_one') : text('revoke_confirm_title', ids.length)}
        message={text('revoke_confirm_text')}
        button={one ? text('revoke_confirm_button_one') : text('revoke_confirm_button', ids.length)}
        onConfirm={async() => {
            const {revokedcount} = await revokeDelegations(ids);
            await onRevoked(revokedcount);
        }} />;
}
