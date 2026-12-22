/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The events the screens of the plugin tell one another: what they list changed, or session permissions were saved.
 *
 * @module     local_delegateaccount/common/events
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const e={delegationsChanged:"local_delegateaccount/delegationsChanged",permissionsSaved:"local_delegateaccount/permissionsSaved"},s=()=>{document.dispatchEvent(new CustomEvent(e.delegationsChanged))},t=n=>{document.dispatchEvent(new CustomEvent(e.permissionsSaved,{detail:{count:n}}))};export{e as eventTypes,s as notifyDelegationsChanged,t as notifyPermissionsSaved};
