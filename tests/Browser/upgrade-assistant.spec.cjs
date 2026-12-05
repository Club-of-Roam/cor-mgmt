const {test, expect} = require('@playwright/test');
const fs = require('node:fs');
const path = require('node:path');
const origin = 'https://upgrade.example.test';
const styles = fs.readFileSync(path.resolve(__dirname, '../../css/cor-mgmt-admin-ui.css'), 'utf8');
const html = `<!doctype html><html lang="en"><title>Internal upgrade fixture</title>
<style>.button{display:inline-block}.notice{display:block}${styles}</style><body class="wp-core-ui">
<section id="cor-internal-upgrade"><form data-cor-upgrade data-url="${origin}/ajax">
<input type="hidden" name="cor_mgmt_nonce" value="synthetic"><input type="hidden" name="upgrade_fingerprint">
<button type="submit" name="upgrade_operation" value="review" formnovalidate>Preflight</button>
<label><input type="checkbox" name="upgrade_backup" value="1" required>Backup verified</label>
<label><input type="checkbox" name="upgrade_stopped" value="1" required>Writers stopped</label>
<button class="button" data-upgrade-run type="submit" name="upgrade_operation" value="start">Prepare</button>
<div data-upgrade-activation hidden><label><input type="checkbox" name="upgrade_activate" value="1">Authorize activation</label>
<button class="button" type="submit" name="upgrade_operation" value="activate">Activate</button></div>
<div class="notice" data-upgrade-status role="status" hidden></div></form></section></body></html>`;
async function setup(page, replies) {
    const calls = [];
    await page.route(`${origin}/**`, async route => {
        if (route.request().method() !== 'POST') return route.fulfill({contentType: 'text/html', body: html});
        calls.push(route.request().postData());
        const reply = replies.shift();
        await route.fulfill({status: reply.success ? 200 : 409, contentType: 'application/json', body: JSON.stringify(reply)});
    });
    await page.goto(origin);
    await page.addScriptTag({path: path.resolve(__dirname, '../../js/cor-mgmt-upgrade.js')});
    return calls;
}
const result = (stage, extra = {}) => ({success: true, data: {stage, message: `Stage ${stage}`, done: ['review', 'activation', 'complete'].includes(stage), ...extra}});

test('preflight displays findings without maintenance confirmations or automatic start', async ({page}) => {
    const calls = await setup(page, [result('review', {issues: ['Source requires review'], fingerprint: 'synthetic-fingerprint'})]);
    await page.getByRole('button', {name: 'Preflight', exact: true}).click();
    await expect(page.getByRole('status')).toHaveClass(/notice-warning/);
    await expect(page.getByRole('status')).toContainText('Source requires review');
    await expect(page.getByLabel('Backup verified')).not.toBeChecked();
    await expect(page.getByLabel('Writers stopped')).not.toBeChecked();
    expect(calls).toHaveLength(1);
});
test('preparation stops at the report and requires a separate valid activation submission', async ({page}) => {
    const calls = await setup(page, [result('core'), result('activation', {details: ['Copied images: 4; unavailable images: 1']}), result('complete')]);
    await page.getByRole('button', {name: 'Prepare', exact: true}).click();
    expect(calls).toHaveLength(0);
    await page.getByLabel('Backup verified').check(); await page.getByLabel('Writers stopped').check();
    await page.getByRole('button', {name: 'Prepare', exact: true}).click();
    await expect(page.getByRole('status')).toContainText('unavailable images: 1');
    await expect(page.locator('[data-upgrade-run]')).toBeHidden();
    await page.getByRole('button', {name: 'Activate', exact: true}).click();
    expect(calls).toHaveLength(2);
    await page.getByLabel('Authorize activation').check();
    await page.getByRole('button', {name: 'Activate', exact: true}).click();
    await expect(page.getByRole('status')).toHaveClass(/notice-success/);
    await expect(page.getByRole('status')).toContainText('complete');
    await expect(page.locator('[data-upgrade-activation]')).toBeHidden();
    await expect(page.locator('[data-upgrade-run]')).toBeHidden();
    expect(calls).toHaveLength(3);
});
test('a rejected step stops with an error and re-enables controls without retry', async ({page}) => {
    const calls = await setup(page, [{success: false, data: {message: 'Check the retained checkpoint'}}]);
    await page.getByLabel('Backup verified').check(); await page.getByLabel('Writers stopped').check();
    await page.getByRole('button', {name: 'Prepare', exact: true}).click();
    await expect(page.getByRole('status')).toHaveClass(/notice-error/);
    await expect(page.getByRole('button', {name: 'Prepare', exact: true})).toBeEnabled();
    expect(calls).toHaveLength(1);
});
