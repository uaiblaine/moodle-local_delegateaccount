/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Tests of the periods of the menu of the date.
 *
 * @module     local_delegateaccount/tests/period
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {orderedDays, periodOf, periods} from '../src/common/period';

describe('period', () => {
    const today = new Date(2026, 11, 16);

    it('counts the periods back from today', () => {
        expect(periods(today)).toEqual({
            today: ['2026-12-16', '2026-12-16'],
            week: ['2026-12-10', '2026-12-16'],
            month: ['2026-12-01', '2026-12-16'],
            last30: ['2026-11-17', '2026-12-16'],
        });
    });

    it('names the period that two days are', () => {
        expect(periodOf('2026-12-10', '2026-12-16', '', today)).toBe('week');
        expect(periodOf('2026-12-16', '2026-12-16', 'week', today)).toBe('today');
        expect(periodOf('2026-12-09', '2026-12-16', 'week', today)).toBeUndefined();
        expect(periodOf('', '', 'week', today)).toBeUndefined();
    });

    it('names the period that was chosen when two are the same', () => {
        const first = new Date(2026, 11, 1);
        expect(periodOf('2026-12-01', '2026-12-01', 'month', first)).toBe('month');
        expect(periodOf('2026-12-01', '2026-12-01', '', first)).toBe('today');
    });

    it('moves the other day when the order of the two would be wrong', () => {
        expect(orderedDays('2026-12-10', '2026-12-05', 'from')).toEqual(['2026-12-10', '2026-12-10']);
        expect(orderedDays('2026-12-10', '2026-12-05', 'to')).toEqual(['2026-12-05', '2026-12-05']);
        expect(orderedDays('2026-12-01', '2026-12-05', 'to')).toEqual(['2026-12-01', '2026-12-05']);
        expect(orderedDays('', '2026-12-05', 'to')).toEqual(['', '2026-12-05']);
    });
});
