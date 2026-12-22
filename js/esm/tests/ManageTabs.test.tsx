/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Tests of the tabs of the management page.
 *
 * @module     local_delegateaccount/tests/ManageTabs
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {act, fireEvent, screen} from '@testing-library/react';
import ManageTabs, {tabAddress} from '../src/ManageTabs';
import type {ManageTab} from '../src/types';
import {delegation, mount} from './fixtures';

const page = 'https://example.com/local/delegateaccount/pages/manage.php';

const tab = (key: string, others: Partial<ManageTab>): ManageTab => ({
    key,
    label: key,
    url: key === 'authorised' ? page : `${page}?tab=${key}`,
    active: false,
    description: `About ${key}`,
    helpicon: '',
    people: null,
    delegations: null,
    ...others,
});

const tabs = [
    tab('authorised', {active: true, people: {scope: 'authorised', initial: {total: 0, rows: []}}}),
    tab('delegations', {delegations: {
        realuserid: 0,
        status: 'active',
        canbulk: true,
        canupdate: true,
        canrevoke: true,
        canpermissions: true,
        initial: {total: 1, rows: [delegation(1, 'John Smith')]},
    }}),
];

describe('ManageTabs', () => {
    it('leaves the state of the list that was open out of the address', () => {
        expect(tabAddress(`${page}?search=ana&page=2&other=1`, tabs[1]).search).toBe('?other=1&tab=delegations');
        expect(tabAddress(`${page}?tab=delegations&status=revoked`, tabs[0]).search).toBe('');
    });

    it('changes the list without loading the page', async() => {
        await mount(<ManageTabs label="Delegated accounts" tabs={tabs} icons={{}} />);
        expect(screen.getByText('About authorised')).toBeInTheDocument();
        expect(screen.queryByRole('link', {name: 'John Smith'})).toBeNull();

        await act(async() => {
            fireEvent.click(screen.getByRole('tab', {name: 'delegations'}));
        });
        expect(screen.getByRole('tab', {name: 'delegations'})).toHaveAttribute('aria-selected', 'true');
        expect(screen.getByRole('link', {name: 'John Smith'})).toBeInTheDocument();
        expect(window.location.search).toBe('?tab=delegations');
    });
});
