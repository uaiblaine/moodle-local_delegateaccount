/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * What was done through one delegation, newest first, narrowed by a search (words of the component, the action or the
 * event) and by a menu of the date.
 *
 * @module     local_delegateaccount/ActivityList
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {DEFAULT_PAGE_SIZE} from './common/paging';
import DateMenu from './components/DateMenu';
import ListBox from './components/ListBox';
import Pager from './components/Pager';
import Screen from './components/Screen';
import {Bar, NameBars, skeletonRows} from './components/Skeleton';
import Toolbar from './components/Toolbar';
import useList from './hooks/useList';
import useListSearch from './hooks/useListSearch';
import useText from './hooks/useText';
import {getActivityList} from './repository';
import type {ActivityListProps, ActivityRow} from './types';

/** What the list starts from. */
const DEFAULTS = {datefrom: '', dateto: '', search: '', page: 0, perpage: DEFAULT_PAGE_SIZE};

/**
 * The events of a page.
 *
 * @param props The table.
 * @param props.rows The events, or null while they take their time to load.
 * @param props.perpage Rows per page.
 * @returns The table.
 */
function Events({rows, perpage}: {rows: ActivityRow[] | null; perpage: number}) {
    const text = useText();
    return <table className="table table-hover">
        <caption className="visually-hidden">{text('list_caption_activity')}</caption>
        <colgroup><col data-column="datetime" /><col data-column="name" /><col /><col /><col data-column="date" /></colgroup>
        <thead>
            <tr>
                <th scope="col">{text('core:time')}</th>
                <th scope="col">{text('activity_event')}</th>
                <th scope="col">{text('activity_context')}</th>
                <th scope="col">{text('activity_related')}</th>
                <th scope="col">{text('activity_ip')}</th>
            </tr>
        </thead>
        <tbody>
            {rows === null && skeletonRows(perpage).map((index) => <tr key={index} aria-hidden="true">
                <td><Bar /></td>
                <th><NameBars /></th>
                <td><Bar /></td>
                <td><Bar width={50} /></td>
                <td><Bar /></td>
            </tr>)}
            {rows?.map((row) => <tr key={row.id}>
                <td className="text-wrap">{row.time}</td>
                <th scope="row">
                    <span className="d-flex flex-column">
                        {row.eventurl
                            ? <a className="text-truncate" href={row.eventurl} title={row.eventname}>{row.eventname}</a>
                            : <span className="text-truncate" title={row.eventname}>{row.eventname}</span>}
                        <span className="small fw-normal text-muted text-truncate" title={`${row.component} · ${row.description}`}>
                            {row.component} · {row.description}
                        </span>
                    </span>
                </th>
                <td className="text-truncate" title={row.contextname}>
                    {row.contexturl ? <a href={row.contexturl}>{row.contextname}</a> : row.contextname}
                </td>
                <td className="text-truncate">{row.relateduser || '-'}</td>
                <td className="text-truncate">{row.ip || '-'}</td>
            </tr>)}
        </tbody>
    </table>;
}

/**
 * The report, once its texts are read.
 *
 * @param props The delegation and the days it covers.
 * @returns The report.
 */
function Activity({delegationid, mindate, maxdate}: Omit<ActivityListProps, 'icons'>) {
    const text = useText();
    const list = useList<ActivityRow>(DEFAULTS, (state) => getActivityList({delegationid, ...state}));
    const {state, page, update} = list;
    const [search, setSearch] = useListSearch(String(state.search), update);
    const filtered = state.search !== '' || state.datefrom !== '' || state.dateto !== '';
    const reset = (): void => {
        setSearch('');
        update({search: '', datefrom: '', dateto: ''});
    };
    const rows = list.skeleton || !page ? null : page.rows;
    return <section data-region="list" className="d-grid gap-3">
        <Toolbar search={search} onSearch={setSearch} label={text('activity_search')} filtered={filtered} onClear={reset}>
            <DateMenu label={text('activity_filter_date')} from={String(state.datefrom)} to={String(state.dateto)} min={mindate}
                max={maxdate} onChange={([datefrom, dateto]) => update({datefrom, dateto})} />
        </Toolbar>
        <div className="card">
            <ListBox busy={list.busy} error={list.error} onRetry={list.refresh} isEmpty={rows?.length === 0}
                onClear={filtered ? reset : undefined} empty={{
                    icon: 'i/log',
                    title: text('activity_empty_title'),
                    message: text(page?.haslog === false ? 'activity_nolog' : 'activity_empty_text'),
                }}>
                <Events rows={rows} perpage={Number(state.perpage)} />
            </ListBox>
            <Pager page={Number(state.page)} perpage={Number(state.perpage)} total={page?.total ?? 0} onChange={update} />
        </div>
    </section>;
}

/**
 * The report.
 *
 * @param props The delegation, the days it covers and the icons.
 * @returns The report.
 */
export default function ActivityList({icons, placeholder, ...report}: ActivityListProps) {
    return <Screen icons={icons} placeholder={placeholder}><Activity {...report} /></Screen>;
}
