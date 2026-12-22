/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Tests of the permission editor: the filters, the changes that are kept until they are saved, and the second confirmation.
 *
 * @module     local_delegateaccount/tests/PermissionEditor
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {act, fireEvent, screen, within} from '@testing-library/react';
import {eventTypes} from '../src/common/events';
import PermissionEditor from '../src/PermissionEditor';
import {getPermissions, savePermissions} from '../src/repository';
import {capability, mount} from './fixtures';

jest.mock('../src/repository');
jest.mock('../src/common/feedback', () => ({...jest.requireActual('../src/common/feedback'), toast: jest.fn()}));

const save = jest.mocked(savePermissions);
const row = (name: string): HTMLElement => document.querySelector(`[data-capability="${name}"]`) as HTMLElement;
const choose = (name: string, permission: number): void => {
    fireEvent.click(row(name).querySelector(`[data-permission="${permission}"]`) as HTMLElement);
};
const press = (action: string): Promise<void> => act(async() => {
    fireEvent.click(document.querySelector(`[data-action="${action}"]`) as HTMLElement);
});

describe('PermissionEditor', () => {
    beforeEach(async() => {
        jest.mocked(getPermissions).mockResolvedValue({
            capabilities: [
                capability('moodle/a:view', 'View A'),
                capability('moodle/b:view', 'View B', {canallow: false}),
            ],
            overrides: [{capability: 'moodle/a:view', permission: -1}],
            site: [],
            canedit: true,
        });
        await mount(<PermissionEditor icons={{}} delegationid={3} site={false} targetisadmin={false} />);
    });

    it('offers to save only while something is different', () => {
        expect(document.querySelector('[data-region="savebar"]')).toBeNull();
        choose('moodle/b:view', -1000);
        expect(document.querySelector('[data-region="savebar"]')).not.toBeNull();
        choose('moodle/b:view', 0);
        expect(document.querySelector('[data-region="savebar"]')).toBeNull();
    });

    it('does not allow what the person could not allow', () => {
        expect(row('moodle/a:view').querySelector('[data-permission="1"]')).toBeEnabled();
        expect(row('moodle/b:view').querySelector('[data-permission="1"]')).toBeDisabled();
    });

    it('saves the changes and tells the page how many overrides there are', async() => {
        const saved = jest.fn();
        document.addEventListener(eventTypes.permissionsSaved, (event) => saved((event as CustomEvent).detail), {once: true});
        save.mockResolvedValue({changed: 1, overrides: [
            {capability: 'moodle/a:view', permission: -1},
            {capability: 'moodle/b:view', permission: -1000},
        ]});
        choose('moodle/b:view', -1000);
        await press('save');
        expect(save).toHaveBeenCalledWith(3, [{capability: 'moodle/b:view', permission: -1000}], false);
        expect(saved).toHaveBeenCalledWith({count: 2});
        expect(document.querySelector('[data-region="savebar"]')).toBeNull();
    });

    it('asks a second time before it lifts a restriction of the site', async() => {
        save.mockRejectedValueOnce(Object.assign(new Error('It lifts a restriction'), {errorcode: 'error_weakensite'}));
        save.mockResolvedValueOnce({changed: 1, overrides: []});
        choose('moodle/a:view', 1);
        await press('save');

        const dialog = await screen.findByRole('dialog');
        const confirm = dialog.querySelector('[data-action="save"]') as HTMLButtonElement;
        expect(within(dialog).getByText('It lifts a restriction')).toBeInTheDocument();
        expect(confirm).toBeDisabled();
        fireEvent.click(within(dialog).getByRole('checkbox'));
        await act(async() => {
            fireEvent.click(confirm);
        });
        expect(save).toHaveBeenLastCalledWith(3, [{capability: 'moodle/a:view', permission: 1}], true);
    });

    it('says that the lists do not restrict a site administrator, only for one', async() => {
        expect(document.querySelector('[data-region="admintarget"]')).toBeNull();
        await mount(<PermissionEditor icons={{}} delegationid={3} site={false} targetisadmin={true} />);
        expect(document.querySelector('[data-region="admintarget"]')).toHaveTextContent('admin_target_warning');
    });

    it('shows the Prohibit of the site beside a permission it wins over, and no other', async() => {
        const siteof = (name: string) => row(name).querySelector('.text-bg-secondary');
        jest.mocked(getPermissions).mockResolvedValue({
            capabilities: [capability('moodle/c:view', 'View C'), capability('moodle/d:view', 'View D')],
            overrides: [{capability: 'moodle/c:view', permission: 1}, {capability: 'moodle/d:view', permission: 1}],
            site: [{capability: 'moodle/c:view', permission: -1000}, {capability: 'moodle/d:view', permission: -1}],
            canedit: true,
        });
        await mount(<PermissionEditor icons={{}} delegationid={4} site={false} targetisadmin={false} />);
        expect(siteof('moodle/c:view')).not.toBeNull();
        expect(siteof('moodle/d:view')).toBeNull();
    });
});
