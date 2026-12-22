/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The tabs of the management page: the people who may use delegated accounts, the ones who lost the permission and
 * every delegation. Each tab puts its list in the page without loading it again, and only the list of the open tab
 * lives in the page, so the lists never read the filters of one another from the address.
 *
 * @module     local_delegateaccount/ManageTabs
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useState} from 'react';
import type {MouseEvent} from 'react';
import DelegationList from './DelegationList';
import PeopleList from './PeopleList';
import type {ManageTab, ManageTabsProps} from './types';

/** What the lists keep in the address: the list of the tab that is left takes it with it. */
const LIST_STATE = ['search', 'status', 'sort', 'direction', 'page', 'perpage'];

/**
 * The address of the page with another tab open.
 *
 * @param current The address now.
 * @param tab The tab.
 * @returns The address.
 */
export const tabAddress = (current: string, tab: ManageTab): URL => {
    const url = new URL(current);
    LIST_STATE.forEach((name) => url.searchParams.delete(name));
    const key = new URL(tab.url, current).searchParams.get('tab');
    if (key === null) {
        url.searchParams.delete('tab');
    } else {
        url.searchParams.set('tab', key);
    }
    return url;
};

/**
 * The tabs.
 *
 * @param props The tabs.
 * @param props.label What the tabs are of.
 * @param props.tabs The tabs, with what the list of each one starts from.
 * @param props.icons The icons of the lists.
 * @returns The tabs and the list of the open one.
 */
export default function ManageTabs({label, tabs, icons}: ManageTabsProps) {
    const [open, setOpen] = useState(tabs.find(({active}) => active) ?? tabs[0]);
    const change = (event: MouseEvent, tab: ManageTab): void => {
        event.preventDefault();
        if (tab !== open) {
            window.history.replaceState(window.history.state, '', tabAddress(window.location.href, tab));
            setOpen(tab);
        }
    };
    return <>
        <nav aria-label={label}>
            <ul className="nav nav-tabs" role="tablist">
                {tabs.map((tab) => <li key={tab.key} className="nav-item" role="presentation">
                    <a className={`nav-link${tab === open ? ' active' : ''}`} href={tab.url} role="tab" data-action="open-tab"
                        data-tab={tab.key} aria-controls="local-delegateaccount-tabpanel" aria-selected={tab === open}
                        onClick={(event) => change(event, tab)}><span>{tab.label}</span></a>
                </li>)}
            </ul>
        </nav>
        <div key={open.key} id="local-delegateaccount-tabpanel" className="d-grid gap-3" role="tabpanel" data-region="tabpanel">
            <p className="text-muted mb-0">
                {open.description} <span dangerouslySetInnerHTML={{__html: open.helpicon}} />
            </p>
            {open.people && <PeopleList icons={icons} {...open.people} />}
            {open.delegations && <DelegationList icons={icons} {...open.delegations} />}
        </div>
    </>;
}
