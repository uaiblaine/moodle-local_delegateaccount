/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The foot of a list: the rows per page, which rows are shown and the arrows.
 *
 * @module     local_delegateaccount/components/Pager
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useId} from 'react';
import Icon from './Icon';
import SelectMenu from './SelectMenu';
import {fitPageSizes, pageRange} from '../common/paging';
import useText from '../hooks/useText';

/**
 * The foot.
 *
 * @param props The foot.
 * @param props.page The page, from 0.
 * @param props.perpage Rows per page.
 * @param props.total How many rows there are.
 * @param props.onChange Called with the page, or with the rows per page and the first page.
 * @returns The foot.
 */
export default function Pager({page, perpage, total, onChange}: {
    page: number;
    perpage: number;
    total: number;
    onChange: (changes: {page: number; perpage?: number}) => void;
}) {
    const text = useText();
    const id = useId();
    const {from, to, lastpage} = pageRange(page, perpage, total);
    // Only the sizes smaller than the list are offered, besides the first that holds it, and the select shows one of them.
    const {sizes, shown} = fitPageSizes(perpage, total);
    const arrows = [
        {action: 'first', icon: 't/angles-left', label: text('core:firstpage'), target: 0, disabled: page === 0},
        {action: 'prev', icon: 'i/previous', label: text('previous_page'), target: page - 1, disabled: page === 0},
        {action: 'next', icon: 'i/next', label: text('next_page'), target: page + 1, disabled: page >= lastpage},
        {action: 'last', icon: 't/angles-right', label: text('core:lastpage'), target: lastpage, disabled: page >= lastpage},
    ];
    return <div className="table-foot" data-region="foot">
        <div data-region="pager" className="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div className="d-flex align-items-center gap-2">
                <label htmlFor={id}>{text('rows_per_page')}</label>
                <SelectMenu id={id} className="form-select-sm" region="perpage" label={text('rows_per_page')} value={String(shown)}
                    options={sizes.map((size) => ({value: String(size), label: String(size)}))}
                    onChange={(size) => onChange({perpage: Number(size), page: 0})} />
            </div>
            <div className="d-flex flex-wrap align-items-center gap-3">
                <span className="text-nowrap" role="status" data-region="range">{text('pager_range', {from, to, total})}</span>
                <div className="btn-group" role="group" aria-label={text('core:pagedcontentnavigation')}>
                    {arrows.map(({action, icon, label, target, disabled}) => <button key={action} type="button"
                        className="btn btn-outline-secondary btn-sm btn-icon" data-action={action} title={label} aria-label={label}
                        disabled={disabled} onClick={() => onChange({page: target})}><Icon name={icon} /></button>)}
                </div>
            </div>
        </div>
    </div>;
}
