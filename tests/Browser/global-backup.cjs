// Download and preview only. The transactional database test covers replacement.
const assert = require('node:assert/strict');
const { chromium } = require('playwright');

(async () => {
    const browser = await chromium.launch({executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', args: ['--no-sandbox']});
    try {
        const page = await browser.newPage();
        await page.goto(process.env.NEXTCLOUD_TEST_URL + '/index.php/settings/admin/gestion');
        await page.locator('[name=user]').fill(process.env.NEXTCLOUD_TEST_USER);
        await page.locator('[name=password]').fill(process.env.NEXTCLOUD_TEST_PASSWORD);
        await page.locator('button[type=submit]').click();
        const section = page.locator('.gestion-admin-backup');
        const result = page.waitForEvent('download');
        await section.locator('[data-global-download]').click();
        const archive = await result;
        assert.match(archive.suggestedFilename(), /^gestion-.*\.gestion$/);
        const file = section.locator('[type=file]');
        await file.setInputFiles(await archive.path());
        await section.locator('[type=submit]').click();
        await section.locator('[data-global-confirm]').waitFor();
        assert.match(await section.locator('[data-global-counts]').innerText(), /\d/);
        await file.setInputFiles({name: 'bad.gestion', mimeType:'application/octet-stream', buffer: Buffer.from('not an archive')});
        assert.equal(await section.locator('[data-global-confirm]').isVisible(), false);
        await section.locator('[type=submit]').click();
        await page.waitForFunction(() => document.querySelector('[data-global-status]').textContent !== '');
        assert.equal(await section.locator('[data-global-confirm]').isVisible(), false);
        console.log('Admin download, preview and invalid archive handling passed.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
