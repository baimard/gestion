// Opt-in with a fresh disposable account. Exercises creation from the app root and from My company.
const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const dismissAnnouncement = require('./dismiss-announcement.cjs');

(async () => {
    const base = (process.env.NEXTCLOUD_TEST_URL || 'http://127.0.0.1:8080') + '/index.php/apps/gestion';
    const user = process.env.NEXTCLOUD_TEST_USER;
    const password = process.env.NEXTCLOUD_TEST_PASSWORD;
    assert.ok(user && password, 'Supply a disposable account without companies');
    const browser = await chromium.launch({executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', args: ['--no-sandbox', '--disable-dev-shm-usage']});
    try {
        const page = await browser.newPage();
        await page.goto(base + '/');
        await page.locator('[name=user]').fill(user);
        await page.locator('[name=password]').fill(password);
        await page.locator('button[type=submit]').click();
        await page.waitForURL('**/apps/gestion/**');
        await dismissAnnouncement(page);
        const selector = page.locator('#CurrentCompany-select');
        assert.equal(await selector.locator('option').count(), 0);
        const expected = new Map();
        for (const mode of ['global', 'canada']) {
            await page.locator('#newCompany').click();
            await page.locator('#new-company-mode').selectOption(mode);
            await page.locator('#confirm-create-company').click();
            await page.locator('#configuration_modal').waitFor();
            const name = page.locator('#entreprise');
            await page.waitForFunction(() => document.activeElement?.id === 'entreprise');
            assert.equal(new URL(page.url()).pathname, new URL(base).pathname + '/config');
            assert.equal(await page.locator('#company-mode').inputValue(), mode);
            const id = await selector.inputValue();
            assert.ok(id && !expected.has(id));
            assert.equal(await name.getAttribute('data-id'), id);
            const value = 'Test ' + mode;
            expected.set(id, value);
            const saved = page.waitForResponse(r => r.url().endsWith('/updateConfiguration') && r.request().postDataJSON().column === 'entreprise');
            await name.fill(value);
            await name.press('Tab');
            assert.equal((await saved).status(), 200);
            await page.locator('#configuration_modal .modalClose').click();
            await page.reload();
            await page.locator('#newCompany').waitFor();
            assert.equal(await page.locator('#configuration_modal').isVisible(), false);
            for (const [company, label] of expected) assert.ok((await selector.locator('option[value="' + company + '"]').innerText()).includes(label));
        }
        const staleEdit = await page.evaluate(async id => {
            const response = await fetch(OC.generateUrl('/apps/gestion/updateConfiguration'), {
                method: 'POST', headers: {'Content-Type': 'application/json', requesttoken: OC.requestToken},
                body: JSON.stringify({column: 'entreprise', data: 'Stale change', id}),
            });
            return response.status;
        }, [...expected.keys()][0]);
        assert.equal(staleEdit, 409);
        for (const width of [390, 1400]) {
            await page.setViewportSize({width, height: 900});
            await page.goto(base + '/legalnotice');
            for (const mode of ['global', 'france', 'canada']) {
                await page.locator('.gestion-legal-cards a[href$="/' + mode + '"]').click();
                await page.locator('.gestion-legal-detail article h1').waitFor();
                assert.ok(await page.locator('.gestion-legal-detail article section').count() >= 2);
                assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
                if (mode === 'france') {
                    await page.locator('article a[href$="/legalnotice/france"]').click();
                    await page.locator('article h1').waitFor();
                    assert.match(await page.locator('article').innerText(), /2022/);
                }
                await page.locator('.gestion-legal-back').click();
            }
        }
        console.log('Company creation opens the correct editable record, names persist, and all guides are reachable on mobile and desktop.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
