---
id: MAP
status: draft
origin: code
sourceOfTruth: code
---

# Code map

| Model element | Kind | Code location | Verified |
| --- | --- | --- | --- |
| Delegation | table | `db/install.xml` (`local_delegateaccount`) | yes |
| SessionPermission | table | `db/install.xml` (`local_delegateaccount_caps`) | yes |
| DelegatedSession | table | `db/install.xml` (`local_delegateaccount_sess`) | yes |
| Delegation status (scheduled, active, expired, revoked) | method | `classes/manager.php` (`get_delegation_status`) | yes |
| Access decision | method | `classes/manager.php` (`get_delegated_access_error`) | yes |
| Delegated session start and end | methods | `classes/manager.php` (`start_delegated_session`, `end_invalid_delegated_session`, `end_sessions`) | yes |
| Bulk creation | method | `classes/manager.php` (`create_delegations`) | yes |
| Revocation | method | `classes/manager.php` (`revoke_delegations`) | yes |
| SiteLimits | methods | `classes/manager.php` (`get_delegation_limit_error`, `get_bulk_operation_error`) | yes |
| Session overrides | class | `classes/session_capabilities.php` | yes |
| Notifier | class | `classes/notification_manager.php` | yes |
| Capabilities of the plugin | file | `db/access.php` | yes |
| Web services | file | `db/services.php` | yes |
| Events | classes | `classes/event/` | yes |
| Per-request verification | hook | `classes/hook/after_config.php` | yes |
| User menu entry | hook | `classes/hook/extend_user_menu.php` | yes |
| Accounts of the user menu | hook | `classes/hook/before_top_of_body.php` | yes |
| Lists | class | `classes/local/listing.php` | yes |
| Guard of installation and upgrade | class | `classes/environment.php` | yes |
| Role changes and deleted accounts | observer | `classes/observer.php` | yes |
| Settings | file | `settings.php` | yes |
| Screens | React | `js/esm/src/`, one component for each screen | yes |
| What PHP gives each component | class | `classes/output/component.php` | yes |
| Requests of the screens | module | `js/esm/src/repository.ts` | yes |
| Shared parts, hooks and functions of the screens | React | `js/esm/src/components/`, `js/esm/src/hooks/`, `js/esm/src/common/` | yes |
| Privacy | class | `classes/privacy/provider.php` | yes |
