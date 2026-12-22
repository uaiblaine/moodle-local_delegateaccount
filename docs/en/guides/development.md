---
title: Development
summary: How the screens of the Moodle 5.3 line are built, and how to rebuild and customise them.
order: 40
---

The screens of this line are React 19 components written in TypeScript, mounted by Moodle's own `core/react_autoinit` from `core\output\react_component_renderable` classes.

- **Source and build:** the source is in `js/esm/src` and the build that Moodle serves is committed in `js/esm/build`. Rebuild it with `npx grunt esm` from the root of Moodle, and check the types with `npx tsc --project public/local/delegateaccount/tsconfig.json`.
- **Structure:** the components that a page mounts are at the root of `js/esm/src`, one for each file, and the parts they share are in `components/`. The requests to the web services are in `repository.ts`, the types of their answers in `types.ts`, the hooks in `hooks/` and the functions without markup in `common/`.
- **Texts:** a component reads its texts with `useText()`, which loads them once with `core/stringUtils`. A new text needs its name in `common/strings.ts`.
- **Icons:** PHP draws the icons with the theme and passes them to the component. A new icon needs its identifier in `classes/output/component.php`.
- **Tests:** the Jest tests are in `js/esm/tests`. Run them with `npx jest public/local/delegateaccount` from the root of Moodle.
- **Styles:** nested SCSS (`styles.scss` and `scss/`), compiled into `styles.css` by `node tools/build-styles.mjs /path/to/moodle`.
- **Customising a component:** each component can be overridden with the swizzle mechanism of Moodle 5.3 (`js/esm/src/swizzle.json`).
- **Forms:** the forms that create and edit delegations stay Moodle forms.
