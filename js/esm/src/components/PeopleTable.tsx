/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The table of the people of the management page: the accounts each one is using now and the next change of their
 * delegations.
 *
 * @module     local_delegateaccount/components/PeopleTable
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import Avatar from './Avatar';
import Icon from './Icon';
import Person from './Person';
import {Bar, NameBars, skeletonRows} from './Skeleton';
import SortHeader from './SortHeader';
import type {Sorting} from './SortHeader';
import useText from '../hooks/useText';
import type {PersonRow} from '../types';

/**
 * The accounts a person is using now: their pictures, overlapped, and a link with how many more there are.
 *
 * @param props The accounts.
 * @param props.row The person.
 * @returns The accounts.
 */
function Accounts({row}: {row: PersonRow}) {
    const text = useText();
    if (row.accounts.length === 0) {
        return <span className="text-muted">{text('current_accounts_none')}</span>;
    }
    return <span data-region="avatars">
        {row.accounts.map((account) => <span key={account.id} role="img" aria-label={account.fullname} title={account.fullname}>
            <Avatar user={account} size={account.size} />
        </span>)}
        {row.moreaccounts > 0 && <a className="userinitials size-30" href={row.url} title={row.morelabel}>
            {text('current_accounts_more', row.moreaccounts)}<span className="visually-hidden"> {row.morelabel}</span>
        </a>}
    </span>;
}

/**
 * The table.
 *
 * @param props The table.
 * @param props.rows The people, or null while they take their time to load.
 * @param props.perpage Rows per page.
 * @param props.sorting How the list is sorted.
 * @param props.onCreate Called to create delegations for a person.
 * @returns The table.
 */
export default function PeopleTable({rows, perpage, sorting, onCreate}: {
    rows: PersonRow[] | null;
    perpage: number;
    sorting: Sorting;
    onCreate: (id: number, trigger: HTMLElement) => void;
}) {
    const text = useText();
    return <table className="table table-hover">
        <caption className="visually-hidden">{text('list_caption_people')}</caption>
        <colgroup><col data-column="name" /><col /><col /><col data-column="actions" /></colgroup>
        <thead>
            <tr>
                <SortHeader column="name" label={text('authoriseduser')} sorting={sorting} />
                <SortHeader column="accounts" label={text('current_accounts')} sorting={sorting} />
                <SortHeader column="next" label={text('next_change')} sorting={sorting} />
                <th scope="col" className="table-actions"><span className="visually-hidden">{text('core:actions')}</span></th>
            </tr>
        </thead>
        <tbody>
            {rows === null && skeletonRows(perpage).map((index) => <tr key={index} aria-hidden="true">
                <th><NameBars /></th>
                <td><Bar width={50} /></td>
                <td><Bar /></td>
                <td className="table-actions"><span className="placeholder" /></td>
            </tr>)}
            {rows?.map((row) => <tr key={row.user.id}>
                <th scope="row"><Person user={row.user} /></th>
                <td><Accounts row={row} /></td>
                <td>
                    {row.next.kind
                        ? <span className="d-flex flex-column align-items-start gap-1">
                            <span className={`badge badge-soft rounded-pill text-bg-${row.next.tone}`}>{row.next.label}</span>
                            <span className="small text-muted">{row.next.relative}</span>
                        </span>
                        : <span className="text-muted">{row.next.label}</span>}
                </td>
                <td className="table-actions">
                    <button type="button" className="btn btn-primary btn-tonal btn-icon btn-sm" data-action="create"
                        title={row.cancreate ? row.addlabel : undefined} aria-label={row.addlabel} disabled={!row.cancreate}
                        onClick={(event) => onCreate(row.user.id, event.currentTarget)}><Icon name="t/add" /></button>
                </td>
            </tr>)}
        </tbody>
    </table>;
}
