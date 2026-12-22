/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A person in a row.
 *
 * @module     local_delegateaccount/components/Person
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import Avatar from './Avatar';
import type {Person as PersonData} from '../types';

/**
 * A person: their picture, their name, as a link when there is one, and their email under it.
 *
 * @param props The person.
 * @param props.user The person.
 * @param props.size Pixels of each side of the picture.
 * @returns The person.
 */
export default function Person({user, size}: {user: PersonData; size?: number}) {
    const {fullname, email, url, linklabel} = user;
    return <span className="d-flex align-items-center gap-3">
        <Avatar user={user} size={size} />
        <span className="d-flex flex-column">
            {url
                ? <a className="fw-bold text-truncate" href={url} title={linklabel || fullname}>{fullname}</a>
                : <span className="fw-bold text-truncate" title={fullname}>{fullname}</span>}
            {email && <span className="small fw-normal text-muted text-truncate" title={email}>{email}</span>}
        </span>
    </span>;
}
