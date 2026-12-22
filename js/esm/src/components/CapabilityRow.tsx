/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * One capability of the permission editor: its name, its technical name and risks, the permission of the site when
 * the delegation sets none or when the site prohibits it (a Prohibit of the site wins over the delegation), and the
 * control that chooses its permission.
 *
 * @module     local_delegateaccount/components/CapabilityRow
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import PermissionOptions from './PermissionOptions';
import {ALLOW, INHERIT, PERMISSIONS, PROHIBIT} from '../common/capabilities';
import type {TextName} from '../common/strings';
import useText from '../hooks/useText';
import type {Capability} from '../types';

/**
 * The capability.
 *
 * @param props The row.
 * @param props.capability The capability.
 * @param props.permission Its permission, with the changes that are not saved.
 * @param props.changed Whether it is not saved yet.
 * @param props.canedit Whether it can be changed.
 * @param props.sitepermission The permission the site gives it, if any.
 * @param props.onChange Called with the permission chosen.
 * @returns The row.
 */
export default function CapabilityRow({capability, permission, changed, canedit, sitepermission, onChange}: {
    capability: Capability;
    permission: number;
    changed: boolean;
    canedit: boolean;
    sitepermission?: number;
    onChange: (permission: number) => void;
}) {
    const text = useText();
    const {name, label, risks, canallow} = capability;
    const site = permission === INHERIT || sitepermission === PROHIBIT
        ? PERMISSIONS.find(({value}) => value !== INHERIT && value === sitepermission)
        : undefined;
    const options = PERMISSIONS.map(({value, key, tone}) => ({
        value,
        tone,
        label: text(key),
        // Allowing gives the capability to the session, so only who has it may allow it.
        disabled: !canedit || (value === ALLOW && !canallow && permission !== ALLOW),
        hint: value === ALLOW && !canallow ? text('cannotallow_hint') : undefined,
    }));
    return <li className={`list-group-item${changed ? ' list-group-item-primary' : ''}`} data-capability={name}>
        <span className="d-flex flex-column">
            <span className="fw-semibold">{label}</span>
            <span className="d-flex flex-wrap align-items-center gap-1 small text-muted">
                <span className="me-1">{name}</span>
                {risks.map((risk) => <span key={risk} className="badge badge-soft rounded-pill text-bg-warning">
                    {text(`core:risk${risk}short` as TextName)}
                </span>)}
                {site && <span className="badge badge-soft rounded-pill text-bg-secondary">
                    {text('perm_site_value', text(site.key))}
                </span>}
            </span>
        </span>
        <PermissionOptions label={text('perm_permission_for', label)} options={options} value={permission} onChange={onChange} />
    </li>;
}
