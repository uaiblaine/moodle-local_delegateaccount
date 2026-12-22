/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The picture of a person.
 *
 * @module     local_delegateaccount/components/Avatar
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import type {Person} from '../types';

/**
 * The picture of a person or, when there is none, their initials, as Moodle draws them.
 *
 * @param props The picture.
 * @param props.user The person.
 * @param props.size Pixels of each side.
 * @returns The picture.
 */
export default function Avatar({user, size = 35}: {user: Person; size?: number}) {
    return user.hasimage
        ? <img src={user.imageurl} className="userpicture" width={size} height={size} alt="" />
        : <span className={`userinitials size-${size}`} aria-hidden="true">{user.initials}</span>;
}
