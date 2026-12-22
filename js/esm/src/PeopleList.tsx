/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The people of the management page: the ones who may use delegated accounts, or the ones who lost the permission but
 * keep delegations.
 *
 * @module     local_delegateaccount/PeopleList
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {openCreate} from './common/delegations';
import {eventTypes} from './common/events';
import {DEFAULT_PAGE_SIZE} from './common/paging';
import ListBox from './components/ListBox';
import Pager from './components/Pager';
import PeopleTable from './components/PeopleTable';
import Screen from './components/Screen';
import StatusMenu from './components/StatusMenu';
import Toolbar from './components/Toolbar';
import useDocumentEvent from './hooks/useDocumentEvent';
import useList from './hooks/useList';
import useListSearch from './hooks/useListSearch';
import useText from './hooks/useText';
import {getUserList} from './repository';
import type {PeopleListProps, PersonRow} from './types';

/** What the list starts from. */
const DEFAULTS = {search: '', status: '', sort: 'name', direction: 'asc', page: 0, perpage: DEFAULT_PAGE_SIZE};

/**
 * The list, once its texts are read.
 *
 * @param props Which people, and the first page.
 * @returns The list.
 */
function People({scope, initial}: Omit<PeopleListProps, 'icons'>) {
    const text = useText();
    const list = useList<PersonRow & {id?: number}>(
        DEFAULTS,
        (state) => getUserList(scope, String(state.search), String(state.status), {
            sort: String(state.sort),
            direction: String(state.direction),
            page: Number(state.page),
            perpage: Number(state.perpage),
        }),
        initial,
    );
    const {state, page, update} = list;
    const [search, setSearch] = useListSearch(String(state.search), update);
    useDocumentEvent(eventTypes.delegationsChanged, list.refresh);
    const filtered = state.search !== '' || state.status !== '';
    const reset = (): void => {
        setSearch('');
        update({search: '', status: ''});
    };
    const rows = list.skeleton || !page ? null : page.rows;
    const statuses = [
        {key: 'active', label: text('delegation_status_active')},
        {key: 'scheduled', label: text('delegation_status_scheduled')},
        {key: 'expired', label: text('delegation_status_expired')},
        {key: 'revoked', label: text('delegation_status_revoked')},
        {key: 'none', label: text('no_delegations')},
    ];
    const empty = scope === 'historical'
        ? {title: text('empty_historical_title'), message: text('empty_historical_text')}
        : {title: text('empty_authorised_title'), message: text('empty_authorised_text')};
    return <section data-region="list" className="d-grid gap-3">
        <Toolbar search={search} onSearch={setSearch} label={text('search_people')} filtered={filtered} onClear={reset}>
            <StatusMenu statuses={statuses} chosen={String(state.status)} counts={page?.counts}
                onChange={(status) => update({status})} />
        </Toolbar>
        <div className="card">
            <ListBox busy={list.busy} error={list.error} onRetry={list.refresh} isEmpty={rows?.length === 0}
                onClear={filtered ? reset : undefined} empty={{icon: 'i/users', ...empty}}>
                <PeopleTable rows={rows} perpage={Number(state.perpage)}
                    onCreate={(id, trigger) => void openCreate(id, trigger, text)}
                    sorting={{
                        sort: String(state.sort),
                        direction: String(state.direction),
                        onSort: (sort, direction) => update({sort, direction, page: 0}),
                    }} />
            </ListBox>
            <Pager page={Number(state.page)} perpage={Number(state.perpage)} total={page?.total ?? 0} onChange={update} />
        </div>
    </section>;
}

/**
 * The people.
 *
 * @param props Which people, the first page and the icons.
 * @returns The people.
 */
export default function PeopleList({icons, placeholder, ...list}: PeopleListProps) {
    return <Screen icons={icons} placeholder={placeholder}><People {...list} /></Screen>;
}
