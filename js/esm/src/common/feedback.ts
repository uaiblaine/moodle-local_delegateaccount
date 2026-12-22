/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * What the screens say after an action: the toast of its result, and the words of a failure.
 *
 * @module     local_delegateaccount/common/feedback
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {loadAmd} from './amd';

/** The tone of a toast. */
export type Tone = 'success' | 'info' | 'warning' | 'danger';

interface ToastModule {
    add(message: string, options?: {type?: Tone; closeButton?: boolean}): Promise<unknown>;
}

/**
 * Show the result of an action in a toast.
 *
 * @param message What happened.
 * @param type Tone of the toast.
 * @returns Resolves when it is shown.
 */
export const toast = async(message: string, type: Tone = 'success'): Promise<void> => {
    const module = await loadAmd<ToastModule>('core/toast');
    await module.add(message, {type, closeButton: true});
};

/**
 * What a failed call says, whether it came as an error or as the object that the web service gives.
 *
 * @param error What the call failed with.
 * @returns The message.
 */
export const describeError = (error: unknown): string => {
    if (error !== null && typeof error === 'object' && 'message' in error) {
        return String(error.message);
    }
    return String(error);
};

/**
 * Whether a call failed because it would lift restrictions of the site and must be confirmed first.
 *
 * @param error What the call failed with.
 * @returns Whether the person has to confirm it.
 */
export const needsWeakenConfirmation = (error: unknown): boolean =>
    error !== null && typeof error === 'object' && 'errorcode' in error && error.errorcode === 'error_weakensite';
