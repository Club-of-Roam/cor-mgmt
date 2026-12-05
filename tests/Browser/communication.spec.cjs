const { test, expect } = require('@playwright/test');
const { default: AxeBuilder } = require('@axe-core/playwright');
const { spawn, execFileSync } = require('node:child_process');
const { randomBytes } = require('node:crypto');
const net = require('node:net');
const path = require('node:path');
const os = require('node:os');
let base, token, server, env, serverErrors = '';
const root = path.resolve(__dirname, '../..');
const tool = path.join(root, 'tools/communication-browser.php');
const php = process.env.COR_TEST_PHP || 'php';
test.beforeAll(async () => {
  if (!/^cor_mgmt_test_/.test(process.env.COR_TEST_DB_NAME || '')) throw new Error('A guarded synthetic fixture is required.');
  const socket = net.createServer();
  await new Promise(resolve => socket.listen(0, '127.0.0.1', resolve));
  const port = socket.address().port;
  await new Promise(resolve => socket.close(resolve));
  base = `http://127.0.0.1:${port}`;
  token = randomBytes(32).toString('hex');
  env = { ...process.env, COR_TEST_BROWSER_TOKEN: token, COR_TEST_BROWSER_BASE: base, XDEBUG_MODE: 'off' };
  execFileSync(php, [tool, 'prepare'], { cwd: root, env, timeout: 90000 });
  server = spawn(php, ['-S', `127.0.0.1:${port}`, tool], { cwd: root, env, windowsHide: true, stdio: ['ignore', 'ignore', 'pipe'] });
  let error = '';
  server.stderr.on('data', data => { error += data.toString(); serverErrors += data.toString(); });
  const until = Date.now() + 30000;
  while (Date.now() < until) {
    try { const response = await fetch(base); if (response.status === 403) return; } catch { /* Server is starting. */ }
    if (server.exitCode !== null) throw new Error(error);
    await new Promise(resolve => setTimeout(resolve, 100));
  }
  throw new Error('Synthetic browser server did not start.');
});
test.afterAll(async () => {
  if (server) { server.kill(); await new Promise(resolve => server.once('exit', resolve)); }
  if (env) execFileSync(php, [tool, 'cleanup'], { cwd: root, env, timeout: 90000 });
});
test.afterEach(async ({page}, info) => {
  if (!page) return;
  if (info.status !== info.expectedStatus) await info.attach('synthetic-php-diagnostics', {body: serverErrors, contentType: 'text/plain'});
});
async function identity(context, actor) {
  await context.addCookies([{ name: 'cor_test_browser', value: token, url: base }, { name: 'cor_test_actor', value: actor, url: base }]);
  await context.route('**/*', route => new URL(route.request().url()).origin === base ? route.continue() : route.abort());
}
async function axe(page) {
  const results = await new AxeBuilder({ page }).withTags(['wcag2a','wcag2aa','wcag21a','wcag21aa']).analyze();
  expect(results.violations.map(v => ({ id: v.id, nodes: v.nodes.map(n => n.target) }))).toEqual([]);
}

test('public teams and rankings stay usable at smartphone widths and keyboard focus', async ({ page, context }) => {
  await identity(context, 'guest');
  for (const width of [320, 375, 768]) {
    await page.setViewportSize({width, height: 900});
    await page.goto(base + '/event-page?kind=teams');
    await expect(page.locator('.cor-team-card')).toHaveCount(2);
    if (width === 375) await page.screenshot({path: path.join(os.tmpdir(), 'cor-ui-teams-375.png'), fullPage: true});
    await page.getByRole('searchbox', {name: 'Search teams', exact: true}).fill('Other synthetic');
    await page.getByRole('button', {name: 'Filter', exact: true}).click();
    await expect(page.locator('.cor-team-card')).toHaveCount(1);
    expect(await page.evaluate(() => globalThis.document.documentElement.scrollWidth <= globalThis.window.innerWidth)).toBe(true);
    await axe(page);
    await page.goto(base + '/ranking-preview');
    const scroll = page.getByRole('region', {name: 'Results and Rankings', exact: true});
    await expect(scroll).toBeVisible();
    if (width === 375) await page.screenshot({path: path.join(os.tmpdir(), 'cor-ui-ranking-375.png'), fullPage: true});
    await scroll.focus();
    await page.keyboard.press('End');
    expect(await scroll.evaluate(el => el.scrollWidth > el.clientWidth)).toBe(true);
    expect(await page.evaluate(() => globalThis.document.documentElement.scrollWidth <= globalThis.window.innerWidth)).toBe(true);
    await expect(page.getByRole('columnheader', {name: 'Stage 6', exact: true})).toHaveCount(1);
    await axe(page);
  }
});

test('historical relative media references do not block native form validation', async ({page, context}) => {
  await identity(context, 'admin');
  await page.goto(base + '/media-picker-preview');
  const reference = page.getByRole('textbox', {name: 'Image reference', exact: true});
  await expect(reference).toHaveValue('wp-content/uploads/synthetic-old-logo.png');
  await expect(page.getByRole('img', {name: 'Selected image', exact: true})).toHaveAttribute('src', base + '/wp-content/uploads/synthetic-old-logo.png');
  expect(await reference.evaluate(input => input.checkValidity())).toBe(true);
  await page.addScriptTag({path: path.join(root, 'js/cor-mgmt-admin-ui.js')});
  await page.getByRole('button', {name: 'Remove image', exact: true}).click();
  await expect(reference).toHaveValue('');
  await expect(page.getByRole('img', {name: 'Selected image', exact: true})).toBeHidden();
});

for (const actor of ['guest', 'member']) {
  test(`all event pages show the event and page headings for ${actor}`, async ({ page, context }) => {
    await identity(context, actor);
    const roles = {team: 'Team Dashboard', teams: 'Teams Overview', results: 'Results and Rankings', ticker: 'Live Ticker', map: 'Ticker Map', donations: 'Donations'};
    for (const [kind, heading] of Object.entries(roles)) {
      const response = await page.goto(base + '/event-page?kind=' + kind);
      expect(response.status()).toBe(200);
      await expect(page.getByRole('heading', {name: 'Synthetic browser ticker', exact: true})).toHaveCount(1);
      await expect(page.getByRole('heading', {name: heading, level: 3, exact: true})).toHaveCount(1);
      await expect(page.locator('main')).not.toContainText(/Fatal error|Warning:|Undefined variable/);
      if (kind === 'team' && actor === 'guest') await expect(page.getByRole('link', {name: 'Log in to manage your team.', exact: true})).toBeVisible();
      if (kind === 'results') await expect(page.getByText('The race has not started yet. Results will appear here after the start.', {exact: true})).toBeVisible();
      if (kind === 'donations') await expect(page.getByText('Donations are currently disabled for this event.', {exact: true})).toBeVisible();
      await axe(page);
    }
  });
}

test('event responses offer language selection, defaults and reviewed replacement copies', async ({ page, context }) => {
  await identity(context, 'admin');
  const response = await page.goto(base + '/responses?race_id=880090');
  expect(response.status(), await page.locator('body').innerText()).toBe(200);
  await page.getByRole('button', {name: 'Add missing default templates', exact: true}).click();
  await expect(page.getByText('Configuration saved. No email was sent.', {exact: true})).toBeVisible();
  await expect(page.locator('[data-response-open]')).toHaveJSProperty('hidden', true);
  await page.locator('select[name="template_action"]').selectOption('invitation');
  await expect(page).toHaveURL(/template_action=invitation/);
  await expect(page.locator('[data-response-open]')).toHaveJSProperty('hidden', true);
  await page.locator('select[name="language"]').selectOption({label: 'Deutsch'});
  await expect(page).toHaveURL(/language=de(?:&|$)/);
  await expect(page.locator('[data-response-open]')).toHaveJSProperty('hidden', true);
  await expect(page.getByRole('textbox', {name: 'Message', exact: true})).toContainText('%inviter% lädt dich');
  await expect(page.locator('select[name="language"]')).toHaveValue('de');
  await page.locator('select[name="language"]').selectOption({label: 'English'});
  await expect(page).toHaveURL(/language=en(?:&|$)/);
  await expect(page.locator('[data-response-open]')).toHaveJSProperty('hidden', true);
  await page.getByRole('textbox', {name: 'Subject', exact: true}).fill('Custom invitation');
  await page.getByRole('button', {name: 'Save event template', exact: true}).click();
  await page.locator('select[name="source_id"]').selectOption('880091');
  await page.getByRole('button', {name: 'Preview copy', exact: true}).click();
  await expect(page.getByRole('cell', {name: 'Keep existing event template', exact: true})).toBeVisible();
  await page.getByRole('button', {name: 'Copy missing templates to this event', exact: true}).click();
  await page.goto(base + '/responses?race_id=880090&template_action=invitation&language=en');
  await expect(page.locator('[data-response-open]')).toHaveJSProperty('hidden', true);
  await expect(page.getByRole('textbox', {name: 'Subject', exact: true})).toHaveValue('Custom invitation');
  await page.locator('select[name="source_id"]').selectOption('880091');
  await page.getByRole('checkbox', {name: 'Replace matching templates after preview', exact: true}).check();
  await page.getByRole('button', {name: 'Preview copy', exact: true}).click();
  await expect(page.getByRole('cell', {name: 'Replace existing event template', exact: true})).toBeVisible();
  await page.getByRole('button', {name: 'Confirm replacement and copy', exact: true}).click();
  await page.goto(base + '/responses?race_id=880090&template_action=invitation&language=en');
  await expect(page.locator('[data-response-open]')).toHaveJSProperty('hidden', true);
  await expect(page.getByRole('textbox', {name: 'Subject', exact: true})).toHaveValue('Copied invitation for %event_name%');
  await expect(page.locator('select[name="source_id"] option[value="0"]')).toHaveCount(0);
  await axe(page);
});

test('event template switching protects unsaved text and activation changes', async ({ page, context }) => {
  await identity(context, 'admin');
  await page.goto(base + '/responses?race_id=880090&template_action=invitation&language=en');
  await expect(page.locator('[data-response-open]')).toHaveJSProperty('hidden', true);
  await page.getByRole('button', {name: 'Add missing default templates', exact: true}).click();
  await expect(page.locator('[data-response-open]')).toHaveJSProperty('hidden', true);
  const subject = page.getByRole('textbox', {name: 'Subject', exact: true});
  await page.addStyleTag({content: '.button { display: inline-block; }'});
  await expect(page.locator('[data-response-open]')).toBeHidden();
  await subject.fill('Unsaved invitation text');
  page.once('dialog', dialog => dialog.dismiss());
  await page.locator('select[name="language"]').selectOption('de');
  await expect(page.locator('select[name="language"]')).toHaveValue('en');
  await expect(subject).toHaveValue('Unsaved invitation text');
  await expect(page.locator('[data-response-loading]')).toBeHidden();
  page.once('dialog', dialog => dialog.dismiss());
  await page.locator('select[name="template_action"]').selectOption('team-creation');
  await expect(page.locator('select[name="template_action"]')).toHaveValue('invitation');
  page.once('dialog', dialog => dialog.dismiss());
  await page.getByRole('button', {name: 'Add missing default templates', exact: true}).click();
  await expect(subject).toHaveValue('Unsaved invitation text');
  page.once('dialog', dialog => dialog.dismiss());
  await page.locator('.cor-response-page a').first().click();
  await expect(subject).toHaveValue('Unsaved invitation text');
  page.once('dialog', dialog => dialog.accept());
  await page.locator('select[name="language"]').selectOption('de');
  await expect(page).toHaveURL(/language=de(?:&|$)/);
  await expect(page.locator('[data-response-open]')).toHaveJSProperty('hidden', true);
  await expect(subject).not.toHaveValue('Unsaved invitation text');
  const enabled = page.getByRole('checkbox', {name: 'Enable for this event', exact: true});
  await enabled.uncheck();
  page.once('dialog', dialog => dialog.dismiss());
  await page.locator('select[name="language"]').selectOption('en');
  await expect(page.locator('select[name="language"]')).toHaveValue('de');
  await expect(enabled).not.toBeChecked();
  await enabled.check();
  const unexpected = [];
  page.on('dialog', dialog => { unexpected.push(dialog.type()); return dialog.dismiss(); });
  await page.locator('select[name="language"]').selectOption('en');
  await expect(page).toHaveURL(/language=en(?:&|$)/);
  await expect(page.locator('[data-response-open]')).toHaveJSProperty('hidden', true);
  expect(unexpected).toEqual([]);
  await subject.fill('Saved without a discard warning');
  await page.getByRole('button', {name: 'Save event template', exact: true}).click();
  await expect(page.getByText('Configuration saved. No email was sent.', {exact: true})).toBeVisible();
  await expect(page.locator('[data-response-open]')).toHaveJSProperty('hidden', true);
  await expect(subject).toHaveValue('Saved without a discard warning');
  expect(unexpected).toEqual([]);
  await axe(page);
});

test('slow template navigation shows a spinner and blocks further edits until loaded', async ({ page, context }) => {
  await identity(context, 'admin');
  const response = await page.goto(base + '/responses?race_id=880090&template_action=invitation&language=en');
  expect(response.status(), await page.locator('body').innerText()).toBe(200);
  await expect(page.locator('[data-response-open]')).toHaveJSProperty('hidden', true);
  await page.emulateMedia({reducedMotion: 'reduce'});
  // Capture the rendered old-document state in its submit event. Chromium can
  // suspend that document while the next navigation response is held open.
  let report;
  const reported = new Promise(resolve => { report = resolve; });
  await page.exposeFunction('reportTemplateLoading', state => report(state));
  await page.evaluate(() => {
    globalThis.document.addEventListener('submit', () => {
      const container = globalThis.document.querySelector('.cor-response-page');
      const element = container.querySelector('[data-response-loading]');
      const spinner = element.querySelector('.cor-response-spinner');
      globalThis.reportTemplateLoading({
        visible: !element.hidden && element.getBoundingClientRect().height > 0,
        text: element.textContent,
        spinnerVisible: spinner.getBoundingClientRect().width > 0 && globalThis.getComputedStyle(spinner).display !== 'none',
        reducedMotion: globalThis.getComputedStyle(spinner).animationName,
        busy: container.querySelector('.cor-response-selector').getAttribute('aria-busy'),
        inert: container.querySelector('.cor-response-editor').inert,
      });
    }, {once: true});
  });
  let release;
  const gate = new Promise(resolve => { release = resolve; });
  let requested;
  const seen = new Promise(resolve => { requested = resolve; });
  await page.route(url => url.searchParams.get('page') === 'cor-mgmt-responses' && url.searchParams.get('language') === 'de', async route => {
    requested();
    await gate;
    await route.continue();
  });
  try {
    await page.locator('select[name="language"]').selectOption('de');
    await seen;
    const state = await reported;
    expect(state.visible).toBe(true);
    expect(state.text).toContain('Loading, please wait');
    expect(state.spinnerVisible).toBe(true);
    expect(state.reducedMotion).toBe('none');
    expect(state.busy).toBe('true');
    expect(state.inert).toBe(true);
    release();
    await expect(page).toHaveURL(/language=de(?:&|$)/);
    await expect(page.locator('[data-response-open]')).toHaveJSProperty('hidden', true);
    await expect(page.locator('[data-response-loading]')).toBeHidden();
    await expect(page.locator('.cor-response-editor')).toHaveJSProperty('inert', false);
    await expect(page.locator('select[name="template_action"] option[value^="paypal"]')).toHaveCount(0);
    await expect(page.locator('select[name="template_action"] option[value^="debit"]')).toHaveCount(0);
    await axe(page);
  } finally { release(); }
});

test('template changes entered before the script loads are protected', async ({ page, context }) => {
  await identity(context, 'admin');
  let release;
  const ready = new Promise(resolve => { release = resolve; });
  await page.route('**/assets/responses.js', async route => { await ready; await route.continue(); });
  try {
    await page.goto(base + '/responses?race_id=880090&template_action=invitation&language=en', {waitUntil: 'commit'});
    const subject = page.getByRole('textbox', {name: 'Subject', exact: true});
    await subject.fill('Typed before JavaScript loaded');
    release();
    await expect(page.locator('[data-response-open]')).toHaveJSProperty('hidden', true);
    page.once('dialog', dialog => dialog.dismiss());
    await page.locator('select[name="language"]').selectOption('de');
    await expect(page.locator('select[name="language"]')).toHaveValue('en');
    await expect(subject).toHaveValue('Typed before JavaScript loaded');
    await axe(page);
  } finally { release(); }
});

test('event template selection remains usable without JavaScript', async ({ browser }) => {
  const context = await browser.newContext({ javaScriptEnabled: false });
  try {
    await identity(context, 'admin');
    const page = await context.newPage();
    await page.goto(base + '/responses?race_id=880090&template_action=invitation&language=en');
    await expect(page.getByRole('button', {name: 'Open template', exact: true})).toBeVisible();
    await page.locator('select[name="language"]').selectOption('de');
    await page.getByRole('button', {name: 'Open template', exact: true}).click();
    await expect(page).toHaveURL(/language=de(?:&|$)/);
    await expect(page.locator('select[name="language"]')).toHaveValue('de');
  } finally { await context.close(); }
});

test('dashboard save errors are visible, specific and retain the draft', async ({ page, context }) => {
  await identity(context, 'member');
  await page.goto(base + '/event-page?kind=team');
  await page.locator('[name="description"]').fill('Retain this synthetic draft');
  await page.locator('[name="donation_goal"]').fill('-1');
  await page.getByRole('button', {name: 'Save team changes', exact: true}).click();
  const alert = page.getByRole('alert');
  await expect(alert).toBeVisible();
  await expect(alert).toContainText('Changes not saved.');
  await expect(alert).toContainText('non-negative whole euro amount');
  await expect(alert).toContainText('invalid_donation_goal');
  await expect(alert).toHaveCSS('border-left-width', '5px');
  await expect(alert).toHaveCSS('background-color', 'rgb(255, 241, 241)');
  await expect(page.locator('[name="description"]')).toHaveValue('Retain this synthetic draft');
  await expect(page.locator('[name="donation_goal"]')).toHaveValue('-1');
  await expect(page.locator('[name="donation_goal"]')).toHaveAttribute('aria-invalid', 'true');
  await axe(page);
});

test('team invitations and requirements precede a separately saved personal profile', async ({ page, context }) => {
  await identity(context, 'member');
  await page.goto(base + '/event-page?kind=team');
  await expect(page.getByRole('heading', {name: 'Homework Assignments', exact: true})).toBeVisible();
  await page.screenshot({path: path.join(os.tmpdir(), 'cor-ui-dashboard.png'), fullPage: true});
  const settings = page.locator('.cor-team-settings');
  const homework = page.locator('.cor-team-requirements');
  await page.setViewportSize({width: 1280, height: 900});
  let left = await settings.boundingBox(), right = await homework.boundingBox();
  expect(right.x).toBeGreaterThan(left.x + left.width);
  expect(Math.abs(right.y - left.y)).toBeLessThan(5);
  await page.setViewportSize({width: 390, height: 844});
  left = await settings.boundingBox(); right = await homework.boundingBox();
  expect(right.y).toBeGreaterThan(left.y + left.height);
  expect(await page.locator('html').evaluate(element => element.scrollWidth)).toBeLessThanOrEqual(390);
  await axe(page);
  await page.setViewportSize({width: 1280, height: 900});
  const invitations = page.locator('.cor-team-invitations');
  const profile = page.locator('#cor-personal-profile');
  await expect(invitations.getByText('No pending invitations.', {exact: true})).toBeVisible();
  await expect(profile).not.toHaveAttribute('open');
  await profile.locator('summary').click();
  const city = page.locator('[name="city"]');
  const originalCity = await city.inputValue();
  await city.fill('Unsaved personal draft');
  await invitations.locator('[name="invitations"]').fill('browser-invitation@example.invalid');
  await invitations.getByRole('button', {name: 'Create invitations', exact: true}).click();
  await expect(page.getByRole('status')).toContainText('Invitations saved.');
  await expect(invitations).toContainText('browser-invitation@example.invalid');
  await invitations.getByRole('button', {name: 'Resend invitation', exact: true}).click();
  await expect(page.getByRole('status')).toContainText('Invitation resend requested.');
  await page.locator('main').evaluate(element => { element.id = 'main'; });
  await page.addStyleTag({content: '#main p { padding: 0 0 1.533333em; }'});
  await expect(page.getByRole('status').locator('p')).toHaveCSS('padding-bottom', '0px');
  await expect(invitations.getByRole('button', {name: 'Resend invitation', exact: true})).toHaveCount(1);
  const resendBox = await invitations.getByRole('button', {name: 'Resend invitation', exact: true}).boundingBox();
  const revokeBox = await invitations.getByRole('button', {name: 'Revoke invitation', exact: true}).boundingBox();
  expect(Math.abs(resendBox.y - revokeBox.y)).toBeLessThan(2);
  expect(revokeBox.x).toBeGreaterThan(resendBox.x + resendBox.width);
  await expect(city).toHaveValue(originalCity);
  await expect(profile).not.toHaveAttribute('open');
  await axe(page);
  await profile.locator('summary').click();
  await axe(page);
  await city.fill('Saved personal profile');
  await profile.getByRole('button', {name: 'Save personal profile', exact: true}).click();
  await expect(page.getByRole('status')).toContainText('Your profile has been saved.');
  await expect(profile).toHaveAttribute('open');
  await expect(city).toHaveValue('Saved personal profile');
  await expect(invitations).toContainText('browser-invitation@example.invalid');
});

test('archive tools are restricted, readable by keyboard and require maintenance confirmations', async ({ page, context }) => {
  await identity(context, 'member');
  expect((await page.goto(base + '/archives')).status()).toBe(403);
  await expect(page.locator('[data-archive-form]')).toHaveCount(0);
  await identity(context, 'admin');
  await page.goto(base + '/archives');
  await expect(page.getByRole('heading', {name: 'Archives and storage transition', exact: true})).toBeVisible();
  await expect(page.getByRole('button', {name: 'Set up archive storage', exact: true})).toHaveCount(0);
  await expect(page.locator('input[name="backup"]')).not.toBeChecked();
  await expect(page.locator('input[name="quiesced"]')).not.toBeChecked();
  await page.getByRole('spinbutton', {name: 'Event ID', exact: true}).fill('880090');
  let posts = 0;
  page.on('request', request => { if (request.method() === 'POST') posts++; });
  const prepare = page.getByRole('button', {name: 'Prepare new race completion', exact: true});
  await prepare.click();
  expect(posts).toBe(0);
  expect(await page.locator('input[name="backup"]').evaluate(input => input.validity.valueMissing)).toBe(true);
  await page.getByLabel('A verified backup is available.', {exact: true}).focus();
  await page.keyboard.press('Space');
  await expect(page.locator('input[name="backup"]')).toBeChecked();
  await prepare.click();
  expect(posts).toBe(0);
  expect(await page.locator('input[name="quiesced"]').evaluate(input => input.validity.valueMissing)).toBe(true);
  await page.getByLabel('All source writers are stopped.', {exact: true}).focus();
  await page.keyboard.press('Space');
  await expect(page.locator('input[name="quiesced"]')).toBeChecked();
  await axe(page);
});
test('preview, snapshot, queue and pause a campaign without sending', async ({ page, context }) => {
  await identity(context, 'admin');
  await page.goto(base + '/mail');
  await page.getByLabel('Subject', { exact: true }).fill('Browser campaign');
  await page.getByLabel('Message', { exact: true }).fill('Hello %name%');
  await page.getByRole('button', { name: 'Preview audience and messages' }).click();
  await expect(page.getByRole('heading', { name: 'Preview', exact: true })).toBeVisible();
  await expect(page.getByText('Recipients: 1', { exact: true })).toBeVisible();
  await axe(page);
  await page.getByRole('button', { name: 'Create reviewed campaign without sending' }).click();
  await expect(page.getByText('Server delivery is disabled. No email can be sent.', { exact: true })).toBeVisible();
  await page.getByRole('button', { name: 'Prepare campaign in steps', exact: true }).click();
  await expect(page.locator('[data-batch-report]')).toContainText('Step processing finished');
  await page.getByRole('link', { name: 'Reload campaign list' }).click();
  await expect(page.locator('summary').filter({ hasText: 'pending' })).toHaveCount(1);
  await page.getByRole('button', { name: 'Release campaign', exact: true }).click();
  await page.getByRole('button', { name: 'Pause campaign', exact: true }).click();
  await expect(page.getByRole('button', { name: 'Release campaign', exact: true })).toBeVisible();
  await expect(page.getByRole('button', { name: /^Send/ })).toHaveCount(0);
  await axe(page);
});
test('a subscriber cannot use mail administration or moderation', async ({ page, context }) => {
  await identity(context, 'member');
  await page.goto(base + '/mail');
  await expect(page.getByText('Not permitted.', { exact: true })).toBeVisible();
  await expect(page.locator('form')).toHaveCount(0);
  await page.goto(base + '/moderation');
  await expect(page.getByText('Not permitted.', { exact: true })).toBeVisible();
  expect((await page.goto(base + '/ticker-admin')).status()).toBe(403);
  await expect(page.getByText('Not permitted.', { exact: true })).toBeVisible();
  await expect(page.locator('form')).toHaveCount(0);
});
test('notice board supports keyboard create, edit, delete and rejects stale replay', async ({ page, context }) => {
  await identity(context, 'member');
  await page.goto(base + '/board');
  const field = page.getByLabel('Your message (empty text deletes it)');
  await field.fill('Synthetic public notice');
  const stale = await page.locator('[name=revision]').inputValue();
  await field.press('Tab');
  await expect(page.getByRole('button', { name: 'Save message' })).toBeFocused();
  await page.keyboard.press('Enter');
  await expect(page.getByRole('status')).toContainText('Message saved');
  await expect(field).toHaveValue('Synthetic public notice');
  await axe(page);
  await field.fill('Updated public notice');
  await page.getByRole('button', { name: 'Save message' }).click();
  await expect(field).toHaveValue('Updated public notice');
  await page.locator('[name=revision]').evaluate((el, revision) => { el.value = revision; }, stale);
  await field.fill('Stale overwrite');
  await page.getByRole('button', { name: 'Save message' }).click();
  await expect(page.getByRole('alert')).toContainText('rejected');
  await expect(field).toHaveValue('Updated public notice');
  await field.fill('');
  await page.getByRole('button', { name: 'Save message' }).click();
  await expect(field).toHaveValue('');
  await axe(page);
});
test('moderation and read-only storage report are accessible', async ({ page, context }) => {
  await identity(context, 'member');
  await page.goto(base + '/board');
  await page.getByLabel('Your message (empty text deletes it)').fill('Notice for moderation');
  await page.getByRole('button', { name: 'Save message' }).click();
  await expect(page.getByRole('status')).toContainText('Message saved');
  await identity(context, 'admin');
  await page.goto(base + '/moderation');
  await expect(page.getByRole('heading', { level: 1 })).toHaveText('HitchMate XChange moderation');
  await page.locator('summary').first().click();
  await page.getByLabel('Your message (empty text deletes it)').fill('Moderated notice');
  await page.getByRole('button', { name: 'Save message' }).click();
  await page.locator('summary').first().click();
  await expect(page.getByLabel('Your message (empty text deletes it)')).toHaveValue('Moderated notice');
  await axe(page);
  await page.getByLabel('Your message (empty text deletes it)').fill('');
  await page.getByRole('button', { name: 'Save message' }).click();
  await expect(page.getByText(/^#\d+ · deleted/).first()).toBeVisible();
  await page.goto(base + '/report');
  await expect(page.getByRole('heading', { level: 1 })).toHaveText('Communication storage report');
  await expect(page.getByRole('table')).toBeVisible();
  await axe(page);
});

test('web ticker submits and comments with keyboard access and rejects forged nonces', async ({ page, context }) => {
  await identity(context, 'member');
  await page.goto(base + '/ticker');
  const form = page.locator('.cor-ticker-form').first();
  await form.getByLabel('Message', { exact: true }).fill('Browser ticker text');
  await form.getByRole('button', { name: 'Send message', exact: true }).focus();
  await page.keyboard.press('Enter');
  const post = page.locator('article').filter({ hasText: 'Browser ticker text' }).first();
  await expect(post).toBeVisible();
  await expect(page.getByText('Message saved successfully.', {exact: true}).first()).toBeVisible();
  await page.goto(base + '/ticker');
  await page.getByText('Write a comment', { exact: true }).first().click();
  const comment = page.locator('details .cor-ticker-form').first();
  await comment.getByLabel('Message', { exact: true }).fill('Browser ticker comment');
  await comment.getByRole('button', { name: 'Send message' }).click();
  await page.goto(base + '/ticker');
  await expect(page.locator('article').filter({ hasText: 'Browser ticker comment' })).toHaveCount(1);
  await axe(page);
  await page.locator('.cor-ticker-form').first().locator('[name=cor_mgmt_nonce]').evaluate(el => { el.value = 'forged'; });
  await page.locator('.cor-ticker-form').first().getByLabel('Message', { exact: true }).fill('Forged browser message');
  await page.locator('.cor-ticker-form').first().getByRole('button', { name: 'Send message' }).click();
  await expect(page.getByText(/Your message could not be saved/)).toBeVisible();
  await page.goto(base + '/ticker');
  await expect(page.locator('article').filter({ hasText: 'Forged browser message' })).toHaveCount(0);
});

test('web ticker accepts a real multipart image and rotates a separate copy', async ({ page, context }) => {
  await identity(context, 'member');
  await page.goto(base + '/ticker');
  const form = page.locator('.cor-ticker-form').first();
  await page.getByRole('link', {name: 'Image with text', exact: true}).click();
  await form.getByLabel('Message', { exact: true }).fill('Browser ticker image');
  await form.locator('input[type=file]').setInputFiles({ name: 'synthetic.png', mimeType: 'image/png', buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGNg+M/wHwAEAQH/cetH5QAAAABJRU5ErkJggg==', 'base64') });
  await form.getByRole('button', { name: 'Send message' }).click();
  const post = page.locator('article').filter({ hasText: 'Browser ticker image' }).first();
  const image = post.getByRole('img');
  await expect(image).toBeVisible();
  const original = await image.getAttribute('src');
  await post.getByRole('button', { name: 'Rotate image 90°', exact: true }).click();
  await expect(page.locator('article').filter({ hasText: 'Browser ticker image' }).first().getByRole('img')).not.toHaveAttribute('src', original);
  expect((await context.request.get(original)).status()).toBe(200);
  await axe(page);
});

test('web ticker media requires consent and native moderation hides without deleting', async ({ page, context }) => {
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  page.on('console', message => { if (message.type() === 'error') errors.push(message.text()); });
  await identity(context, 'member');
  const external = [];
  page.on('request', request => { if (new URL(request.url()).origin !== base) external.push(request.url()); });
  await page.goto(base + '/ticker');
  let form = page.locator('.cor-ticker-form').first();
  await page.getByRole('link', {name: 'YouTube video', exact: true}).click();
  await form.getByLabel('Message', { exact: true }).fill('Browser ticker video');
  await form.getByLabel('YouTube link').fill('https://youtu.be/abcdefghijk');
  await form.getByRole('button', { name: 'Send message' }).click();
  expect(external).toEqual([]);
  await page.goto(base + '/ticker');
  await expect(page.locator('iframe')).toHaveCount(0);
  expect(errors).toEqual([]);
  await expect(page.locator('script[src="/assets/ticker.js"]')).toHaveCount(1);
  await page.getByRole('button', { name: 'Load video from YouTube (external connection)' }).click();
  await expect(page.locator('iframe')).toHaveAttribute('src', 'https://www.youtube-nocookie.com/embed/abcdefghijk');
  await identity(context, 'admin');
  await page.goto(base + '/ticker-admin');
  const post = page.locator('article').filter({ hasText: 'Browser ticker video' }).first();
  await post.getByRole('button', { name: 'Hide', exact: true }).click();
  await expect(page.locator('article').filter({ hasText: 'Browser ticker video' }).first().getByRole('button', { name: 'Restore' })).toBeVisible();
  await axe(page);
  await identity(context, 'member');
  await page.goto(base + '/ticker');
  await expect(page.locator('article').filter({ hasText: 'Browser ticker video' })).toHaveCount(0);
  form = page.locator('.cor-ticker-form').first();
  await page.getByRole('link', {name: 'Location', exact: true}).click();
  await form.getByLabel('Message', { exact: true }).fill('Browser position');
  await context.grantPermissions(['geolocation']);
  await context.setGeolocation({ latitude: 52, longitude: 13 });
  await form.getByRole('button', { name: 'Use my current location' }).click();
  await expect(form.getByLabel('Coordinates (latitude,longitude)')).toHaveValue('52,13');
  await form.getByRole('button', { name: 'Send message' }).click();
  await expect(page.getByRole('button', { name: 'Load OpenStreetMap (external connection)', exact: true })).toBeVisible();
  await expect(page.locator('iframe')).toHaveCount(0);
  await page.getByRole('link', {name: 'Write another message'}).click();
  form = page.locator('.cor-ticker-form').first();
  await page.getByRole('link', {name: 'Location', exact: true}).click();
  await form.getByLabel('Message', { exact: true }).fill('Browser position again');
  await form.getByLabel('Coordinates (latitude,longitude)').fill('53,14');
  await form.getByRole('button', { name: 'Send message' }).click();
  await identity(context, 'other');
  await page.goto(base + '/ticker');
  form = page.locator('.cor-ticker-form').first();
  await page.getByRole('link', {name: 'Location', exact: true}).click();
  await form.getByLabel('Message', { exact: true }).fill('Other route position');
  await form.getByLabel('Coordinates (latitude,longitude)').fill('55,15');
  await form.getByRole('button', { name: 'Send message' }).click();
  let tiles = 0;
  await context.route('https://tile.openstreetmap.org/**', route => {
    tiles++;
    return route.fulfill({ status: 200, contentType: 'image/png', body: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGNg+M/wHwAEAQH/cetH5QAAAABJRU5ErkJggg==', 'base64') });
  });
  await page.goto(base + '/ticker-map');
  expect(tiles).toBe(0);
  await page.getByRole('button', { name: 'Load event positions on OpenStreetMap (external connection)' }).click();
  await expect(page.locator('.leaflet-container')).toBeVisible();
  await expect.poll(() => tiles).toBeGreaterThan(0);
  await expect(page.locator('.leaflet-marker-icon')).toHaveCount(3);
  await page.locator('.leaflet-marker-icon[title*="Browser position"]').first().focus();
  await page.keyboard.press('Enter');
  await expect(page.locator('.leaflet-popup')).toBeVisible();
  await expect(page.locator('.leaflet-overlay-pane path')).toHaveAttribute('d', /L/);
  await page.locator('.leaflet-popup-close-button').click();
  await expect(page.locator('.leaflet-overlay-pane path')).toHaveCount(0);
  await page.getByLabel('Synthetic route A', { exact: true }).uncheck();
  await expect(page.locator('.leaflet-marker-icon')).toHaveCount(1);
  await page.getByLabel('Synthetic route A', { exact: true }).check();
  await expect(page.locator('.leaflet-marker-icon')).toHaveCount(3);
  await axe(page);
});
