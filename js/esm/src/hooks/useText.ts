/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The texts of the screens.
 *
 * @module     local_delegateaccount/hooks/useText
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {use} from 'react';
import {loadTexts} from '../common/strings';
import type {Text} from '../common/strings';

/**
 * The function that looks a text up. The first component that asks for it waits, inside Screen, until the texts are
 * read.
 *
 * @returns The function.
 */
export default function useText(): Text {
    return use(loadTexts());
}
