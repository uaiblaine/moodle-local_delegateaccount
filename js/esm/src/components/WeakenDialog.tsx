/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The second confirmation asked before lifting restrictions of the site for some delegations, with a box to tick.
 *
 * @module     local_delegateaccount/components/WeakenDialog
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import ConfirmDialog from './ConfirmDialog';
import useText from '../hooks/useText';

/**
 * The question.
 *
 * @param props The question.
 * @param props.message What is lifted, as the server said it.
 * @param props.onConfirm Does the action once confirmed.
 * @param props.onClose Closes the question.
 * @returns The dialog.
 */
export default function WeakenDialog({message, onConfirm, onClose}: {
    message: string;
    onConfirm: () => Promise<void>;
    onClose: () => void;
}) {
    const text = useText();
    return <ConfirmDialog tone="warning" icon="i/warning" title={text('weaken_title')} message={message}
        button={text('weaken_confirm')} acknowledge={text('weaken_acknowledge')} onConfirm={onConfirm} onClose={onClose} />;
}
