/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The floating bar of a selection: how many rows are chosen, the way to choose every row that matches, what to do
 * with them and a button that clears the choice.
 *
 * @module     local_delegateaccount/components/FloatBar
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import type {ReactNode} from 'react';
import Icon from './Icon';
import useText from '../hooks/useText';

/**
 * The bar.
 *
 * @param props The bar.
 * @param props.count How many rows are chosen.
 * @param props.total How many rows match.
 * @param props.label What the bar is for.
 * @param props.onAll Chooses every row that matches; only given while it can be offered.
 * @param props.onClear Chooses nothing.
 * @param props.children What can be done.
 * @returns The bar, or nothing when nothing is chosen.
 */
export default function FloatBar({count, total, label, onAll, onClear, children}: {
    count: number;
    total: number;
    label: string;
    onAll?: () => void;
    onClear: () => void;
    children: ReactNode;
}) {
    const text = useText();
    if (count === 0) {
        return null;
    }
    return <div className="card" role="region" aria-label={label} data-region="floatbar">
        <span className="fw-semibold text-nowrap" role="status" data-region="selectedcount">{text('selected_count', count)}</span>
        {onAll && <button type="button" className="btn btn-link btn-sm" data-action="selectall" onClick={onAll}>
            {text('select_all_matching', total)}
        </button>}
        <div className="d-flex flex-wrap gap-2">{children}</div>
        <button type="button" className="btn btn-link btn-icon btn-sm" data-action="clearselection" title={text('clear_selection')}
            aria-label={text('clear_selection')} onClick={onClear}><Icon name="e/cancel" /></button>
    </div>;
}
