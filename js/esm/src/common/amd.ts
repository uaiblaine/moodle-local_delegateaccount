/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * Loads the modules of Moodle that are still AMD.
 *
 * @module     local_delegateaccount/common/amd
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {requireAsync} from '@moodle/lms/core/amd';

/**
 * What an AMD module exports, whichever way it was written: its default export, or all of it when there is none.
 *
 * @param id Name of the module.
 * @returns What it exports.
 */
export const loadAmd = async<T>(id: string): Promise<T> => {
    const module = await requireAsync<T | {default: T}>(id);
    return typeof module === 'object' && module !== null && 'default' in module ? (module as {default: T}).default : module as T;
};
