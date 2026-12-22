/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The shape of what is loading: bars in the place of the texts of a row.
 *
 * @module     local_delegateaccount/components/Skeleton
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {DEFAULT_PAGE_SIZE} from '../common/paging';

/**
 * How many rows stand for the ones of a page that loads.
 *
 * @param perpage Rows per page.
 * @returns Something to draw each row with.
 */
export const skeletonRows = (perpage: number): number[] =>
    Array.from({length: Math.min(perpage, DEFAULT_PAGE_SIZE)}, (_, index) => index);

/**
 * A bar in the place of a text.
 *
 * @param props The bar.
 * @param props.width How much of its column it takes, as the classes of Bootstrap write it.
 * @returns The bar.
 */
export function Bar({width = 75}: {width?: 25 | 50 | 75}) {
    return <span className={`placeholder w-${width}`} />;
}

/**
 * Two bars, in the place of a name with something under it.
 *
 * @returns The bars.
 */
export function NameBars() {
    return <span className="d-flex flex-column">
        <span className="placeholder w-75" />
        <span className="placeholder w-50 small" />
    </span>;
}

/**
 * A card with three bars, in the place of an account.
 *
 * @returns The card.
 */
export function CardBars() {
    return <div className="card h-100"><div className="card-body d-flex flex-column gap-3">
        <Bar /><Bar width={50} /><Bar width={25} />
    </div></div>;
}
