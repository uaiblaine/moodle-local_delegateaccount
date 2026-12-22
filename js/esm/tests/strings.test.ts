/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Tests of the texts of the components.
 *
 * @module     local_delegateaccount/tests/strings
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {format, loadTexts} from '../src/common/strings';

describe('strings', () => {
    it('puts the values where the text marks them', () => {
        expect(format('Revoke {$a} delegations', 2)).toBe('Revoke 2 delegations');
        expect(format('{$a->from}-{$a->to} of {$a->total}', {from: 1, to: 12, total: 30})).toBe('1-12 of 30');
        expect(format('Nothing to fill in')).toBe('Nothing to fill in');
    });

    it('reads the texts once, of the plugin and of Moodle', async() => {
        mockString('selected_count', 'local_delegateaccount', '{$a} selected');
        mockString('cancel', 'core', 'Cancel');
        const texts = await loadTexts();
        expect(texts('selected_count', 3)).toBe('3 selected');
        expect(texts('core:cancel')).toBe('Cancel');
        expect(loadTexts()).toBe(loadTexts());
    });
});
