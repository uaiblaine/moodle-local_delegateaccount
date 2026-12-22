/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The segmented control that chooses the permission of a capability: a radio group, which the arrow keys move through.
 *
 * @module     local_delegateaccount/components/PermissionOptions
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {useRef} from 'react';
import type {KeyboardEvent} from 'react';
import type {Permission} from '../common/capabilities';

/** One permission that can be chosen. */
export interface PermissionOption extends Pick<Permission, 'value' | 'tone'> {
    label: string;
    disabled?: boolean;
    /** Why it cannot be chosen. */
    hint?: string;
}

/** Where each arrow moves, as in any radio group. */
const STEPS: Record<string, number> = {ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1};

/**
 * The control.
 *
 * @param props The control.
 * @param props.label What the permission is for.
 * @param props.options The permissions.
 * @param props.value The one chosen.
 * @param props.onChange Called with the one chosen.
 * @returns The control.
 */
export default function PermissionOptions({label, options, value, onChange}: {
    label: string;
    options: PermissionOption[];
    value: number;
    onChange: (value: number) => void;
}) {
    const group = useRef<HTMLSpanElement>(null);
    const move = (event: KeyboardEvent): void => {
        const step = STEPS[event.key];
        if (!step) {
            return;
        }
        event.preventDefault();
        const enabled = options.filter(({disabled}) => !disabled);
        const at = enabled.findIndex((option) => option.value === value);
        const next = enabled[(at + step + enabled.length) % enabled.length];
        if (next) {
            group.current?.querySelector<HTMLElement>(`[data-permission="${next.value}"]`)?.focus();
            onChange(next.value);
        }
    };
    return <span ref={group} className="btn-group" role="radiogroup" aria-label={label} onKeyDown={move}>
        {options.map((option) => {
            const checked = option.value === value;
            return <button key={option.value} type="button" role="radio" data-permission={option.value} data-tone={option.tone}
                className={`btn btn-sm btn-outline-${checked ? `${option.tone} active` : 'secondary'}`} aria-checked={checked}
                tabIndex={checked ? 0 : -1} disabled={option.disabled} title={option.hint}
                onClick={() => onChange(option.value)}>{option.label}</button>;
        })}
    </span>;
}
