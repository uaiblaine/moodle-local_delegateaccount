/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The session permissions of many delegations at once: add, change or remove overrides on all of them, or copy the
 * overrides of one delegation to all of them. The server writes them in bounded batches, so the selection can be
 * every delegation that matches.
 *
 * @module     local_delegateaccount/components/BulkPermissions
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useEffect, useId, useState} from 'react';
import Pending from '@moodle/lms/core/pending';
import BulkChanges from './BulkChanges';
import Dialog from './Dialog';
import SourcePicker from './SourcePicker';
import WeakenDialog from './WeakenDialog';
import {describeError, needsWeakenConfirmation, toast} from '../common/feedback';
import useText from '../hooks/useText';
import {getDelegationIds, getPermissions, updatePermissions} from '../repository';
import type {Capability, Selection} from '../types';

/** What the dialog does: change some overrides, or copy the ones of a delegation. */
const MODES = [{key: 'change', label: 'bulk_mode_change'}, {key: 'copy', label: 'bulk_mode_copy'}] as const;

/** How the overrides are copied: besides the ones each delegation has, or instead of them. */
const WAYS = [
    {replace: false, label: 'bulk_copy_merge', description: 'bulk_copy_merge_desc'},
    {replace: true, label: 'bulk_copy_replace', description: 'bulk_copy_replace_desc'},
] as const;

/**
 * The dialog.
 *
 * @param props The dialog.
 * @param props.selection The delegations, as the web services take them.
 * @param props.count How many they are.
 * @param props.onApplied Called after the changes are saved.
 * @param props.onClose Closes the dialog.
 * @returns The dialog.
 */
export default function BulkPermissions({selection, count, onApplied, onClose}: {
    selection: Selection;
    count: number;
    onApplied: () => void;
    onClose: () => void;
}) {
    const text = useText();
    const id = useId();
    const [mode, setMode] = useState<(typeof MODES)[number]['key']>('change');
    const [capabilities, setCapabilities] = useState<Capability[]>([]);
    const [changes, setChanges] = useState<Map<string, number>>(new Map());
    const [source, setSource] = useState(0);
    const [replace, setReplace] = useState(false);
    const [working, setWorking] = useState(false);
    const [error, setError] = useState('');
    const [weaken, setWeaken] = useState('');

    useEffect(() => {
        const pending = new Pending('local_delegateaccount/BulkPermissions:load');
        // The catalogue comes with any delegation, which needs only the right to view them; the site's own needs site:config.
        const load = async(): Promise<void> => {
            let delegationid = selection.delegationids[0] ?? 0;
            if (!delegationid) {
                const matching = await getDelegationIds(selection.filters);
                if (matching.error) {
                    throw new Error(matching.error);
                }
                delegationid = matching.ids[0] ?? 0;
            }
            if (delegationid) {
                setCapabilities((await getPermissions(delegationid)).capabilities);
            }
        };
        load()
            .catch((failure: unknown) => setError(describeError(failure)))
            .finally(() => pending.resolve());
        // The dialog is opened for one selection, which does not change while it is open.
    }, []);

    const send = async(confirmweaken: boolean): Promise<void> => {
        const what = mode === 'copy'
            ? {copyfrom: source, replace}
            : {changes: Array.from(changes, ([capability, permission]) => ({capability, permission}))};
        const result = await updatePermissions({selection, ...what, confirmweaken});
        onClose();
        onApplied();
        await toast(text(result.count === 1 ? 'bulk_applied_one' : 'bulk_applied', result.count));
    };
    const apply = async(): Promise<void> => {
        setWorking(true);
        setError('');
        try {
            await send(false);
        } catch (failure) {
            // Lifting a restriction of the site is only applied once the person confirms it a second time.
            if (needsWeakenConfirmation(failure)) {
                setWeaken(describeError(failure));
            } else {
                setError(describeError(failure));
            }
            setWorking(false);
        }
    };

    const ready = mode === 'change' ? changes.size > 0 : source > 0;
    const title = text(count === 1 ? 'bulk_permissions_title_one' : 'bulk_permissions_title', count);
    return <Dialog title={title} initial='[type="search"]' onClose={onClose} footer={<>
        <button type="button" className="btn btn-secondary" data-action="cancel" onClick={onClose}>{text('core:cancel')}</button>
        <button type="button" className="btn btn-primary" data-action="save" disabled={!ready || working}
            onClick={() => void apply()}>
            {text(count === 1 ? 'apply_to_one' : 'apply_to_count', count)}
        </button>
    </>}>
        <div data-region="bulk">
            <div className="btn-group align-self-start mb-3" role="group" aria-label={text('bulk_mode')}>
                {MODES.map(({key, label}) => <button key={key} type="button" data-mode={key} aria-pressed={mode === key}
                    className={`btn btn-outline-secondary${mode === key ? ' active' : ''}`} onClick={() => setMode(key)}>
                    {text(label)}
                </button>)}
            </div>
            {mode === 'change' && <BulkChanges capabilities={capabilities} changes={changes} onChange={setChanges} />}
            {mode === 'copy' && <div data-region="copy">
                <SourcePicker chosen={source} onChoose={(delegation) => setSource(delegation.id)} />
                <div>
                    <p className="form-label">{text('bulk_copy_how')}</p>
                    <div data-region="cards">
                        {WAYS.map((way) => <label key={way.label} className="card card-body flex-row mb-0">
                            <input type="radio" className="form-check-input position-static m-0" name={`${id}-replace`}
                                checked={replace === way.replace} onChange={() => setReplace(way.replace)} />
                            <span className="ms-3">
                                <b className="d-block">{text(way.label)}</b>
                                <small className="text-muted">{text(way.description)}</small>
                            </span>
                        </label>)}
                    </div>
                </div>
            </div>}
            {error && <div className="alert alert-danger mt-3" role="alert">{error}</div>}
        </div>
        {weaken && <WeakenDialog message={weaken} onConfirm={() => send(true)} onClose={() => setWeaken('')} />}
    </Dialog>;
}
