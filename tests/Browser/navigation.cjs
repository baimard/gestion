const dismissAnnouncement = require('./dismiss-announcement.cjs');
// Opt-in read-only navigation checks on a disposable Nextcloud instance.
const { chromium } = require('playwright');
const assert = require('node:assert/strict');

(async () => {
    const base = process.env.NEXTCLOUD_TEST_URL || 'http://127.0.0.1:8080';
    assert.ok(process.env.NEXTCLOUD_TEST_USER && process.env.NEXTCLOUD_TEST_PASSWORD, 'Set disposable-instance credentials.');
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', args: ['--no-sandbox', '--disable-dev-shm-usage'] });
    try {
        const context = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.goto(`${base}/index.php/apps/gestion/config`);
        await page.locator('[name=user]').fill(process.env.NEXTCLOUD_TEST_USER);
        await page.locator('[name=password]').fill(process.env.NEXTCLOUD_TEST_PASSWORD);
        await page.locator('button[type=submit]').click();
        await page.waitForURL('**/apps/gestion/**');
        await dismissAnnouncement(page);
        const toggle = page.locator('.gestion-navigation-toggle');
        const navigation = page.locator('#app-navigation');
        const close = page.locator('.gestion-navigation-close');
        const ready = () => page.waitForFunction(() => document.querySelector('.gestion-navigation-toggle')?.dataset.navigationToggleInitialized === 'true');
        const assertPageGeometry = async () => {
            const dimensions = await page.locator('#contentTable').evaluate(main => {
                const workspace = main.closest('#app-content');
                return {
                    available: workspace.clientWidth,
                    width: main.getBoundingClientRect().width,
                    scrollWidth: workspace.scrollWidth,
                    toggleOffset: main.querySelector('.gestion-navigation-toggle').getBoundingClientRect().left - workspace.getBoundingClientRect().left,
                    gutter: parseFloat(getComputedStyle(main).paddingInlineStart),
                };
            });
            const label = page.url() + ' at ' + page.viewportSize().width + 'px ' + JSON.stringify(dimensions);
            assert.ok(Math.abs(dimensions.width - dimensions.available) <= 1, label);
            assert.ok(dimensions.scrollWidth <= dimensions.available + 1, label);
            assert.ok(Math.abs(dimensions.toggleOffset - dimensions.gutter) <= 1, label);
        };
        const assertClosed = async () => {
            assert.equal(await toggle.getAttribute('aria-expanded'), 'false');
            assert.equal(await navigation.isVisible(), false);
            assert.equal(await page.locator('#app-content').evaluate(el => el.inert), false);
            assert.equal(await page.locator('.gestion-navigation-backdrop').isVisible(), false);
        };
        const open = async () => {
            await toggle.tap();
            const rect = await navigation.boundingBox();
            const viewport = page.viewportSize();
            assert.ok(rect && rect.x >= 0 && rect.x + rect.width <= viewport.width && rect.y >= 0 && rect.height > 100, JSON.stringify(rect));
            assert.equal(await toggle.getAttribute('aria-expanded'), 'true');
            assert.equal(await page.locator('#app-content').evaluate(el => el.inert), true);
            assert.equal(await close.evaluate(el => document.activeElement === el), true);
        };
        await ready();
        await page.locator('[aria-labelledby="save-folder-heading"] .gestion-section-icon svg path').waitFor({ state: 'attached' });
        for (const viewport of [{ width: 320, height: 568 }, { width: 390, height: 844 }, { width: 844, height: 390 }, { width: 768, height: 1024 }, { width: 1023, height: 768 }]) {
            await page.setViewportSize(viewport);
            await assertPageGeometry();
            await assertClosed();
            await open();
            await close.tap();
            await assertClosed();
            assert.equal(await toggle.evaluate(el => document.activeElement === el), true);
            await open();
            await page.touchscreen.tap(viewport.width - 8, 90);
            await assertClosed();
            await open();
            await page.keyboard.press('Escape');
            await assertClosed();
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
        }
        await page.setViewportSize({ width: 390, height: 844 });
        // Click real links: a CSS class alone does not prove a menu works.
        for (const suffix of ['/devis', '/facture', '/produit', '/statistique', '/legalnotice', '/support', '/help', '/release-notes', '/config']) {
            await open();
            const link = navigation.locator(`a[href$="${suffix}"]`).first();
            const url = await link.getAttribute('href');
            await Promise.all([page.waitForEvent('domcontentloaded'), link.tap()]);
            assert.equal(new URL(page.url()).pathname, new URL(url, base).pathname);
            await ready();
            await assertClosed();
            await page.setViewportSize({ width: 1920, height: 1080 });
            await assertPageGeometry();
            await page.setViewportSize({ width: 390, height: 844 });
            await assertPageGeometry();
            const content = page.locator('.gestion-project-page');
            if (['/support', '/help', '/release-notes'].includes(suffix)) {
                assert.ok(await content.evaluate(el => getComputedStyle(el).backgroundColor
                    === getComputedStyle(el.closest('#app-content')).backgroundColor), suffix + ' uses the active theme');
                const header = content.locator('header');
                const title = await header.locator('h1').boundingBox();
                const toggle = await header.locator('button').boundingBox();
                const firstBlock = await header.locator('+ *').boundingBox();
                assert.ok(title.x >= toggle.x + toggle.width && title.y < toggle.y + toggle.height, suffix);
                assert.ok(firstBlock.y >= title.y + title.height && firstBlock.y < page.viewportSize().height, suffix);
                assert.ok(firstBlock.x + firstBlock.width <= page.viewportSize().width, suffix);
            }
            if (suffix === '/support') {
                const thanks = content.locator('li:has(a[href="https://github.com/yvespo56"])');
                assert.equal(await thanks.locator('a[href="https://github.com/baimard/gestion/issues/732"]').count(), 1);
                assert.equal(await content.locator('a[href="https://github.com/OursSansPlus"]').count(), 1);
            } else if (suffix === '/help') {
                assert.equal(await content.locator('a[href*="/issues/new"]').count(), 1);
            } else if (suffix === '/release-notes') {
                assert.match(await content.innerText(), /Qonto/);
            }
        }
        // The template editor must also fit when the desktop sidebar uses part of a tablet screen.
        await page.locator('#contentTable a[href$="/templates"]').click();
        await ready();
        for (const width of [320, 1024, 1920]) {
            await page.setViewportSize({ width, height: 900 });
            await assertPageGeometry();
        }
        await page.goto(`${base}/index.php/apps/gestion/config`);
        await ready();
        for (const width of [390, 1440]) {
            await page.setViewportSize({width, height: 844});
            const guide = page.locator('#gestion-guide');
            const create = page.locator('#company-create-dialog');
            assert.equal(await guide.count(), 0);
            assert.equal(await create.isVisible(), false);
            if (width < 1024) await open();
            await navigation.locator('[data-start-guide]').click();
            await guide.waitFor();
            for (const route of ['config', 'index', 'produit', 'devis', 'facture']) {
                const link = navigation.locator('[data-guide-route="' + route + '"]');
                await page.waitForFunction(route => {
                    const target = document.querySelector('[data-guide-route="' + route + '"]').getBoundingClientRect();
                    const spot = document.querySelector('.gestion-guide-highlight').getBoundingClientRect();
                    return target.width > 0 && Math.abs(spot.top - target.top) < 2 && Math.abs(spot.left - target.left) < 2;
                }, route);
                assert.equal(await guide.locator('[data-guide-open]').getAttribute('href'), await link.evaluate(el => el.href));
                if (route === 'facture') break;
                await guide.locator('[data-guide-next]').click();
            }
            assert.equal(await guide.locator('[data-guide-next]').isVisible(), false);
            if (width < 1024) await page.keyboard.press('Escape');
            else await guide.locator('[data-guide-end]').click();
            await guide.waitFor({state: 'detached'});
            assert.equal(await page.evaluate(() => sessionStorage.getItem('gestion.billingTour.v4')), null);
            await page.reload();
            await ready();
            assert.equal(await guide.count(), 0);
            await page.locator('#newCompany').click();
            assert.equal(await create.evaluate(el => el.matches(':modal')), true);
            await create.locator('#cancel-create-company').click();
            assert.equal(await create.isVisible(), false);
        }
        await page.setViewportSize({width: 390, height: 844});
        await page.locator('.gestion-navigation-toggle[aria-expanded="false"]').waitFor();
        await open();
        await navigation.locator('#about [aria-hidden=true]').tap();
        await page.locator('dialog[open], .modal[style*="display: block"]').first().waitFor();
        await assertClosed();
        await page.keyboard.press('Escape');
        await page.reload();
        await ready();
        await open();
        await page.setViewportSize({ width: 1440, height: 1000 });
        await page.waitForFunction(() => !document.getElementById('app-content').inert);
        assert.equal(await navigation.isVisible(), true);
        assert.equal(await page.locator('.gestion-navigation-backdrop').isVisible(), false);
        await toggle.click();
        assert.equal(await navigation.isVisible(), false);
        await toggle.click();
        assert.equal(await navigation.isVisible(), true);
        await page.setViewportSize({ width: 390, height: 844 });
        await page.locator('.gestion-navigation-toggle[aria-expanded="false"]').waitFor();
        await assertClosed();
        assert.deepEqual(errors, []);
        console.log('Navigation passed: visible panel, touch links, scrolling, close button, backdrop, Escape/focus, background isolation, five mobile sizes and desktop transitions.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
