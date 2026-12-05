// Run on a disposable Nextcloud account. Requires Playwright Firefox and pdftotext.
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { firefox } = require('playwright');
const dismissAnnouncement = require('./dismiss-announcement.cjs');

(async () => {
    const base = process.env.NEXTCLOUD_TEST_URL + '/index.php/apps/gestion';
    const browser = await firefox.launch();
    try {
        const page = await browser.newPage({ viewport: { width: 1100, height: 610 } });
        const errors = [];
        page.on('pageerror', e => errors.push(e.message));
        await page.goto(base + '/config');
        await page.locator('[name=user]').fill(process.env.NEXTCLOUD_TEST_USER);
        await page.locator('[name=password]').fill(process.env.NEXTCLOUD_TEST_PASSWORD);
        await page.locator('button[type=submit]').click();
        await page.waitForURL('**/apps/gestion/**');
        const api = (path, data, method = 'POST') => page.evaluate(async ({ path, data, method }) => {
            const response = await fetch(OC.generateUrl('/apps/gestion' + path), {
                method, headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                ...(data ? {body: JSON.stringify(data)} : {}),
            });
            if (!response.ok) throw Error(path + ' ' + response.status);
            return response.json();
        }, { path, data, method });
        const read = async path => JSON.parse(await api(path, null, 'PROPFIND'));
        const { id: company } = await api('/createCompany', {mode: 'canada'}, 'PUT');
        await page.reload();
        await dismissAnnouncement(page);
        await page.locator('#open_configuration_modal').click();
        const email = page.locator('#configuration-general #mail');
        await page.waitForFunction(id => document.getElementById('mail').dataset.id === String(id), company);
        assert.equal(await email.inputValue(), '');
        await email.fill('test@example.test');
        await email.press('Tab');
        await page.locator('#configuration-general #telephone').scrollIntoViewIfNeeded();
        assert.ok(await page.locator('.configuration-sections').evaluate(el => el.scrollTop > 0));
        await page.locator('#configuration_modal .modalClose').click();
        const main = page.locator('#app-content');
        assert.ok(await main.evaluate(el => {
            el.scrollTop = el.scrollHeight;
            return el.scrollTop > 0 && el.scrollTop + el.clientHeight >= el.scrollHeight - 1
                && el.getBoundingClientRect().bottom <= innerHeight + 1;
        }), 'The last row must be reachable inside the Firefox viewport');
        for (const [column, data] of [['entreprise', 'Example Inc.'], ['legal_one', '123456789RT0001'], ['legal_two', '1234567890TQ0001']]) {
            await api('/updateConfiguration', { id: company, column, data });
        }
        for (const path of ['/client/insert', '/produit/insert', '/devis/insert']) await api(path, {});
        const client = (await read('/getClients'))[0];
        const product = (await read('/getProduits'))[0];
        const quote = (await read('/getDevis'))[0];
        assert.equal(client.legal_one, '');
        assert.equal(product.reference, '');
        const oldReference = await page.evaluate(() => OC.L10N.translate('gestion', 'Reference'));
        await api('/update', { table: 'produit', column: 'reference', data: oldReference, id: product.id });
        await page.goto(base + '/produit');
        const ref = page.locator('#produit [data-column=reference]').first();
        await ref.waitFor();
        assert.equal(await ref.innerText(), oldReference);
        await ref.click();
        assert.equal(await ref.innerText(), '');
        await ref.press('Tab');
        assert.equal(await ref.innerText(), oldReference);
        await ref.click();
        assert.equal(await ref.innerText(), '');
        await ref.pressSequentially('QC-100');
        const saved = page.waitForResponse(r => r.url().endsWith('/update'));
        await ref.press('Tab');
        assert.ok((await saved).ok());
        assert.equal((await read('/getProduits'))[0].reference, 'QC-100');
        for (const header of await page.locator('#produit th').evaluateAll(ths => ths.map(th => th.title))) {
            assert.doesNotMatch(header, /French|France|TVA|VAT|français/i);
        }
        for (const [table, column, data, id] of [
            ['devis','id_client',String(client.id),quote.id], ['devis','date','2020-02-29',quote.id],
            ['produit','prix_unitaire','100',product.id], ['produit','description','Service',product.id],
        ]) await api('/update', { table, column, data, id });
        await api('/insertProduitDevis', {id: String(quote.id)});
        const conflict = 'This record is still referenced by another document.';
        const translatedMessage = '[test translation] ' + conflict;
        await page.evaluate(({ key, value }) => OC.L10N.register('gestion', { [key]: value }),
            { key: conflict, value: translatedMessage });
        page.once('dialog', confirm => confirm.accept());
        const refused = page.waitForResponse(r => r.url().endsWith('/delete'));
        await page.locator('#produit .deleteItem').click();
        const response = await refused;
        assert.equal(response.status(), 409);
        const { message } = await response.json();
        assert.equal(message, conflict);
        await page.locator('.toast-error').filter({ hasText: translatedMessage }).waitFor();
        const {id: invoice} = await api('/facture/insert', { devisId: Number(quote.id) });
        await api('/update', { table: 'facture', column: 'date_paiement', data: '2030-01-15', id: invoice });
        await page.goto(base + '/facture');
        const means = page.locator('#facture select[data-column=type_paiement]');
        await means.waitFor();
        assert.equal(await means.inputValue(), '30');
        assert.equal(await means.locator('option[value="58"]').count(), 0);
        const changed = page.waitForResponse(r => r.url().endsWith('/update'));
        await means.selectOption('interac');
        assert.ok((await changed).ok());
        const row = (await read('/getFactures'))[0];
        assert.notEqual(row.issued_on, row.date);
        const goInvoice = async () => {
            await page.goto(base + '/facture/' + invoice + '/show');
            await page.waitForFunction(() => document.documentElement.dataset.gestionDocumentReady === 'true');
        };
        await goInvoice();
        const badges = await page.locator('[data-document-lock] .gestion-status').allTextContents();
        assert.equal(new Set(badges).size, 2);
        assert.match(badges[0], /Québec/);
        const assertDocument = text => {
            for (const date of [row.issued_on, '2020-02-29', '2030-01-15']) assert.ok(text.includes(date), date);
            assert.match(text, /Interac/);
            for (const [tax, registration] of [['GST|TPS', '123456789RT0001'], ['QST|TVQ', '1234567890TQ0001']]) {
                const labelled = new RegExp('(?:' + tax + ')\\s*:\\s*' + registration, 'g');
                assert.equal([...text.matchAll(labelled)].length, 2, registration);
            }
            assert.match(text, /114[,.]98/);
        };
        assertDocument(await page.locator('#PDFcontent').innerText());
        await api('/documents/lock', { table: 'facture', id: invoice });
        await goInvoice();
        assert.equal(await page.locator('#lock-document').isVisible(), false);
        const download = page.waitForEvent('download');
        await page.locator('#pdf').click();
        const file = await download;
        assertDocument(execFileSync('pdftotext', ['-layout', await file.path(), '-'], { encoding: 'utf8' }));
        assert.deepEqual(errors, []);
        console.log('Firefox ' + browser.version() + ' passed Québec editing, scrolling, payments, dates, status and PDF checks.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
