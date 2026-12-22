var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * An event of the document, heard while a component is on the page.
 *
 * @module     local_delegateaccount/hooks/useDocumentEvent
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useRef } from "react";
function useDocumentEvent(name, listener) {
  const latest = useRef(listener);
  useEffect(() => {
    latest.current = listener;
  });
  useEffect(() => {
    const hear = /* @__PURE__ */ __name((event) => latest.current(event), "hear");
    document.addEventListener(name, hear);
    return () => document.removeEventListener(name, hear);
  }, [name]);
}
__name(useDocumentEvent, "useDocumentEvent");
export {
  useDocumentEvent as default
};
//# sourceMappingURL=useDocumentEvent.dev.js.map
