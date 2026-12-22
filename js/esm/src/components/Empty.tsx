/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The empty state of a list: the one of the first time, or the one of a search or a filter, with the way to clear them.
 *
 * @module     local_delegateaccount/components/Empty
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import Icon from './Icon';
import useText from '../hooks/useText';

/**
 * The empty state.
 *
 * @param props The state.
 * @param props.icon Icon of what there is none of.
 * @param props.title What there is none of.
 * @param props.message What to do about it.
 * @param props.onClear Clears the search and the filters, when they are what left the list empty.
 * @returns The empty state.
 */
export default function Empty({icon, title, message, onClear}: {
    icon: string;
    title: string;
    message: string;
    onClear?: () => void;
}) {
    const text = useText();
    return <div className="d-flex flex-column align-items-center text-center gap-2 p-5">
        <span className={`icon-box p-3${onClear ? ' text-info' : ''}`}><Icon name={icon} /></span>
        <h3 className="h6 fw-bold mb-0">{title}</h3>
        <p className="text-muted mb-0">{message}</p>
        {onClear && <button type="button" className="btn btn-outline-secondary mt-2" data-action="clearfilters" onClick={onClear}>
            <Icon name="i/reload" /> {text('clear_filters')}
        </button>}
    </div>;
}
