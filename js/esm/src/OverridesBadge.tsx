/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * How many session permissions a delegation overrides, in its tab. It changes when they are saved in the page.
 *
 * @module     local_delegateaccount/OverridesBadge
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useState} from 'react';
import {eventTypes} from './common/events';
import type {PermissionsSaved} from './common/events';
import useDocumentEvent from './hooks/useDocumentEvent';
import type {OverridesBadgeProps} from './types';

/**
 * The badge.
 *
 * @param props The badge.
 * @param props.count How many there are when the page is drawn.
 * @returns The badge, or nothing when there is none.
 */
export default function OverridesBadge({count}: OverridesBadgeProps) {
    const [current, setCurrent] = useState(count);
    useDocumentEvent(eventTypes.permissionsSaved, (event) => setCurrent((event as CustomEvent<PermissionsSaved>).detail.count));
    return current > 0 ? <span className="badge rounded-pill text-bg-secondary" data-region="tab-count">{current}</span> : null;
}
