/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * An event of the document, heard while a component is on the page.
 *
 * @module     local_delegateaccount/hooks/useDocumentEvent
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useEffect, useRef} from 'react';

/**
 * Hear an event of the document.
 *
 * @param name Name of the event.
 * @param listener What to do; it always sees the last state of its component.
 */
export default function useDocumentEvent(name: string, listener: (event: Event) => void): void {
    const latest = useRef(listener);
    useEffect(() => {
        latest.current = listener;
    });
    useEffect(() => {
        const hear = (event: Event): void => latest.current(event);
        document.addEventListener(name, hear);
        return () => document.removeEventListener(name, hear);
    }, [name]);
}
