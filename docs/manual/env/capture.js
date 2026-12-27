#!/usr/bin/env node
/**
 * Takes every screenshot of the manual, in English and Spanish, from the wp-env site that
 * seed.php prepares. See docs/manual/README.md for the whole procedure.
 *
 *   node docs/manual/env/capture.js            # every shot, both languages
 *   node docs/manual/env/capture.js log        # only shots whose name contains "log"
 *
 * Each shot is one entry of SHOTS: the scenario the fake Hermaily API plays (see
 * dfx-manual-hermaily-mock.php), where to go, what to do there, and what to capture. The file name
 * is the entry's name, so the manual's Markdown refers to images/<lang>/<name>.png.
 *
 * Playwright: set PLAYWRIGHT_MODULE to its path if it is not installed here. By default it uses
 * the copy in the Role Changer repository's e2e suite.
 */

const path = require('path');
const { execSync } = require('child_process');
const { chromium } = require(
  process.env.PLAYWRIGHT_MODULE ||
    path.join(require('os').homedir(), 'proyectos/dfx-plugins/dfx-woo-role-changer-premium/tests/e2e/node_modules/@playwright/test')
);

const BASE = process.env.WP_URL || 'http://localhost:8941/';
const ENV_DIR = __dirname;
const OUT = path.join(__dirname, '..', 'images');
const only = process.argv[2] || '';
const onlyLang = process.env.LANGS ? process.env.LANGS.split(',') : null; // e.g. LANGS=es

function wp(cmd) {
  return execSync(`npx -y @wordpress/env run cli wp ${cmd}`, { cwd: ENV_DIR, stdio: ['ignore', 'pipe', 'ignore'] }).toString().trim();
}

// Re-seeded per language, so the site name, the sender and the log match the manual's language.
let ids = {};
const seed = (lang) => {
  ids = JSON.parse(wp(`eval-file wp-content/plugins/hermaily/docs/manual/env/seed.php ${lang}`).split('\n').pop());
};

const SETTINGS = 'wp-admin/options-general.php?page=hermaily';

/** Clip from the top of one element to the top (or bottom) of another, full content width. */
async function clipBetween(page, from, to, { toBottom = false, pad = 12 } = {}) {
  const a = await page.locator(from).first().boundingBox();
  const b = await page.locator(to).first().boundingBox();
  const content = await page.locator('#wpbody-content').boundingBox();
  const top = a.y - pad;
  const bottom = (toBottom ? b.y + b.height : b.y) + pad;
  return { x: content.x, y: top, width: content.width, height: bottom - top };
}

/** From the page's first notice down to the bottom of a settings row. */
const noticeAndRow = (field) => (page) => clipBetween(page, '.wrap > .notice', `tr:has(${field})`, { toBottom: true });

const SHOTS = [
  {
    // A fresh install: no key yet.
    name: 'settings-no-key',
    scenario: { settings: { api_key: '', from_email: '', from_name: '', force_from: false } },
    url: SETTINGS,
    locator: '#wpbody-content > .wrap',
  },
  {
    name: 'settings',
    url: SETTINGS,
    locator: '#wpbody-content > .wrap',
  },
  {
    name: 'settings-constant',
    scenario: { constant: true },
    url: SETTINGS,
    locator: 'tr:has(#hermaily-api-key)',
  },
  {
    name: 'warning-unverified',
    scenario: { domain: 'unverified' },
    url: SETTINGS,
    clip: noticeAndRow('#hermaily-api-key'),
  },
  {
    name: 'warning-pending',
    scenario: { domain: 'pending' },
    url: SETTINGS,
    locator: '.wrap > .notice',
  },
  {
    name: 'warning-broadcast',
    scenario: { domain: 'broadcast' },
    url: SETTINGS,
    locator: '.wrap > .notice',
  },
  {
    name: 'warning-sender',
    scenario: { settings: { from_email: 'hello@example.net', force_from: false } },
    url: SETTINGS,
    clip: noticeAndRow('#hermaily-from-email'),
  },
  {
    name: 'error-key',
    scenario: { domain: 'unauthorized' },
    url: SETTINGS,
    clip: noticeAndRow('#hermaily-api-key'),
  },
  {
    // Hermaily accepts the test email; the notice gives its id. It also lands in the log below.
    name: 'test-sent',
    url: SETTINGS,
    prepare: async (page) => {
      await Promise.all([page.waitForNavigation(), page.click('form:has(input[value=hermaily_test]) [type=submit]')]);
    },
    locator: '.wrap > .notice-success',
  },
  {
    name: 'log',
    url: 'wp-admin/options-general.php?page=hermaily&tab=log',
    locator: '#wpbody-content > .wrap',
  },
  {
    name: 'log-message',
    url: () => `wp-admin/options-general.php?page=hermaily&tab=log&message=${ids.password}`,
    locator: '#wpbody-content > .wrap',
  },
  {
    name: 'log-bounced',
    url: () => `wp-admin/options-general.php?page=hermaily&tab=log&message=${ids.bounced}`,
    locator: '#wpbody-content > .wrap',
  },
  {
    // Hermaily refuses the test email: a sender outside the key's domain, with "Force sender" off.
    name: 'test-failed',
    scenario: { send: 'forbidden', settings: { from_email: 'hello@example.net', force_from: false } },
    url: SETTINGS,
    prepare: async (page) => {
      await Promise.all([page.waitForNavigation(), page.click('form:has(input[value=hermaily_test]) [type=submit]')]);
    },
    locator: '.wrap > .notice-error',
  },
  {
    name: 'more-plugins',
    url: 'wp-admin/options-general.php?page=hermaily&tab=more-plugins',
    viewport: { width: 1280, height: 1400 },
    locator: '#wpbody-content > .wrap',
  },
  {
    name: 'plugins-row',
    url: 'wp-admin/plugins.php',
    locator: 'tr[data-slug="hermaily"]',
  },
];

const LANGS = {
  en: { locale: 'en_US' },
  es: { locale: 'es_ES' },
};

// Admin notices from WordPress itself are not part of what the manual explains.
const HIDE_NOISE = `
  #wpbody-content > .notice, #wpbody-content > .update-nag, #wpbody-content > .error,
  #screen-meta-links { display: none !important; }
`;

(async () => {
  const browser = await chromium.launch();

  for (const [lang, t] of Object.entries(LANGS).filter(([l]) => !onlyLang || onlyLang.includes(l))) {
    wp(`option update WPLANG ${lang === 'en' ? '""' : t.locale}`);
    seed(lang);
    wp(`user meta update admin locale ${t.locale}`);

    // Tall enough that no element needs stitching (stitched shots show a seam).
    const context = await browser.newContext({ viewport: { width: 1280, height: 2000 }, deviceScaleFactor: 2 });
    const page = await context.newPage();

    await page.goto(BASE + 'wp-login.php');
    await page.fill('#user_login', 'admin');
    await page.fill('#user_pass', 'password');
    await page.click('#wp-submit');
    await page.waitForURL(/wp-admin/);

    for (const shot of SHOTS.filter((s) => s.name.includes(only))) {
      // The scenario the fake API plays for this shot (an empty one is the seeded, verified site).
      await context.addCookies([{ name: 'dfx_manual', value: encodeURIComponent(JSON.stringify(shot.scenario || {})), url: BASE }]);

      if (shot.viewport) await page.setViewportSize(shot.viewport);

      await page.goto(BASE + (typeof shot.url === 'function' ? shot.url() : shot.url), { waitUntil: 'load', timeout: 90_000 });
      if (shot.prepare) await shot.prepare(page, t);
      // Icons from WordPress.org and the like: wait for them, but not forever.
      await page.waitForLoadState('networkidle', { timeout: 15_000 }).catch(() => {});
      await page.addStyleTag({ content: HIDE_NOISE });

      // No focus rings: a field WordPress auto-focuses would stand out for no reason.
      await page.evaluate(() => document.activeElement && document.activeElement.blur && document.activeElement.blur());
      await page.mouse.move(0, 0);

      const file = path.join(OUT, lang, `${shot.name}.png`);

      if (shot.locator) {
        await page.locator(shot.locator).first().evaluate((el) => { el.style.padding = '12px'; });
        await page.locator(shot.locator).first().screenshot({ path: file });
      } else if (shot.clip) {
        await page.screenshot({ path: file, clip: await shot.clip(page, t), fullPage: true });
      } else {
        await page.screenshot({ path: file });
      }

      if (shot.viewport) await page.setViewportSize({ width: 1280, height: 2000 });
      console.log(`${lang}/${shot.name}.png`);
    }

    await context.close();
  }

  // Leave the site as the next seed expects it.
  wp('user meta update admin locale en_US');
  wp('option update WPLANG ""');

  await browser.close();

  // davefx.com shows the manual 42rem (~672 px) wide, 80rem for alignwide images: up to 1600 px is sharp on retina and no
  // heavier than it needs to be. Then shrink losslessly.
  const images = path.join(OUT, '*', '*.png');
  execSync(`mogrify -resize '1600x>' ${images}`);
  execSync(`optipng -quiet -o2 ${images}`);
})().catch((err) => {
  console.error(err);
  process.exit(1);
});
