var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * This file is part of Moodle - https://moodle.org/
 * Moodle is free software under the GNU General Public License, version 3 or later.
 *
 * The button that creates delegations, for several people or for one.
 *
 * @module     local_delegateaccount/CreateButton
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { openCreate } from "./common/delegations";
import Icon from "./components/Icon";
import Screen from "./components/Screen";
import useText from "./hooks/useText";
function Button({ realuserid }) {
  const text = useText();
  return /* @__PURE__ */ jsxDEV(
    "button",
    {
      type: "button",
      className: "btn btn-primary",
      "data-action": "local-delegateaccount-create",
      onClick: (event) => void openCreate(realuserid, event.currentTarget, text),
      children: [
        /* @__PURE__ */ jsxDEV(Icon, { name: "t/add" }, void 0, false, {
          fileName: "public/local/delegateaccount/js/esm/src/CreateButton.tsx",
          lineNumber: 28,
          columnNumber: 9
        }, this),
        " ",
        text("create_delegations")
      ]
    },
    void 0,
    true,
    {
      fileName: "public/local/delegateaccount/js/esm/src/CreateButton.tsx",
      lineNumber: 26,
      columnNumber: 12
    },
    this
  );
}
__name(Button, "Button");
function CreateButton({ icons, placeholder, realuserid }) {
  return /* @__PURE__ */ jsxDEV(Screen, { icons, placeholder, children: /* @__PURE__ */ jsxDEV(Button, { realuserid }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/CreateButton.tsx",
    lineNumber: 39,
    columnNumber: 60
  }, this) }, void 0, false, {
    fileName: "public/local/delegateaccount/js/esm/src/CreateButton.tsx",
    lineNumber: 39,
    columnNumber: 12
  }, this);
}
__name(CreateButton, "CreateButton");
export {
  CreateButton as default
};
//# sourceMappingURL=CreateButton.dev.js.map
