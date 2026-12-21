// Exports the Brada storefront to static HTML for GitHub Pages.
// Usage: node tools/export-frontend.mjs [basePath]
import { mkdir, writeFile, cp, readFile } from 'node:fs/promises';
import { existsSync } from 'node:fs';
import path from 'node:path';

// The local app server. Override with EXPORT_ORIGIN when port 8000 is busy.
const ORIGIN = (process.env.EXPORT_ORIGIN || 'http://127.0.0.1:8000').replace(/\/+$/, '');
// GitHub project pages live under /<repo>. Pass the folder name without a
// leading slash (Git Bash rewrites path-like arguments/env values): BASE_PATH=BRADA
const folderPart = (process.env.BASE_PATH ?? '').replace(/^\/+|\/+$/g, '') || 'BRADA';
const BASE = '/' + folderPart;
console.log('base path:', BASE);
const OUT = path.resolve('docs');

const routes = ['/', '/shop', '/cart', '/checkout', '/search', '/contact', '/login', '/register', '/forgot-password', '/wishlist'];

function fileFor(urlPath, locale = 'en') {
  const clean = urlPath.split('?')[0].split('#')[0];
  const root = locale === 'ar' ? path.join(OUT, 'ar') : OUT;
  if (clean === '/' || clean === '') return path.join(root, 'index.html');
  const trimmed = clean.replace(/^\/+|\/+$/g, '');
  if (path.extname(trimmed)) return path.join(root, trimmed);
  return path.join(root, trimmed, 'index.html');
}

/** Public URL of a page in the given locale, relative to the site root. */
function localUrl(route, locale) {
  const clean = route === '/' ? '/' : route.replace(/\/+$/, '');
  if (locale === 'ar') return `${BASE}/ar${clean}`;
  return `${BASE}${clean}`;
}

// The app may render links against whatever APP_URL the server booted with
// (localhost, 127.0.0.1, or a stray local path), so normalise them all.
const projectRoot = path.resolve('.').replaceAll('\\', '/');
const folderName = path.basename(path.resolve('.'));
const ABSOLUTE_PREFIXES = [
  ORIGIN,
  'http://localhost:8000',
  'http://127.0.0.1:8000',
  'http://localhost:8001',
  'http://127.0.0.1:8001',
  `file:///${projectRoot}`,
  projectRoot,
];

// Anything the app built with an absolute root: http(s)://localhost, 127.0.0.1,
// or an absolute filesystem path ending in the project folder name.
/**
 * If the app rendered links against a local filesystem path (e.g. C:/work/BRADA),
 * find that root so every such link can be rebased. Plain string scanning keeps
 * this independent of regex escaping.
 */
function driveRoot(html) {
  for (let i = 0; i < html.length - 3; i++) {
    const isLetter = (html[i] >= 'a' && html[i] <= 'z') || (html[i] >= 'A' && html[i] <= 'Z');
    if (!isLetter || html[i + 1] !== ':' || html[i + 2] !== '/') continue;

    const end = html.indexOf('/' + folderName, i);
    if (end === -1) continue;

    return html.slice(i, end + folderName.length + 1);
  }

  return null;
}

const escaped = (value) => value.split('/').join('\\/');
// URLs inside JSON.parse('...') payloads (Alpine x-data) carry extra backslashes:
// http:\/\/127.0.0.1:8000 or http:\\\/\\\/127.0.0.1:8000
const doubleEscaped = (value) => value.split('/').join('\\\\' + '/');
const tripleEscaped = (value) => value.split('/').join('\\\\\\' + '/');

function rebase(html, from) {
  const variants = [
    [from, BASE],
    [tripleEscaped(from), tripleEscaped(BASE)],
    [doubleEscaped(from), doubleEscaped(BASE)],
    [escaped(from), escaped(BASE)], // inside Alpine/JS strings: http:\/\/127.0.0.1:8000
  ];

  let out = html;
  for (const [a, b] of variants) {
    out = out.split(`${a}/`).join(`${b}/`).split(a).join(b);
  }
  return out;
}

/**
 * Menu items and some links are stored root-relative (/shop?sort=newest), so they
 * never got an origin to rebase. Prefix them with the pages base path.
 */
function prefixRootRelative(html) {
  const attributes = ['href="', 'src="', 'action="'];
  let out = '';
  let cursor = 0;

  while (cursor < html.length) {
    let next = -1;
    let attr = '';

    for (const candidate of attributes) {
      const at = html.indexOf(candidate, cursor);
      if (at !== -1 && (next === -1 || at < next)) {
        next = at;
        attr = candidate;
      }
    }

    if (next === -1) {
      out += html.slice(cursor);
      break;
    }

    const valueStart = next + attr.length;
    out += html.slice(cursor, valueStart);

    const rest = html.slice(valueStart);
    if (!rest.startsWith('/') || rest.startsWith('//') || rest.startsWith(BASE + '/') || rest.startsWith(BASE + '"')) {
      cursor = valueStart;
      continue;
    }

    out += BASE;
    cursor = valueStart;
  }

  return out;
}

// Paths under the site root that stay the same in every language.
const SHARED_PREFIXES = ['/build/', '/storage/', '/demo-preview.js', '/favicon.ico', '/robots.txt', '/language/', '/ar/'];

/**
 * Alpine payloads carry product URLs inside JSON (plain or backslash-escaped).
 * On Arabic pages those must also point under /ar/ so rack CTAs stay Arabic.
 */
function localizeArabicPayloadUrls(html) {
  const pairs = [
    [BASE + '/product/', BASE + '/ar/product/'],
    [escaped(BASE + '/product/'), escaped(BASE + '/ar/product/')],
    [doubleEscaped(BASE + '/product/'), doubleEscaped(BASE + '/ar/product/')],
    [tripleEscaped(BASE + '/product/'), tripleEscaped(BASE + '/ar/product/')],
  ];

  let out = html;
  for (const [from, to] of pairs) out = out.split(from).join(to);
  return out;
}

/** Arabic pages live under /ar/, so their internal links must point there too. */
function localizeArabicLinks(html) {
  return html.replace(/(href|action)="([^"]*)"/g, (match, attr, value) => {
    if (!value.startsWith(BASE + '/') && value !== BASE) return match;
    if (value === BASE || value.startsWith(BASE + '/ar/') || value === BASE + '/ar') return match;
    const tail = value.slice(BASE.length);
    if (SHARED_PREFIXES.some((prefix) => tail.startsWith(prefix))) return match;
    return `${attr}="${BASE}/ar${tail}"`;
  });
}

function rewrite(html, { locale = 'en', route = '/' } = {}) {
  let out = html;

  const drive = driveRoot(html);
  if (drive) out = rebase(out, drive);

  for (const prefix of ABSOLUTE_PREFIXES) out = rebase(out, prefix);

  out = prefixRootRelative(out);

  // Translate internal links before the language switcher is rewritten, so the
  // switcher links keep pointing at the other language's copy of this page.
  if (locale === 'ar') {
    out = localizeArabicLinks(out);
    out = localizeArabicPayloadUrls(out);
  }

  // Point the language switcher at the same page in the other language.
  for (const code of ['en', 'ar']) {
    out = out.split(`href="${BASE}/language/${code}"`).join(`href="${localUrl(route, code)}"`);
  }

  out = out.replace(/<link rel="canonical" href="[^"]*"/, `<link rel="canonical" href="${localUrl(route, locale)}"`);
  out = out.replace(/<meta property="og:url" content="[^"]*"/, `<meta property="og:url" content="${localUrl(route, locale)}"`);

  return out.replace('</body>', `<script src="${BASE}/demo-preview.js" defer></script>\n</body>`);
}

async function get(urlPath, cookie = '') {
  const res = await fetch(ORIGIN + urlPath, { redirect: 'follow', headers: cookie ? { Cookie: cookie } : {} });
  if (!res.ok) return null;
  return { html: await res.text(), finalUrl: res.url };
}

// Ask the local app for an Arabic session, then reuse that cookie for every page.
async function arabicCookie() {
  const res = await fetch(ORIGIN + '/language/ar', { redirect: 'manual' });
  const raw = res.headers.getSetCookie ? res.headers.getSetCookie() : [res.headers.get('set-cookie') ?? ''];
  return raw.map((line) => line.split(';')[0]).filter((part) => part.includes('=')).join('; ');
}

await mkdir(OUT, { recursive: true });

// Every public catalogue/bookmark URL comes from the app's own sitemap.
const sitemap = await (await fetch(`${ORIGIN}/sitemap.xml`)).text();
const sitemapPaths = [...sitemap.matchAll(/<loc>([^<]+)<\/loc>/g)]
  .map((m) => new URL(m[1]).pathname)
  .filter((p) => p.startsWith('/'));

const all = [...new Set([...routes, ...sitemapPaths])];
const written = [];
const failed = [];

const arCookie = await arabicCookie();

for (const route of all) {
  const page = await get(route);
  if (!page) { failed.push(route); continue; }
  const target = fileFor(route);
  await mkdir(path.dirname(target), { recursive: true });
  await writeFile(target, rewrite(page.html, { locale: 'en', route }));
  written.push(route);

  const arabic = await get(route, arCookie);
  if (!arabic) { failed.push('/ar' + route); continue; }
  const arTarget = fileFor(route, 'ar');
  await mkdir(path.dirname(arTarget), { recursive: true });
  await writeFile(arTarget, rewrite(arabic.html, { locale: 'ar', route }));
  written.push('/ar' + (route === '/' ? '/' : route));
}

await writeFile(path.join(OUT, 'sitemap.xml'), sitemap.replaceAll(ORIGIN, `${BASE}`));

// Static assets: built CSS/JS, uploaded media, favicon.
for (const dir of ['build', 'storage']) {
  if (existsSync(path.join('public', dir))) {
    await cp(path.join('public', dir), path.join(OUT, dir), { recursive: true, dereference: true });
  }
}
for (const file of ['favicon.ico', 'robots.txt']) {
  if (existsSync(path.join('public', file))) await cp(path.join('public', file), path.join(OUT, file));
}

// GitHub Pages rewrites unknown paths to 404.html; send them home.
await writeFile(
  path.join(OUT, '404.html'),
  `<!doctype html><meta charset="utf-8"><title>Brada</title><meta http-equiv="refresh" content="0;url=${BASE}/">
<p style="font-family:system-ui;padding:2rem">This page is part of the static preview — <a href="${BASE}/">back to the shop</a>.</p>`,
);

// Neutralise forms in the preview: there is no PHP backend on GitHub Pages.
await writeFile(
  path.join(OUT, 'demo-preview.js'),
  `document.addEventListener('submit', function (e) {
  var form = e.target;
  if (!form || (form.method || 'get').toLowerCase() !== 'post') return;
  e.preventDefault();
  var note = document.createElement('div');
  note.textContent = 'This is a design preview — sign-in and checkout are disabled.';
  note.style.cssText = 'position:fixed;left:50%;bottom:28px;transform:translateX(-50%);z-index:9999;background:#1a1a1a;color:#fff;padding:14px 22px;font:14px/1.4 system-ui;border-radius:999px;box-shadow:0 10px 30px rgba(0,0,0,.25)';
  document.body.appendChild(note);
  setTimeout(function () { note.remove(); }, 3200);
}, true);
`,
);

console.log(`pages written: ${written.length}`);
console.log(written.slice(0, 12).join('\n'));
if (failed.length) console.log(`skipped (non-200): ${failed.join(', ')}`);
