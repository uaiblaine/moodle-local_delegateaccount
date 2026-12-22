var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The list of delegations to copy session permissions from: it shows delegations from the start and searches them as
 * one types.
 *
 * @module     local_delegateaccount/components/SourcePicker
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useState } from "react";
import Pending from "@moodle/lms/core/pending";
import ChoiceList from "./ChoiceList";
import { describeError } from "../common/feedback";
import useDebounced from "../hooks/useDebounced";
import useText from "../hooks/useText";
import { getDelegationList } from "../repository";
const SEARCH_DELAY = 300;
const SOURCES = 30;
function SourcePicker({ chosen, exclude = 0, onChoose }) {
  const text = useText();
  const [search, setSearch] = useState("");
  const typed = useDebounced(search.trim(), SEARCH_DELAY);
  const [rows, setRows] = useState([]);
  const [error, setError] = useState("");
  useEffect(() => {
    let current = true;
    const pending = new Pending("local_delegateaccount/SourcePicker:search");
    getDelegationList({ realuserid: 0, status: "", search: typed }, { sort: "account", page: 0, perpage: SOURCES }).then((page) => {
      if (current) {
        setRows(page.rows.filter(({ id }) => id !== exclude));
        setError("");
      }
      return page;
    }).catch((failure) => {
      if (current) {
        setRows([]);
        setError(describeError(failure));
      }
    }).finally(() => pending.resolve());
    return () => {
      current = false;
    };
  }, [typed, exclude]);
  return /* @__PURE__ */ jsxDEV(
    ChoiceList,
    {
      region: "sourceresults",
      label: text("bulk_copy_source"),
      placeholder: text("search_delegations"),
      search,
      onSearch: setSearch,
      empty: error || text("empty_search_title"),
      choices: rows.map((row) => ({
        key: String(row.id),
        title: row.label,
        detail: `${row.statuslabel} \xB7 ${row.overrideslabel}`,
        selected: row.id === chosen
      })),
      onChoose: (key) => {
        const row = rows.find(({ id }) => id === Number(key));
        if (row) {
          onChoose(row);
        }
      }
    },
    void 0,
    false,
    {
      fileName: "public/local/delegateaccount/js/esm/src/components/SourcePicker.tsx",
      lineNumber: 65,
      columnNumber: 12
    },
    this
  );
}
__name(SourcePicker, "SourcePicker");
export {
  SourcePicker as default
};
//# sourceMappingURL=SourcePicker.dev.js.map
