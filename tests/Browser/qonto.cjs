// Use a disposable France company containing a finalized invoice.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { chromium } = require('playwright');
const dismissAnnouncement = require('./dismiss-announcement.cjs');

(async () => {
    const { company, invoice } = JSON.parse(fs.readFileSync(process.env.NEXTCLOUD_TEST_FIXTURE));
    const base = process.env.NEXTCLOUD_TEST_URL + '/index.php/apps/gestion';
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', args: ['--no-sandbox'] });
    try {
        const page = await browser.newPage();
        await page.goto(base + '/config');
        await page.locator('[name=user]').fill(process.env.NEXTCLOUD_TEST_USER);
        await page.locator('[name=password]').fill(process.env.NEXTCLOUD_TEST_PASSWORD);
        await page.locator('button[type=submit]').click();
        await page.waitForURL('**/apps/gestion/**');
        await page.evaluate(async id => {
            const response = await fetch(OC.generateUrl('/apps/gestion/updateSession'), {
                method: 'POST', headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                body: JSON.stringify({ companyID: String(id) }),
            });
            if (!response.ok) throw Error(response.status);
        }, company);
        await page.goto(base + '/config');
        await dismissAnnouncement(page);
        assert.equal(await page.locator('[data-qonto-menu]').isVisible(), false);
        await page.goto(base + '/facture');
        await page.locator('#facture tbody .document-actions').first().waitFor();
        assert.equal(await page.locator('#facture [data-send-qonto]').count(), 0);
        await page.goto(base + '/config');
        await page.locator('#open_configuration_modal').click();
        const dialog = page.locator('#configuration_modal');
        const sectionSelect = dialog.locator('.configuration-section-select');
        await page.emulateMedia({ colorScheme: 'dark' });
        for (const viewport of [{ width: 320, height: 568 }, { width: 390, height: 844 }, { width: 667, height: 375 }]) {
            await page.setViewportSize(viewport);
            await sectionSelect.selectOption('configuration-electronic-invoicing');
            await page.waitForFunction(() => !document.querySelector('#einvoice_provider').disabled);
            await page.locator('#einvoice_provider').selectOption('qonto');
            assert.equal(await dialog.locator('.configuration-section:visible').count(), 1);
            assert.equal(await dialog.locator('.configuration-section-link:visible').count(), 0);
            assert.ok(await dialog.evaluate(el => {
                const rect = el.getBoundingClientRect();
                const content = el.querySelector('.configuration-sections');
                const close = el.querySelector('.modalClose').getBoundingClientRect();
                const header = document.querySelector('#header').getBoundingClientRect();
                const login = el.querySelector('#qonto-login').getBoundingClientRect();
                const key = el.querySelector('#qonto-key').getBoundingClientRect();
                return el.matches(':modal') && rect.top >= header.bottom && rect.bottom <= innerHeight
                    && close.right <= innerWidth && content.scrollWidth === content.clientWidth
                    && login.left === key.left && login.width === key.width && login.bottom < key.top;
            }), JSON.stringify(viewport));
            const help = dialog.locator('.gestion-qonto-help');
            await help.locator('summary').click();
            assert.match(await help.innerText(), /Qonto/);
            assert.equal(await help.locator('a').getAttribute('href'), 'https://docs.qonto.com/guides/authentication/api-key');
            await help.locator('summary').click();
            await page.locator('#save_einvoice_provider').scrollIntoViewIfNeeded();
            await sectionSelect.selectOption('configuration-logos');
            assert.equal(await dialog.locator('#configuration-logos').isVisible(), true);
        }
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.emulateMedia({ colorScheme: 'light' });
        assert.equal(await dialog.locator('[href="#configuration-logos"]').getAttribute('aria-current'), 'true');
        await page.keyboard.press('Escape');
        await dialog.waitFor({ state: 'hidden' });
        assert.equal(await page.evaluate(() => document.activeElement.id), 'open_configuration_modal');
        assert.equal(await page.locator('#theFolder').getAttribute('data-company'), String(company));
        await page.locator('#choose-save-folder').click();
        await page.locator('.modal-container__close').click();
        await page.locator('[aria-labelledby="document-templates-heading"]').getByRole('link', {name: 'Open'}).click();
        const editors = page.locator('[data-template-editor]');
        await editors.first().waitFor();
        assert.deepEqual(await editors.evaluateAll(forms => forms.map(form => form.dataset.company)), [String(company), String(company)]);
        const quoteEditor = editors.filter({has: page.getByRole('heading', {name: 'Quote template'})});
        await quoteEditor.locator('[data-issuer-field="address"]').uncheck();
        await quoteEditor.locator('[data-issuer-field="iban"]').check();
        await quoteEditor.getByRole('button', {name: 'Save template'}).click();
        await quoteEditor.getByText('Template saved.', {exact: true}).waitFor();
        await page.reload();
        assert.equal(await quoteEditor.locator('[data-issuer-field="address"]').isChecked(), false);
        assert.equal(await quoteEditor.locator('[data-issuer-field="iban"]').isChecked(), true);
        assert.equal(await page.locator('[data-template-type="invoice"] [data-issuer-field="iban"]').isChecked(), false);
        await page.goto(base + '/config');
        await page.locator('#open_configuration_modal').click();
        await page.locator('a[href="#configuration-electronic-invoicing"]').click();
        await page.waitForFunction(() => !document.querySelector('#einvoice_provider').disabled);
        assert.equal(await page.locator('#einvoice_provider').inputValue(), '', 'Use a fresh test company');
        await page.locator('#einvoice_provider').selectOption('qonto');
        await page.locator('#qonto-login').fill('fixture-org');
        await page.locator('#qonto-key').fill('synthetic-ui-test-only');
        await page.locator('#save_einvoice_provider').click();
        await page.waitForFunction(() => document.getElementById('einvoice_provider_status').textContent === 'Saved');
        assert.equal(await page.locator('#qonto-key').inputValue(), '');
        assert.equal(await page.getByRole('button', { name: 'Bank transactions' }).count(), 0);
        const httpStatus = path => page.evaluate(async route => (await fetch(OC.generateUrl(route), {
            headers: { requesttoken: OC.requestToken },
        })).status, '/apps/gestion/qonto/' + path);
        assert.equal(await httpStatus(company + '/accounts'), 403);
        assert.equal(await httpStatus(company + '/statements?account=disabled&month=2026-03'), 403);
        assert.equal(await httpStatus(company + '/transaction?account=disabled&movement=disabled'), 403);
        assert.equal(await httpStatus(company + '/invoices'), 403);
        assert.equal(await page.evaluate(async company => (await fetch(OC.generateUrl('/apps/gestion/table-preferences'), {
            method: 'POST', headers: {requesttoken: OC.requestToken, 'Content-Type': 'application/json'},
            body: JSON.stringify({company, mode:'france', name:'transactions', state:{order:[]}}),
        })).status, Number(company)), 403);
        assert.equal(await httpStatus((Number(company) + 1) + '/suppliers'), 403);
        assert.equal(await httpStatus((Number(company) + 1) + '/issued'), 403);
        assert.equal(await httpStatus((Number(company) + 1) + '/comparison?month=2024-02'), 403);
        assert.equal(await httpStatus(company + '/comparison?month=2024-13'), 400);
        assert.equal(await httpStatus(company + '/status?invoice=' + invoice), 200);

        await page.locator('#qonto-bank').check();
        await page.locator('#save_einvoice_provider').click();
        await page.waitForFunction(() => document.getElementById('einvoice_provider_status').textContent === 'Saved');
        await page.locator('#configuration_modal .modalClose').click();
        assert.equal(await httpStatus(company + '/invoices'), 200);
        const calls = [];
        let releaseListSend;
        const listSendGate = new Promise(resolve => { releaseListSend = resolve; });
        let linked = null;
        let paymentSaved = false;
        const paymentUrl = 'https://pay.qonto.com/00000000-0000-4000-8000-000000000001';
        await page.route('**/qonto/**', async route => {
            const url = new URL(route.request().url());
            const action = url.pathname.split('/').pop();
            calls.push(action);
            const second = url.searchParams.get('page') === '2';
            if (action === 'send' && new URL(page.url()).pathname.endsWith('/facture')) {
                assert.equal(route.request().method(), 'POST');
                assert.equal(Number(route.request().postDataJSON().invoice), Number(invoice));
                assert.equal(url.pathname.split('/').at(-2), String(company));
                await listSendGate;
            }
            if (action === 'link') {
                assert.equal(route.request().method(), 'POST');
                const body = route.request().postDataJSON();
                assert.equal(body.expected, linked ? invoice : 0);
                assert.equal(body.movement, 'mock-movement');
                linked = body.invoice ? {id:invoice, num:'TEST-01'} : null;
                return route.fulfill({json:{saved:true}});
            }
            if (action === 'payment-link' && route.request().method() === 'POST') {
                assert.equal(route.request().method(), 'POST');
                assert.equal(Number(route.request().postDataJSON().invoice), Number(invoice));
                assert.equal(paymentSaved, false);
                assert.equal(route.request().postDataJSON().url, paymentUrl);
                paymentSaved = true;
            }
            if (action === 'comparison' && url.searchParams.get('month') === '2024-03') {
                return route.fulfill({ status:429, json:{message:'Qonto request failed.'} });
            }
            const replies = {
                comparison: {incomplete:0, undated:1, groups:[
                    {flow:'received', currency:'EUR', networkCents:1560, referenceCents:0, differenceCents:1560,
                        rows:[{number:'A1',party:'Vendor',networkCents:1560,referenceCents:null,differenceCents:1560,reason:'networkOnly'}]},
                    {flow:'issued',currency:'EUR',networkCents:6000,referenceCents:6000,differenceCents:0, rows:[
                        {invoice,number:'F01',party:'<img src=x>',networkCents:1001,referenceCents:1000,differenceCents:1,reason:'amount'},
                        {number:'F02',party:'Client',networkCents:1999,referenceCents:2000,differenceCents:-1,reason:'amount'},
                        {number:'F03',party:'Client',networkCents:3000,referenceCents:3000,differenceCents:0,reason:'match'},
                    ]},
                ]},
                suppliers: { items: [{
                    supplier: second ? 'Alpha' : 'Zulu', number: second ? 'S2' : 'S1', status: 'paid', network: !second,
                    date: '2024-02-29', amountCents: second ? -350 : 2210, currency: 'EUR', creditNote: second, attachment: !second,
                }], next: second ? null : 2 },
                issued: {items: [
                    {customer: 'Issued A', number: 'C1', date: '2024-02-10', status: 'paid', delivery: 'Transmitted', amountCents: 10200, currency: 'EUR'},
                    {customer: 'Issued B', number: 'C2', date: '2024-02-11', status: 'unpaid', delivery: '', amountCents: 850, currency: 'EUR'},
                    {customer: 'Issued C', number: 'C3', date: null, status: 'canceled', delivery: 'Rejected', amountCents: null, currency: ''},
                ], next: null},
                accounts: [{ id: 'mock-account', name: 'Test account' }],
                transactions: { items: [{ id:'mock-movement', invoice:linked, label: 'Mock transaction', side: 'credit', amount: '5.00', currency: 'EUR' }] },
                'payment-link': {status:'manual',url:paymentSaved ? paymentUrl : null},
                transaction: {invoice:linked, suggestions:linked ? [] : [{id:invoice,number:'TEST-01',customer:'Customer',reference:true}], attachments:[{name:'receipt.pdf',url:'https://example.test/receipt'}], vat:[{rate:20,amount:2}], currency:'EUR'},
                invoices: {items:[{id:invoice,number:'TEST-01',customer:'Customer'}]},
                statements: {items:[{period:'02-2024',name:'statement.pdf',url:'https://example.test/statement'}]},
                send: { status: 'Accepted for processing', id: 'mock-invoice' },
                status: { status: 'Transmitted', id: 'mock-invoice', events:[{status_code:201,timestamp:'2024-02-01T10:00:00Z',reason_message:'Test event'}] },
            };
            assert.ok(Object.hasOwn(replies, action));
            return route.fulfill({ json: replies[action] });
        });
        await page.locator('nav a[href$="/bank/electronic-invoices"]').click();
        const received = page.getByRole('tab', {name:'Received invoices'});
        const issued = page.getByRole('tab', {name:'Issued invoices'});
        const activeInvoices = page.getByRole('tabpanel');
        await page.getByText(/Received via e-invoicing/).waitFor();
        assert.equal(await received.getAttribute('aria-selected'), 'true');
        assert.equal(calls.includes('issued'), false);
        assert.match(await activeInvoices.innerText(), /22[.,]10/);
        await activeInvoices.getByRole('button', {name:'Open attachment'}).waitFor();
        await page.locator('#qonto-page').getByRole('button', { name: 'Next' }).click();
        await page.getByText(/Other source/).waitFor();
        assert.match(await activeInvoices.innerText(), /Credit note/);
        assert.match(await activeInvoices.innerText(), /-.*3[.,]50/);
        await page.locator('#qonto-page thead th').first().getByRole('button').click();
        await page.waitForFunction(() => document.querySelector('#qonto-page tbody')?.rows.length === 2);
        assert.deepEqual(await page.locator('#qonto-page tbody td:first-child').allTextContents(), ['Alpha', 'Zulu']);
        await received.press('ArrowRight');
        assert.equal(await issued.getAttribute('aria-selected'), 'true');
        await activeInvoices.getByText('Transmitted', {exact:true}).waitFor();
        await activeInvoices.getByText('No confirmed transmission').waitFor();
        await activeInvoices.getByText('Rejected', {exact:true}).waitFor();
        assert.match(await activeInvoices.innerText(), /102[.,]00/);
        assert.equal(await activeInvoices.locator('tbody tr:last-child td:last-child').textContent(), '—');
        await activeInvoices.getByRole('button', {name:'Total including VAT'}).click();
        await activeInvoices.locator('th[aria-sort="ascending"]').waitFor();
        const sortedCustomers = await activeInvoices.locator('tbody td:first-child').allTextContents();
        assert.ok(sortedCustomers.indexOf('Issued B') < sortedCustomers.indexOf('Issued A'));
        await page.setViewportSize({width: 390, height: 844});
        assert.ok(await activeInvoices.evaluate(panel => panel.querySelector('[data-results]').scrollWidth <= panel.clientWidth));
        await received.click();
        await activeInvoices.locator('th:first-child[aria-sort="ascending"]').waitFor();
        assert.ok(await activeInvoices.evaluate(panel => panel.querySelector('[data-results]').scrollWidth <= panel.clientWidth));
        await page.setViewportSize({width: 1280, height: 800});
        await page.locator('nav a[href$="/bank/bank-transactions"]').click();
        await page.getByText(/Mock transaction/).waitFor();
        const month = page.locator('input[type=month]');
        const current = await month.inputValue();
        assert.equal(current, await page.evaluate(() => {
            const date = new Date();
            return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0');
        }));
        await month.fill('2024-02');
        const requested = page.waitForRequest(r => r.url().includes('from=2024-02-01') && r.url().includes('to=2024-02-29'));
        await page.getByRole('button', { name: 'Show transactions' }).click();
        await requested;
        const state = () => page.evaluate(() => JSON.parse(document.querySelector('.gestion-nav').dataset.tablePreferences));
        await page.waitForFunction(() => !!document.querySelector('#qonto-page tbody'));
        await page.reload();
        await page.getByText(/Mock transaction/).waitFor();
        assert.equal(await month.inputValue(), '2024-02');
        assert.equal((await state()).transactions.account, 'mock-account');
        assert.deepEqual((await state()).issued.order, [[5, 'asc']]);
        assert.deepEqual((await state()).suppliers.order, [[0, 'asc']]);
        await page.getByRole('button', { name: 'Current month' }).click();
        assert.equal(await month.inputValue(), current);
        await page.setViewportSize({width:390,height:844});
        await page.getByRole('button',{name:'Transaction details'}).click();
        const detail = page.locator('.gestion-bank-detail');
        await detail.getByRole('link',{name:'receipt.pdf'}).waitFor();
        assert.match(await detail.innerText(), /20%.*2 EUR/);
        assert.ok(await detail.evaluate(el => el.matches(':modal') && el.scrollWidth <= el.clientWidth && el.getBoundingClientRect().right <= innerWidth));
        const suggested = detail.getByRole('combobox', {name:'Suggested invoices'});
        await suggested.selectOption(String(invoice));
        await suggested.locator('..').getByRole('button', {name:'Link invoice',exact:true}).click();
        await page.locator('#qonto-page table').getByRole('link',{name:'TEST-01'}).waitFor();
        await page.getByRole('button',{name:'Transaction details'}).click();
        await detail.getByRole('button',{name:'Unlink invoice'}).click();
        await detail.waitFor({state:'hidden'});
        assert.equal(linked,null);
        await page.setViewportSize({width:1280,height:800});
        await page.goto(base + '/bank/statements');
        assert.equal(await page.getByRole('link',{name:'Download PDF'}).getAttribute('href'),'https://example.test/statement');
        await page.goto(base + '/statistique');
        const tabs = page.locator('#statistics-tabs');
        assert.equal(await tabs.getByRole('tab').count(), 3);
        const turnover = tabs.getByRole('tab', {name:'Turnover'});
        assert.equal(await turnover.getAttribute('aria-selected'), 'true');
        await turnover.press('End');
        const comparison = page.locator('#invoice-comparison');
        await comparison.waitFor();
        assert.equal(await page.getByRole('tabpanel').count(), 1);
        assert.equal(await page.locator('#Statistical').isVisible(), false);
        const compareMonth = comparison.locator('input[type=month]');
        await compareMonth.fill('2024-02');
        assert.equal(calls.includes('comparison'), false);
        await comparison.getByRole('button', {name:'Compare invoices'}).click();
        const summary = comparison.locator('[data-summary]');
        await summary.getByText('Expenses · EUR').waitFor();
        assert.match(await summary.innerText(), /15[.,]60/);
        assert.match(await comparison.locator('[role=status]').innerText(), /missing issue dates/);
        await summary.getByRole('button', {name:/Sales.*To review/}).click();
        const differences = comparison.locator('#invoice-differences');
        await differences.getByText('Different amount').first().waitFor();
        assert.equal(await differences.locator('tbody tr').count(), 2);
        assert.equal(await differences.locator('tbody img').count(), 0);
        const open = differences.getByRole('link', {name:'F01'});
        assert.ok((await open.getAttribute('href')).endsWith('/facture/' + invoice + '/show'));
        await differences.getByLabel('Show differences only').uncheck();
        assert.equal(await differences.locator('tbody tr').count(), 3);
        await differences.getByRole('button', {name:/^Difference/}).click();
        assert.equal(await differences.locator('tbody tr:first-child td:nth-child(4)').getAttribute('data-sort-value'), '-1');
        await tabs.getByRole('tab', {name:'Taxes collected'}).click();
        await page.locator('#tax-groups .gestion-tax-group').first().waitFor();
        assert.equal(await comparison.isVisible(), false);
        await tabs.getByRole('tab', {name:'Electronic invoices'}).click();
        assert.equal(await differences.locator('tbody tr').count(), 3);
        assert.equal(calls.filter(action => action === 'comparison').length, 1);
        await page.setViewportSize({width:390,height:844});
        assert.ok(await comparison.evaluate(el => el.scrollWidth <= el.clientWidth &&
            [...el.querySelectorAll('.gestion-statistics-scroll')].every(box => box.scrollWidth <= box.clientWidth)));
        await page.setViewportSize({width:1280,height:800});
        await page.reload();
        assert.equal(await compareMonth.inputValue(), '2024-02');
        await compareMonth.fill('2024-03');
        await comparison.getByRole('button', {name:'Compare invoices'}).click();
        await comparison.getByText(/HTTP 429/).waitFor();
        assert.equal(await summary.isVisible(), false);
        await page.route('**/getFactures', async route => {
            const response = await route.fetch();
            const rows = JSON.parse(await response.json());
            const original = rows.find(row => Number(row.id) === Number(invoice));
            assert.ok(original);
            const other = ['france','legacy','canada','global'].map((billing_mode,i) => ({
                ...original, id: Number(invoice) + i + 1, num: 'OTHER-' + i, billing_mode, locked: i ? 1 : 0,
            }));
            await route.fulfill({json: JSON.stringify([original, ...other])});
        });
        await page.goto(base + '/facture');
        const send = page.locator('#facture [data-send-qonto]');
        await send.waitFor({state:'attached'});
        assert.equal(await send.count(), 1);
        assert.equal(await send.getAttribute('data-send-qonto'), String(invoice));
        await send.locator('xpath=ancestor::details').locator('summary').click();
        assert.ok(!calls.includes('send'));
        await send.click();
        await send.evaluate(button => button.dispatchEvent(new MouseEvent('click', {bubbles:true})));
        assert.ok(await send.isDisabled());
        releaseListSend();
        await page.getByText(/Accepted for processing/).waitFor();
        assert.equal(calls.filter(action => action === 'send').length, 1);
        const payment = page.locator('#facture [data-qonto-payment-link]');
        assert.equal(await payment.count(), 1);
        await payment.locator('xpath=ancestor::details').locator('summary').click();
        await payment.click();
        const paymentDialog = page.getByRole('dialog', {name:'Qonto payment link'});
        const paymentInput = paymentDialog.getByRole('textbox', {name:'Qonto payment link'});
        await paymentInput.fill(paymentUrl);
        assert.equal(paymentSaved, false);
        await paymentDialog.getByRole('button', {name:'Save',exact:true}).click();
        await paymentDialog.getByRole('button', {name:'Copy link'}).waitFor();
        assert.equal(await paymentDialog.locator('input').inputValue(), paymentUrl);
        await paymentDialog.getByRole('button', {name:'Close',exact:true}).click();
        await page.goto(base + '/facture/' + invoice + '/show');
        await page.locator('#qonto-delivery [data-qonto-payment-link]').click();
        await paymentDialog.getByRole('button', {name:'Copy link'}).waitFor();
        assert.equal(await paymentDialog.locator('input').inputValue(), paymentUrl);
        await paymentDialog.getByRole('button', {name:'Close',exact:true}).click();
        assert.equal(paymentSaved, true);
        await page.locator('#qonto-delivery [data-action=send]').click();
        await page.getByText(/Accepted for processing/).waitFor();
        await page.locator('#qonto-delivery [data-action=status]').click();
        await page.getByText(/Transmitted/).waitFor();
        await page.getByText('Delivery history (1)').click();
        await page.getByText(/Test event/).waitFor();
        assert.equal(calls.filter(action => action === 'send').length, 2);
        console.log('Qonto invoice tabs, mobile layouts, statistics, comparison, permissions, transactions and delivery checks passed.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
