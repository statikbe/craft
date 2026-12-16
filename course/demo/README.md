# Demo site for the course videos

The videos and screenshots are recorded on a local install of this base install, filled with a fictional walking club,
**De Heidestappers**, and dressed in its own theme. Everything here is local only: never run it on staging or production.

## Quick start

From the root of the repo, with DDEV running:

```bash
ddev snapshot --name before-demo      # so you can get your own content back
bash course/demo/run.sh               # 1. the content: pages, news, events, team, …
course/demo/theme/apply.sh            # 2. the look: colours, fonts, logo, favicon
```

Back to the base install: `course/demo/theme/revert.sh` for the look and `ddev snapshot restore before-demo` for the content.
The two are separate: to only switch the look, use only the theme scripts.

## Content

```bash
bash course/demo/run.sh               # create or update the demo content (idempotent)
bash course/demo/run.sh --cleanup     # first remove everything that isn't demo content (showcase, dummy entries, leftovers)
bash course/demo/run.sh --refresh     # write the base field values of the demo entries again
bash course/demo/run.sh --lang=nl     # only the Dutch or English (en) content; the default is both, and en needs nl first
bash course/demo/run.sh --state=3.1   # put a page in the start state one video needs (see demo-content.php)
```

- `demo-content.php` builds the pages, news, events, team, partners, assets, menus and site settings; `cleanup.php`
  removes what isn't part of the demo. Both run inside DDEV from `storage/runtime/` (gitignored).
- `download-images.sh` downloads the photos (Unsplash) into `images/` and generates the maps, PDFs and logos; `run.sh`
  calls it when the images are missing. `upload/` holds files the videos upload during a take. Both folders and the
  check screenshots in `screens/` are gitignored.
- Take a snapshot first when in doubt: `ddev snapshot --name before-demo`.

The recordings log in with a local **Content Managers** account (never an admin), so the videos only show what a content
manager sees.

## Theme

```bash
course/demo/theme/apply.sh    # build the site with the Heidestappers theme (Wildgrond colours and fonts, logo, favicon)
course/demo/theme/revert.sh   # build it with the base install's own theme again
```

The theme is a separate Vite build on top of the base install's, so the base install's styling can change freely and no CSS,
template or logo in the repo changes when you switch. Only the favicon in `public/favicon/site/` is tracked by git: run
`revert.sh` before you commit. `yarn prod` also builds the base install's theme, but leaves the favicon.

| File | |
|---|---|
| `vite.config.mjs` | The base install's build, with `main.css` and the logo from this folder |
| `main.css` | Imports the base install's `main.css`, then the theme; holds the demo's own CSS rules |
| `theme.css` | The theme tokens: a full copy, so changed tokens in the base install don't change the demo |
| `fonts.css`, `fonts/` | Figtree, Bricolage Grotesque and Fraunces |
| `logo/`, `favicon/` | The logo with its sources, and the generated favicons |

Templates are shared: a layout change in the base install also shows in the demo. The site must load the built files:
`FRONTEND_DEV=false` in `.env` (set it yourself; the scripts don't change `.env`). `yarn watch` always uses the base
install's theme.
