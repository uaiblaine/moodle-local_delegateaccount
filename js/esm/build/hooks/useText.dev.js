var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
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
import { use } from "react";
import { loadTexts } from "../common/strings";
function useText() {
  return use(loadTexts());
}
__name(useText, "useText");
export {
  useText as default
};
//# sourceMappingURL=useText.dev.js.map
