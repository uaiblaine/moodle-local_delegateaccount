/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Tests of what the permission editor does with the capabilities: search, filters and changes.
 *
 * @module     local_delegateaccount/tests/capabilities
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {changesBetween, matches, passes, toMap, words} from '../src/common/capabilities';
import {capability} from './fixtures';

const profile = capability('moodle/user:editownprofile', 'Edit own user profile');

describe('capabilities', () => {
    it('finds a capability by every word typed, in its label, its name or its component', () => {
        expect(matches(profile, words('  EDIT profile '))).toBe(true);
        expect(matches(profile, words('editown system'))).toBe(true);
        expect(matches(profile, words('edit quiz'))).toBe(false);
        expect(matches(profile, [])).toBe(true);
    });

    it('narrows to the overrides, to one permission or to the risks', () => {
        const risky = capability('moodle/site:config', 'Change site configuration', {risks: ['riskconfig']});
        expect(passes(profile, 0, '')).toBe(true);
        expect(passes(profile, 0, 'overridden')).toBe(false);
        expect(passes(profile, -1, 'overridden')).toBe(true);
        expect(passes(profile, -1, '-1')).toBe(true);
        expect(passes(profile, -1000, '-1')).toBe(false);
        expect(passes(profile, 1, 'risky')).toBe(false);
        expect(passes(risky, 0, 'risky')).toBe(true);
    });

    it('sends only what changed, and not set for an override that goes away', () => {
        const saved = toMap([{capability: 'a', permission: 1}, {capability: 'b', permission: -1}]);
        const current = new Map([['a', 1], ['b', 0], ['c', -1000], ['d', 0]]);
        expect(changesBetween(saved, current)).toEqual([
            {capability: 'b', permission: 0},
            {capability: 'c', permission: -1000},
        ]);
        expect(changesBetween(saved, saved)).toEqual([]);
    });
});
