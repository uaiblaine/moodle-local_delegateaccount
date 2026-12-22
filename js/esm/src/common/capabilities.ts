/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The four permissions an override can set, and the search of the capabilities of the site.
 *
 * @module     local_delegateaccount/common/capabilities
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import type {Capability, Override} from '../types';
import type {TextName} from './strings';

/** One of the permissions: its value, the name of its text and the role of its colour. */
export interface Permission {
    value: number;
    key: TextName;
    tone: 'secondary' | 'success' | 'warning' | 'danger';
}

/** Not set: the override is removed. */
export const INHERIT = 0;
/** Allow. */
export const ALLOW = 1;
/** Prevent. */
export const PREVENT = -1;
/** Prohibit. */
export const PROHIBIT = -1000;

/** The permissions in the order they are offered, with the name of the text of each. */
export const PERMISSIONS: Permission[] = [
    {value: INHERIT, key: 'perm_notset', tone: 'secondary'},
    {value: ALLOW, key: 'permissionallow', tone: 'success'},
    {value: PREVENT, key: 'perm_prevent', tone: 'warning'},
    {value: PROHIBIT, key: 'permissionprohibit', tone: 'danger'},
];

/**
 * Split a search into words, in lower case.
 *
 * @param text What was typed.
 * @returns The words.
 */
export const words = (text: string): string[] => text.toLowerCase().split(/\s+/).filter(Boolean);

const haystacks = new WeakMap<Capability, string>();

/**
 * Whether a capability matches what was typed: every word must be in its readable name, its technical name or its component.
 *
 * @param capability The capability.
 * @param typed The words typed.
 * @returns Whether it matches.
 */
export const matches = (capability: Capability, typed: string[]): boolean => {
    if (!typed.length) {
        return true;
    }
    let haystack = haystacks.get(capability);
    if (haystack === undefined) {
        haystack = `${capability.label} ${capability.name} ${capability.componentlabel}`.toLowerCase();
        haystacks.set(capability, haystack);
    }
    return typed.every((word) => (haystack as string).includes(word));
};

/**
 * Turn a list of overrides into a map.
 *
 * @param overrides The overrides.
 * @returns Permission by capability.
 */
export const toMap = (overrides: Override[]): Map<string, number> =>
    new Map(overrides.map(({capability, permission}) => [capability, permission]));

/** What the menu of the permission narrows to: the overrides, one permission, the capabilities with risks, or nothing. */
export type CapabilityFilter = '' | 'overridden' | '1' | '-1' | '-1000' | 'risky';

/**
 * Whether a capability passes a choice of the menu of the permission.
 *
 * @param capability The capability.
 * @param permission Its permission now.
 * @param filter The choice.
 * @returns Whether it passes.
 */
export const passes = (capability: Capability, permission: number, filter: CapabilityFilter): boolean => {
    switch (filter) {
        case '':
            return true;
        case 'overridden':
            return permission !== INHERIT;
        case 'risky':
            return capability.risks.length > 0;
        default:
            return permission === Number(filter);
    }
};

/**
 * What changed from the overrides that are saved, as the web services take it.
 *
 * @param saved The overrides that are saved.
 * @param current The permissions now.
 * @returns The changes; permission 0 removes an override.
 */
export const changesBetween = (saved: Map<string, number>, current: Map<string, number>): Override[] =>
    Array.from(new Set([...saved.keys(), ...current.keys()]))
        .map((capability) => ({capability, permission: current.get(capability) ?? INHERIT}))
        .filter(({capability, permission}) => permission !== (saved.get(capability) ?? INHERIT));
