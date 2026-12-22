/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The types the screens of the plugin share: what the web services return and what the server gives each component.
 *
 * @module     local_delegateaccount/types
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** A person, with what is needed to draw their picture or initials. */
export interface Person {
    id: number;
    fullname: string;
    email: string;
    hasimage: boolean;
    imageurl: string;
    initials: string;
    profileurl: string;
    url: string;
    linklabel: string;
}

/** How many rows of a list are in each status. */
export type Counts = Record<string, number>;

/** One row of the people of the management page. */
export interface PersonRow {
    user: Person;
    activecount: number;
    scheduledcount: number;
    /** The first accounts the person is using now, with the size of their pictures. */
    accounts: Array<Person & {size: number}>;
    /** How many more accounts the person is using now. */
    moreaccounts: number;
    /** What the link to every account of the person says. */
    morelabel: string;
    /** The next end or start of a delegation of the person: kind is empty when none is planned. */
    next: {kind: string; label: string; relative: string; tone: string};
    url: string;
    cancreate: boolean;
    openlabel: string;
    addlabel: string;
}

/** One row of a list of delegations. */
export interface DelegationRow {
    id: number;
    realuser: Person;
    delegateduser: Person;
    status: string;
    statuslabel: string;
    statustone: string;
    timestart: number;
    start: string;
    timeend: number;
    end: string;
    lastaccess: string;
    hasaccess: boolean;
    overrides: number;
    overrideslabel: string;
    detailsurl: string;
    permissionsurl: string;
    activityurl: string;
    canupdate: boolean;
    canrevoke: boolean;
    canviewactivity: boolean;
    selectable: boolean;
    label: string;
}

/** One row of the activity of a delegation. */
export interface ActivityRow {
    id: number;
    time: string;
    eventname: string;
    eventurl: string;
    description: string;
    component: string;
    contextname: string;
    contexturl: string;
    relateduser: string;
    ip: string;
    origin: string;
}

/** One account a person may open. */
export interface AccountRow {
    user: Person;
    delegationid: number;
    start: string;
    end: string;
    hasend: boolean;
    loginurl: string;
    loginlabel: string;
}

/** One page of a list. */
export interface Page<Row> {
    total: number;
    counts?: Counts;
    haslog?: boolean;
    rows: Row[];
}

/** The filters that choose delegations. */
export interface Filters {
    realuserid: number;
    status: string;
    search: string;
}

/** The delegations an action reaches: the ones chosen, or every one that matches the filters. */
export interface Selection {
    delegationids: number[];
    all: boolean;
    filters: Filters;
}

/** One capability of the site. */
export interface Capability {
    name: string;
    label: string;
    component: string;
    componentlabel: string;
    risks: string[];
    canallow: boolean;
}

/** One override: a capability and its permission. */
export interface Override {
    capability: string;
    permission: number;
}

/** What the permission editor reads. */
export interface Permissions {
    capabilities: Capability[];
    overrides: Override[];
    site: Override[];
    canedit: boolean;
}

/** The icons of Moodle by their id, as the theme draws them. */
export type IconMap = Record<string, string>;

/** What every component that draws something gets. */
export interface BaseProps {
    icons: IconMap;
    /** The skeleton the page drew in the place of the component, shown again while it reads its texts. */
    placeholder?: string;
}

export interface PeopleListProps extends BaseProps {
    scope: string;
    initial?: Page<PersonRow> | null;
}

export interface DelegationListProps extends BaseProps {
    realuserid: number;
    status: string;
    canbulk: boolean;
    canupdate: boolean;
    canrevoke: boolean;
    canpermissions: boolean;
    initial?: Page<DelegationRow> | null;
}

/** One tab of the management page, with what its list starts from. */
export interface ManageTab {
    key: string;
    label: string;
    url: string;
    active: boolean;
    description: string;
    /** The help icon of the tab, as Moodle draws it, or empty. */
    helpicon: string;
    people: Omit<PeopleListProps, 'icons'> | null;
    delegations: Omit<DelegationListProps, 'icons'> | null;
}

export interface ManageTabsProps extends BaseProps {
    label: string;
    tabs: ManageTab[];
}

export interface ActivityListProps extends BaseProps {
    delegationid: number;
    mindate: string;
    maxdate: string;
}

export interface MyAccountsProps extends BaseProps {
    initial: Page<AccountRow>;
}

export interface PermissionEditorProps extends BaseProps {
    delegationid: number;
    site: boolean;
    /** Whether the delegated account is a site administrator, whom the lists do not restrict. */
    targetisadmin: boolean;
}

export interface CreateButtonProps extends BaseProps {
    realuserid: number;
}

export interface DelegationActionsProps extends BaseProps {
    delegationid: number;
    realuserid: number;
    canupdate: boolean;
    canrevoke: boolean;
    activityurl: string;
}

export interface OverridesBadgeProps {
    count: number;
}

export type UserMenuProps = Record<string, never>;

/** A user that a picker of the forms offers. */
export interface UserOption {
    id: number;
    name: string;
    label?: string;
}
