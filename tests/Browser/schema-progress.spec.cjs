const {test, expect} = require('@playwright/test');
const fs = require('node:fs');
const path = require('node:path');

const origin = 'https://schema.example.test';
// Reproduce the WordPress rule that overrides the browser's default [hidden] display.
const fallbackStyles = '.spinner{display:inline-block;visibility:hidden;width:20px;height:20px}.spinner.is-active{visibility:visible}';
const coreStyles = process.env.COR_TEST_WP_ROOT
    ? fs.readFileSync(path.join(process.env.COR_TEST_WP_ROOT, 'wp-admin/css/common.min.css'), 'utf8')
    : fallbackStyles;
const html = `<!doctype html><html lang="en"><title>Schema progress fixture</title><style>${coreStyles}</style><body>
<section id="cor-mgmt-schema" data-url="${origin}/ajax" data-nonce="synthetic-nonce">
<div data-progress role="status" aria-live="polite" hidden><p><span data-spinner class="spinner" style="display:none" hidden></span><strong data-progress-text></strong></p></div>
<button data-operation="exchange-review">Review exchange storage</button><pre data-report></pre>
</section></body></html>`;

for (const success of [true, false]) {
    test(`schema completion shows ${success ? 'success' : 'error'} without an active spinner`, async ({page}) => {
        let release;
        const gate = new Promise(resolve => { release = resolve; });
        await page.route(`${origin}/**`, async route => {
            if (route.request().method() !== 'POST') return route.fulfill({contentType: 'text/html', body: html});
            await gate;
            return route.fulfill({status: success ? 200 : 400, contentType: 'application/json', body: JSON.stringify({success, data: success ? {engine: 'MyISAM'} : {code: 'storage_changed'}})});
        });
        await page.goto(origin);
        await page.addScriptTag({path: path.resolve(__dirname, '../../js/h3-mgmt-schema.js')});
        await page.getByRole('button', {name: 'Review exchange storage'}).click();
        await expect(page.locator('[data-spinner]')).toBeVisible();
        await expect(page.getByRole('button')).toBeDisabled();
        release();
        await expect(page.getByRole('status')).toHaveClass(new RegExp(success ? 'notice-success' : 'notice-error'));
        await expect(page.locator('[data-spinner]')).toBeHidden();
        await expect(page.locator('[data-spinner]')).toHaveCSS('display', 'none');
        await expect(page.locator('[data-spinner]')).not.toHaveClass(/is-active/);
        await expect(page.getByRole('button')).toBeEnabled();
    });
}
