---
id: DES
status: draft
origin: code
sourceOfTruth: code
---

# Design

## Architecture

Delegate Account is a Moodle local plugin with three layers:

- **Entry points**: web-service functions (`classes/external/`), pages (`pages/`), three hooks (`after_config`, `extend_user_menu` and `before_top_of_body`), and an observer of the role changes and the deleted accounts.
- **Services**: static classes in `classes/`. `manager` holds the rules of delegations, `session_capabilities` stores and applies overrides, `notification_manager` sends messages, `permission` maps actions to capabilities, `listing` reads the lists a page at a time, and `environment` says whether the tables of the plugin are ready, so that the site goes on loading while an upgrade is pending.
- **Persistence**: three tables: `local_delegateaccount` (the delegations), `local_delegateaccount_caps` (the overrides) and `local_delegateaccount_sess` (the open sessions, so that a revocation ends them at once).

Two decisions shape the design. First, access is **re-evaluated on every request** by a hook, so a revoked delegation ends its sessions without a background job. Second, session permissions are **applied to the access data of the session**, not stored in roles, so they can be changed while sessions are open and never leave a role behind.

## Design classes

![Design classes](./class-diagram.svg)

## Components

![Components](./components/components.svg)

The plugin sits on five parts of Moodle: login-as, the capability system, the event log, messaging and the database. It adds no table to them and no change to core.

## Lists

Every list (the authorised users, the delegations, the accounts of a person and the activity of a delegation) is drawn the same way, as the Didactika design system asks:

| What | How | Code |
| --- | --- | --- |
| Height | The box of every table takes what the window leaves it from where it starts, less its pager, and never less than 18 rem, whatever it holds; the rows scroll inside, under a header that stays in view. On a phone, the box is as tall as its rows and the page scrolls. | `scss/_tables.scss`, `js/esm/src/hooks/useFitHeight.ts` |
| Lines | The box always keeps the room of its scrollbar, so the columns do not move when the rows outgrow it, and the last row keeps its line. | `scss/_tables.scss` |
| Columns | Each column says what it holds (a name, a status, a date, the actions) and takes the width of that kind, from the first paint and while the rows load. | `scss/_tables.scss` |
| Pager | Rows per page offers the sizes smaller than the list, and the first that holds all of it. | `js/esm/src/components/Pager.tsx` |
| Sideways scroll | When the columns do not fit, the checkbox and the first column stay in view while the others scroll. | `scss/_tables.scss` |
| Row actions | Every row draws the same buttons. The ones that cannot be used, because of the status of the delegation or the permissions of the person, are disabled, in grey and without a tooltip. | `js/esm/src/components/DelegationsTable.tsx` |
| Tooltips | One listener shows the titles of the page in the tooltip of the theme. A text that is read whole has none. | `js/esm/src/common/tips.ts` |

## Data model

![Data model](./data-model/data-model.svg)

## Use-case realizations

| ID | Use case | Sequence |
| --- | --- | --- |
| UC-001 | [Create delegations](./use-cases/createDelegations/README.md) | [sequence](./use-cases/createDelegations/sequence.svg) |
| UC-002 | [Open a delegated account](./use-cases/openDelegatedAccount/README.md) | [sequence](./use-cases/openDelegatedAccount/sequence.svg) |
| UC-003 | [Edit session permissions](./use-cases/editSessionPermissions/README.md) | [sequence](./use-cases/editSessionPermissions/sequence.svg) |
| UC-004 | [Revoke delegations](./use-cases/revokeDelegations/README.md) | [sequence](./use-cases/revokeDelegations/sequence.svg) |
| UC-005 | [Review delegated activity](./use-cases/reviewActivity/README.md) | [sequence](./use-cases/reviewActivity/sequence.svg) |
