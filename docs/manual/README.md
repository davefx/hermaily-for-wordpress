# The user manual

`en.md` and `es.md` are the plugin's user manual, published on davefx.com. `images/en/` and
`images/es/` hold its screenshots, which are generated, never taken by hand.

None of this ships with the plugin: `.distignore` leaves `/docs` out of `build-zip.sh`'s zip, of the
GitHub release zip and of the WordPress.org deploy, and `tests/test-package.php` checks it stays so.

## Keeping it current

The manual describes the plugin as it is. A change that a site owner can see (a new field, a
renamed label, a new warning, a new log status, a behaviour that changes) updates, in the same
commit:

1. the affected section of **both** `en.md` and `es.md` (and `plugin_version` in their front matter
   when a release goes out);
2. the screenshots, regenerated with `capture.js` below, plus a new entry in its `SHOTS` list if
   the change deserves its own picture;
3. `env/seed.php` or the fake API in `env/dfx-manual-hermaily-mock.php`, if the screenshot needs
   data or an API answer they don't give yet.

After the release, the manual is republished on davefx.com (see the end of this file).

## Regenerating the screenshots

Requirements: Docker, Node, ImageMagick, optipng, and Playwright's Chromium. This repository has no
e2e suite of its own, so `capture.js` borrows the Playwright install of the Role Changer repository
(`~/proyectos/dfx-plugins/dfx-woo-role-changer-premium/tests/e2e/node_modules`); point
`PLAYWRIGHT_MODULE` at another `@playwright/test` if that one isn't there.

```sh
# 1. Start the demo site (http://localhost:8941, admin / password). First time only:
#    activate the plugin and install Spanish.
cd docs/manual/env
npx @wordpress/env start
npx @wordpress/env run cli wp plugin activate hermaily
npx @wordpress/env run cli wp language core install es_ES
cd -

# 2. Take every screenshot in both languages (seeds the site itself, per language), then
#    resize them to at most 1600 px wide and shrink them losslessly.
node docs/manual/env/capture.js
#    or only some:        node docs/manual/env/capture.js warning-
#    or only a language:  LANGS=es node docs/manual/env/capture.js

# 3. When done, stop it.
(cd docs/manual/env && npx @wordpress/env stop)
```

How it works:

- **No real key and no real API.** `env/dfx-manual-hermaily-mock.php` is a mu-plugin that answers
  every request to `api.hermaily.com` itself, through `pre_http_request`, as the PHPUnit tests do.
  Nothing leaves the container, and the only key anywhere is the fake `hm_demo_…`. Which answer it
  gives depends on a scenario that `capture.js` sets per screenshot in the `dfx_manual` cookie: the
  domain verified, not verified, an account pending or paused, a broadcast key, a key Hermaily
  rejects, a send that Hermaily refuses, settings that differ from the seeded ones, or the key
  defined as a constant. It also stops the plugin from caching the domain check, so each
  screenshot gets its own scenario.
- `env/seed.php` builds the demo site (Northwind Bakery / Obrador del Norte, email domain
  example.com): site name, the admin user's name and address, the plugin's settings, and a log
  with one message in each interesting state, whose statuses and events the fake API serves. It
  takes the language as its argument (`en` or `es`), copies the plugin's Spanish `.mo` where
  WordPress looks for it (WordPress.org will serve it once the plugin is listed), and is
  idempotent. Every address is on example.com, example.net or example.org.
- `env/capture.js` sets the site and admin language, seeds, logs in and walks through `SHOTS`.
  Each entry is a scenario, a page, an optional preparation (send the test email) and what to
  capture. The file name is the entry's name: `images/<lang>/<name>.png`. The `test-sent` shot
  sends a test email through the fake API, so the Hermaily test email also appears at the top of
  the `log` shot, as it would on a real site.

The Hermaily dashboard (signing up, verifying a domain, creating a key) is described in the manual
but not captured: it would need a real account.

## Publishing on davefx.com

The `davefx.com` ccfarm session publishes it, with the script in the davefx-site repository that
reads `en.md`, `es.md` and `images/` from a release tag of this repository and turns the Markdown
into blocks (the same one that publishes the Role Changer manual). Its requirements, which this
folder follows:

- headings from H2 down (the page title is the H1, so the script drops the Markdown's H1);
- the site shows its own fixed table of contents on the left, so the script drops the
  «Contents» / «Índice» section; keep it in the `.md` anyway, for reading on GitHub;
- each screenshot is laid out next to the paragraph just before it, so always put a screenshot
  right after the paragraph that explains it;
- every table has a header row with clear column names: on mobile, davefx.com shows each row
  as a card labelled with them;
- no text after a nested list inside a list item (a Gutenberg list block can't hold it): put it in
  the item's own sentence or outside the list;
- PNG screenshots up to 1600 px wide, cropped to what matters, with no real personal data, in the
  manual's language, each with descriptive alt text in that language (the site is audited for
  WCAG 2.2 AA);
- no em dashes; «» in Spanish.

Images are cached by Photon and Cloudflare by file name, so the script renames a screenshot that
changed when it uploads it. Tell that session the new tag after each release.
