// Run on a disposable Nextcloud account. Creates three companies.
const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const dismiss = require('./dismiss-announcement.cjs');

(async () => {
    const base = process.env.NEXTCLOUD_TEST_URL + '/index.php/apps/gestion';
    const browser = await chromium.launch({executablePath: '/usr/bin/chromium', args: ['--no-sandbox']});
    const login = async () => {
        const page = await browser.newPage();
        await page.goto(base + '/config');
        await page.locator('[name=user]').fill(process.env.NEXTCLOUD_TEST_USER);
        await page.locator('[name=password]').fill(process.env.NEXTCLOUD_TEST_PASSWORD);
        await page.locator('button[type=submit]').click();
        await page.waitForURL('**/apps/gestion/**');
        await dismiss(page);
        return page;
    };
    const api = (page, path, data, method = 'POST') => page.evaluate(async ({path,data,method}) => {
        const res = await fetch(OC.generateUrl('/apps/gestion/' + path), {
            method, headers: {requesttoken: OC.requestToken, 'Content-Type': 'application/json'}, ...(data === null ? {} : {body: JSON.stringify(data)}),
        });
        return {status: res.status, data: await res.json()};
    }, {path,data,method});
    try {
        const page = await login();
        const companies = {};
        for (const [mode, label] of [['france','SIREN'], ['canada','NEQ'], ['global','Legal Two']]) {
            const created = await api(page, 'createCompany', {mode}, 'PUT');
            assert.equal(created.status, 200);
            companies[mode] = created.data.id;
            const legacy = 'SIRET : 303 265 045 00018';
            assert.equal((await api(page, 'updateConfiguration', {id: created.data.id, column: 'legal_one', data: legacy})).status, 200);
            await page.goto(base + '/config');
            await page.locator('#open_configuration_modal').click();
            const registration = page.locator('#configuration_modal #legal_one');
            assert.equal(await registration.inputValue(), mode === 'france' ? '30326504500018' : legacy);
            if (mode === 'france') {
                const saved = page.waitForResponse(r => r.url().endsWith('/updateConfiguration') && r.request().postDataJSON().column === 'legal_two');
                await page.locator('#legal_two').fill('303265045');
                await page.locator('#legal_two').press('Enter');
                assert.equal((await saved).status(), 200);
                assert.equal(JSON.parse((await api(page, 'getConfiguration', null, 'PROPFIND')).data)[0].legal_two, '303265045');
            }
            await page.goto(base + '/');
            await page.locator('.dt-search input').waitFor();
            const header = page.locator('#client thead th').nth(4);
            const expected = mode === 'global' ? await page.evaluate(() => t('gestion', 'Legal Two')) : label;
            assert.ok((await header.innerText()).includes(expected));
            if (mode === 'france') {
                const headings = page.locator('#client thead .dt-column-title');
                assert.deepEqual((await headings.allTextContents()).slice(3, 5), ['SIRET', 'SIREN']);
            }
            const help = page.locator('.gestion-column-guide');
            await help.waitFor({state: 'hidden'});
            await page.locator('.menu-content #importContact + .gestion-column-help').click();
            assert.ok(await help.evaluate(el => el.matches(':modal')));
            assert.ok(await help.locator('dd').count());
            if (mode === 'france') {
                assert.deepEqual((await help.locator('dt').allTextContents()).slice(3, 5), ['SIRET', 'SIREN']);
            }
            await page.setViewportSize({width:390, height:844});
            assert.ok(await help.evaluate(el => {
                const rect = el.getBoundingClientRect();
                const pairs = [...el.querySelectorAll('dt')];
                return rect.left >= 0 && rect.right <= innerWidth && rect.bottom <= innerHeight
                    && el.scrollWidth <= el.clientWidth && pairs.every(term => term.getBoundingClientRect().bottom <= term.nextElementSibling.getBoundingClientRect().top + 1);
            }));
            await page.keyboard.press('Escape');
            await help.waitFor({state: 'hidden'});
            await page.waitForFunction(() => document.activeElement.matches('.gestion-column-help'));
            assert.ok(await page.locator('#importContact').evaluate(button => {
                const action = button.getBoundingClientRect();
                const help = button.nextElementSibling.getBoundingClientRect();
                return help.left >= action.right && Math.abs((help.top + help.bottom) - (action.top + action.bottom)) < 3;
            }));
            await page.setViewportSize({width:1280, height:800});
            assert.equal(await page.locator('#client thead .dt-column-order').last().getAttribute('tabindex'), null);
        }
        for (const [path, action] of [['produit', 'newProduit'], ['devis', 'newDevis'], ['facture', 'newInvoice']]) {
            await page.goto(base + '/' + path);
            await page.locator('.menu-content #' + action + ' + .gestion-column-help').click();
            assert.ok(await page.locator('.gestion-column-guide').evaluate(el => el.matches(':modal')));
            await page.keyboard.press('Escape');
        }
        for (const price of ['10.90', '2.10']) {
            assert.equal((await api(page, 'produit/insert', {})).status, 200);
            const rows = JSON.parse((await api(page, 'getProduits', null, 'PROPFIND')).data);
            const id = Math.max(...rows.map(row => Number(row.id)));
            assert.equal((await api(page, 'update', {table:'produit', column:'prix_unitaire', data:price, id})).status, 200);
        }
        await page.goto(base + '/produit');
        const prices = page.locator('#produit tbody [data-column=prix_unitaire]');
        await prices.nth(1).waitFor();
        await page.locator('#produit thead th').nth(2).click();
        assert.deepEqual(await prices.evaluateAll(cells => cells.map(c => Number(c.dataset.rawValue))), [2.10, 10.90]);
        await page.goto(base + '/');
        const search = page.locator('.dt-search input');
        await page.locator('#client thead th').nth(2).click();
        await page.locator('select.dt-input').selectOption('300');
        const saved = page.waitForResponse(r => r.url().endsWith('/table-preferences') && r.request().postDataJSON().state.search === 'catalogue-test');
        await search.fill('catalogue-test');
        assert.equal((await saved).status(), 200);
        const fresh = await login();
        await api(fresh, 'updateSession', {companyID: String(companies.global)});
        await fresh.goto(base + '/');
        await fresh.locator('.dt-search input').waitFor();
        assert.equal(await fresh.locator('.dt-search input').inputValue(), 'catalogue-test');
        assert.equal(await fresh.locator('select.dt-input').inputValue(), '300');
        assert.equal(await fresh.locator('#client thead th').nth(2).getAttribute('aria-sort'), 'ascending');
        await api(fresh, 'updateSession', {companyID: String(companies.canada)});
        await fresh.goto(base + '/');
        await fresh.locator('.dt-search input').waitFor();
        assert.equal(await fresh.locator('.dt-search input').inputValue(), '');
        assert.equal((await api(fresh,'table-preferences',{company: companies.global,mode:'global',name:'client',state:{order:[]}})).status,403);
        console.log('Profile headings, column help, cross-session search/order/length and company isolation passed.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
