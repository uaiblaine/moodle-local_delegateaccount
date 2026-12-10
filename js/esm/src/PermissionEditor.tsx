/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The permission editor: every capability of the site in one flat, paged list with Not set, Allow, Prevent and Prohibit,
 * found by typing or narrowed by component and by permission. Changes are kept until they are saved from the
 * floating bar, which saves them through a web service and refreshes the list in place, for the site as for one delegation.
 *
 * Mounted by core/react_autoinit from the data-react-component that the page writes.
 *
 * @module     local_delegateaccount/PermissionEditor
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useEffect, useMemo, useRef, useState} from 'react';
import type {ReactElement} from 'react';
import Pending from '@moodle/lms/core/pending';
import {Empty, Icon, ListBody, Pager, SearchBox, Segmented, SelectMenu, WeakenDialog} from './components/ui';
import StatusMenu from './components/StatusMenu';
import FilterGroup from './components/FilterGroup';
import {CopyFromDialog} from './BulkPermissions';
import type {Source} from './BulkPermissions';
import {useDebounced} from './hooks/useList';
import {useText} from './engine/text';
import {DEFAULT_PAGE_SIZE, pageRange} from './engine/paging';
import {describeError, needsWeakenConfirmation, toast} from './engine/moodle';
import {ALLOW, INHERIT, PERMISSIONS, PROHIBIT, matches, toMap, words} from './engine/capabilities';
import {getPermissions, savePermissions} from './services/api';
import type {Capability, PermissionEditorProps, Text} from './types';


/** The options of the menu of the permission, by the filter each one applies. */
const FILTERS = [
    {key: 'overridden', label: 'perm_filter_overridden'},
    {key: '1', label: 'permissionallow'},
    {key: '-1', label: 'perm_prevent'},
    {key: '-1000', label: 'permissionprohibit'},
    {key: 'risky', label: 'perm_filter_risky'},
];

/**
 * The editor of the overrides of one delegation, or of the whole site when delegationid is 0 (site is then true).
 *
 * @param props The delegation, or the site, and the texts of the page.
 * @returns The editor.
 */
export default function PermissionEditor({strings, delegationid, site, targetisadmin}: PermissionEditorProps) {
    const text = useText(strings);
    const root = useRef<HTMLDivElement>(null);
    const [capabilities, setCapabilities] = useState<Capability[] | null>(null);
    const [saved, setSaved] = useState<Map<string, number>>(new Map());
    const [current, setCurrent] = useState<Map<string, number>>(new Map());
    const [siteoverrides, setSiteoverrides] = useState<Map<string, number>>(new Map());
    const [canedit, setCanedit] = useState(false);
    const [error, setError] = useState<unknown>(null);
    const [filter, setFilter] = useState('');
    const [component, setComponent] = useState('');
    const [search, setSearch] = useState('');
    const typed = useDebounced(search, 200);
    const [page, setPage] = useState(0);
    const [perpage, setPerpage] = useState(DEFAULT_PAGE_SIZE);
    const box = useRef<HTMLDivElement>(null);
    const [saving, setSaving] = useState(false);
    const [copying, setCopying] = useState(false);
    const [notice, setNotice] = useState('');
    const [reload, setReload] = useState(0);
    const [weaken, setWeaken] = useState('');

    useEffect(() => {
        const pending = new Pending('local_delegateaccount/permission_editor:load');
        getPermissions(delegationid).then((data) => {
            setCapabilities(data.capabilities);
            setSaved(toMap(data.overrides));
            setCurrent(toMap(data.overrides));
            setSiteoverrides(toMap(data.site));
            setCanedit(data.canedit);
            setError(null);
            return data;
        }).catch(setError).finally(() => pending.resolve());
    }, [delegationid, reload]);

    // In the settings page the editor saves by itself, so the button of the page that saves the other tabs is hidden while
    // its tab is open.
    useEffect(() => {
        const pane = root.current?.closest('.tab-pane');
        const submit = root.current?.closest('form')?.querySelector<HTMLElement>('[type="submit"]');
        if (!pane || !submit) {
            return undefined;
        }
        const row = submit.closest<HTMLElement>('.row, div') ?? submit;
        const sync = (): void => {
            row.hidden = pane.classList.contains('active');
        };
        const observer = new MutationObserver(sync);
        observer.observe(pane, {attributes: true, attributeFilter: ['class']});
        sync();
        return () => observer.disconnect();
    }, []);

    const names = useMemo(() => Object.fromEntries(PERMISSIONS.map(({value, key}) => [value, text(key)])), [text]);
    // The components in alphabetical order, so the menu reads like an index.
    const components = useMemo(() => Array.from(new Set((capabilities ?? []).map((capability) => capability.componentlabel)))
        .sort((a, b) => a.localeCompare(b)),
        [capabilities]);
    const visible = (chip: string): Capability[] => (capabilities ?? []).filter((capability) => {
        if (component && capability.componentlabel !== component) {
            return false;
        }
        if (!matches(capability, words(typed))) {
            return false;
        }
        const permission = current.get(capability.name) ?? INHERIT;
        if (chip === 'overridden') {
            return permission !== INHERIT;
        }
        if (chip === 'risky') {
            return capability.risks.length > 0;
        }
        return chip === '' || permission === Number(chip);
    });
    const shown = visible(filter);
    const counts = Object.fromEntries(FILTERS.map(({key}) => [key, visible(key).length]));
    const {lastpage, start, end} = pageRange(page, perpage, shown.length);
    const at = Math.min(page, lastpage);
    const rows = shown.slice(start, end);
    // Another page or other filters start at the top of the box; a change of permission keeps the place.
    useEffect(() => {
        if (box.current) {
            box.current.scrollTop = 0;
        }
    }, [at, perpage, filter, component, typed]);
    const changes = Array.from(new Set([...saved.keys(), ...current.keys()]))
        .filter((name) => (saved.get(name) ?? INHERIT) !== (current.get(name) ?? INHERIT))
        .map((capability) => ({capability, permission: current.get(capability) ?? INHERIT}));

    const reset = (apply: () => void): void => {
        apply();
        setPage(0);
    };

    const store = async(confirmweaken: boolean): Promise<void> => {
        const result = await savePermissions(delegationid, changes, confirmweaken);
        setSaved(toMap(result.overrides));
        setCurrent(toMap(result.overrides));
        setNotice('');
        await toast(text('perm_saved'));
        const detail = result.overrides.length;
        document.dispatchEvent(new CustomEvent('local_delegateaccount:permissionssaved', {detail}));
    };

    const save = async(): Promise<void> => {
        setSaving(true);
        try {
            await store(false);
        } catch (failure) {
            // Lifting a restriction of the site is only saved once the person confirms it a second time.
            if (needsWeakenConfirmation(failure)) {
                setWeaken(describeError(failure));
            } else {
                await toast(describeError(failure), 'danger');
            }
        } finally {
            setSaving(false);
        }
    };

    const copy = async(source: Source): Promise<void> => {
        const data = await getPermissions(source.id);
        setCurrent(toMap(data.overrides));
        setPage(0);
        setNotice(text('copy_loaded', source.label));
    };


    const legend = [
        ['perm_notset', 'perm_notset_desc'],
        ['permissionallow', 'perm_allow_desc'],
        ['perm_prevent', 'perm_prevent_desc'],
        ['permissionprohibit', 'perm_prohibit_desc'],
    ];
    const componentoptions = [
        {value: '', label: text('perm_component_all')},
        ...components.map((name) => ({value: name, label: name})),
    ];
    const items: ReactElement[] = [];
    rows.forEach((capability, index) => {
        if (index === 0 || rows[index - 1].componentlabel !== capability.componentlabel) {
            items.push(<li key={`group-${capability.componentlabel}`} className="list-group-item list-group-item-light">
                {capability.componentlabel}
            </li>);
        }
        const permission = current.get(capability.name) ?? INHERIT;
        items.push(<CapabilityRow key={capability.name} capability={capability} permission={permission}
            changed={permission !== (saved.get(capability.name) ?? INHERIT)} canedit={canedit} names={names}
            sitepermission={siteoverrides.get(capability.name)} text={text}
            onChange={(value) => setCurrent((before) => new Map(before).set(capability.name, value))} />);
    });
    const skeleton = <ul className="list-group list-group-flush" aria-busy="true">
        {[0, 1, 2].map((key) => <li key={key} className="list-group-item"><span className="placeholder w-50" /></li>)}
    </ul>;
    const empty = <Empty filtered icon="a/search" title="" message="" text={text} strings={strings}
        onClear={() => reset(() => {
            setFilter('');
            setComponent('');
            setSearch('');
        })} />;

    return <div ref={root} className="local-delegateaccount pb-5 ignoredirty">
        <div className="d-flex flex-wrap align-items-start">
            <p className="text-muted mb-0 me-3">{text(site ? 'perm_intro_site' : 'perm_intro_delegation')}</p>
            {!site && canedit && <button type="button" className="btn btn-outline-secondary btn-sm ms-auto"
                onClick={() => setCopying(true)}>
                <Icon name="t/copy" strings={strings} /> {text('copy_from_delegation')}
            </button>}
        </div>
        <ul className="row list-unstyled small text-muted mb-0" data-region="legend" aria-label={text('perm_legend')}>
            {legend.map(([name, description]) => <li key={name} className="col-sm-6 col-lg-3">
                <b className="d-block text-body">{text(name)}</b>{text(description)}
            </li>)}
        </ul>
        <Notes targetisadmin={targetisadmin} readonly={Boolean(capabilities) && !canedit} notice={notice} text={text}
            strings={strings} />
        <div className="card">
            <div className="d-flex align-items-center justify-content-between gap-3 px-3 py-2 border-bottom" data-region="filters">
                <div className="d-flex align-items-center gap-2 flex-grow-1">
                    <SearchBox strings={strings} value={search} label={text('perm_search')}
                        placeholder={text('perm_search_placeholder')} onChange={(value) => reset(() => setSearch(value))} />
                    <FilterGroup count={(component ? 1 : 0) + (filter ? 1 : 0)} text={text} strings={strings}>
                        <SelectMenu clearable searchable text={text} strings={strings} label={text('perm_component_all')}
                            value={component} options={componentoptions} onChange={(value) => reset(() => setComponent(value))} />
                        <StatusMenu single name="permission" label={text('perm_filter')} chosen={filter ? [filter] : []} text={text}
                            strings={strings} onChange={(chosen) => reset(() => setFilter(chosen[0] ?? ''))}
                            options={FILTERS.map(({key, label}) => ({
                                key,
                                label: text(label),
                                count: capabilities ? counts[key] : undefined,
                            }))} />
                    </FilterGroup>
                </div>
                <div className="d-flex align-items-center gap-2 flex-shrink-0">
                    <button type="button" className="btn btn-link btn-icon" disabled={!search && !component && !filter}
                        title={text('clear_filters')} aria-label={text('clear_filters')} onClick={() => reset(() => {
                            setSearch('');
                            setComponent('');
                            setFilter('');
                        })}><Icon name="i/reload" strings={strings} /></button>
                </div>
            </div>
            <div ref={box} className="overflow-auto" data-region="capabilities">
                <ListBody error={error} onRetry={() => setReload((count) => count + 1)} text={text} empty={empty}
                    isEmpty={Boolean(capabilities) && shown.length === 0}>
                    {capabilities ? <ul className="list-group list-group-flush">{items}</ul> : skeleton}
                </ListBody>
            </div>
            {capabilities && shown.length > 0 && <Pager page={at} perpage={perpage} total={shown.length} text={text}
                strings={strings} onChange={(next) => {
                    if (next.perpage !== undefined) {
                        setPerpage(next.perpage);
                    }
                    setPage(next.page ?? 0);
                }} />}
        </div>
        {changes.length > 0 && <div className="card" role="region" aria-live="polite" data-region="savebar"
            aria-label={text('session_permissions')}>
            <span className="fw-bold text-nowrap">{text('perm_unsaved', changes.length)}</span>
            <span className="d-flex flex-wrap gap-2">
                <button type="button" className="btn btn-outline-secondary" onClick={() => {
                    setCurrent(new Map(saved));
                    setNotice('');
                }}>{text('perm_discard')}</button>
                <button type="button" className="btn btn-primary" disabled={saving} onClick={() => void save()}>
                    {saving ? text('perm_saving') : text('core:savechanges')}
                </button>
            </span>
        </div>}
        {copying && <CopyFromDialog exclude={delegationid} strings={strings} onClose={() => setCopying(false)}
            onChoose={(source) => void copy(source)} />}
        {weaken && <WeakenDialog message={weaken} text={text} strings={strings} onClose={() => setWeaken('')}
            onConfirm={() => store(true)} />}
    </div>;
}

/**
 * The notes above the list: the warning about an administrator's account, which lists the permissions do not reach,
 * whether the delegation is read-only, and the last notice of the editor.
 *
 * @param props What to say.
 * @returns The notes.
 */
function Notes({targetisadmin, readonly, notice, text, strings}: {
    targetisadmin: boolean;
    readonly: boolean;
    notice: string;
    text: Text;
    strings: PermissionEditorProps['strings'];
}): ReactElement {
    return <>
        {targetisadmin && <div className="alert alert-warning mb-0" role="alert">{text('admin_target_warning')}</div>}
        <p className="small text-muted mb-0" data-region="listsnote">
            <Icon name="i/info" strings={strings} /> {text('perm_lists_note')}
        </p>
        {readonly && <div className="alert alert-info mb-0">{text('perm_readonly')}</div>}
        {notice && <div className="alert alert-info mb-0" role="status">{notice}</div>}
    </>;
}

/**
 * One capability: its name, its technical name and risks, the permission of the site when the delegation sets none or
 * when the site prohibits it (a Prohibit of the site wins over the delegation), and the permission as a segmented control.
 *
 * @param props The capability, its permission, whether it changed, what may be chosen and the texts.
 * @returns The row.
 */
function CapabilityRow({capability, permission, changed, canedit, names, sitepermission, onChange, text}: {
    capability: Capability;
    permission: number;
    changed: boolean;
    canedit: boolean;
    names: Record<number, string>;
    sitepermission?: number;
    onChange: (value: number) => void;
    text: Text;
}) {
    const options = PERMISSIONS.map(({value, tone}) => ({
        tone,
        value,
        label: names[value],
        // Allowing gives the capability to the session, so only who has it may allow it.
        disabled: !canedit || (value === ALLOW && !capability.canallow && permission !== ALLOW),
        title: value === ALLOW && !capability.canallow ? text('cannotallow_hint') : undefined,
    }));
    const site = sitepermission !== undefined && (permission === INHERIT || sitepermission === PROHIBIT);
    return <li className={`list-group-item${changed ? ' list-group-item-primary' : ''}`}>
        <span className="d-flex flex-column">
            <span className="fw-bold">{capability.label}</span>
            <span className="small text-muted">
                <span className="me-2">{capability.name}</span>
                {capability.risks.map((risk) => <span key={risk} className="badge border text-bg-warning">
                    {text(`core:risk${risk}short`)}
                </span>)}
                {site && <span className="badge text-bg-secondary">
                    {text('perm_site_value', names[sitepermission as number])}
                </span>}
            </span>
        </span>
        <Segmented label={text('perm_permission_for', capability.label)} value={permission} onChange={onChange}
            options={options} />
    </li>;
}
