const checkLinkedRecords = require('./linked-records.cjs');
const dismissAnnouncement = require('./dismiss-announcement.cjs');
// Opt-in on a disposable instance. Creates a company, customer, product, quote and invoice.
const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
(async () => {
    const base = process.env.NEXTCLOUD_TEST_URL || 'http://127.0.0.1:8080';
    assert.ok(process.env.NEXTCLOUD_TEST_USER && process.env.NEXTCLOUD_TEST_PASSWORD, 'Set explicit disposable-instance credentials.');
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', args: ['--no-sandbox', '--disable-dev-shm-usage'] });
    try {
        const context = await browser.newContext({ viewport: { width: 1560, height: 950 } });
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        const assertDialogCentered = async () => {
            const box = await page.locator('dialog[open]').evaluate(element => {
                const rect = element.getBoundingClientRect();
                return { x: rect.x, y: rect.y, width: rect.width, height: rect.height, viewportWidth: innerWidth, viewportHeight: innerHeight, overflow: element.scrollWidth > element.clientWidth };
            });
            assert.ok(Math.abs(box.x + box.width / 2 - box.viewportWidth / 2) <= 2, `Dialog horizontal centering: ${JSON.stringify(box)}`);
            assert.ok(Math.abs(box.y + box.height / 2 - box.viewportHeight / 2) <= 2, `Dialog vertical centering: ${JSON.stringify(box)}`);
            assert.ok(box.x >= 15 && box.y >= 15 && box.x + box.width <= box.viewportWidth - 15 && box.y + box.height <= box.viewportHeight - 15, `Dialog viewport bounds: ${JSON.stringify(box)}`);
            assert.equal(box.overflow, false, 'Dialog has no horizontal overflow');
        };
        const assertDocumentFits = async () => {
            const previous = page.viewportSize();
            for (const width of [320, 390]) {
                await page.setViewportSize({ width, height: 844 });
                const geometry = await page.locator('#app-content').evaluate(workspace => {
                    const totals = document.querySelector('#totaldevis').parentElement;
                    const viewport = workspace.getBoundingClientRect();
                    const buttons = workspace.querySelector('.gestion-document-actions');
                    buttons.scrollLeft = buttons.scrollWidth;
                    const toggle = workspace.querySelector('.gestion-navigation-toggle').getBoundingClientRect();
                    return {
                        available: workspace.clientWidth,
                        scroll: workspace.scrollWidth,
                        toggleOffset: toggle.left - viewport.left,
                        gutter: parseFloat(getComputedStyle(buttons.parentElement).paddingInlineStart),
                        totalsWidth: totals.clientWidth,
                        totalsScroll: getComputedStyle(totals).overflowX,
                    };
                });
                assert.ok(geometry.scroll <= geometry.available + 1, JSON.stringify(geometry));
                assert.ok(Math.abs(geometry.toggleOffset - geometry.gutter) <= 1, JSON.stringify(geometry));
                assert.ok(geometry.totalsWidth <= geometry.available && geometry.totalsScroll === 'auto', JSON.stringify(geometry));
            }
            await page.setViewportSize(previous);
        };
        await page.goto(`${base}/index.php/apps/gestion/config`);
        await page.locator('[name=user]').fill(process.env.NEXTCLOUD_TEST_USER);
        await page.locator('[name=password]').fill(process.env.NEXTCLOUD_TEST_PASSWORD);
        await page.getByRole('button', { name: 'Log in', exact: true }).click();
        await page.waitForURL('**/apps/gestion/**');
        await dismissAnnouncement(page);
        const api = (path, data, method = 'POST') => page.evaluate(async ({ path, data, method }) => {
            const response = await fetch(OC.generateUrl('/apps/gestion' + path), {
                method, headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                ...(data ? { body: JSON.stringify(data) } : {}),
            });
            if (response.headers.get('Content-Type')?.includes('application/pdf')) {
                const buffer = await response.arrayBuffer();
                return { status: response.status, pdf: new TextDecoder().decode(buffer.slice(0, 5)), bytes: buffer.byteLength };
            }
            return { status: response.status, data: await response.json().catch(() => null) };
        }, { path, data, method });
        const read = async path => JSON.parse((await api(path, null, 'PROPFIND')).data);
        const created = await api('/createCompany', { mode: 'france' }, 'PUT');
        assert.equal(created.status, 200);
        const company = created.data.id;
        await page.reload();
        await api('/isconfig', null, 'GET');
        await api('/updateConfiguration', { column: 'entreprise', data: 'Document lifecycle verification ' + 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.repeat(4) });
        for (const path of ['/client/insert', '/produit/insert', '/devis/insert']) assert.equal((await api(path, {})).status, 200);
        const client = (await read('/getClients'))[0].id;
        const product = (await read('/getProduits'))[0].id;
        const quote = (await read('/getDevis'))[0].id;
        const description = 'Hébergement d’un site internet sur un serveur mutualisé. Maintenance, sauvegardes et surveillance incluses. Hébergement à durée indéterminée, paiement mensuel sans engagement.';
        for (const [table, column, data, id] of [['devis', 'id_client', String(client), quote], ['produit', 'prix_unitaire', '6', product], ['produit', 'vat', '20', product], ['produit', 'description', description, product], ['client', 'entreprise', 'Example customer', client]]) assert.equal((await api('/update', { table, column, data, id })).status, 200);
        for (let i = 0; i < 10; i++) assert.equal((await api('/insertProduitDevis', { id: String(quote) })).status, 200);
        const line = JSON.parse((await api('/getProduitsById', { numdevis: String(quote) })).data)[0].pdid;
        const goQuote = async () => { await page.goto(`${base}/index.php/apps/gestion/devis/${quote}/show`); await page.waitForFunction(() => document.documentElement.dataset.gestionDocumentReady === 'true'); };
        const html = () => page.locator('#PDFcontent').evaluate(element => { const clone = element.cloneNode(true); clone.querySelectorAll('[data-html2canvas-ignore]').forEach(node => node.remove()); return clone.outerHTML; });
        await goQuote();
        assert.equal(await page.locator('#lock-document').count(), 0);
        assert.equal(await page.locator('.gestion-locked-warning').count(), 0);
        assert.equal(await page.locator('#PDFcontent button#pdf').count(), 0);
        const width = await page.locator('#produits tbody tr').first().evaluate(row => ({ description: row.querySelector('.document-description').getBoundingClientRect().width, price: row.querySelectorAll('.document-amount')[1].getBoundingClientRect().width }));
        assert.ok(width.description > width.price * 3, JSON.stringify(width));
        await assertDocumentFits();
        const delivery = await api('/personal-mail/send', { html: await html(), name: 'quote.pdf', subject: 'Test', body: 'Test', to: 'invalid-email', table: 'devis', documentId: Number(quote) });
        assert.equal(delivery.status, 400);
        assert.equal(delivery.data.documentLocked, false);
        assert.equal((await api('/update', { table: 'devis', column: 'comment', data: 'Editable after unsuccessful sending', id: quote })).status, 200);
        assert.equal((await api('/documents/lock', { table: 'devis', id: Number(quote) })).status, 400);
        const invoice = (await api('/facture/insert', { devisId: Number(quote) })).data.id;
        assert.ok(invoice);
        assert.equal((await read('/getDevis'))[0].locked, 0);
        await page.goto(`${base}/index.php/apps/gestion/devis`);
        await page.locator('.gestion-quote-lock').first().waitFor();
        assert.equal(await page.locator('.gestion-quote-lock.is-locked').count(), 0);
        await page.locator('.gestion-quote-lock').first().click();
        await page.waitForURL(`**/devis/${quote}/show`);
        await page.goto(`${base}/index.php/apps/gestion/facture/${invoice}/show`);
        await page.waitForFunction(() => document.documentElement.dataset.gestionDocumentReady === 'true');
        await assertDocumentFits();
        const toolbar = page.locator('.gestion-document-toolbar');
        assert.equal(await toolbar.locator('#pdf, #facturx, #facturx-xml, #lock-document').count(), 4);
        await page.evaluate(() => { document.getElementById('app-content').scrollTop = 600; });
        await page.waitForTimeout(100);
        const position = await toolbar.boundingBox();
        assert.ok(position.y >= 40 && position.y < 80, JSON.stringify(position));
        await toolbar.locator('#lock-document').click();
        await assertDialogCentered();
        await page.locator('dialog[open] button:not(.primary)').click();
        await page.goto(`${base}/index.php/apps/gestion/facture`);
        const draft = (await read('/getFactures'))[0];
        const serviceDate = page.locator(`#facture input[data-column="date"][data-id="${invoice}"]`);
        assert.equal(await serviceDate.inputValue(), (await read('/getDevis'))[0].date);
        const saved = page.waitForResponse(r => r.url().endsWith('/update') && r.request().postDataJSON().column === 'date');
        await serviceDate.fill('2024-02-29');
        assert.ok((await saved).ok());
        const updated = (await read('/getFactures'))[0];
        assert.equal(updated.date, '2024-02-29');
        assert.equal(updated.issued_on, draft.issued_on);
        assert.equal(updated.date_paiement, draft.date_paiement);
        assert.equal((await read('/getDevis'))[0].date, draft.date);
        await serviceDate.fill('');
        assert.equal(await serviceDate.inputValue(), updated.date);
        await page.route('**/update', route => route.fulfill({ status: 409, json: { message: 'Save refused' } }), { times: 1 });
        await serviceDate.fill('2024-03-01');
        await page.locator('.toast-error').filter({ hasText: 'Save refused' }).waitFor();
        assert.equal(await serviceDate.inputValue(), updated.date);
        await page.reload();
        assert.equal(await serviceDate.inputValue(), updated.date);
        const listLock = page.locator(`[data-lock-invoice="${invoice}"]`);
        await listLock.locator('xpath=ancestor::details').locator('summary').click();
        await page.waitForFunction(id => {
            const button = document.querySelector(`[data-lock-invoice="${id}"]`);
            const rect = button?.getBoundingClientRect();
            return rect && button.contains(document.elementFromPoint(rect.x + rect.width / 2, rect.y + rect.height / 2));
        }, invoice);
        await listLock.click();
        await assertDialogCentered();
        for (const viewport of [{ width: 390, height: 844 }, { width: 844, height: 390 }, { width: 320, height: 568 }]) {
            await page.setViewportSize(viewport);
            await assertDialogCentered();
        }
        await page.locator('dialog[open] button:not(.primary)').click();
        assert.equal((await read('/getDevis'))[0].locked, 0);
        await page.setViewportSize({ width: 1560, height: 950 });
        await listLock.locator('xpath=ancestor::details').locator('summary').click();
        await listLock.click();
        await Promise.all([page.waitForEvent('domcontentloaded'), page.locator('dialog[open] button.primary').click()]);
        await page.locator('.gestion-status').first().waitFor();
        assert.equal(await page.locator(`[data-lock-invoice="${invoice}"]`).count(), 0);
        assert.equal(await serviceDate.isDisabled(), true);
        assert.equal(await serviceDate.inputValue(), updated.date);
        await page.goto(`${base}/index.php/apps/gestion/facture/${invoice}/show`);
        await page.waitForFunction(() => document.documentElement.dataset.gestionDocumentReady === 'true');
        await page.waitForFunction(() => document.querySelector('[data-document-lock]')?.dataset.locked === '1');
        assert.ok((await page.locator('#PDFcontent').innerText()).includes(updated.date));
        assert.equal((await api('/update', { table: 'facture', column: 'date', data: '2024-03-01', id: invoice })).status, 409);
        assert.equal((await api('/update', { table: 'facture', column: 'status_paiement', data: 'Paid', id: invoice })).status, 200);
        assert.equal((await api('/update', { table: 'facture', column: 'type_paiement', data: '10', id: invoice })).status, 409);
        assert.equal((await api('/update', { table: 'produit_devis', column: 'quantite', data: '4', id: line })).status, 409);
        const invoicePdf = await api('/generatePDF', { html: await html(), name: 'invoice-lifecycle.pdf', folder: '/Gestion verification/' });
        assert.equal(invoicePdf.status, 200, JSON.stringify(invoicePdf));
        assert.equal(invoicePdf.pdf, '%PDF-');
        await goQuote();
        assert.equal(await page.locator('.gestion-locked-warning').count(), 1);
        assert.match(await page.locator('.gestion-locked-warning').innerText(), /linked invoice has been finalized/);
        assert.equal(await page.locator('#PDFcontent .editable, #PDFcontent .editableNumber, #PDFcontent .editableComment').count(), 0);
        assert.equal(await page.locator('#produits thead th').count(), await page.locator('#produits tbody tr').first().locator('td').count());
        const quotePdf = await api('/generatePDF', { html: await html(), name: 'quote-lifecycle.pdf', folder: '/Gestion verification/' });
        assert.equal(quotePdf.status, 200, JSON.stringify(quotePdf));
        assert.equal(quotePdf.pdf, '%PDF-');
        assert.equal((await api('/update', { table: 'devis', column: 'comment', data: 'Blocked', id: quote })).status, 409);
        await page.goto(`${base}/index.php/apps/gestion/devis`);
        await page.locator('.gestion-quote-lock.is-locked').first().waitFor();
        await page.locator('.gestion-quote-lock.is-locked').first().click();
        await page.waitForURL(`**/devis/${quote}/show`);
        await page.waitForFunction(() => document.documentElement.dataset.gestionDocumentReady === 'true');
        await page.setViewportSize({ width: 390, height: 844 });
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
        assert.ok(await page.locator('.gestion-document-table-scroll').evaluate(element => element.scrollWidth > element.clientWidth));
        await checkLinkedRecords(page, base);
        fs.writeFileSync(process.env.NEXTCLOUD_TEST_FIXTURE || '/tmp/gestion-e2e-fixture.json', JSON.stringify({ company, client, product, quote, line, invoice }));
        assert.deepEqual(errors, []);
        console.log('Document checks passed: centered confirmation on desktop and mobile, editable quote after sending/draft invoice, invoice-only finalization, sticky actions, wider designation, clickable lock states, immutable invoice/quote and downloadable PDFs, mobile scroll. No external delivery.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
