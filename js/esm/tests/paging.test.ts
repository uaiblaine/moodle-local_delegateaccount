/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Tests of the pages of a list.
 *
 * @module     local_delegateaccount/tests/paging
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {fitPageSizes, pageRange, pageSize} from '../src/common/paging';

describe('paging', () => {
    it('says which rows a page shows', () => {
        expect(pageRange(1, 12, 30)).toEqual({from: 13, to: 24, lastpage: 2, start: 12, end: 24});
        expect(pageRange(0, 12, 0)).toEqual({from: 0, to: 0, lastpage: 0, start: 0, end: 0});
    });

    it('shows the last page when the page asked for no longer exists', () => {
        expect(pageRange(9, 12, 30)).toMatchObject({from: 25, to: 30, lastpage: 2});
    });

    it('only offers the sizes smaller than the list, and the first that holds it', () => {
        expect(fitPageSizes(12, 30)).toEqual({sizes: [12, 24, 48], shown: 12});
        expect(fitPageSizes(12, 5)).toEqual({sizes: [12], shown: 12});
        expect(fitPageSizes(96, 30)).toEqual({sizes: [12, 24, 48], shown: 48});
    });

    it('never offers every row at once, which the list services refuse', () => {
        expect(fitPageSizes(96, 2500)).toEqual({sizes: [12, 24, 48, 96], shown: 96});
        expect(pageSize(0)).toBe(12);
    });

    it('ignores a size of the address that is not offered', () => {
        expect(pageSize(24)).toBe(24);
        expect(pageSize(13)).toBe(12);
    });
});
