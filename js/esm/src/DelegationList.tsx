/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A list of delegations, of one person or of everyone, and what can be done to one or to many of them: change their
 * period, change or copy their session permissions, and revoke them.
 *
 * @module     local_delegateaccount/DelegationList
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useState} from 'react';
import {openPeriod, showResult} from './common/delegations';
import {eventTypes} from './common/events';
import {describeError, toast} from './common/feedback';
import {DEFAULT_PAGE_SIZE} from './common/paging';
import BulkPermissions from './components/BulkPermissions';
import DelegationsTable from './components/DelegationsTable';
import FloatBar from './components/FloatBar';
import Icon from './components/Icon';
import ListBox from './components/ListBox';
import Pager from './components/Pager';
import RevokeDialog from './components/RevokeDialog';
import Screen from './components/Screen';
import StatusMenu from './components/StatusMenu';
import Toolbar from './components/Toolbar';
import useDocumentEvent from './hooks/useDocumentEvent';
import useList from './hooks/useList';
import useListSearch from './hooks/useListSearch';
import useText from './hooks/useText';
import {getDelegationIds, getDelegationList} from './repository';
import type {DelegationListProps, DelegationRow, Filters} from './types';

/**
 * The delegations that match a list and can still be changed, within the limit of records of a bulk action.
 *
 * @param filters Person, status and search.
 * @returns Their identifiers.
 */
const matchingIds = async(filters: Filters): Promise<number[]> => {
    const {ids, error} = await getDelegationIds(filters);
    if (error) {
        throw new Error(error);
    }
    return ids;
};

/**
 * The list, once its texts are read.
 *
 * @param props Which delegations, the first page and what may be done.
 * @returns The list.
 */
function Delegations(props: Omit<DelegationListProps, 'icons'>) {
    const {realuserid, status, canbulk, canupdate, canrevoke, canpermissions, initial} = props;
    const text = useText();
    const list = useList<DelegationRow>(
        {search: '', status, sort: 'account', direction: 'asc', page: 0, perpage: DEFAULT_PAGE_SIZE},
        (state) => getDelegationList({realuserid, status: String(state.status), search: String(state.search)}, {
            sort: String(state.sort),
            direction: String(state.direction),
            page: Number(state.page),
            perpage: Number(state.perpage),
        }),
        initial,
    );
    const {state, page, update, selected, all} = list;
    const [search, setSearch] = useListSearch(String(state.search), update);
    const [revoking, setRevoking] = useState<number[]>([]);
    const [bulk, setBulk] = useState(false);
    useDocumentEvent(eventTypes.delegationsChanged, list.refresh);

    const filters = {realuserid, status: String(state.status), search: String(state.search)};
    const filtered = state.search !== '' || state.status !== '';
    const reset = (): void => {
        setSearch('');
        update({search: '', status: ''});
    };
    const rows = list.skeleton || !page ? null : page.rows;
    const total = page?.total ?? 0;
    const count = all ? total : selected.size;
    const selectable = (page?.rows ?? []).filter((row) => row.selectable);
    const full = selectable.length > 0 && selectable.every(({id}) => selected.has(id));
    const done = (): void => {
        list.clear();
        list.refresh();
    };

    /**
     * Do something to one delegation, or to the selection.
     *
     * @param id The delegation, or zero for the selection.
     * @param action What to do to the delegations.
     */
    const act = async(id: number, action: (ids: number[]) => Promise<void> | void): Promise<void> => {
        try {
            if (id) {
                await action([id]);
            } else {
                await action(all ? await matchingIds(filters) : Array.from(selected));
            }
        } catch (error) {
            await toast(describeError(error), 'danger');
        }
    };
    const edit = (id: number, trigger: HTMLElement): Promise<void> => act(
        id,
        (ids) => openPeriod(realuserid, ids, trigger, text, (result) => {
            done();
            void showResult(result);
        }),
    );
    const revoke = (id: number): Promise<void> => act(id, setRevoking);

    return <section data-region="list" className="d-grid gap-3">
        <Toolbar search={search} onSearch={setSearch} label={text(realuserid ? 'search_accounts' : 'search_delegations')}
            filtered={filtered} onClear={reset}>
            <StatusMenu chosen={String(state.status)} counts={page?.counts} statuses={[
                {key: 'active', label: text('delegation_status_active')},
                {key: 'scheduled', label: text('delegation_status_scheduled')},
                {key: 'expired', label: text('delegation_status_expired')},
                {key: 'revoked', label: text('delegation_status_revoked')},
            ]} onChange={(chosen) => update({status: chosen})} />
        </Toolbar>
        <div className="card">
            <ListBox table="delegations" busy={list.busy} error={list.error} onRetry={list.refresh} isEmpty={rows?.length === 0}
                onClear={filtered ? reset : undefined}
                empty={{icon: 'i/users', title: text('empty_delegations_title'), message: text('empty_delegations_text')}}>
                <DelegationsTable rows={rows} perpage={Number(state.perpage)} showrealuser={!realuserid} canselect={canbulk}
                    isSelected={(id) => all || selected.has(id)} onSelect={list.select}
                    actions={{onEdit: (id, trigger) => void edit(id, trigger), onRevoke: (id) => void revoke(id)}}
                    sorting={{
                        sort: String(state.sort),
                        direction: String(state.direction),
                        onSort: (sort, direction) => update({sort, direction, page: 0}),
                    }} />
            </ListBox>
            <Pager page={Number(state.page)} perpage={Number(state.perpage)} total={total} onChange={update} />
        </div>
        {canbulk && <FloatBar count={count} total={total} label={text('bulk_region')} onClear={list.clear}
            onAll={!all && full && total > selectable.length ? () => list.setAll(true) : undefined}>
            {canupdate && <button type="button" className="btn btn-primary btn-tonal btn-sm" data-action="bulk-edit"
                onClick={(event) => void edit(0, event.currentTarget)}><Icon name="t/edit" /> {text('edit_period')}</button>}
            {canpermissions && <button type="button" className="btn btn-info btn-tonal btn-sm" data-action="bulk-permissions"
                onClick={() => setBulk(true)}><Icon name="i/permissions" /> {text('session_permissions')}</button>}
            {canrevoke && <button type="button" className="btn btn-danger btn-tonal btn-sm" data-action="bulk-revoke"
                onClick={() => void revoke(0)}><Icon name="t/delete" /> {text('revoke')}</button>}
        </FloatBar>}
        {revoking.length > 0 && <RevokeDialog ids={revoking} onClose={() => setRevoking([])} onRevoked={async(revoked) => {
            done();
            await toast(text('revoked_count', revoked));
        }} />}
        {bulk && <BulkPermissions selection={{delegationids: all ? [] : Array.from(selected), all, filters}} count={count}
            onApplied={done} onClose={() => setBulk(false)} />}
    </section>;
}

/**
 * The delegations.
 *
 * @param props Which delegations, the first page, what may be done and the icons.
 * @returns The delegations.
 */
export default function DelegationList({icons, placeholder, ...list}: DelegationListProps) {
    return <Screen icons={icons} placeholder={placeholder}><Delegations {...list} /></Screen>;
}
