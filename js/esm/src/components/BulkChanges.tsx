/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The changes of the dialog of many delegations: the capabilities of the site to choose from and, beside them, the
 * ones chosen with their new permission.
 *
 * @module     local_delegateaccount/components/BulkChanges
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useState} from 'react';
import ChoiceList from './ChoiceList';
import Icon from './Icon';
import PermissionOptions from './PermissionOptions';
import {ALLOW, INHERIT, PERMISSIONS, PROHIBIT, matches, words} from '../common/capabilities';
import useDebounced from '../hooks/useDebounced';
import useText from '../hooks/useText';
import type {Capability} from '../types';

/** How many capabilities the list shows at once; typing narrows it. */
const LIMIT = 60;

/** Milliseconds without typing before the list is narrowed. */
const SEARCH_DELAY = 150;

/** Removing the override is the last thing offered, after the three permissions. */
const OFFERED = [...PERMISSIONS.filter(({value}) => value !== INHERIT), ...PERMISSIONS.filter(({value}) => value === INHERIT)];

/**
 * The changes.
 *
 * @param props The changes.
 * @param props.capabilities The capabilities of the site.
 * @param props.changes The new permission of each capability chosen.
 * @param props.onChange Called with the changes.
 * @returns The two lists.
 */
export default function BulkChanges({capabilities, changes, onChange}: {
    capabilities: Capability[];
    changes: Map<string, number>;
    onChange: (changes: Map<string, number>) => void;
}) {
    const text = useText();
    const [search, setSearch] = useState('');
    const typed = words(useDebounced(search, SEARCH_DELAY));
    const found = capabilities.filter((capability) => matches(capability, typed)).slice(0, LIMIT);
    const set = (name: string, permission: number): void => onChange(new Map(changes).set(name, permission));
    const toggle = (name: string): void => {
        const next = new Map(changes);
        if (!next.delete(name)) {
            next.set(name, PROHIBIT);
        }
        onChange(next);
    };
    return <div data-region="change">
        <ChoiceList multiple region="capresults" label={text('bulk_add_capability')} placeholder={text('perm_search_placeholder')}
            search={search} onSearch={setSearch} empty={text('bulk_search_noresults')} onChoose={toggle}
            choices={found.map(({name, label, componentlabel}) => ({
                key: name,
                title: label,
                detail: `${name} · ${componentlabel}`,
                selected: changes.has(name),
                mark: text(changes.has(name) ? 'bulk_added' : 'bulk_add'),
            }))} />
        <div>
            <p className="form-label">
                {text('bulk_changes')}
                {changes.size > 0 && <> <span className="badge rounded-pill text-bg-secondary">{changes.size}</span></>}
            </p>
            <div data-region="changes">
                {changes.size === 0 && <p className="text-muted mb-0">{text('bulk_changes_empty')}</p>}
                {changes.size > 0 && <ul className="list-group">
                    {capabilities.filter(({name}) => changes.has(name)).map(({name, label, canallow}) => {
                        const remove = `${text('core:remove')}: ${label}`;
                        return <li key={name} className="list-group-item" data-capability={name}>
                            <span className="d-flex flex-column">
                                <span className="fw-semibold">{label}</span>
                                <span className="small text-muted">{name}</span>
                            </span>
                            <span className="d-flex flex-wrap align-items-center gap-2">
                                <PermissionOptions label={text('perm_permission_for', label)} value={changes.get(name) ?? PROHIBIT}
                                    onChange={(permission) => set(name, permission)} options={OFFERED.map(({value, key, tone}) => ({
                                        value,
                                        tone,
                                        label: text(value === INHERIT ? 'bulk_remove' : key),
                                        disabled: value === ALLOW && !canallow,
                                        hint: value === ALLOW && !canallow ? text('cannotallow_hint') : undefined,
                                    }))} />
                                <button type="button" className="btn btn-link btn-icon btn-sm" data-action="discard-change"
                                    title={remove} aria-label={remove}
                                    onClick={() => toggle(name)}><Icon name="e/cancel" /></button>
                            </span>
                        </li>;
                    })}
                </ul>}
            </div>
        </div>
    </div>;
}
