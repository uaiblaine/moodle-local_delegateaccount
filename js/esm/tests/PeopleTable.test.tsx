/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Tests of the accounts in use that the table of people shows.
 *
 * @module     local_delegateaccount/tests/PeopleTable
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {screen} from '@testing-library/react';
import PeopleTable from '../src/components/PeopleTable';
import Screen from '../src/components/Screen';
import type {PersonRow} from '../src/types';
import {mount, person} from './fixtures';

const url = 'https://example.com/local/delegateaccount/pages/delegations.php?realuserid=1';

const row = (accounts: string[], moreaccounts: number): PersonRow => ({
    user: person(1, 'Jane Doe'),
    activecount: accounts.length + moreaccounts,
    scheduledcount: 0,
    accounts: accounts.map((name, index) => ({...person(index + 2, name), size: 30})),
    moreaccounts,
    morelabel: 'View all delegated accounts of Jane Doe',
    next: {kind: '', label: 'Nothing planned', relative: '', tone: ''},
    url,
    cancreate: false,
    openlabel: '',
    addlabel: '',
});

const show = (people: PersonRow) => mount(<Screen icons={{}}>
    <PeopleTable rows={[people]} perpage={12} sorting={{sort: 'name', direction: 'asc', onSort: jest.fn()}} onCreate={jest.fn()} />
</Screen>);

describe('PeopleTable', () => {
    it('names each account on its own picture and links to the rest', async() => {
        await show(row(['John Smith', 'Ann Lee', 'Tom Roe'], 4));
        ['John Smith', 'Ann Lee', 'Tom Roe'].forEach((name) => {
            expect(screen.getByRole('img', {name})).toHaveAttribute('title', name);
        });
        const more = screen.getByRole('link', {name: /View all delegated accounts of Jane Doe/});
        expect(more).toHaveAttribute('href', url);
        expect(more).toHaveAttribute('title', 'View all delegated accounts of Jane Doe');
    });

    it('has no link when every account is shown', async() => {
        await show(row(['John Smith'], 0));
        expect(screen.queryByRole('link', {name: /View all/})).toBeNull();
    });
});
