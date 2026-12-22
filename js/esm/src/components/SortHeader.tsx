/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The header of a column that sorts its list.
 *
 * @module     local_delegateaccount/components/SortHeader
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
/** How a list is sorted, and what to do to sort it another way. */
export interface Sorting {
    sort: string;
    direction: string;
    onSort: (column: string, direction: string) => void;
}

/**
 * The header.
 *
 * @param props The header.
 * @param props.column The column.
 * @param props.label Its name.
 * @param props.sorting How the list is sorted.
 * @returns The header.
 */
export default function SortHeader({column, label, sorting}: {column: string; label: string; sorting: Sorting}) {
    const {sort, direction, onSort} = sorting;
    const sorted = sort === column;
    const order = direction === 'desc' ? 'descending' : 'ascending';
    return <th scope="col" data-sort={column} aria-sort={sorted ? order : undefined}>
        <button type="button" className="table-sort" data-action="sort"
            onClick={() => onSort(column, sorted && direction === 'asc' ? 'desc' : 'asc')}>{label}</button>
    </th>;
}
