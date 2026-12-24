<div align="center">

<img src="pix/icon.svg" width="96" alt="Plugin Delegate Account Icon">

# Delegate Account for Moodle

*Let chosen people log in as other accounts, only when and for as long as you allow it*

[![Release](https://img.shields.io/github/v/release/didactika/moodle-local_delegateaccount?style=flat-square)](https://github.com/didactika/moodle-local_delegateaccount/releases)
[![Moodle](https://img.shields.io/badge/Moodle-5.3-f98012?style=flat-square&logo=moodle&logoColor=white)](https://moodle.org)
[![PHP](https://img.shields.io/badge/PHP-8.1+-777bb4?style=flat-square&logo=php&logoColor=white)](https://www.php.net)
[![License](https://img.shields.io/badge/License-GPL_v3-blue?style=flat-square)](LICENSE)

[Overview](#overview) • [Installation](#installation) • [Usage](#usage) • [Configuration](#configuration) • [Troubleshooting](#troubleshooting)

</div>

Delegate Account (`local_delegateaccount`) is a Moodle local plugin that gives specific people access to specific accounts. An administrator decides who may act as whom and for which period. The person then opens the account from their user menu through Moodle's own **Log in as**, and everything they do is recorded in the site log under both names.

> [!IMPORTANT]
> **Only site administrators can use delegated accounts until you give the permission to someone else.** Create a role with the capability `local/delegateaccount:use` and assign it in the system context to the people who should be able to use delegations. [Give people permission](#1-give-people-permission-administrators) explains how.

> [!NOTE]
> Delegate Account never stores passwords and never creates accounts. It only decides whether Moodle's **Log in as** may be used for a given pair of users at a given time.

## Overview

Some people need to work inside another person's account: a support team fixing a profile, an assistant managing a manager's calendar, a teacher covering for a colleague. Moodle's **Log in as** capability lets someone open *any* account they can see, with no time limit. Delegate Account narrows that down to explicit, time-bound pairs.

### How access is decided

Two things must be true for someone to open an account:

1. **They hold the permission.** They have `local/delegateaccount:use` in the system context, or they are a site administrator.
2. **A delegation exists for that account.** An administrator created a delegation from them to that account, and it is currently active.

Each delegation has a lifecycle:

| Status | Meaning |
|---|---|
| Scheduled | The start date has not been reached yet |
| Active | The account can be opened now |
| Expired | The end date has passed |
| Revoked | An administrator ended it. Revoked delegations are kept for the record |

Access is checked when the account is opened and again on every page while the delegated session lasts. Revoking a delegation ends its open sessions at once. The session ends on the next page if the delegation is revoked or expires, if the person loses the permission, or if the account is suspended, deleted or becomes a site administrator while that is protected. Each check reads the delegation the session was opened with, so a session opened through a delegation that was revoked ends even when another delegation between the same two people is active. Nothing depends on cron: start and end dates are checked each time, so delegations start and stop on time. Deleting an account in Moodle revokes its delegations.

The plugin decides only the sessions it opens. Someone who holds Moodle's own `moodle/user:loginas` can still use core's **Log in as** on any account it allows, and those sessions are not checked by the plugin. Inside any **Log in as** session, delegated or not, the management pages and services of the plugin refuse every action, so nobody manages delegations while acting as someone else.

### Features

- **Time-bound delegations:** a start date, an optional end date and explicit revocation, with a full history of who created, changed and revoked each one.
- **Bulk management:** create delegations for several people and several accounts at once, and edit or revoke many delegations together.
- **Session permissions:** allow, prevent or prohibit any capability while someone works through a delegation, for every delegation or for one, without creating roles, and change them for many delegations at once.
- **Activity report:** for each delegation, every event recorded while the account was being used through it, with a search and a filter by date.
- **User menu entry:** people with delegations open them from **Delegated accounts** in their user menu.
- **Site limits:** maximum delegations per person, maximum duration, maximum records per bulk action, and protection of administrator accounts.
- **Notifications:** optional messages to the people involved when access is granted or revoked, in each recipient's language, with a subject and a message that can be changed for each recipient and language.
- **Integration:** events for every change, a restricted web service and Privacy API support.

## Installation

**Requirements:** Moodle 5.3, with the PHP version it requires. No other plugin is needed. For Moodle 4.5 to 5.2, use the `MOODLE_405_STABLE` branch of the upstream repository and its `-m405` releases.

This repository is a fork of [didactika/moodle-local_delegateaccount](https://github.com/didactika/moodle-local_delegateaccount): `main` follows upstream, and the fork's own line, with the fixes listed in `CHANGELOG.md`, is `MOODLE_503_STABLE`, released as `<upstream release>+uai.<N>`.

| Moodle | Repository and branch | Releases |
|---|---|---|
| 4.5 to 5.2 | upstream, `MOODLE_405_STABLE` | `X.Y.Z-m405` |
| 5.3 | upstream, `main` | `X.Y.Z-m503` |
| 5.3 | this fork, `MOODLE_503_STABLE` | `X.Y.Z-m503+uai.N` |

**From a release:** download the latest release ZIP, go to **Site administration > Plugins > Install plugins**, upload the file and follow the prompts.

**From Git:**

```bash
cd /path/to/moodle
git clone -b MOODLE_503_STABLE https://github.com/uaiblaine/moodle-local_delegateaccount.git public/local/delegateaccount
php admin/cli/upgrade.php
```

## Usage

### 1. Give people permission (administrators)

1. Go to **Site administration > Users > Permissions > Define roles** and add a new role, for example *Delegated account user*.
2. Select **System** as the only context type and allow `local/delegateaccount:use` (**Log in as a delegated account**).
3. Go to **Site administration > Users > Permissions > Assign system roles** and give the role to the people who should be able to use delegations.

Until a role grants the capability, the management page shows a reminder with links to these two pages.

> [!WARNING]
> Do not grant `local/delegateaccount:use` to the **Authenticated user** role. Every user would then count as authorised.

### 2. Create delegations

Go to **Site administration > Users > Accounts > Delegated accounts**. The **Authorised users** tab lists everyone who holds the permission, with the accounts they are using and the next change of their delegations. Search by name, or by the identity fields the site shows (**Show user identity**, for instance email or ID number) when you hold `moodle/site:viewuseridentity`; the lists and pickers show those same fields and no others. Use the **Status** menu to show the people who have delegations in one or several statuses, or none.

- Select **Create delegations** at the top of the page to choose several authorised users and several accounts at once, or the add icon on a user's row to create delegations for that user only.
- Choose when access starts and, optionally, when it ends.
- When the site allows it, choose whether to notify the people involved.

The account picker only offers active accounts. It leaves out the authorised user themselves, accounts they already have an active or scheduled delegation for, the guest account and, while they are protected, site administrators. To give access again after a delegation expires, create it again, which keeps its session permissions, or edit its period. The activity report keeps what was done under the period it had before.

### 3. Manage delegations

Select a person's name to open their delegations, or use the **All delegations** tab to work with the delegations of everyone. The **Status** menu narrows the list to the **Active**, **Scheduled**, **Expired** or **Revoked** ones and shows how many there are of each, and each row shows the period, the last time it was used and its session permissions. The list opens with the active ones, or with all of them for a person who has none active. Select the heading of a column to sort it.

- The icons at the end of a row edit the period, open the session permissions, open the activity report and revoke the delegation (in red: it ends access at once, also in a session that is open). Every row has the same icons, and the ones that cannot be used are grey: a revoked delegation, or an expired one that was created again, can no longer be edited or revoked.
- Select rows to act on several at once from the bar that appears at the foot of the window: **Edit period**, **Session permissions** and **Revoke**. When a whole page is selected, a button with the total extends the selection to every delegation that matches the search and the status.
- Select the name of an account to open the page of its delegation, with its details, its history and its **Session permissions** tab.

The **Users without permission** tab lists people who still have delegations but no longer hold the permission, for example because their role was removed or their account was suspended. Their history and activity stay available, but they cannot use their delegations and cannot receive new ones.

### 4. Use a delegated account

People with active delegations have **Delegated accounts** in their user menu. Choosing an account opens it through Moodle's **Log in as** and goes to that account's Dashboard. In it they enter the courses the account can enter, even if they are not enrolled in them themselves. When someone has more accounts than the menu shows, **View all delegated accounts** opens the **My delegated accounts** page.

To stop working as the other account, log out. A delegated account cannot open another delegated account: log out first.

### 5. Guided tours

Two guided tours for Moodle's User Tours are shipped as JSON files in the `tours` folder of the plugin. They are written for the people who use delegated accounts, not for administrators. Each tour is shown only to people who currently have an active delegation, because it depends on the **Delegated accounts** entry in the user menu, and each person sees it once, until they finish or skip it.

| File | Where it appears | What it explains |
| --- | --- | --- |
| `tours/use_delegated_accounts.json` | Dashboard and My courses | Where to find **Delegated accounts** in the user menu and how to open an account. |
| `tours/my_delegated_accounts.json` | **My delegated accounts** page | The cards of the accounts, until when each can be opened and the **Open account** button. |

The tours are imported automatically when the plugin is installed or upgraded. A tour that already exists, identified by its name, is never overwritten, so your edits are kept. The texts of the tours are Moodle language strings (`tour_*` in `lang/en/local_delegateaccount.php`), so they are translated like the rest of the plugin, with a language pack or Moodle's language customisation. Tours can also be edited or disabled under **Site administration > Appearance > User tours**. If you delete a tour and want it back, select **Import tour** on that page and choose the file.

## Development

The screens are React 19 components written in TypeScript, mounted by Moodle's own `core/react_autoinit` from
`core\output\react_component_renderable` classes. The source is in `js/esm/src` and the build that Moodle serves is committed
in `js/esm/build`; rebuild it with `npx grunt esm` from the root of Moodle and check the types with
`npx tsc --project public/local/delegateaccount/tsconfig.json`. The styles are nested SCSS (`styles.scss` and `scss/`),
compiled into `styles.css` by `node tools/build-styles.mjs /path/to/moodle`. Each component can be overridden with the
swizzle mechanism of Moodle 5.3 (`js/esm/src/swizzle.json`). The Jest tests are in `js/esm/tests`; run them with
`npx jest public/local/delegateaccount`. The forms that create and edit delegations stay Moodle forms.

## Configuration

Settings are located at **Site administration > Plugins > Local plugins > Delegated account settings**, in four tabs: **Delegations**, **Notifications**, **Messages** and **Session permissions**.

### Delegation controls

| Setting | Default | Description |
|---|---|---|
| Maximum delegated accounts per user | 10 | How many current or scheduled delegations one authorised user can have. Enter `0` for no limit |
| Allow delegations with no end date | On | When off, every delegation needs an end date |
| Maximum delegation duration | 0 | The longest a delegation can last, in days. A day in which the clocks change counts as one day. Only shown and applied when **Allow delegations with no end date** is off. `0` means no limit |
| Protect site administrator accounts | On | Site administrators cannot be delegated, and an existing delegation stops working if its account becomes an administrator |
| Let authorised users enter the courses of the account | On | Moodle lets the person behind a "Log in as" session into a course only when that person is enrolled in it, can view it or is a site administrator, and otherwise shows *Sorry, but you can not enter this course as ...*. When on, an authorised user enters the same courses as the delegated account while the delegated session lasts. Nothing is stored, and outside the session they keep their own permissions |
| Maximum records per bulk action | 100 | How many delegations one bulk action can create, edit, revoke or change the session permissions of. Enter `0` for no limit |
| Delegated accounts shown in the user menu | 10 | Accounts listed in the user menu before **View all delegated accounts**. Enter `0` to list them all |

> [!CAUTION]
> With **Protect site administrator accounts** turned off, an authorised user with a delegation to an administrator can log in as that administrator and take full control of the site.

When it is off and a delegation opens an administrator's account, the delegation page and the session permission editor say so: Moodle gives administrators every capability, so neither the session permissions nor the always prohibited capabilities apply to that account. The numeric limits refuse negative values.

These settings and the management page are left out of the administration tree inside any **Log in as** session, a delegated one included, even when the account opened may change the site's configuration.

### Notifications

| Setting | Default | Description |
|---|---|---|
| Notification policy | Allow the person creating the delegation to choose | Or **Always notify**, or **Never notify**. **Never notify** sends nothing, also for delegations created before it was selected, and hides the other settings of notifications and messages |
| Notification recipients | Both users | The authorised user, the delegated account, or both |
| Notify when a delegation is revoked | On | Also notify when access is revoked |

> [!TIP]
> Use **Send a test notification**, in the same tab, to receive the saved messages of an action in one language, as each of the two recipients would. Save your changes first.

Each recipient gets the notification in their profile language, or in the site language when theirs is not installed. Messages use the **Delegated account notifications** provider, sent as web and email notifications by default; users and administrators can change that in the usual notification preferences.

### Messages

The **Messages** tab has one subject and one message for each action (access granted or revoked), each recipient (the authorised user or the delegated account) and each installed language. The **Message** and **Language** menus choose which one the page shows, and are not saved. Empty fields use the built-in text, and the page lists the placeholders that both accept.

### Session permissions

The **Session permissions** tab of the settings, and the **Session permissions** tab of each delegation, set what a session opened through a delegation may do. Each capability of the site has one of four permissions:

| Permission | In the session |
|---|---|
| Not set | Nothing changes: the account keeps what its roles give it. Every capability starts here |
| Allow | The capability is granted everywhere in the session, unless a role prohibits it |
| Prevent | The capability is taken from every role of the account, on the whole site and also in the courses and activities where a role is overridden |
| Prohibit | The capability is refused everywhere in the session, and nothing can grant it back |

The setting of a delegation wins over the one of the site, except a Prohibit of the site, which no delegation can soften; a delegation set to Not set follows the site. An Allow of a delegation over a Prevent of the site lifts a restriction of the site, so saving, changing many delegations or copying asks for a second confirmation first. Find capabilities by name, technical name or component, narrow them with the menus of the component and the permission, and save the changes from the bar at the foot of the window. **Copy from another delegation** loads the overrides of another delegation to review before saving.

To change many delegations at once, select them in a list and choose **Session permissions** in the bar: pick the capabilities and the permission each gets (or **Remove the override**), or copy the overrides of one delegation, adding them to the ones there or replacing them. The selection can be every delegation that matches the list, and the change is written in batches, so it scales to any number of delegations.

The overrides apply only to sessions opened through a delegation. No role is created or changed: the access data of the session is rewritten on every request, so a change reaches open sessions from their next page, and the owner of the account keeps every permission when logging in normally. Site administrator accounts have every capability whatever is set, which is another reason to keep **Protect site administrator accounts** enabled. Capabilities that Moodle checks with database queries instead of the session (for instance some lists of users or courses) are not affected. The editor says so: lists such as My courses, the participants or the graders of a course may show something the session cannot open, or leave out something it can, while whatever the session opens or does is checked with these permissions.

Some capabilities are always prohibited in a delegated session, whatever the site or the delegation sets: each one sets or reveals a way to log in, or gives rights that outlive the session, so what the person did with it would last after the delegation is revoked or expires. They are `auth/oauth2:managelinkedlogins`, `enrol/cohort:config`, `enrol/guest:config`, `enrol/lti:config`, `enrol/manual:manage`, `enrol/meta:config`, `enrol/self:config`, `enrol/self:manage`, `moodle/api:createtoken`, `moodle/cohort:assign`, `moodle/course:enrolconfig`, `moodle/restore:createuser`, `moodle/restore:userinfo`, `moodle/role:assign`, `moodle/role:manage`, `moodle/role:override`, `moodle/role:safeoverride`, `moodle/role:switchroles`, `moodle/site:config`, `moodle/site:uploadusers`, `moodle/user:changeownpassword`, `moodle/user:create`, `moodle/user:editmessageprofile`, `moodle/user:editownmessageprofile`, `moodle/user:editownprofile`, `moodle/user:editprofile`, `moodle/user:loginas`, `moodle/user:update`, `moodle/webservice:createmobiletoken`, `moodle/webservice:createtoken`, `moodle/webservice:managealltokens`, `tool/dataprivacy:makedatadeletionrequestsforchildren`, `tool/dataprivacy:requestdelete`, `tool/dataprivacy:requestdeleteforotheruser`, `tool/mfa:mfaaccess`, `tool/policy:acceptbehalf` and every capability of this plugin. A delegated session therefore cannot change the account's password, email address, profile or notification preferences (which hold another address for its notifications where the site allows one), link a login, create a token, set up a second factor, give or redefine roles (its own real account included), add people to cohorts or link courses (which can enrol them), add an enrolment method to a course or set up self enrolment, cohort sync, guest access or a published LTI tool in it (which can let them in later), edit the dates or the status of an enrolment, accept site policies on someone's behalf, request the deletion of personal data in the name of the account's owner, upload users or create them through a course restore, restore a course with its people or copy one with its enrolments (Moodle does both in the background, where the session is no longer known, and they could enrol the person), download the automated backups of a course, change the site's configuration or this plugin's settings, or manage delegations. The ordinary work of the account (enrolling or unenrolling people, grading, deleting accounts where it may) is not held back, and every page of it is logged with the person who opened the account, with one exception: the person cannot enrol themselves from the session, by any enrolment method, nor change an enrolment they already have, since they would keep that access after the delegation. A request that enrols several people stops with a message when it reaches them; the people before them stay enrolled. The exception to that message is a course that Moodle enrols people in while it creates, moves or restores it (the **Category enrolments** method, the recycle bin): the course is finished, without the person. A course restored from a backup comes without its people and their data, and without the enrolment methods the backup holds, such as self enrolment or a cohort sync: a new course gets the site's default methods, and an existing one keeps its own methods and people when the backup is merged into it. When the restore deletes the contents of the existing course first, it also removes the roles given in the course and every enrolment method the account may unenrol people from, with everybody enrolled through it, and the session cannot bring them back from the backup: set **Keep current roles and enrolments** to Yes in the restore settings to keep them (it is No unless the site changed its default). A deleted course restored from the recycle bin of its category comes back whole, with its people and its enrolment methods, but without the enrolment and the roles the person had in it: the owner of the account, or someone else who manages the course, can give them back. Keys that Moodle gives without a capability, such as the calendar export and RSS tokens, are not held back. The list is applied again before every web service call, so a call that makes Moodle reload the account's roles does not lift it for the calls after it in the same request; a single call that reloads the roles and then checks a capability inside its own run is not covered. Like every other setting here, the list does not reach a site administrator's account, which Moodle gives every capability: keep **Protect site administrator accounts** enabled.

> [!WARNING]
> Allow gives a capability to a session even when the account does not have it. Changing session permissions needs `local/delegateaccount:managepermissions`, which no role has by default, and only site administrators can set Allow.

### Capabilities

All capabilities apply in the system context.

| Capability | Default roles | Allows the user to |
|---|---|---|
| `local/delegateaccount:use` | None | Open the accounts delegated to them |
| `local/delegateaccount:view` | Manager | View delegations and the management pages |
| `local/delegateaccount:create` | Manager | Create delegations |
| `local/delegateaccount:update` | Manager | Change the period and notification choice of delegations |
| `local/delegateaccount:revoke` | Manager | Revoke delegations |
| `local/delegateaccount:viewactivity` | Manager | Open the activity report of a delegation |
| `local/delegateaccount:manage` | Manager | Everything above except `use` and `managepermissions`. Setting one of the specific capabilities to Prevent or Prohibit still refuses that action |
| `local/delegateaccount:managepermissions` | None | Change the session permissions of the site (also needs `moodle/site:config`) and of delegations |

> [!WARNING]
> Whoever can create delegations decides who may log in as whom. Give `local/delegateaccount:create` and `local/delegateaccount:manage` only to people you would trust with Moodle's own **Log in as**.

### Web services

The plugin adds a **Delegated account management** service that is disabled by default. It covers reading, creating, updating and revoking delegations and reading their activity, with the same rules and capabilities as the pages. Only the users an administrator authorises on the service can use it, and it includes every function the pages call, the activity list with its IP addresses among them: a token gives its user, outside the browser, what that user can already see and do on the pages. [Web-service integration](https://github.com/didactika/moodle-local_delegateaccount/blob/MOODLE_405_STABLE/docs/en/reference/webservices.md) lists the functions, the limits and examples.

### Privacy and backup

- **Data stored:** three tables. `local_delegateaccount` keeps each delegation: the authorised user, the delegated account, the period, when the periods it had before an edit began and stopped giving access, when the account was last used through it, the notification choice, and who created, changed or revoked it and when. `local_delegateaccount_caps` keeps the session permissions, for the whole site or for one delegation. Both are kept until they are deleted: revoked and expired delegations stay for the record, and creating an expired delegation again keeps the expired one as history and copies its session permissions to the new one (an Allow only when a site administrator creates it). `local_delegateaccount_sess` keeps the identifier of each session open through a delegation, so that a revocation ends it at once on every server; its rows go when the delegation is revoked, changed so that it no longer lets the account be opened, or deleted, when the person is erased, when the plugin is uninstalled, when the session is ended as invalid, and when someone opens a session through the same delegation after this one has ended; a normal logout leaves the row until then. The application cache `overrides` holds copies of the session permissions.
- **Privacy:** the plugin implements the Privacy API. The delegations a user is part of can be exported. A request to delete a user's data removes the delegations they are part of, with their session permissions and their open delegated sessions, and removes their name from the ones they only created, changed or revoked. Deleting an account in Moodle instead revokes its open delegations (their sessions end and their session permissions are removed) and keeps them for the record, showing the deleted person without their name in the lists and on the delegation and activity pages, where searching by that name finds nothing and sorting by name places them after everyone else; it also removes their name from the delegations they only created, changed or revoked.
- **Activity:** the plugin keeps no activity of its own. The activity report reads the site's log store, so it follows your log retention settings.
- **Backup:** delegations are site-level data and are not part of course backups.

## Troubleshooting

| Problem | Possible cause |
|---|---|
| A person does not appear under **Authorised users** | They do not hold `local/delegateaccount:use` in the system context, or their account is suspended |
| An account cannot be chosen as a target | It is suspended, the guest account, a protected site administrator or the authorised user themselves, or that user already has an active or scheduled delegation to it. Edit that delegation instead |
| **Delegated accounts** is missing from the user menu | The person has no active delegation, does not hold the permission, or is already logged in as someone else. The menu also waits while an upgrade of the plugin is pending |
| The login page says that the delegated session has ended | The delegation was revoked or expired, the person lost the permission, or the account became unavailable while it was in use |
| The activity report is empty | Nothing was done through that delegation yet, no SQL log store is enabled, or the events are anonymous and you cannot view anonymous events |
| The site does not load after the files of the plugin are updated | Finish the upgrade from the server with `php admin/cli/upgrade.php`. If a page still fails, turn off the hook that fails with `$CFG->hooks_callback_overrides` in `config.php`, as [Moodle explains](https://moodledev.io/docs/apis/core/hooks#overriding-callbacks), and report it |
| Nobody receives notifications | The notification policy is **Never notify**, **Do not send a notification** was chosen, or the recipients disabled these notifications in their preferences |

## Getting help

To report a bug or request a feature, please open an [issue](https://github.com/didactika/moodle-local_delegateaccount/issues). Include your Moodle and PHP versions, the plugin settings involved and the steps that reproduce the problem. Do not include passwords, tokens or personal data.

Report security problems privately through the repository's [security advisory form](https://github.com/didactika/moodle-local_delegateaccount/security/advisories/new).
