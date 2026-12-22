/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The events the screens of the plugin tell one another: what they list changed, or session permissions were saved.
 *
 * @module     local_delegateaccount/common/events
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
/** The names of the events, dispatched on the document. */
export const eventTypes = {
    delegationsChanged: 'local_delegateaccount/delegationsChanged',
    permissionsSaved: 'local_delegateaccount/permissionsSaved',
} as const;

/** What the event of the saved permissions carries: how many overrides there are now. */
export interface PermissionsSaved {
    count: number;
}

/** Tell the lists of the page that a delegation was created. */
export const notifyDelegationsChanged = (): void => {
    document.dispatchEvent(new CustomEvent(eventTypes.delegationsChanged));
};

/**
 * Tell the page that the session permissions of its delegation were saved.
 *
 * @param count How many overrides there are now.
 */
export const notifyPermissionsSaved = (count: number): void => {
    document.dispatchEvent(new CustomEvent<PermissionsSaved>(eventTypes.permissionsSaved, {detail: {count}}));
};
