/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The dialog that chooses one delegation to copy its session permissions from.
 *
 * @module     local_delegateaccount/components/CopyDialog
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useState} from 'react';
import Dialog from './Dialog';
import SourcePicker from './SourcePicker';
import useText from '../hooks/useText';
import type {DelegationRow} from '../types';

/**
 * The dialog.
 *
 * @param props The dialog.
 * @param props.exclude The delegation that cannot be chosen.
 * @param props.onChoose Called with the delegation chosen.
 * @param props.onClose Closes the dialog.
 * @returns The dialog.
 */
export default function CopyDialog({exclude, onChoose, onClose}: {
    exclude: number;
    onChoose: (delegation: DelegationRow) => void;
    onClose: () => void;
}) {
    const text = useText();
    const [chosen, setChosen] = useState<DelegationRow | null>(null);
    return <Dialog title={text('copy_from_delegation')} onClose={onClose} footer={<>
        <button type="button" className="btn btn-secondary" data-action="cancel" onClick={onClose}>{text('core:cancel')}</button>
        <button type="button" className="btn btn-primary" data-action="save" disabled={chosen === null} onClick={() => {
            if (chosen) {
                onClose();
                onChoose(chosen);
            }
        }}>{text('bulk_mode_copy')}</button>
    </>}>
        <div data-region="bulk">
            <div data-region="copy"><SourcePicker chosen={chosen?.id ?? 0} exclude={exclude} onChoose={setChosen} /></div>
        </div>
    </Dialog>;
}
