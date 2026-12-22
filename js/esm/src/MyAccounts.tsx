/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The accounts a person may open now, as cards, searched as they type.
 *
 * @module     local_delegateaccount/MyAccounts
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {DEFAULT_PAGE_SIZE} from './common/paging';
import Icon from './components/Icon';
import ListBox from './components/ListBox';
import Pager from './components/Pager';
import Person from './components/Person';
import Screen from './components/Screen';
import {CardBars, skeletonRows} from './components/Skeleton';
import Toolbar from './components/Toolbar';
import useList from './hooks/useList';
import useListSearch from './hooks/useListSearch';
import useText from './hooks/useText';
import {getMyAccounts} from './repository';
import type {AccountRow, MyAccountsProps} from './types';

/** What the list starts from. */
const DEFAULTS = {search: '', page: 0, perpage: DEFAULT_PAGE_SIZE};

/**
 * The list, once its texts are read.
 *
 * @param props The list.
 * @param props.initial Its first page.
 * @returns The list.
 */
function Accounts({initial}: Pick<MyAccountsProps, 'initial'>) {
    const text = useText();
    const list = useList<AccountRow & {id?: number}>(
        DEFAULTS,
        (state) => getMyAccounts(String(state.search), {page: Number(state.page), perpage: Number(state.perpage)}),
        initial,
    );
    const {state, page, update} = list;
    const [search, setSearch] = useListSearch(String(state.search), update);
    const filtered = state.search !== '';
    const reset = (): void => {
        setSearch('');
        update({search: ''});
    };
    const loading = list.skeleton || !page;
    return <section data-region="list" className="d-grid gap-3">
        <Toolbar search={search} onSearch={setSearch} label={text('search_accounts')} filtered={filtered} onClear={reset} />
        <ListBox region="cardwrap" surface="card" busy={list.busy} error={list.error} onRetry={list.refresh}
            isEmpty={!loading && page.total === 0} onClear={filtered ? reset : undefined}
            empty={{icon: 'i/switch', title: text('empty_mine_title'), message: text('empty_mine_text')}}>
            <ul data-region="account-cards">
                {loading && skeletonRows(Number(state.perpage)).map((index) => <li key={index} aria-hidden="true">
                    <CardBars />
                </li>)}
                {!loading && page.rows.map((row) => <li key={row.delegationid}>
                    <div className="card card-hover h-100"><div className="card-body d-flex flex-column gap-3">
                        <Person user={row.user} size={50} />
                        <span className="d-flex flex-column">
                            <span className="small text-muted">{text('delegation_end')}</span>{row.end}
                        </span>
                        <a className="btn btn-outline-primary mt-auto align-self-start" href={row.loginurl} title={row.loginlabel}>
                            <Icon name="i/switch" /> {text('open_account')}
                        </a>
                    </div></div>
                </li>)}
            </ul>
        </ListBox>
        <Pager page={Number(state.page)} perpage={Number(state.perpage)} total={page?.total ?? 0} onChange={update} />
    </section>;
}

/**
 * The cards of the accounts the current user may open, with their search and pager.
 *
 * @param props The first page and the icons.
 * @returns The accounts.
 */
export default function MyAccounts({icons, placeholder, initial}: MyAccountsProps) {
    return <Screen icons={icons} placeholder={placeholder}><Accounts initial={initial} /></Screen>;
}
