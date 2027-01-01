const assert = require('node:assert/strict');

// Run last on the disposable documents page. Intercept both reads and saves.
module.exports = async function checkLinkedRecords(page, base) {
    const clients = [
        {id: 20, entreprise: 'Été & Noël <em>Nord</em>', prenom: 'Ana', nom: 'Léger'},
        {id: 21, entreprise: 'Équipe <strong>Ouest</strong>', prenom: 'Léa', nom: 'Dupré'},
    ];
    const quote = {...clients[0], id: 99, cid: 20, num: 'D <em>99</em>', date: '2026-07-14',
        version: 1, locked: 0, billing_mode: 'france', user_id: 'test'};
    const updates = [];
    await page.route('**/gestion/getDevis', route => route.fulfill({json: JSON.stringify([quote])}));
    await page.route('**/gestion/getClients', route => route.fulfill({json: JSON.stringify(clients)}));
    await page.route('**/gestion/update', route => {
        updates.push(route.request().postDataJSON());
        return route.fulfill({status: updates.length === 1 ? 200 : 409, json: {}});
    });

    await page.goto(base + '/index.php/apps/gestion/devis');
    const cell = page.locator('.loadSelect_listclient[data-id="99"]');
    const original = clients[0].entreprise + ' - Ana Léger';
    const changed = '21 ' + clients[1].entreprise + ' - Léa Dupré';
    const choose = async (value, expected, current) => {
        await cell.click();
        const select = cell.locator('select');
        await select.selectOption(value);
        await select.waitFor({state: 'detached'});
        assert.equal(await cell.textContent(), expected);
        assert.equal(await cell.getAttribute('data-current'), current);
        assert.equal(await cell.locator('*').count(), 0, 'Customer names must remain literal text');
    };
    await choose('0', original, '20');
    assert.equal(updates.length, 0);
    await choose('21', changed, '21');
    await choose('0', changed, '21');
    assert.deepEqual(updates, [{table: 'devis', column: 'id_client', id: '99', data: '21'}]);
    await choose('20', changed, '21'); // Rejected save also restores the last accepted customer.
    assert.equal(updates.length, 2);

    const search = page.locator('.dt-search input');
    await search.fill('Nord');
    await cell.waitFor({state: 'detached'});
    await search.fill('Ouest');
    await cell.waitFor();
    await search.clear();

    await page.goto(base + '/index.php/apps/gestion/facture');
    await page.locator('#newInvoice').click();
    const option = page.locator('#invoice_quote_selector_list [data-devis-id="99"]');
    assert.equal(await option.locator('strong').textContent(), quote.num);
    assert.equal(await option.locator('span').first().textContent(), clients[0].entreprise);
    assert.equal(await option.locator('em').count(), 0);
};
