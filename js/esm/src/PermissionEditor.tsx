/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The permission editor: every capability of the site in one flat, paged list with Not set, Allow, Prevent and
 * Prohibit, found by typing or narrowed by component and by permission, never folded away.
 *
 * Changes are kept until they are saved from the floating bar, which saves them through a web service and refreshes
 * the list in place, for the site as for one delegation.
 *
 * @module     local_delegateaccount/PermissionEditor
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {Fragment, useEffect, useMemo, useRef, useState} from 'react';
import Pending from '@moodle/lms/core/pending';
import {INHERIT, changesBetween, matches, passes, toMap, words} from './common/capabilities';
import type {CapabilityFilter} from './common/capabilities';
import {notifyPermissionsSaved} from './common/events';
import {describeError, needsWeakenConfirmation, toast} from './common/feedback';
import {DEFAULT_PAGE_SIZE, pageRange} from './common/paging';
import CapabilityRow from './components/CapabilityRow';
import ComponentMenu from './components/ComponentMenu';
import CopyDialog from './components/CopyDialog';
import Icon from './components/Icon';
import ListBox from './components/ListBox';
import Pager from './components/Pager';
import PermissionMenu from './components/PermissionMenu';
import Screen from './components/Screen';
import {NameBars, skeletonRows} from './components/Skeleton';
import Toolbar from './components/Toolbar';
import WeakenDialog from './components/WeakenDialog';
import useDebounced from './hooks/useDebounced';
import useText from './hooks/useText';
import {getPermissions, savePermissions} from './repository';
import type {DelegationRow, PermissionEditorProps, Permissions} from './types';

/** Milliseconds without typing before the list is narrowed. */
const SEARCH_DELAY = 200;

/** What each permission does, as the legend says it. */
const LEGEND = [
    {name: 'perm_notset', description: 'perm_notset_desc'},
    {name: 'permissionallow', description: 'perm_allow_desc'},
    {name: 'perm_prevent', description: 'perm_prevent_desc'},
    {name: 'permissionprohibit', description: 'perm_prohibit_desc'},
] as const;

/** What narrows the list, and the page of it that is shown. */
interface View {
    component: string;
    permission: CapabilityFilter;
    page: number;
    perpage: number;
}

const FIRST_VIEW: View = {component: '', permission: '', page: 0, perpage: DEFAULT_PAGE_SIZE};

/**
 * The editor, once its texts are read.
 *
 * @param props What is edited.
 * @param props.delegationid The delegation, or zero for the site.
 * @param props.site Whether it is the site.
 * @param props.targetisadmin Whether the delegated account is a site administrator.
 * @param props.first The permissions, asked for while the texts were read.
 * @returns The editor.
 */
function Editor({delegationid, site, targetisadmin, first}: Omit<PermissionEditorProps, 'icons'> & {first: Promise<Permissions>}) {
    const text = useText();
    const root = useRef<HTMLDivElement>(null);
    const box = useRef<HTMLDivElement>(null);
    const [data, setData] = useState<Permissions | null>(null);
    const [saved, setSaved] = useState<Map<string, number>>(new Map());
    const [current, setCurrent] = useState<Map<string, number>>(new Map());
    const [error, setError] = useState<unknown>(null);
    const [attempt, setAttempt] = useState(0);
    const [view, setView] = useState(FIRST_VIEW);
    const [search, setSearch] = useState('');
    const typed = useDebounced(search.trim(), SEARCH_DELAY);
    const [saving, setSaving] = useState(false);
    const [copying, setCopying] = useState(false);
    const [notice, setNotice] = useState('');
    const [weaken, setWeaken] = useState('');

    useEffect(() => {
        const pending = new Pending('local_delegateaccount/PermissionEditor:load');
        // The first load was asked for with the texts; a retry asks again.
        (attempt === 0 ? first : getPermissions(delegationid)).then((permissions) => {
            setData(permissions);
            setSaved(toMap(permissions.overrides));
            setCurrent(toMap(permissions.overrides));
            setError(null);
            return permissions;
        }).catch(setError).finally(() => pending.resolve());
    }, [delegationid, attempt, first]);

    // In the settings page the editor saves by itself, so the button of the page that saves the other tabs is hidden
    // while its tab is open.
    useEffect(() => {
        const pane = root.current?.closest('.tab-pane');
        const submit = root.current?.closest('form')?.querySelector<HTMLElement>('[type="submit"]');
        const row = submit?.closest<HTMLElement>('.row, .form-buttons, div') ?? submit;
        if (!pane || !row) {
            return undefined;
        }
        const sync = (): void => {
            row.hidden = pane.classList.contains('active');
        };
        const observer = new MutationObserver(sync);
        observer.observe(pane, {attributes: true, attributeFilter: ['class']});
        sync();
        return () => observer.disconnect();
    }, []);

    // Another page or other filters start at the top of the box; a change of permission keeps the place.
    const {component, permission, page, perpage} = view;
    useEffect(() => {
        if (box.current) {
            box.current.scrollTop = 0;
        }
    }, [component, permission, page, perpage, typed]);
    // A search starts at the first page.
    useEffect(() => setView((before) => ({...before, page: 0})), [typed]);

    const capabilities = useMemo(() => data?.capabilities ?? [], [data]);
    const siteoverrides = useMemo(() => toMap(data?.site ?? []), [data]);
    // In alphabetical order, so the menu reads like an index.
    const components = useMemo(
        () => Array.from(new Set(capabilities.map(({componentlabel}) => componentlabel))).sort((a, b) => a.localeCompare(b)),
        [capabilities],
    );
    const found = useMemo(() => {
        const searched = words(typed);
        return capabilities.filter((capability) => (
            (component === '' || capability.componentlabel === component) && matches(capability, searched)
        ));
    }, [capabilities, component, typed]);
    const left = (filter: CapabilityFilter) => found
        .filter((capability) => passes(capability, current.get(capability.name) ?? INHERIT, filter));
    const shown = left(permission);
    const {lastpage, start, end} = pageRange(page, perpage, shown.length);
    const rows = shown.slice(start, end);
    const changes = changesBetween(saved, current);
    const canedit = data?.canedit ?? false;
    const narrow = (filters: Partial<View>): void => setView({...view, page: 0, ...filters});
    const reset = (): void => {
        setSearch('');
        narrow({component: '', permission: ''});
    };

    const store = async(confirmweaken: boolean): Promise<void> => {
        const {overrides} = await savePermissions(delegationid, changes, confirmweaken);
        setSaved(toMap(overrides));
        setCurrent(toMap(overrides));
        setNotice('');
        notifyPermissionsSaved(overrides.length);
        await toast(text('perm_saved'));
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
    const copy = async(source: DelegationRow): Promise<void> => {
        try {
            const {overrides} = await getPermissions(source.id);
            setCurrent(toMap(overrides));
            narrow({});
            setNotice(text('copy_loaded', source.label));
        } catch (failure) {
            await toast(describeError(failure), 'danger');
        }
    };

    return <div ref={root} className="local-delegateaccount ignoredirty" data-region="permission-editor">
        <div className="d-flex flex-wrap align-items-start justify-content-between gap-3">
            <p className="text-muted mb-0">{text(site ? 'perm_intro_site' : 'perm_intro_delegation')}</p>
            {!site && canedit && <button type="button" className="btn btn-outline-secondary btn-sm" data-action="copyfrom"
                onClick={() => setCopying(true)}><Icon name="t/copy" /> {text('copy_from_delegation')}</button>}
        </div>
        <ul className="small text-muted" data-region="legend" aria-label={text('perm_legend')}>
            {LEGEND.map(({name, description}) => <li key={name}>
                <b className="d-block text-body">{text(name)}</b>{text(description)}
            </li>)}
        </ul>
        {targetisadmin && <div className="alert alert-warning mb-0" role="alert" data-region="admintarget">
            {text('admin_target_warning')}
        </div>}
        <p className="small text-muted mb-0"><Icon name="i/circleinfo" /> {text('perm_lists_note')}</p>
        {data && !canedit && <div className="alert alert-info" data-region="readonly">{text('perm_readonly')}</div>}
        {notice && <div className="alert alert-info" role="status" data-region="notice">{notice}</div>}
        <div className="d-grid gap-3">
            <Toolbar search={search} onSearch={setSearch} label={text('perm_search')} placeholder={text('perm_search_placeholder')}
                filtered={search !== '' || component !== '' || permission !== ''} onClear={reset}>
                <ComponentMenu components={components} chosen={component} onChange={(chosen) => narrow({component: chosen})} />
                <PermissionMenu chosen={permission} count={(filter) => left(filter).length}
                    onChange={(chosen) => narrow({permission: chosen})} />
            </Toolbar>
            <div className="card">
                <ListBox ref={box} region="capabilities" busy={data === null && error === null} error={error}
                    onRetry={() => setAttempt(attempt + 1)} isEmpty={data !== null && shown.length === 0} onClear={reset}
                    empty={{icon: 'i/search', title: text('perm_empty_title'), message: text('perm_empty_text')}}>
                    <ul className="list-group list-group-flush">
                        {data === null && skeletonRows(perpage).map((index) => <li key={index} className="list-group-item"
                            aria-hidden="true"><NameBars /></li>)}
                        {rows.map((capability, index) => <Fragment key={capability.name}>
                            {capability.componentlabel !== rows[index - 1]?.componentlabel
                                && <li className="list-group-item list-group-item-light">{capability.componentlabel}</li>}
                            <CapabilityRow capability={capability} canedit={canedit}
                                permission={current.get(capability.name) ?? INHERIT}
                                changed={(current.get(capability.name) ?? INHERIT) !== (saved.get(capability.name) ?? INHERIT)}
                                sitepermission={siteoverrides.get(capability.name)}
                                onChange={(value) => setCurrent(new Map(current).set(capability.name, value))} />
                        </Fragment>)}
                    </ul>
                </ListBox>
                <Pager page={Math.min(page, lastpage)} perpage={perpage} total={shown.length}
                    onChange={(changed) => setView({...view, ...changed})} />
            </div>
        </div>
        {changes.length > 0 && <div className="card" role="region" aria-live="polite" aria-label={text('session_permissions')}
            data-region="savebar">
            <span className="fw-semibold text-nowrap" data-region="unsaved">{text('perm_unsaved', changes.length)}</span>
            <span className="d-flex flex-wrap gap-2">
                <button type="button" className="btn btn-link" data-action="discard" onClick={() => {
                    setCurrent(new Map(saved));
                    setNotice('');
                }}>{text('perm_discard')}</button>
                <button type="button" className="btn btn-primary" data-action="save" disabled={saving} onClick={() => void save()}>
                    {text(saving ? 'perm_saving' : 'core:savechanges')}
                </button>
            </span>
        </div>}
        {copying && <CopyDialog exclude={delegationid} onChoose={(source) => void copy(source)}
            onClose={() => setCopying(false)} />}
        {weaken && <WeakenDialog message={weaken} onConfirm={() => store(true)} onClose={() => setWeaken('')} />}
    </div>;
}

/**
 * The editor.
 *
 * @param props What is edited and the icons.
 * @returns The editor.
 */
export default function PermissionEditor({icons, placeholder, ...editor}: PermissionEditorProps) {
    // The permissions are asked for at once, so they do not wait for the texts.
    const [first] = useState(() => {
        const permissions = getPermissions(editor.delegationid);
        // A failure is shown by the editor once it is drawn; until then it is not reported as unhandled.
        permissions.catch(() => undefined);
        return permissions;
    });
    return <Screen icons={icons} placeholder={placeholder}><Editor {...editor} first={first} /></Screen>;
}
