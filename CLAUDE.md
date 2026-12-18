# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this repo is

`statikbe/craft`: Statik's Craft CMS 5 starter (PHP 8.4, MySQL 8, DDEV, Vite + Tailwind 4 + TypeScript). New projects are created from it with `composer create-project statikbe/craft`, then configured with `ddev craft statik/setup`. Changes here therefore ship to future projects, and frontend changes also reach existing projects through **Clint** updates (see below). Release notes for the current release live in `WHATS-NEW.md`.

Some root files are templates for the generated projects, not config for this repo: `.gitignore.example` becomes the project's `.gitignore` on `create-project`, and `deploy.php` (Deployer), `hosts.yml` (placeholders `[PROJECT_CODE_HERE]`) and `bitbucket-pipelines.yml` (projects deploy from Bitbucket: `develop` → staging, `main` → production) are filled in per project.

Other root docs and folders: `CHANGELOG.MD` (short summary per release; details in `WHATS-NEW.md`), `tooling/figma-theme/` (Figma variables → `theme.css`, used by the `exporting-figma-theme` skill) and `course/` (Dutch CP training videos and guides for clients, and the **De Heidestappers** demo site they're recorded on: `course/demo/theme/apply.sh` / `revert.sh` switch its theme on and off, `course/demo/run.sh` fills the content, see `course/demo/README.md`). The base install's own styling stays simple: the colours and logo of The Kind Kids as a placeholder (black, blue `#6ba0ef`, light blue `#d2e2fa`; text on blue is always black) and defaults for the rest. Demo colours, fonts and logos only go in `course/demo/theme/`. `docs/`, `course/` and `tooling/` are export-ignored in `.gitattributes`, so projects don't get them.

Project skills in `.claude/skills/` hold the detailed knowledge; load them instead of re-deriving it:
- `understanding-project-architecture`: module, plugins, multi-site, content builder / content rows (Trinity), page header, calendar, team, partners
- `working-with-ddev`, `working-with-github-cli`, `checking-code-guidelines`, `authoring-clint-updates`, `exporting-figma-theme`, `updating-contentbuilder-showcase`, `removing-contentbuilder-showcase`

## Commands

All PHP / Composer / Craft commands run through DDEV, never on the host:

```bash
ddev craft up                      # migrations + project config apply
ddev composer check-cs             # ECS (modules/ only, Craft 4 ruleset; this is what CI runs)
ddev composer fix-cs
ddev composer phpstan              # level 2, modules/ only
ddev craft statik/contentbuilder   # (re)build the content row showcase pages
ddev craft headings-checker/check  # heading order audit (Headings Checker plugin)
ddev craft link-checker/report     # broken links in the content (Link Checker plugin); link-checker/rebuild reads every page again
ddev craft statik/dummy-content/news [--count=12] [--dry-run]   # dummy news; statik/dummy-content/clean news removes it
```

There is no `package.json` at the root. Frontend commands run from `frontend/` (Yarn 1):

```bash
yarn start     # first-time setup: composer install, yarn install, prod build, Clint build, enables .githooks
yarn watch     # Vite dev server with HMR (https://localhost:3000); also checks for Clint updates
yarn prod      # production build to public/frontend/
yarn ckeditor  # separate CKEditor bundle
yarn favicon   # from frontend/img/site/favicon.svg
yarn update    # runs Clint (cd ../clint && yarn start)
```

There is no unit test suite. Site tests (a11y, HTML validation, links, CO2) run through Clint: `cd clint && yarn build && yarn start`, or `yarn update` from `frontend/` (needs `NODE_EXTRA_CA_CERTS` from mkcert, set by the start script). Docs site: `cd docs && yarn docs:dev` (VitePress, `docs/src/`; `docs/` is export-ignored so projects don't get it).

Local site: `https://craft-base-install.local.statik.be`.

## Architecture

- **Config**: `config/general.php`, `db.php` use the legacy multi-environment array syntax (production / staging / dev). `config/project/` is the project config (fields, sections, entry types, Formie forms); change structure through it and apply with `ddev craft up`. Content migrations (moving existing data when a field or plugin changes) go in `migrations/` and run with the same `ddev craft up` (and on deploy, through the `craft:up` task in `deploy.php`).
- **Custom module** `modules/statik/src/` (namespace `modules\statik\`, registered in `config/app.php`): language routing via `__language` cookie, Twig extensions (`render_image`, `render_ctas`, `obfuscate_emails`, `tel`, icons, hyphenation, …), console controllers in `console/controllers/`, dashboard widgets, maintenance mode, security headers.
- **Templates**: `templates/_site/` holds all site templates, sorted by role (`GUIDELINES.MD` §5): `layout.twig` (the base), `pages/` (section templates), `contentBuilder/`, `components/` (`frame/`, `pageHeader/`, `cards/`, `partials/`) and `macros/`. The `contentBuilder` field only offers content rows (`gridRow`, 1–3 columns of `cell*` column types): `_site/contentBuilder/contentBuilder.twig` renders each row with `gridRow.twig`, which includes one template per column from `columns/` (`cellText` → `columns/text.twig`). Their rules and validation live in the Trinity plugin, configured in `config/trinity.php`. The old block templates (`contentBuilder/blocks/`) are removed; work on the column templates.
- **Multi-site**: NL / FR / EN (`nl-BE`, `fr-BE`, `en-BE`), URLs `@baseUrl/{nl,fr,en}`.
- **Frontend**: entry `frontend/js/site.ts` registers components that `ComponentLoader` lazy-loads by CSS selector. Site components go in `frontend/js/components-site/`, shared ones in `components-core/`. Theme tokens in `frontend/css/site/theme.css`. A second site has its own entry/config (`site2.ts`, `vite.config.site2.js`, `yarn watch-site2`); `MULTISITE.MD` describes the setup.
- **Clint** (`clint/`): Statik's frontend updater and site tester. Frontend changes that existing projects should receive need an update folder in `clint/updates/<id>/` (`update.json` + `CHANGELOG.md`); use the `authoring-clint-updates` skill. `clint/updates/index.json` is generated by CI on the `clint-updates` branch and must not be committed.

## Conventions

- Follow `GUIDELINES.MD` (naming: content + type, lowerCamelCase handles and templates, sentence case labels, English names with translations). Check with the `checking-code-guidelines` skill.
- Templates inside `_site/` have no `_` prefix and follow the folder structure of `GUIDELINES.MD` §5. Projects started from the base install before the move keep the old `_snippet/` structure, so a Clint update that changes a template needs a rule for the old path too (`"optional": true`, see the `authoring-clint-updates` skill).
- Translations: `translations/` is in git (also in generated projects) and holds the defaults; what editors change in the CP is stored in the database by the Translate plugin (`storeInDatabase`), so never expect editors' values in the files. Add new keys to `translations/` for every site language and check with `ddev craft statik/translations/check`. CP translations go in the general language folder (`nl/`, `fr/`), not `nl-BE/`.
- Git: PRs target `develop`. In this repo `develop` deploys to the course demo site craftdemo.thekindkids.be with the demo theme (`deploy-craftdemo.yml`, Deployer); there is no staging or production, and `master` deploys nowhere (generated projects deploy `develop` → staging and `main` → production, see `bitbucket-pipelines.yml`). PR checks: ECS (`.github/workflows/ci.yml`) and, for changes to `clint/updates/`, the Clint update validation (`clint-update-index.yml`); other workflows publish the docs site and the `clint-updates` branch. `plugins/` is gitignored: it holds local checkouts of Statik plugins and Composer doesn't load from it.
- `.githooks/` (enabled by `yarn start` in `frontend/`) runs `ddev craft up`, `composer install` and a frontend build after pulls that touch those files.
