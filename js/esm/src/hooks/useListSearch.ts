/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The search of a list, which answers as one types.
 *
 * @module     local_delegateaccount/hooks/useListSearch
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useEffect, useState} from 'react';
import useDebounced from './useDebounced';
import type {ListState} from './useList';

/** Milliseconds without typing before a search runs. */
const SEARCH_DELAY = 300;

/**
 * What is typed in the search of a list. The list loads once the person stops typing.
 *
 * @param initial What the address says.
 * @param update Changes the state of the list.
 * @returns What is typed, and how to change it.
 */
export default function useListSearch(initial: string, update: (changes: ListState) => void): [string, (search: string) => void] {
    const [search, setSearch] = useState(initial);
    const typed = useDebounced(search.trim(), SEARCH_DELAY);
    useEffect(() => update({search: typed}), [typed, update]);
    return [search, setSearch];
}
