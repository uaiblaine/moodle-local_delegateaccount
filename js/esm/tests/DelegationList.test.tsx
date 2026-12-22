/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Tests of the list of delegations: what it loads, the selection and what is done to it.
 *
 * @module     local_delegateaccount/tests/DelegationList
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {act, fireEvent, screen, waitFor, within} from '@testing-library/react';
import DelegationList from '../src/DelegationList';
import {getDelegationList, revokeDelegations} from '../src/repository';
import type {DelegationRow, Page} from '../src/types';
import {delegation, mount, text} from './fixtures';

jest.mock('../src/repository');
jest.mock('../src/common/feedback', () => ({...jest.requireActual('../src/common/feedback'), toast: jest.fn()}));

const load = jest.mocked(getDelegationList);
const first: Page<DelegationRow> = {
    total: 2,
    counts: {active: 2, scheduled: 0, expired: 0, revoked: 0},
    rows: [delegation(1, 'John Smith'), delegation(2, 'Mary Jones')],
};

const list = (initial: Page<DelegationRow> | null = first) => mount(<DelegationList icons={{}} realuserid={0} status="active"
    canbulk canupdate canrevoke canpermissions initial={initial} />);

describe('DelegationList', () => {
    beforeEach(() => {
        window.history.replaceState(null, '', '/');
        load.mockResolvedValue(first);
    });

    it('shows the rows the page brought, without asking for them again', async() => {
        await list();
        expect(screen.getByRole('link', {name: 'John Smith'})).toBeInTheDocument();
        expect(load).not.toHaveBeenCalled();
    });

    it('shows the actions that cannot be done to a delegation disabled', async() => {
        const revoked = {...delegation(2, 'Mary Jones'), canupdate: false, canrevoke: false, canviewactivity: false};
        await list({...first, rows: [delegation(1, 'John Smith'), revoked]});
        const buttons = (id: number) => Array.from(document.querySelectorAll(`tr[data-id="${id}"] .table-actions > *`));
        expect(buttons(1).map((button) => button.matches(':disabled'))).toEqual([false, false, false, false]);
        expect(buttons(2).map((button) => button.matches(':disabled'))).toEqual([true, false, true, true]);
        // Nothing to say under the pointer, but a screen reader still names them.
        expect(buttons(2).map((button) => button.hasAttribute('title'))).toEqual([false, true, false, false]);
        expect(buttons(2).every((button) => button.hasAttribute('aria-label'))).toBe(true);
    });

    it('asks for the rows when the page brought none, and offers to try again if it fails', async() => {
        load.mockRejectedValueOnce(new Error('No connection'));
        await list(null);
        expect(await screen.findByText(text('error_loading'))).toBeInTheDocument();
        await act(async() => {
            fireEvent.click(screen.getByRole('button', {name: text('try_again')}));
        });
        expect(screen.getByRole('link', {name: 'Mary Jones'})).toBeInTheDocument();
    });

    it('keeps the filters in the address, also when the one it opens with is taken away', async() => {
        await list();
        await act(async() => {
            fireEvent.click(document.querySelector('[data-action="clear-menu"]') as HTMLElement);
        });
        expect(load).toHaveBeenLastCalledWith({realuserid: 0, status: '', search: ''}, expect.objectContaining({page: 0}));
        expect(window.location.search).toBe('?status=');
    });

    it('revokes the chosen delegations once it is confirmed', async() => {
        jest.mocked(revokeDelegations).mockResolvedValue({revokedcount: 2});
        await list();
        expect(document.querySelector('[data-region="floatbar"]')).toBeNull();
        fireEvent.click(document.querySelector('[data-region="selectpage"]') as HTMLElement);
        fireEvent.click(document.querySelector('[data-action="bulk-revoke"]') as HTMLElement);

        const dialog = await screen.findByRole('dialog');
        expect(revokeDelegations).not.toHaveBeenCalled();
        await act(async() => {
            fireEvent.click(within(dialog).getByRole('button', {name: text('revoke_confirm_button')}));
        });
        expect(revokeDelegations).toHaveBeenCalledWith([1, 2]);
        await waitFor(() => expect(document.querySelector('[data-region="floatbar"]')).toBeNull());
    });
});
