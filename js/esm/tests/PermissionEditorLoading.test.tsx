/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Tests of the permission editor while its texts are read: the skeleton the page drew is shown, and the permissions do not
 * wait for the texts.
 *
 * @module     local_delegateaccount/tests/PermissionEditorLoading
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {act} from '@testing-library/react';
import {loadTexts} from '../src/common/strings';
import type {Text} from '../src/common/strings';
import PermissionEditor from '../src/PermissionEditor';
import {getPermissions} from '../src/repository';
import {mount} from './fixtures';

jest.mock('../src/repository');
jest.mock('../src/common/strings', () => ({...jest.requireActual('../src/common/strings'), loadTexts: jest.fn()}));

/** A skeleton, as the page draws it. */
const SKELETON = '<div data-region="skeleton" aria-hidden="true"><span class="placeholder"></span></div>';

describe('PermissionEditor while its texts are read', () => {
    it('shows its skeleton and has already asked for the permissions', async() => {
        let read: (text: Text) => void = () => undefined;
        const texts = new Promise<Text>((resolve) => {
            read = resolve;
        });
        jest.mocked(loadTexts).mockReturnValue(texts);
        jest.mocked(getPermissions).mockResolvedValue({capabilities: [], overrides: [], site: [], canedit: true});

        await mount(<PermissionEditor icons={{}} delegationid={3} site={false} targetisadmin={false} placeholder={SKELETON} />);
        expect(document.querySelector('[data-region="skeleton"] .placeholder')).not.toBeNull();
        expect(document.querySelector('[data-region="permission-editor"]')).toBeNull();
        expect(getPermissions).toHaveBeenCalledWith(3);

        await act(async() => {
            read((name) => name);
            await texts;
        });
        expect(document.querySelector('[data-region="permission-editor"]')).not.toBeNull();
        expect(document.querySelector('[data-region="skeleton"]')).toBeNull();
        expect(getPermissions).toHaveBeenCalledTimes(1);
    });
});
