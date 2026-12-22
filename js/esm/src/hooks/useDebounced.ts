/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A value that follows another one once it stops changing.
 *
 * @module     local_delegateaccount/hooks/useDebounced
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useEffect, useState} from 'react';

/**
 * A value that follows another one once it stops changing for a while.
 *
 * @param value The value.
 * @param delay Milliseconds without changes.
 * @returns The value, late.
 */
export default function useDebounced<T>(value: T, delay: number): T {
    const [late, setLate] = useState(value);
    useEffect(() => {
        const timer = window.setTimeout(() => setLate(value), delay);
        return () => window.clearTimeout(timer);
    }, [value, delay]);
    return late;
}
