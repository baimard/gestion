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
        const {id: company} = await api('/createCompany', {mode: 'global'}, 'PUT');
        const field = page.locator('textarea#mentions_default');
        const openSettings = async () => {
            await page.goto(base + '/config');
            await dismissAnnouncement(page);
            await page.locator('#open_configuration_modal').click();
            await page.locator('a[href="#configuration-invoicing"]').click();
            await page.waitForFunction(id => document.querySelector('textarea#mentions_default').dataset.id === String(id), company);
        };
        const notice = 'Délai de paiement le 5ième jour du mois suivant la réception des livrables.\n'
            + 'En cas de retard, une pénalité au taux annuel de 5 % sera appliquée.\n\n'
            + 'TVA non applicable, art. 293B du CGI.\n<em>Été & Noël</em>';
        await openSettings();
        for (const text of [notice, notice + ' Révisé.', notice]) {
            await field.fill(text);
            const saved = page.waitForResponse(r => r.url().endsWith('/updateConfiguration') && r.request().postDataJSON().column === 'mentions_default');
            await field.press('Tab');
            assert.ok((await saved).ok());
            await openSettings();
            assert.equal(await field.inputValue(), text);
        }
        // Recreate the legacy input, including a literal backslash and another escaped ampersand.
        await api('/updateConfiguration', { id: company, column: 'mentions_default',
            data: notice.replace('Délai', 'D\\&eacute;lai').replace('réception', 'r&amp;eacute;ception') });
        await openSettings();
        assert.equal(await field.inputValue(), notice);
        await api('/devis/insert', {});
        const quote = JSON.parse(await api('/getDevis', null, 'PROPFIND'))[0].id;
        await api('/produit/insert', {});
        const product = JSON.parse(await api('/getProduits', null, 'PROPFIND'))[0].id;
        await api('/update', { table: 'produit', column: 'description', data: 'Cr&amp;amp;egrave;me brûlée', id: product });
        await page.goto(base + '/produit');
        const description = page.locator('#produit [data-column=description]').first();
        await description.waitFor();
        assert.equal(await description.innerText(), 'Crème brûlée');
        await api('/insertProduitDevis', { id: String(quote) });
        await api('/insertProduitDevis', { id: String(quote) });
        const lines = JSON.parse(await api('/getProduitsById', {numdevis: quote}));
        for (const [i, line] of lines.entries()) {
            await api('/update', {table:'produit_devis', column:'comment', data: i ? 'AlphaLine' : 'ZuluLine', id:line.pdid});
        }
        const {id: invoice} = await api('/facture/insert', {devisId: Number(quote)});
        await api('/documents/lock', {table:'facture', id: invoice});
        await api('/updateConfiguration', { id: company, column: 'mentions_default', data:'Autres conditions' });
        for (const [kind, id] of [['devis', quote], ['facture', invoice]]) {
            await page.goto(base + '/' + kind + '/' + id + '/show');
            await page.waitForFunction(() => document.documentElement.dataset.gestionDocumentReady === 'true');
            const printed = page.locator('#mentions_default');
            assert.equal(await printed.innerText(), notice);
            assert.equal(await printed.locator('em').count(), 0);
            const comments = page.locator('#produits .document-comment');
            assert.match(await comments.first().innerText(), /ZuluLine/);
            await page.locator('#produits thead th').nth(kind === 'devis' ? 3 : 2).getByRole('button').click();
            assert.match(await comments.first().innerText(), /AlphaLine/);
            const download = page.waitForEvent('download');
            await page.locator('#pdf').click();
            const file = await download;
            const pdf = execFileSync('pdftotext', ['-layout', await file.path(), '-'], { encoding:'utf8' });
            for (const part of ['Délai de paiement', 'réception des livrables', 'une pénalité', '5 % sera appliquée', '293B du CGI.', '<em>Été & Noël</em>', 'Crème brûlée']) {
                assert.ok(pdf.includes(part), part);
            }
            assert.ok(pdf.indexOf('ZuluLine') >= 0 && pdf.indexOf('AlphaLine') > pdf.indexOf('ZuluLine'), 'PDF preserves authored line order');
            assert.doesNotMatch(pdf, /&(?:amp;)*eacute;/);
        }
        console.log('Accented company terms, legacy entities, literal markup and line breaks passed on screen and in both PDFs.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
