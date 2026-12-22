/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Tests of the dialog of many delegations: which web service call brings its capabilities.
 *
 * @module     local_delegateaccount/tests/BulkPermissions
 * @copyright  2026 Anderson Blaine
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import BulkPermissions from '../src/components/BulkPermissions';
import Screen from '../src/components/Screen';
import {getDelegationIds, getPermissions} from '../src/repository';
import type {Selection} from '../src/types';
import {capability, mount} from './fixtures';

jest.mock('../src/repository');

const filters = {realuserid: 0, status: '', search: ''};
const open = (selection: Selection) => mount(<Screen icons={{}}>
    <BulkPermissions selection={selection} count={2} onApplied={jest.fn()} onClose={jest.fn()} />
</Screen>);

describe('BulkPermissions', () => {
    beforeEach(() => {
        jest.mocked(getPermissions).mockResolvedValue({
            capabilities: [capability('moodle/a:view', 'View A')], overrides: [], site: [], canedit: true,
        });
        jest.mocked(getDelegationIds).mockResolvedValue({ids: [7, 8], total: 2, error: ''});
    });

    it('reads the capabilities through a chosen delegation, never through the site', async() => {
        await open({delegationids: [5, 6], all: false, filters});
        expect(getPermissions).toHaveBeenCalledTimes(1);
        expect(getPermissions).toHaveBeenCalledWith(5);
        expect(getDelegationIds).not.toHaveBeenCalled();
        expect(document.querySelector('[data-region="capresults"]')).toHaveTextContent('View A');
    });

    it('reads them through the first delegation that matches when every one is chosen', async() => {
        await open({delegationids: [], all: true, filters});
        expect(getPermissions).toHaveBeenCalledTimes(1);
        expect(getPermissions).toHaveBeenCalledWith(7);
    });

    it('says why when there are too many', async() => {
        jest.mocked(getDelegationIds).mockResolvedValue({ids: [], total: 900, error: 'Too many'});
        await open({delegationids: [], all: true, filters});
        expect(getPermissions).not.toHaveBeenCalled();
        expect(document.querySelector('[role="alert"]')).toHaveTextContent('Too many');
    });
});
