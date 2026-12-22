/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * A Moodle icon. The theme decides how its icons are drawn and only the server can ask it, so each icon comes drawn
 * from there and is written here as an element, without a wrapper that would change how it is laid out.
 *
 * @module     local_delegateaccount/components/Icon
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {createContext, createElement, useContext, useMemo} from 'react';
import type {ReactElement} from 'react';
import type {IconMap} from '../types';

/** The icons of the screen, by their id. */
export const Icons = createContext<IconMap>({});

/**
 * The icon the server drew, as an element.
 *
 * @param html HTML of the icon.
 * @returns The element, or nothing when there is no icon.
 */
const parse = (html: string): ReactElement | null => {
    const template = document.createElement('template');
    template.innerHTML = html;
    const icon = template.content.firstElementChild;
    if (!icon) {
        return null;
    }
    return createElement(icon.localName, {
        className: icon.className,
        'aria-hidden': true,
        ...(icon instanceof HTMLImageElement ? {src: icon.src, alt: ''} : {}),
        ...(icon.innerHTML ? {dangerouslySetInnerHTML: {__html: icon.innerHTML}} : {}),
    });
};

/**
 * The icon.
 *
 * @param props The icon.
 * @param props.name Id of the icon, for example t/edit.
 * @returns The icon.
 */
export default function Icon({name}: {name: string}) {
    const html = useContext(Icons)[name] ?? '';
    return useMemo(() => parse(html), [html]);
}
