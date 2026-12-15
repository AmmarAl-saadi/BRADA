// End-to-end walk-through of the Brada storefront and admin, as a real user
// would use them. Runs against the throwaway copy at database/e2e.sqlite
// (php artisan serve on port 8001) so the demo data is never touched.
//
//   DB_DATABASE=... php artisan serve --port=8001
//   NODE_PATH=<playwright> node tools/e2e.cjs

const { chromium } = require('playwright');
const path = require('path');
const fs = require('fs');
const os = require('os');

const BASE = process.env.E2E_BASE || 'http://127.0.0.1:8001';
const SHOTS = process.env.E2E_SHOTS || path.join(os.tmpdir(), 'brada-e2e');
const STAMP = Date.now().toString().slice(-6);
const results = [];
const serverErrors = [];
let currentPage = null;

fs.mkdirSync(SHOTS, { recursive: true });

function check(name, ok, detail = '') {
  results.push({ name, ok, detail: String(detail).slice(0, 300) });
  console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${detail ? '  — ' + detail : ''}`);
}

async function scenario(name, fn) {
  try {
    await fn();
  } catch (error) {
    const detail = error.message.split('\n').slice(0, 2).join(' ');
    check(`${name} (stopped)`, false, detail);
    if (currentPage) {
      try {
        await currentPage.screenshot({ path: path.join(SHOTS, `fail-${name.replace(/\W+/g, '-')}.png`) });
      } catch {}
    }
  }
}

function watch(page) {
  currentPage = page;
  page.on('pageerror', (e) => check('No JavaScript errors on page', false, e.message));
  page.on('response', (r) => {
    if (r.status() >= 500) serverErrors.push(`${r.status()} ${r.url()}`);
  });
  return page;
}

async function submitNavigation(page, locator) {
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}),
    locator.click(),
  ]);
}

async function visibleText(page, selector) {
  const el = page.locator(selector).first();
  return (await el.count()) ? (await el.innerText()).trim() : '';
}

(async () => {
  const browser = await chromium.launch({ channel: 'chrome' });
  const context = await browser.newContext({ viewport: { width: 1440, height: 950 } });
  const page = watch(await context.newPage());
  page.setDefaultTimeout(20000);
  page.on('dialog', (d) => d.accept());

  const cartForm = () => page.locator('form[action$="/cart/add"]');

  async function addCoatToCart(qty = 1) {
    await page.goto(BASE + '/product/wool-wrap-coat', { waitUntil: 'networkidle' });
    await page.locator('button[title="Ivory"]').click();
    await cartForm().getByRole('button', { name: 'M', exact: true }).click();
    for (let i = 1; i < qty; i += 1) {
      await page.locator('button[aria-label="Quantity"]').last().click();
    }
    await submitNavigation(page, cartForm().locator('button[type=submit]'));
  }

  // ------------------------------------------------------------ Storefront
  await scenario('Home page', async () => {
    const res = await page.goto(BASE + '/', { waitUntil: 'networkidle' });
    check('Home page loads', res.status() === 200, 'HTTP ' + res.status());
    check('Shop name in title', (await page.title()).includes('BRADA'), await page.title());

    const hero = page.locator('img[src*="plaque-banner.webp"]').first();
    await hero.waitFor();
    check('Plaque banner image is visible', await hero.evaluate((img) => img.complete && img.naturalWidth > 0));

    const h1 = await visibleText(page, 'h1');
    check('Hero headline shows', h1.length > 3, h1);

    const links = await page.locator('nav[aria-label] a').count();
    check('Header navigation has links', links >= 6, links + ' links');

    const chips = page.locator('a.chip[href*="/category/"]');
    check('Category shortcut row is present', (await chips.count()) >= 5, (await chips.count()) + ' links');

    await page.locator('footer').scrollIntoViewIfNeeded();
    check('Footer newsletter form exists', (await page.locator('footer input[type=email]').count()) === 1);
    check('Footer shows social links', (await page.locator('footer a[href*="instagram.com"]').count()) >= 1);
  });

  await scenario('Newsletter subscribe', async () => {
    await page.goto(BASE + '/', { waitUntil: 'networkidle' });
    await page.locator('footer input[type=email]').fill(`e2e${STAMP}@example.com`);
    await page.locator('footer form button[type=submit]').click();
    await page.waitForLoadState('networkidle');
    const flash = await visibleText(page, '[role=status]');
    check('Newsletter shows a confirmation', flash.length > 0, flash);
  });

  await scenario('Browse categories, filters and sorting', async () => {
    await page.goto(BASE + '/shop', { waitUntil: 'networkidle' });
    const count = await page.locator('article').count();
    check('Shop lists products', count > 0, count + ' products');
    check('Current category is highlighted', (await page.locator('a.chip-active').count()) === 1, await page.locator('a.chip-active').first().innerText());

    await page.locator('header nav a', { hasText: 'SHIRTS' }).first().click();
    await page.waitForLoadState('networkidle');
    check('Category page opens', page.url().includes('/category/shirts'), page.url());
    check('Category lists products', (await page.locator('article').count()) > 0);

    await page.locator('input[name="color[]"]').first().check({ force: true });
    await submitNavigation(page, page.locator('button:has-text("Show results")').first());
    check('Colour filter is applied', page.url().includes('color'), page.url());

    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}),
      page.locator('select#sort').selectOption('price_asc'),
    ]);
    check('Sort by price works', page.url().includes('sort=price_asc'), page.url());

    await page.goto(BASE + '/shop', { waitUntil: 'networkidle' });
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}),
      page.locator('select#sort').selectOption('price_desc'),
    ]);
    const prices = await page.locator('article').evaluateAll((cards) =>
      cards.map((c) => {
        const m = c.innerText.replace(/,/g, '').match(/JOD\s*([\d.]+)/);
        return m ? parseFloat(m[1]) : null;
      }),
    );
    const clean = prices.filter((p) => p !== null);
    check('Price sort order is correct', clean.length > 1 && clean.every((p, i) => i === 0 || clean[i - 1] >= p), clean.slice(0, 4).join(', '));
  });

  await scenario('Product detail and add to bag', async () => {
    await page.goto(BASE + '/product/wool-wrap-coat', { waitUntil: 'networkidle' });
    check('Product page opens', (await page.locator('h1').innerText()).includes('Wool Wrap Coat'), await page.locator('h1').innerText());
    check('Product photos are shown', (await page.locator('img[src*="storage/"]').count()) >= 1);
    check('Breadcrumb links back home', (await page.locator('nav[aria-label=breadcrumb] a').count()) >= 1);

    await page.locator('button[title="Ivory"]').click();
    await cartForm().getByRole('button', { name: 'M', exact: true }).click();
    const label = await cartForm().locator('button[type=submit]').innerText();
    check('Add to bag button changes after size pick', label.toLowerCase().includes('bag'), label);
    check('Stock note appears after size pick', (await page.locator('text=In stock').count()) >= 1);

    await addCoatToCart(1);
    await page.goto(BASE + '/cart', { waitUntil: 'networkidle' });
    check('Item is in the cart', (await page.locator('body').innerText()).includes('Wool Wrap Coat'));
    check('Cart badge counts the item', (await visibleText(page, '#cart-count')).trim() === '1', await visibleText(page, '#cart-count'));
  });

  await scenario('Cart quantity, coupon and shipping estimate', async () => {
    await page.goto(BASE + '/cart', { waitUntil: 'networkidle' });
    await submitNavigation(page, page.locator('form[action*="/cart/"] button[aria-label="Quantity"]').last());
    check('Quantity can be increased', (await page.locator('span.w-9').first().innerText()).trim() === '2', await page.locator('span.w-9').first().innerText());

    await page.locator('#code').fill('NOPE123');
    await page.locator('form[action$="/cart/coupon"] button[type=submit]').click();
    await page.waitForLoadState('networkidle');
    check('Unknown coupon is rejected', (await page.locator('[role=alert], [role=status]').count()) >= 1);

    await page.locator('#code').fill('WELCOME10');
    await page.locator('form[action$="/cart/coupon"] button[type=submit]').click();
    await page.waitForLoadState('networkidle');
    check('Valid coupon is accepted', (await page.locator('body').innerText()).includes('WELCOME10'));

    const shipping = page.waitForResponse((r) => r.url().includes('/cart/shipping'));
    await page.locator('form[action$="/cart/shipping"] select').selectOption({ index: 1 });
    await page.locator('form[action$="/cart/shipping"] button[type=submit]').click();
    const response = await shipping;
    let json = {};
    try { json = await response.json(); } catch {}
    check('Shipping estimate answers with a total', response.status() === 200 && json.total !== undefined, JSON.stringify(json).slice(0, 100));
  });

  await scenario('Search', async () => {
    await page.goto(BASE + '/', { waitUntil: 'networkidle' });
    await page.locator('button[aria-label="Search"]').first().click();
    await page.locator('input[name=q]').fill('coat');
    await page.locator('input[name=q]').press('Enter');
    await page.waitForLoadState('networkidle');
    check('Search results page opens', page.url().includes('/search'), page.url());
    check('Search finds products', (await page.locator('article').count()) > 0, (await page.locator('article').count()) + ' results');

    const suggest = await page.request.get(BASE + '/search/suggest?q=co');
    const data = await suggest.json();
    check('Search suggestions return products', suggest.status() === 200 && (data.products || []).length > 0);
  });

  let placedOrder = null;
  await scenario('Guest checkout with cash on delivery', async () => {
    await addCoatToCart(1);
    await page.goto(BASE + '/checkout', { waitUntil: 'networkidle' });
    check('Checkout page opens', page.url().includes('/checkout'));

    await page.locator('#name').fill('E2E Guest');
    await page.locator('#email').fill(`guest${STAMP}@example.com`);
    await page.locator('#phone').fill('0790000000');
    await page.locator('#governorate').selectOption({ index: 1 });
    await page.locator('#city').fill('Amman');
    await page.locator('#line1').fill('12 Test Street');
    await page.locator('input[name="payment_method"]').first().check();
    await page.locator('input[name="accept_terms"]').check();
    await submitNavigation(page, page.locator('button[type=submit]:has-text("Place")').first());

    check('Order thank-you page opens', page.url().includes('/checkout/thank-you/'), page.url());
    check('Thank-you page confirms the order', /thank you/i.test(await page.locator('body').innerText()));
    placedOrder = page.url().split('/').filter(Boolean).pop();

    await page.goto(BASE + '/cart', { waitUntil: 'networkidle' });
    check('Cart is empty after ordering', (await page.locator('body').innerText()).toLowerCase().includes('empty'));
  });

  const customer = { email: `e2e${STAMP}@example.com`, password: 'E2ePassword123!' };
  await scenario('Register, wishlist and account', async () => {
    await page.goto(BASE + '/register', { waitUntil: 'networkidle' });
    await page.locator('#name').fill('E2E Customer');
    await page.locator('#email').fill(customer.email);
    await page.locator('#phone').fill('0791111111');
    await page.locator('#password').fill(customer.password);
    await page.locator('#password_confirmation').fill(customer.password);
    await submitNavigation(page, page.locator('form[action$="/register"] button[type=submit]'));
    check('Registration signs the customer in', !page.url().includes('/register'), page.url());

    await page.goto(BASE + '/account', { waitUntil: 'networkidle' });
    check('Account dashboard opens', page.url().includes('/account'), page.url());

    await page.goto(BASE + '/product/cashmere-crewneck', { waitUntil: 'networkidle' });
    await page.locator('form[action*="/wishlist/"] button').first().click();
    await page.waitForLoadState('networkidle');
    await page.goto(BASE + '/account/wishlist', { waitUntil: 'networkidle' });
    check('Wishlist keeps the product', (await page.locator('body').innerText()).includes('Cashmere'));
  });

  await scenario('Sign out and sign in again', async () => {
    await page.goto(BASE + '/account', { waitUntil: 'networkidle' });
    await page.evaluate(() => {
      const form = [...document.querySelectorAll('form')].find((f) => f.action.endsWith('/logout'));
      if (form) form.submit();
    });
    await page.waitForLoadState('networkidle');
    check('Sign out works', !(await page.locator('body').innerText()).includes('Sign out'), page.url());

    await page.goto(BASE + '/login', { waitUntil: 'networkidle' });
    await page.locator('#email').fill(customer.email);
    await page.locator('#password').fill(customer.password);
    await submitNavigation(page, page.locator('form[action$="/login"] button[type=submit]'));
    check('Customer can sign in', !page.url().includes('/login'), page.url());

    await page.goto(BASE + '/account/orders', { waitUntil: 'networkidle' });
    check('Orders page opens for the customer', page.url().includes('/account/orders'));
  });

  await scenario('Contact form', async () => {
    await page.goto(BASE + '/contact', { waitUntil: 'networkidle' });
    await page.locator('#name').fill('E2E Guest');
    await page.locator('#email').fill(`guest${STAMP}@example.com`);
    await page.locator('#subject').fill('E2E question');
    await page.locator('#message').fill('Is the wool coat available in medium?');
    await submitNavigation(page, page.locator('form[action$="/contact"] button[type=submit]'));
    const flash = await visibleText(page, '[role=status]');
    check('Contact form sends a message', flash.length > 0, flash);
  });

  await scenario('Content pages and 404', async () => {
    for (const [slug, word] of [['about', 'brada'], ['faq', 'delivery'], ['shipping-returns', 'deliver'], ['size-guide', 'size']]) {
      await page.goto(`${BASE}/page/${slug}`, { waitUntil: 'networkidle' });
      const body = (await page.locator('body').innerText()).toLowerCase();
      check(`Page /${slug} opens`, body.includes(word), slug);
    }
    const missing = await page.goto(BASE + '/product/this-does-not-exist', { waitUntil: 'networkidle' });
    check('Missing product returns 404', missing.status() === 404, 'HTTP ' + missing.status());
    const missingPage = await page.goto(BASE + '/page/not-a-page', { waitUntil: 'networkidle' });
    check('Missing page returns 404', missingPage.status() === 404, 'HTTP ' + missingPage.status());
  });

  // ---------------------------------------------------------------- Mobile
  await scenario('Mobile menu, category and cart drawer', async () => {
    const mobile = watch(await browser.newContext({ viewport: { width: 390, height: 844 } }).then((c) => c.newPage()));
    mobile.setDefaultTimeout(20000);
    await mobile.goto(BASE + '/', { waitUntil: 'networkidle' });
    check('No sideways scroll on mobile', await mobile.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));

    await mobile.locator('button[aria-label="Menu"]').click();
    await mobile.waitForTimeout(500);
    const dialog = mobile.locator('[role=dialog]').first();
    check('Mobile menu opens with categories', await dialog.locator('a', { hasText: 'Knitwear' }).first().isVisible());

    await dialog.locator('button[aria-label="Close"]').first().click();
    await mobile.locator('a[href*="/product/"]').first().click();
    await mobile.waitForLoadState('networkidle');
    check('Product page is usable on mobile', (await mobile.locator('h1').count()) === 1);

    await mobile.locator('button[aria-label="Your bag"]').click();
    await mobile.waitForTimeout(600);
    check('Cart drawer opens on mobile', await mobile.locator('#mini-cart').isVisible());
    await mobile.close();
  });

  // ----------------------------------------------------------------- Admin
  const adminContext = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
  const admin = watch(await adminContext.newPage());
  admin.setDefaultTimeout(25000);
  admin.on('dialog', (d) => d.accept());

  await scenario('Admin sign in and dashboard', async () => {
    await admin.goto(BASE + '/admin/login', { waitUntil: 'networkidle' });
    const signIn = async () => {
      await admin.goto(BASE + '/admin/login', { waitUntil: 'networkidle' });
      await admin.locator('input[name=email]').fill('manager@brada.test');
      await admin.locator('input[name=password]').fill('password');
      await submitNavigation(admin, admin.locator('button[type=submit]'));
    };

    await signIn();
    if (admin.url().includes('/admin/login')) {
      // The sign-in screen allows five tries a minute; wait the window out.
      console.log('… admin sign-in was rate limited, retrying after a minute');
      await admin.waitForTimeout(61000);
      await signIn();
    }
    check('Admin signs in', admin.url().includes('/admin') && !admin.url().includes('/login'), admin.url());
    check('Dashboard shows its panels', (await admin.locator('body').innerText()).includes('Dashboard'));
  });

  await scenario('Admin sees the new order and updates it', async () => {
    await admin.goto(BASE + '/admin/orders', { waitUntil: 'networkidle' });
    const text = await admin.locator('body').innerText();
    check('New order is listed in admin', placedOrder ? text.includes(placedOrder) : false, placedOrder);
    if (placedOrder) {
      await submitNavigation(admin, admin.locator(`a:has-text("${placedOrder}")`).first());
      check('Order detail opens', admin.url().includes('/admin/orders/'), admin.url());
      const orderUrl = admin.url().replace(/\?.*$/, '');

      const status = admin.locator('select[name=status]');
      const options = await status.locator('option').evaluateAll((opts) => opts.map((o) => o.value));
      const next = options.find((o) => ['processing', 'confirmed', 'packed'].includes(o)) || options[1];
      await status.selectOption(next);
      await submitNavigation(admin, admin.locator('button:has-text("Update")').first());
      check('Order status can be updated', (await admin.locator('body').innerText()).toLowerCase().includes(next) || (await admin.locator('[role=status]').count()) > 0, next);

      const invoice = await admin.request.get(orderUrl + '/invoice');
      check('Invoice PDF downloads', invoice.status() === 200 && (invoice.headers()['content-type'] || '').includes('pdf'), invoice.status() + ' ' + invoice.headers()['content-type']);
    }
  });

  await scenario('Admin creates a product with a photo', async () => {
    const name = `E2E Test Jacket ${STAMP}`;
    const slug = `e2e-test-jacket-${STAMP}`;
    await admin.goto(BASE + '/admin/products/create', { waitUntil: 'networkidle' });
    await admin.locator('#name').fill(name);
    await admin.locator('#slug').fill(slug);
    await admin.locator('#short_description').fill('A test jacket created by the end-to-end check.');

    await admin.locator('button:has-text("Pricing")').click();
    await admin.locator('#base_price').fill('120');

    await admin.locator('button:has-text("Visibility")').click();
    await admin.locator('#status').selectOption('published');
    await submitNavigation(admin, admin.locator('button.admin-btn-primary').last());
    check('Product is saved', admin.url().includes('/admin/products/') && admin.url().includes('/edit'), admin.url());

    await admin.locator('button:has-text("Images")').first().click();
    await admin.locator('#images').setInputFiles('storage/app/public/demo/hero.jpg');
    await submitNavigation(admin, admin.locator('button.admin-btn-primary').last());

    await admin.goto(BASE + '/product/' + slug, { waitUntil: 'networkidle' });
    check('New product is live on the storefront', (await admin.locator('h1').innerText()).includes('E2E Test Jacket'), slug);
    const photo = admin.locator('img[src*="storage/"]').first();
    await photo.waitFor();
    check('Uploaded photo shows on the product', await photo.evaluate((img) => img.complete && img.naturalWidth > 0));

    await admin.goto(BASE + '/shop', { waitUntil: 'networkidle' });
    check('New product appears in the shop', (await admin.locator('body').innerText()).includes('E2E Test Jacket'));
  });

  await scenario('Admin changes the home banner photo and headline', async () => {
    await admin.goto(BASE + '/admin/banners', { waitUntil: 'networkidle' });
    const card = admin.locator('.admin-card').filter({ hasText: 'The winter edit' }).first();
    await card.locator('button:visible').first().click();
    await admin.waitForTimeout(300);
    const form = admin.locator('form[action*="/admin/banners/"]:visible').first();
    await form.locator('input[name=title]').fill(`The winter edit ${STAMP}`);
    await form.locator('input[name=image_desktop]').setInputFiles('storage/app/public/demo/knit.jpg');
    await submitNavigation(admin, form.locator('button[type=submit]'));

    await admin.goto(BASE + '/', { waitUntil: 'networkidle' });
    check('Storefront shows the new banner headline', (await admin.locator('h1').innerText()).includes(STAMP), await admin.locator('h1').innerText());
    const hero = admin.locator('img[src*="storage/"]').first();
    await hero.waitFor();
    check('Storefront shows the new banner photo', await hero.evaluate((img) => img.complete && img.naturalWidth > 0));
  });

  await scenario('Admin changes a category photo and text', async () => {
    await admin.goto(BASE + '/admin/categories', { waitUntil: 'networkidle' });
    const row = admin.locator('tr').filter({ hasText: '/category/shirts' }).first();
    await row.locator('button').last().click();
    await admin.waitForTimeout(300);
    const panel = admin.locator('form[action*="/admin/categories/"]:visible').first();
    await panel.locator('textarea[name=description]').fill('E2E category description for shirts.');
    await panel.locator('input[name=image]').setInputFiles('storage/app/public/demo/shirt.jpg');
    await submitNavigation(admin, panel.locator('button[type=submit]:has-text("Save")'));

    await admin.goto(BASE + '/category/shirts', { waitUntil: 'networkidle' });
    check('Category description shows on the storefront', (await admin.locator('body').innerText()).includes('E2E category description'));
    check('Category photo shows on the page', (await admin.locator('img[src*="storage/"]').count()) > 0);
  });

  await scenario('Admin changes a site setting', async () => {
    await admin.goto(BASE + '/admin/settings/general', { waitUntil: 'networkidle' });
    await admin.locator('[name="site_announcement_text"]').fill('E2E announcement ' + STAMP);
    await submitNavigation(admin, admin.locator('button[type=submit]').last());
    await admin.goto(BASE + '/', { waitUntil: 'networkidle' });
    // The announcement strip is styled uppercase, so compare without case.
    check('Storefront shows the new announcement', (await admin.locator('body').innerText()).toLowerCase().includes(('E2E announcement ' + STAMP).toLowerCase()));
  });

  await scenario('Admin removes the test product', async () => {
    await admin.goto(BASE + '/admin/products', { waitUntil: 'networkidle' });
    await submitNavigation(admin, admin.locator(`a:has-text("E2E Test Jacket ${STAMP}")`).first());
    await submitNavigation(admin, admin.locator('button.admin-btn-danger'));
    check('Test product is removed', !(await admin.locator('body').innerText()).includes(`E2E Test Jacket ${STAMP}`));
  });

  // ------------------------------------------------------------------ Live
  await scenario('Public preview crawl', async () => {
    const live = await browser.newContext();
    const lp = watch(await live.newPage());
    const home = await lp.goto('https://ammaral-saadi.github.io/BRADA/', { waitUntil: 'networkidle' });
    check('Public link loads', home.status() === 200, 'HTTP ' + home.status());

    const hrefs = await lp.locator('a[href]').evaluateAll((as) => [...new Set(as.map((a) => a.href).filter((h) => h.startsWith('https://ammaral-saadi.github.io/BRADA/')))]);
    const unique = hrefs.slice(0, 25);
    const broken = [];
    for (const href of unique) {
      const r = await lp.request.get(href);
      if (r.status() >= 400) broken.push(`${r.status()} ${href}`);
    }
    check('Public preview internal links work', broken.length === 0, `${unique.length} links${broken.length ? ': ' + broken.slice(0, 3).join(', ') : ''}`);

    const images = await lp.locator('img').evaluateAll((imgs) => imgs.filter((i) => i.complete && i.naturalWidth === 0).map((i) => i.src));
    check('Public preview images all load', images.length === 0, images.slice(0, 3).join(', '));
    await live.close();
  });

  await browser.close();

  if (serverErrors.length) {
    check('No server errors (HTTP 5xx) during the walk-through', false, [...new Set(serverErrors)].slice(0, 4).join(' | '));
  } else {
    check('No server errors (HTTP 5xx) during the walk-through', true);
  }

  const failed = results.filter((r) => !r.ok);
  const report = {
    base: BASE,
    date: new Date().toISOString(),
    total: results.length,
    passed: results.length - failed.length,
    failed: failed.length,
    order: placedOrder,
    results,
    screenshots: SHOTS,
  };
  fs.writeFileSync(path.join(SHOTS, 'report.json'), JSON.stringify(report, null, 2));
  console.log(`\n${report.passed}/${report.total} checks passed, ${report.failed} failed. Report: ${path.join(SHOTS, 'report.json')}`);
  process.exit(failed.length ? 1 : 0);
})();
