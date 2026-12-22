/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * What every screen of the plugin needs around it: its icons, and its skeleton while its texts are read.
 *
 * @module     local_delegateaccount/components/Screen
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {Suspense, useEffect} from 'react';
import type {CSSProperties, ReactNode} from 'react';
import {installTips} from '../common/tips';
import {Icons} from './Icon';
import type {IconMap} from '../types';

/** The skeleton takes no box of its own, so it lays out as it did inside the element of the page. */
const CONTENTS: CSSProperties = {display: 'contents'};

/**
 * The surroundings of a screen.
 *
 * @param props The screen.
 * @param props.icons The icons of the screen.
 * @param props.placeholder The skeleton the page drew in its place, shown again while the texts are read.
 * @param props.children The screen.
 * @returns The screen.
 */
export default function Screen({icons, placeholder = '', children}: {
    icons: IconMap;
    placeholder?: string;
    children: ReactNode;
}) {
    useEffect(installTips, []);
    // The skeleton comes from a template of the plugin, drawn by the server.
    const fallback = placeholder ? <div style={CONTENTS} dangerouslySetInnerHTML={{__html: placeholder}} /> : null;
    return <Icons value={icons}>
        <Suspense fallback={fallback}>{children}</Suspense>
    </Icons>;
}
