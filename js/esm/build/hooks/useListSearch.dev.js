var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The search of a list, which answers as one types.
 *
 * @module     local_delegateaccount/hooks/useListSearch
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useState } from "react";
import useDebounced from "./useDebounced";
const SEARCH_DELAY = 300;
function useListSearch(initial, update) {
  const [search, setSearch] = useState(initial);
  const typed = useDebounced(search.trim(), SEARCH_DELAY);
  useEffect(() => update({ search: typed }), [typed, update]);
  return [search, setSearch];
}
__name(useListSearch, "useListSearch");
export {
  useListSearch as default
};
//# sourceMappingURL=useListSearch.dev.js.map
