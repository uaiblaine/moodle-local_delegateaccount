/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The question asked before an action that takes something away: a small dialog with the tile and what is asked in
 * its title, what is lost and what is kept, Cancel with the focus and the action named in its button. It stays open
 * with the error when the action fails.
 *
 * @module     local_delegateaccount/components/ConfirmDialog
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useId, useState} from 'react';
import Dialog from './Dialog';
import Icon from './Icon';
import {describeError} from '../common/feedback';
import useText from '../hooks/useText';

/**
 * The question.
 *
 * @param props The question.
 * @param props.title What is asked.
 * @param props.message What is lost and what is kept.
 * @param props.button Name of the action.
 * @param props.tone Role of the colour of the tile and of the button.
 * @param props.icon Icon of the tile.
 * @param props.acknowledge Text of a box to tick before the action can be done, if it needs one.
 * @param props.onConfirm Does the action.
 * @param props.onClose Closes the question.
 * @returns The dialog.
 */
export default function ConfirmDialog(props: {
    title: string;
    message: string;
    button: string;
    tone?: 'danger' | 'warning';
    icon?: string;
    acknowledge?: string;
    onConfirm: () => Promise<void>;
    onClose: () => void;
}) {
    const {title, message, button, tone = 'danger', icon = 'i/risk_xss', acknowledge, onConfirm, onClose} = props;
    const text = useText();
    const id = useId();
    const [understood, setUnderstood] = useState(!acknowledge);
    const [working, setWorking] = useState(false);
    const [error, setError] = useState('');
    const confirm = async(): Promise<void> => {
        setWorking(true);
        setError('');
        try {
            await onConfirm();
            onClose();
        } catch (failure) {
            setError(describeError(failure));
            setWorking(false);
        }
    };
    return <Dialog title={title} size="sm" initial='[data-action="cancel"]' onClose={onClose}
        tile={<span className={`icon-box text-${tone}`}><Icon name={icon} /></span>} footer={<>
            <button type="button" className="btn btn-link" data-action="cancel" onClick={onClose}>{text('core:cancel')}</button>
            <button type="button" className={`btn btn-${tone}`} data-action="save" disabled={!understood || working}
                onClick={() => void confirm()}>{button}</button>
        </>}>
        <p className="mb-0">{message}</p>
        {acknowledge && <div className="form-check mt-3">
            <input className="form-check-input" type="checkbox" id={id} data-region="acknowledge" checked={understood}
                onChange={(event) => setUnderstood(event.target.checked)} />
            <label className="form-check-label" htmlFor={id}>{acknowledge}</label>
        </div>}
        {error && <div className="alert alert-danger mt-3" role="alert">{error}</div>}
    </Dialog>;
}
