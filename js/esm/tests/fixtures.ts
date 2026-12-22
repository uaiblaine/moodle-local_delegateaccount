/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * What the tests of the components share: rows with the fields the web services send, and the component mounted.
 *
 * @module     local_delegateaccount/tests/fixtures
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {act, render} from '@testing-library/react';
import type {RenderResult} from '@testing-library/react';
import type {ReactElement} from 'react';
import type {Capability, DelegationRow, Person} from '../src/types';

// The browser of the tests draws nothing, so it has no observer of sizes.
globalThis.ResizeObserver = class {
    observe(): void {}
    unobserve(): void {}
    disconnect(): void {}
};

/**
 * The text the components get for a string of the plugin, which no test resolves.
 *
 * @param name Name of the string.
 * @returns The text.
 */
export const text = (name: string): string => `[${name}, local_delegateaccount]`;

/**
 * Mount a component and wait for its texts.
 *
 * @param element The component.
 * @returns What the testing library returns.
 */
export const mount = async(element: ReactElement): Promise<RenderResult> => {
    let result: RenderResult | undefined;
    await act(async() => {
        result = render(element);
    });
    return result as RenderResult;
};

/**
 * A person.
 *
 * @param id Their identifier.
 * @param fullname Their name.
 * @returns The person.
 */
export const person = (id: number, fullname: string): Person => ({
    id,
    fullname,
    email: `person${id}@example.com`,
    hasimage: false,
    imageurl: '',
    initials: fullname.charAt(0),
    profileurl: `https://example.com/user/profile.php?id=${id}`,
    url: `https://example.com/user/profile.php?id=${id}`,
    linklabel: fullname,
});

/**
 * A delegation.
 *
 * @param id Its identifier.
 * @param account Name of the delegated account.
 * @returns The delegation.
 */
export const delegation = (id: number, account: string): DelegationRow => ({
    id,
    realuser: person(1, 'Jane Doe'),
    delegateduser: person(id + 100, account),
    status: 'active',
    statuslabel: 'Active',
    statustone: 'success',
    timestart: 1,
    start: '1/11/26, 10:00',
    timeend: 0,
    end: 'No end date',
    lastaccess: 'Never',
    hasaccess: false,
    overrides: 0,
    overrideslabel: '',
    detailsurl: 'https://example.com/details',
    permissionsurl: 'https://example.com/permissions',
    activityurl: 'https://example.com/activity',
    canupdate: true,
    canrevoke: true,
    canviewactivity: true,
    selectable: true,
    label: `Jane Doe as ${account}`,
});

/**
 * A capability.
 *
 * @param name Its name.
 * @param label What it allows.
 * @param others Its other fields.
 * @returns The capability.
 */
export const capability = (name: string, label: string, others: Partial<Capability> = {}): Capability => ({
    name,
    label,
    component: 'core',
    componentlabel: 'System',
    risks: [],
    canallow: true,
    ...others,
});
