// Opt-in on a disposable Nextcloud account. Requires Playwright Chromium and pdftotext.
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');
const dismissAnnouncement = require('./dismiss-announcement.cjs');

(async () => {
    const base = process.env.NEXTCLOUD_TEST_URL + '/index.php/apps/gestion';
    const browser = await chromium.launch({executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', args: ['--no-sandbox']});
    try {
        const page = await browser.newPage();
        const errors = [];
        page.on('pageerror', e => errors.push(e.message));
        await page.goto(base + '/config');
        await page.locator('[name=user]').fill(process.env.NEXTCLOUD_TEST_USER);
        await page.locator('[name=password]').fill(process.env.NEXTCLOUD_TEST_PASSWORD);
        await page.locator('button[type=submit]').click();
        await page.waitForURL('**/apps/gestion/**');
        const api = (path, data, method = 'POST') => page.evaluate(async ({path, data, method}) => {
            const response = await fetch(OC.generateUrl('/apps/gestion' + path), {
                method, headers: {'Content-Type': 'application/json', requesttoken: OC.requestToken},
                ...(data ? {body: JSON.stringify(data)} : {}),
            });
            if (!response.ok) throw Error(path + ' ' + response.status);
            return response.json();
        }, {path, data, method});
        const read = async path => JSON.parse(await api(path, null, 'PROPFIND'));
        const selectTaxes = async (target, ids) => {
            await page.locator('[data-select-taxes=' + target + ']').click();
            const picker = page.locator('#custom-tax-picker');
            for (const id of ids) await picker.locator('input[value="' + id + '"]').check();
            await Promise.all([page.waitForNavigation(), picker.locator('[type=submit]').click()]);
        };
        for (const mode of ['global', 'canada']) {
            const { id: company } = await api('/createCompany', {mode}, 'PUT');
            if (mode === 'canada') await api('/company/billing-mode', {company, mode, tax: 'gst'});
            await page.goto(base + '/config');
            await dismissAnnouncement(page);
            await page.locator('#open_configuration_modal').click();
            await page.locator('a[href="#configuration-invoicing"]').click();
            const editor = page.locator('#company-tax-editor');
            const ids = [];
            for (const [name, rate] of [['City & district', '7.5'], ['Regional fee', '2.25']]) {
                await editor.locator('select').selectOption('');
                await editor.locator('[name=taxName]').fill(name);
                await editor.locator('[name=rate]').fill(rate);
                const saved = page.waitForResponse(r => r.url().endsWith('/company/taxes'));
                await editor.locator('[type=submit]').click();
                const response = await saved;
                assert.ok(response.ok());
                ids.push((await response.json()).id);
            }
            await page.locator('#configuration_modal .modalClose').click();
            for (const path of ['/client/insert', '/produit/insert', '/devis/insert']) await api(path, {});
            const client = (await read('/getClients'))[0].id;
            const product = (await read('/getProduits'))[0].id;
            const quote = (await read('/getDevis'))[0].id;
            for (const [table, column, data, id] of [
                ['devis','id_client',String(client),quote], ['produit','prix_unitaire','100',product],
                ['produit','description','Service',product], ['produit','vat','0',product],
            ]) await api('/update', { table, column, data, id });
            await api('/insertProduitDevis', {id: String(quote)});
            await page.goto(base + '/produit');
            await selectTaxes('produit', ids);
            await page.goto(base + '/devis/' + quote + '/show');
            await selectTaxes('devis', ids);
            const verify = async () => {
                await page.waitForFunction(() => document.documentElement.dataset.gestionDocumentReady === 'true');
                const totals = page.locator('#totaldevis tbody tr');
                for (const [label, amount] of [['City & district', /7[,.]50/], ['Regional fee', /2[,.]25/]]) {
                    const row = totals.filter({hasText: label});
                    assert.equal(await row.count(), 1);
                    assert.match(await row.locator('td').nth(3).innerText(), amount);
                }
                const gross = mode === 'global' ? /109[,.]75/ : /114[,.]75/;
                assert.match(await page.locator('#totalglobal').innerText(), gross);
                const download = page.waitForEvent('download');
                await page.locator('#pdf').click();
                const pdf = execFileSync('pdftotext', ['-layout', await (await download).path(), '-'], {encoding:'utf8'});
                assert.match(pdf, /City & district[^\n]*7[,.]50/);
                assert.match(pdf, /Regional fee[^\n]*2[,.]25/);
                assert.match(pdf, gross);
            };
            await verify();
            const { id: invoice } = await api('/facture/insert', {devisId: Number(quote)});
            await api('/documents/lock', {table:'facture', id: invoice});
            await api('/company/taxes', {company, id: ids[0], name: 'Updated rate', rate: '15'});
            await page.goto(base + '/facture/' + invoice + '/show');
            await verify();
            await page.goto(base + '/statistique');
            await page.locator('#Statistical tbody tr').first().waitFor();
            assert.equal(await page.locator('#statistics-tabs [role=tab]').count(), 2);
            assert.equal(await page.locator('#invoice-comparison').count(), 0);
            await page.getByRole('tab', {name:'Taxes collected'}).click();
            assert.equal(await page.locator('#Statistical').isVisible(), false);
            const report = page.locator('#tax-groups .gestion-tax-group');
            await report.waitFor();
            assert.match(await report.locator('strong').innerText(), mode === 'global' ? /9[,.]75/ : /14[,.]75/);
            assert.match(await report.innerText(), /City & district/);
            assert.doesNotMatch(await report.innerText(), /Updated rate/);
            assert.equal(await report.locator('tbody tr').filter({hasText: /GST|TPS/}).count(), mode === 'canada' ? 1 : 0);
            assert.equal(await report.locator('tbody tr').filter({hasText: /Manual tax|Taxe manuelle/}).count(), mode === 'global' ? 1 : 0);
        }
        assert.deepEqual(errors, []);
        console.log('Verified Global and Québec tax totals in quotes, locked invoice PDFs and monthly statistics.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
