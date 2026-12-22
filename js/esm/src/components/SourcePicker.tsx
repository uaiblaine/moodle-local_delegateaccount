/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The list of delegations to copy session permissions from: it shows delegations from the start and searches them as
 * one types.
 *
 * @module     local_delegateaccount/components/SourcePicker
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useEffect, useState} from 'react';
import Pending from '@moodle/lms/core/pending';
import ChoiceList from './ChoiceList';
import {describeError} from '../common/feedback';
import useDebounced from '../hooks/useDebounced';
import useText from '../hooks/useText';
import {getDelegationList} from '../repository';
import type {DelegationRow} from '../types';

/** Milliseconds without typing before a search runs. */
const SEARCH_DELAY = 300;

/** How many delegations are offered at once; typing narrows them. */
const SOURCES = 30;

/**
 * The list.
 *
 * @param props The list.
 * @param props.chosen The delegation chosen, or zero.
 * @param props.exclude The delegation that cannot be chosen, or zero.
 * @param props.onChoose Called with the delegation chosen.
 * @returns The list.
 */
export default function SourcePicker({chosen, exclude = 0, onChoose}: {
    chosen: number;
    exclude?: number;
    onChoose: (delegation: DelegationRow) => void;
}) {
    const text = useText();
    const [search, setSearch] = useState('');
    const typed = useDebounced(search.trim(), SEARCH_DELAY);
    const [rows, setRows] = useState<DelegationRow[]>([]);
    const [error, setError] = useState('');
    useEffect(() => {
        let current = true;
        const pending = new Pending('local_delegateaccount/SourcePicker:search');
        getDelegationList({realuserid: 0, status: '', search: typed}, {sort: 'account', page: 0, perpage: SOURCES}).then((page) => {
            if (current) {
                setRows(page.rows.filter(({id}) => id !== exclude));
                setError('');
            }
            return page;
        }).catch((failure: unknown) => {
            if (current) {
                setRows([]);
                setError(describeError(failure));
            }
        }).finally(() => pending.resolve());
        return () => {
            current = false;
        };
    }, [typed, exclude]);
    return <ChoiceList region="sourceresults" label={text('bulk_copy_source')} placeholder={text('search_delegations')}
        search={search}
        onSearch={setSearch} empty={error || text('empty_search_title')} choices={rows.map((row) => ({
            key: String(row.id),
            title: row.label,
            detail: `${row.statuslabel} · ${row.overrideslabel}`,
            selected: row.id === chosen,
        }))} onChoose={(key) => {
            const row = rows.find(({id}) => id === Number(key));
            if (row) {
                onChoose(row);
            }
        }} />;
}
