/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The table of a list of delegations.
 *
 * @module     local_delegateaccount/components/DelegationsTable
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import Icon from './Icon';
import Person from './Person';
import {Bar, NameBars, skeletonRows} from './Skeleton';
import SortHeader from './SortHeader';
import type {Sorting} from './SortHeader';
import useText from '../hooks/useText';
import type {DelegationRow} from '../types';

/** What can be done to one delegation from its row. */
export interface RowActions {
    onEdit: (id: number, trigger: HTMLElement) => void;
    onRevoke: (id: number) => void;
}

/**
 * The actions of a delegation. The ones that cannot be done are shown disabled, so every row has the
 * same ones, and without a tooltip.
 *
 * @param props The actions.
 * @param props.row The delegation.
 * @param props.actions What can be done to it.
 * @returns The cell.
 */
function Actions({row, actions}: {row: DelegationRow; actions: RowActions}) {
    const text = useText();
    const period = text('edit_period_of', row.label);
    const permissions = text('session_permissions_of', row.label);
    const activity = text('view_activity_of', row.label);
    const revoke = text('revoke_of', row.label);
    return <td className="table-actions">
        <button type="button" className="btn btn-primary btn-tonal btn-icon btn-sm" data-action="edit"
            title={row.canupdate ? period : undefined} aria-label={period} disabled={!row.canupdate}
            onClick={(event) => actions.onEdit(row.id, event.currentTarget)}>
            <Icon name="t/edit" />
        </button>
        <a className="btn btn-info btn-tonal btn-icon btn-sm" href={row.permissionsurl} title={permissions}
            aria-label={permissions}>
            <Icon name="i/permissions" />
        </a>
        {row.canviewactivity
            ? <a className="btn btn-success btn-tonal btn-icon btn-sm" href={row.activityurl} title={activity}
                aria-label={activity}>
                <Icon name="i/log" />
            </a>
            : <button type="button" className="btn btn-success btn-tonal btn-icon btn-sm" aria-label={activity} disabled>
                <Icon name="i/log" />
            </button>}
        <button type="button" className="btn btn-danger btn-tonal btn-icon btn-sm" data-action="revoke"
            title={row.canrevoke ? revoke : undefined} aria-label={revoke} disabled={!row.canrevoke}
            onClick={() => actions.onRevoke(row.id)}>
            <Icon name="t/delete" />
        </button>
    </td>;
}

/**
 * The table.
 *
 * @param props The table.
 * @param props.rows The delegations, or null while they take their time to load.
 * @param props.perpage Rows per page.
 * @param props.showrealuser Whether it says who each delegation is for.
 * @param props.canselect Whether delegations can be chosen.
 * @param props.isSelected Says whether a delegation is chosen.
 * @param props.onSelect Called with the delegations to choose, or to forget.
 * @param props.sorting How the list is sorted.
 * @param props.actions What can be done to one delegation.
 * @returns The table.
 */
export default function DelegationsTable(props: {
    rows: DelegationRow[] | null;
    perpage: number;
    showrealuser: boolean;
    canselect: boolean;
    isSelected: (id: number) => boolean;
    onSelect: (ids: number[], chosen: boolean) => void;
    sorting: Sorting;
    actions: RowActions;
}) {
    const {rows, perpage, showrealuser, canselect, isSelected, onSelect, sorting, actions} = props;
    const text = useText();
    const selectable = (rows ?? []).filter((row) => row.selectable).map(({id}) => id);
    const chosen = selectable.filter(isSelected).length;
    return <table className="table table-hover">
        <caption className="visually-hidden">{text('list_caption_delegations')}</caption>
        <colgroup>
            {canselect && <col data-column="select" />}
            <col />
            {showrealuser && <col />}
            <col data-column="status" />
            <col data-column="date" />
            <col data-column="lastused" />
            <col data-column="count" />
            <col data-column="actions" />
        </colgroup>
        <thead>
            <tr>
                {canselect && <th scope="col" className="table-select">
                    <div className="form-check">
                        <input type="checkbox" className="form-check-input" data-region="selectpage"
                            aria-label={text('select_page')}
                            checked={chosen > 0 && chosen === selectable.length} disabled={selectable.length === 0}
                            ref={(box) => {
                                if (box) {
                                    box.indeterminate = chosen > 0 && chosen < selectable.length;
                                }
                            }} onChange={(event) => onSelect(selectable, event.target.checked)} />
                    </div>
                </th>}
                <SortHeader column="account" label={text('delegateduser')} sorting={sorting} />
                {showrealuser && <SortHeader column="user" label={text('authoriseduser')} sorting={sorting} />}
                <th scope="col">{text('delegation_status')}</th>
                <SortHeader column="start" label={text('delegation_period')} sorting={sorting} />
                <SortHeader column="lastused" label={text('last_access')} sorting={sorting} />
                <th scope="col" title={text('session_permissions')}>{text('session_permissions')}</th>
                <th scope="col" className="table-actions"><span className="visually-hidden">{text('core:actions')}</span></th>
            </tr>
        </thead>
        <tbody>
            {rows === null && skeletonRows(perpage).map((index) => <tr key={index} aria-hidden="true">
                {canselect && <td className="table-select" />}
                <th><NameBars /></th>
                {showrealuser && <td><NameBars /></td>}
                <td><Bar /></td>
                <td><Bar /></td>
                <td><Bar /></td>
                <td><Bar /></td>
                <td className="table-actions">{[0, 1, 2, 3].map((action) => <span key={action} className="placeholder" />)}</td>
            </tr>)}
            {rows?.map((row) => <tr key={row.id} data-id={row.id} className={isSelected(row.id) ? 'table-active' : undefined}>
                {canselect && <td className="table-select">
                    {row.selectable && <div className="form-check">
                        <input type="checkbox" className="form-check-input" data-region="selectrow" checked={isSelected(row.id)}
                            aria-label={text('select_row', row.label)}
                            onChange={(event) => onSelect([row.id], event.target.checked)} />
                    </div>}
                </td>}
                <th scope="row"><Person user={row.delegateduser} /></th>
                {showrealuser && <td><Person user={row.realuser} /></td>}
                <td><span className={`badge badge-soft rounded-pill text-bg-${row.statustone}`}>{row.statuslabel}</span></td>
                <td><span className="d-flex flex-column">
                    <span>{row.start}</span><span className="small text-muted">{row.end}</span>
                </span></td>
                <td><span className="small text-muted">{row.lastaccess}</span></td>
                <td>
                    {row.overrides > 0
                        ? <a className="badge badge-soft rounded-pill text-bg-primary text-decoration-none"
                            href={row.permissionsurl}>
                            {row.overrideslabel}
                        </a>
                        : <span className="small text-muted">{text('overrides_none')}</span>}
                </td>
                <Actions row={row} actions={actions} />
            </tr>)}
        </tbody>
    </table>;
}
