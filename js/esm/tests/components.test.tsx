/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Tests of the shared components: the menus, the permission choice, the pager and the badge of the overrides.
 *
 * @module     local_delegateaccount/tests/components
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {act, fireEvent, render, screen} from '@testing-library/react';
import OverridesBadge from '../src/OverridesBadge';
import {isShown} from '../src/MessageChooser';
import {notifyPermissionsSaved} from '../src/common/events';
import Icon, {Icons} from '../src/components/Icon';
import ListBox from '../src/components/ListBox';
import {narrow} from '../src/components/OptionList';
import Pager from '../src/components/Pager';
import PermissionOptions from '../src/components/PermissionOptions';
import Screen from '../src/components/Screen';
import StatusMenu from '../src/components/StatusMenu';
import {mount} from './fixtures';

describe('StatusMenu', () => {
    const statuses = [{key: 'active', label: 'Active'}, {key: 'scheduled', label: 'Scheduled'}, {key: 'revoked', label: 'Revoked'}];

    it('adds and takes away statuses, in the order of the menu', async() => {
        const onChange = jest.fn();
        await mount(<Screen icons={{}}><StatusMenu statuses={statuses} chosen="revoked" onChange={onChange} /></Screen>);
        fireEvent.click(document.querySelector('[data-action="toggle-menu"]') as HTMLElement);
        fireEvent.click(screen.getByRole('checkbox', {name: /Active/}));
        expect(onChange).toHaveBeenLastCalledWith('active,revoked');
        fireEvent.click(screen.getByRole('checkbox', {name: /Revoked/}));
        expect(onChange).toHaveBeenLastCalledWith('');
    });

    it('closes with Escape and gives the focus back', async() => {
        await mount(<Screen icons={{}}><StatusMenu statuses={statuses} chosen="" onChange={jest.fn()} /></Screen>);
        const button = document.querySelector('[data-action="toggle-menu"]') as HTMLElement;
        fireEvent.click(button);
        expect(button).toHaveAttribute('aria-expanded', 'true');
        fireEvent.keyDown(document.body, {key: 'Escape'});
        expect(button).toHaveAttribute('aria-expanded', 'false');
        expect(button).toHaveFocus();
    });
});

describe('OptionList', () => {
    it('finds the options whatever their accents and the order of the words', () => {
        const options = [{value: '1', label: 'Método de matrícula'}, {value: '2', label: 'Informe'}];
        expect(narrow(options, 'matricula metodo')).toEqual([options[0]]);
        expect(narrow(options, '')).toEqual(options);
    });
});

describe('PermissionOptions', () => {
    it('is moved through with the arrows, past the ones that cannot be chosen', () => {
        const onChange = jest.fn();
        render(<PermissionOptions label="View A" value={0} onChange={onChange} options={[
            {value: 0, label: 'Not set', tone: 'secondary'},
            {value: 1, label: 'Allow', tone: 'success', disabled: true},
            {value: -1, label: 'Prevent', tone: 'warning'},
        ]} />);
        fireEvent.keyDown(screen.getByRole('radio', {name: 'Not set'}), {key: 'ArrowRight'});
        expect(onChange).toHaveBeenLastCalledWith(-1);
        expect(screen.getByRole('radio', {name: 'Prevent'})).toHaveFocus();
        expect(screen.getByRole('radio', {name: 'Not set'})).toHaveAttribute('aria-checked', 'true');
    });
});

describe('ListBox', () => {
    const measure = async(top: number, bottom: number, card: number): Promise<string> => {
        jest.spyOn(HTMLElement.prototype, 'offsetParent', 'get').mockReturnValue(document.body);
        jest.spyOn(Element.prototype, 'getBoundingClientRect').mockImplementation(function(this: Element) {
            return {top, bottom: this.classList.contains('card') ? card : bottom} as DOMRect;
        });
        await mount(<Screen icons={{}}><div className="card">
            <ListBox busy={false} error={null} onRetry={jest.fn()} isEmpty={false} empty={{icon: '', title: '', message: ''}}>
                <p>Rows</p>
            </ListBox>
        </div></Screen>);
        const height = (document.querySelector('[data-region="tablewrap"]') as HTMLElement).style.getPropertyValue('--dd-table-h');
        jest.restoreAllMocks();
        return height;
    };

    it('takes what the window leaves it, less the pager', async() => {
        window.innerHeight = 900;
        expect(await measure(300, 700, 750)).toBe('526px');
    });

    it('is never shorter than 18rem', async() => {
        window.innerHeight = 500;
        expect(await measure(300, 700, 750)).toBe('288px');
    });
});

describe('Pager', () => {
    it('only moves to the pages there are', async() => {
        const onChange = jest.fn();
        await mount(<Screen icons={{}}><Pager page={0} perpage={12} total={30} onChange={onChange} /></Screen>);
        const button = (action: string) => document.querySelector(`[data-action="${action}"]`) as HTMLButtonElement;
        expect(button('first')).toBeDisabled();
        expect(button('prev')).toBeDisabled();
        fireEvent.click(button('next'));
        expect(onChange).toHaveBeenLastCalledWith({page: 1});
        fireEvent.click(button('last'));
        expect(onChange).toHaveBeenLastCalledWith({page: 2});
    });
});

describe('Icon', () => {
    it('draws the icon of the theme without a box around it', () => {
        const {container} = render(<Icons value={{'t/add': '<i class="icon fa fa-plus" title=""></i>'}}>
            <Icon name="t/add" /><Icon name="t/unknown" />
        </Icons>);
        expect(container.childElementCount).toBe(1);
        expect(container.firstElementChild).toHaveClass('icon', 'fa-plus');
        expect(container.firstElementChild).toHaveAttribute('aria-hidden', 'true');
    });
});

describe('OverridesBadge', () => {
    it('follows what is saved in the page and goes away with the last override', () => {
        const {container} = render(<OverridesBadge count={2} />);
        expect(container).toHaveTextContent('2');
        act(() => notifyPermissionsSaved(5));
        expect(container).toHaveTextContent('5');
        act(() => notifyPermissionsSaved(0));
        expect(container).toBeEmptyDOMElement();
    });
});

describe('MessageChooser', () => {
    it('shows the subject and the message of the action, the recipient and the language chosen', () => {
        expect(isShown('admin-notificationsubject_granted_target_en', 'granted_target', 'en')).toBe(true);
        expect(isShown('admin-notificationtemplate_granted_target_pt_br', 'granted_target', 'pt_br')).toBe(true);
        expect(isShown('admin-notificationtemplate_granted_target_en', 'revoked_target', 'en')).toBe(false);
        expect(isShown('admin-notificationpolicy', 'granted_target', 'en')).toBeNull();
    });

    it('hides every message when the site never notifies', () => {
        expect(isShown('admin-notificationsubject_granted_target_en', 'granted_target', 'en', 'never')).toBe(false);
    });
});
