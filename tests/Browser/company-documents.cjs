const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const dismissAnnouncement = require('./dismiss-announcement.cjs');

(async () => {
    const base = process.env.NEXTCLOUD_TEST_URL + '/index.php/apps/gestion';
    const user = process.env.NEXTCLOUD_TEST_USER;
    const password = process.env.NEXTCLOUD_TEST_PASSWORD;
    assert.ok(process.env.NEXTCLOUD_TEST_URL && user && password, 'Supply a disposable Nextcloud instance and test account.');
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', args: ['--no-sandbox', '--disable-dev-shm-usage'] });
    try {
        const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.goto(base + '/config');
        await page.locator('[name=user]').fill(user);
        await page.locator('[name=password]').fill(password);
        await page.locator('button[type=submit]').click();
        await page.waitForURL('**/apps/gestion/**');
        await dismissAnnouncement(page);

        const request = async (path, body, method = 'POST') => {
            const response = await page.evaluate(async ({ path, body, method }) => {
                const response = await fetch(OC.generateUrl('/apps/gestion' + path), {
                    method, headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                    body: JSON.stringify(body),
                });
                return { status: response.status, data: await response.json().catch(() => null) };
            }, { path, body, method });
            assert.equal(response.status, 200, path + ' ' + JSON.stringify(response));
            return response.data;
        };
        const otherCompany = (await request('/createCompany', { mode: 'global' }, 'PUT')).id;
        const company = (await request('/createCompany', { mode: 'france' }, 'PUT')).id;
        await page.reload();
        await request('/updateConfiguration', { id: company, column: 'entreprise', data: 'Atelier test' });
        await request('/sender-profiles', { company, id: '', profile: { label: 'Agence', contact: 'Camille' } });
        await request('/devis/insert', {});
        const quote = JSON.parse(await request('/getDevis', undefined, 'PROPFIND'))[0].id;
        const invoice = (await request('/facture/insert', { devisId: quote })).id;
        const draft = (await request('/facture/insert', { devisId: quote })).id;
        await request('/updateSession', { companyID: String(otherCompany) });
        for (const [table, id] of [['devis', quote], ['facture', invoice]]) {
            const response = await page.request.get(base + '/' + table + '/' + id + '/show');
            assert.equal(response.status(), 404, 'A document from another company must be inaccessible.');
        }
        await request('/updateSession', { companyID: String(company) });
        const openInvoice = async id => {
            await page.goto(base + '/facture/' + id + '/show');
            await page.waitForFunction(() => document.documentElement.dataset.gestionDocumentReady === 'true');
            const geometry = await page.locator('.gestion-document-toolbar').evaluate(toolbar => {
                const workspace = toolbar.closest('#app-content');
                return {
                    available: workspace.clientWidth,
                    width: toolbar.getBoundingClientRect().width,
                    scroll: workspace.scrollWidth,
                    gutter: parseFloat(getComputedStyle(toolbar).paddingInlineStart),
                    toggleOffset: toolbar.querySelector('.gestion-navigation-toggle').getBoundingClientRect().left - workspace.getBoundingClientRect().left,
                };
            });
            assert.ok(Math.abs(geometry.width - geometry.available) <= 1, JSON.stringify(geometry));
            assert.ok(Math.abs(geometry.toggleOffset - geometry.gutter) <= 1, JSON.stringify(geometry));
            assert.ok(geometry.scroll <= geometry.available + 1, JSON.stringify(geometry));
        };
        const openLogos = async () => {
            await page.goto(base + '/config');
            await page.locator('#open_configuration_modal').click();
            const menu = page.locator('.configuration-section-select');
            if (await menu.isVisible()) await menu.selectOption('configuration-logos');
            else await page.locator('.configuration-section-link[href="#configuration-logos"]').click();
        };
        const setInvoiceStyle = async (color, commentVisible) => {
            await page.goto(base + '/templates');
            const editor = page.locator('[data-template-type=invoice]');
            await editor.locator('[data-template-block=comment] [data-block-visible]').setChecked(commentVisible);
            await editor.locator('[data-template-css]').fill('.block-products th { color: ' + color + '; }');
            await editor.locator('button[type=submit]').click();
            await editor.getByText('Template saved.', { exact: true }).waitFor();
        };
        const issuer = page.locator('[aria-labelledby=document-issuer]');
        await openInvoice(invoice);
        const choice = page.locator('[data-sender-choice]');
        assert.equal(await choice.locator('select').inputValue(), 'inherit');
        assert.equal(await page.locator('#factureversion').isVisible(), true);
        await choice.locator('select').selectOption({ label: 'Agence' });
        const profile = await choice.locator('select').inputValue();
        await Promise.all([page.waitForNavigation(), choice.locator('button[type=submit]').click()]);
        assert.equal(await choice.locator('select').inputValue(), profile);
        assert.match(await issuer.innerText(), /Camille/);

        await setInvoiceStyle('#225588', false);
        await openLogos();
        const png = await page.evaluate(() => {
            const canvas = document.createElement('canvas');
            canvas.width = 96;
            canvas.height = 32;
            const context = canvas.getContext('2d');
            context.fillStyle = '#225588';
            context.fillRect(0, 0, canvas.width, canvas.height);
            return canvas.toDataURL('image/png').split(',')[1];
        });
        // Upload and remove through the same controls the company owner uses.
        const logo = page.locator('[data-company-logo]');
        await logo.locator('select[name=position]').selectOption('main');
        const removeLogo = logo.locator('[data-remove-company-logo]');
        assert.equal(await removeLogo.isVisible(), false);
        await logo.locator('input[type=file]').setInputFiles({ name: 'atelier.png', mimeType: 'image/png', buffer: Buffer.from(png, 'base64') });
        await logo.locator('button[type=submit]').click();
        await removeLogo.waitFor();
        await openLogos();
        assert.equal(await removeLogo.isVisible(), true);
        await logo.locator('select[name=position]').selectOption('footer');
        assert.equal(await removeLogo.isVisible(), false);
        assert.equal(await logo.locator('[data-company-logo-state][data-position=footer]').isVisible(), true);
        await logo.locator('select[name=position]').selectOption('main');
        assert.equal(await logo.locator('[data-company-logo-state][data-position=main] img').isVisible(), true);
        await openInvoice(invoice);
        const mainLogo = page.locator('#PDFcontent .gestion-document-logo-main');
        await mainLogo.waitFor();
        const savedImage = await mainLogo.getAttribute('src');
        assert.equal(await page.locator('[data-document-block=comment]').count(), 0);
        const style = page.locator('style.gestion-document-custom-css');
        assert.match(await style.textContent(), /#225588/);
        await page.locator('#lock-document').click();
        await Promise.all([page.waitForNavigation(), page.locator('dialog[open] button.primary').click()]);
        assert.equal(await choice.count(), 0);
        assert.equal(await page.locator('#factureid').isVisible(), true);
        assert.equal(await page.locator('#factureversion').count(), 0);

        await request('/updateConfiguration', { id: company, column: 'entreprise', data: 'Nouveau nom' });
        await request('/sender-profiles', { company, id: profile, profile: { label: 'Agence', contact: 'Dominique' } });
        await setInvoiceStyle('#335511', true);
        await openLogos();
        page.once('dialog', dialog => dialog.accept());
        await removeLogo.click();
        await removeLogo.waitFor({ state: 'hidden' });
        await openLogos();
        assert.equal(await removeLogo.isVisible(), false);

        await openInvoice(draft);
        assert.equal(await choice.locator('select').inputValue(), 'inherit');
        await choice.locator('select').selectOption(profile);
        await Promise.all([page.waitForNavigation(), choice.locator('button[type=submit]').click()]);
        assert.match(await issuer.innerText(), /Nouveau nom/);
        assert.match(await issuer.innerText(), /Dominique/);
        assert.equal(await mainLogo.count(), 0);
        assert.equal(await page.locator('[data-document-block=comment]').count(), 1);
        assert.match(await style.textContent(), /#335511/);
        await page.setViewportSize({ width: 1440, height: 900 });
        await openInvoice(invoice);
        assert.match(await issuer.innerText(), /Atelier test/);
        assert.match(await issuer.innerText(), /Camille/);
        assert.equal(await mainLogo.getAttribute('src'), savedImage);
        assert.equal(await page.locator('[data-document-block=comment]').count(), 0);
        assert.match(await style.textContent(), /#225588/);
        assert.deepEqual(errors, []);
        console.log('Company settings, sender profile, logo and template follow the editable invoice while its finalized sibling preserves the original rendering.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
