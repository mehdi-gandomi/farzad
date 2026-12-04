const { chromium } = require(process.env.PLAYWRIGHT_MODULE);
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const evidence = path.join(__dirname, '..');
const base = 'http://127.0.0.1:8765';
const workspace = '/maintenance/factories/tile';
const auth = JSON.parse(fs.readFileSync(path.join(process.env.CMMS_AUDIT_DIR, 'browser-auth.json')));
const urls = Object.keys(auth);
const results = [];
const run = async (id, task) => {
    try { results.push({ id, result: 'PASS', evidence: await task() }); }
    catch (error) { results.push({ id, result: 'FAIL_OR_BLOCKED', reason: String(error.message).split('\n')[0] }); }
};
const visit = async (page, route) => {
    const res = await page.goto(base + route, { waitUntil: 'domcontentloaded' });
    return res.status();
};
const login = async (page, account) => {
    await visit(page, '/admin/login');
    await page.locator('input[autocomplete="username"], input[type="text"]').first().fill(account);
    await page.locator('input[type="password"]').fill(auth[account]);
    await page.locator('button[type="submit"]').first().click();
    await page.waitForURL(u => !u.pathname.endsWith('/login'));
    return new URL(page.url()).pathname;
};
const screenshot = async (page, name) => {
    await page.screenshot({path: path.join(evidence, 'screenshots', name + '.png')});
};
(async () => {
    const browser = await chromium.launch({executablePath: process.env.CHROME_PATH, headless: true});
    const desktop = await browser.newContext({viewport:{width:1440,height:900}});
    const page = await desktop.newPage();
    page.setDefaultTimeout(7500);
    const errors = [];
    page.on('pageerror', e => errors.push(e.name));
    await run('UI-01', async () => {
        assert.equal(await visit(page, '/up'), 200);
        assert.equal(await visit(page, '/admin/login'), 200);
        assert.equal(await page.locator('input[type="password"]').count(), 1);
        await screenshot(page, '01-login');
        return 'Health and login returned HTTP 200; password control present';
    });
    await run('UI-02', async () => {
        const end = await login(page, urls[0]);
        assert.equal(await visit(page, '/admin'), 200);
        assert.equal(new URL(page.url()).pathname, '/admin');
        await screenshot(page, '02-admin');
        return {loginDestination:end};
    });
    await run('UI-03', async () => {
        assert.equal(await visit(page, '/hr/factories/tile'), 200);
        assert.equal(new URL(page.url()).pathname, '/hr/factories/tile');
        await screenshot(page, '03-hr');
        return 'HR dashboard retained the tile workspace URL';
    });
    await run('UI-04', async () => {
        assert.equal(await visit(page, workspace), 200);
        assert.equal(new URL(page.url()).pathname, workspace);
        await screenshot(page, '04-maintenance');
        return 'Maintenance dashboard retained the tile workspace URL';
    });
    await run('UI-05', async () => {
        const discovered = new Set(['/admin', '/hr/factories/tile', workspace]);
        for (const route of discovered) {
            assert.equal(await visit(page, route), 200);
            for (const href of await page.locator('a[href]').evaluateAll(els => els.map(a => a.href))) {
                const url = new URL(href);
                if (url.origin === base && /^\/(admin|hr\/factories\/tile|maintenance\/factories\/tile)(\/[a-z-]+)?$/.test(url.pathname)
                    && !url.pathname.endsWith('/logout')) discovered.add(url.pathname);
            }
        }
        return [...discovered];
    });
    await run('UI-06', async () => {
        assert.equal(await visit(page, workspace + '/equipment'), 200);
        await page.getByText('AUD Hydraulic Press', {exact:true}).first().waitFor();
        const search = page.locator('input[type="search"]:visible').last();
        await search.fill('AUD Hydraulic Press');
        await page.getByText('AUD Ball Mill', {exact:true}).waitFor({state:'hidden'});
        assert.equal(await page.getByText('AUD Hydraulic Press', {exact:true}).count(), 1);
        await screenshot(page, '05-equipment-search');
        return 'Hydraulic press retained; previously listed ball mill excluded';
    });
    await run('UI-07', async () => {
        assert.equal(await visit(page, workspace + '/equipment/create'), 200);
        const name = page.locator('input[id$=".name"]');
        assert.equal(await name.evaluate(el => el.validity.valueMissing), true);
        await name.fill('AUD Browser Press Prototype');
        await page.locator('input[id$=".code"]').fill('01PR0199');
        await page.locator('main button[type="submit"]').first().click();
        await page.waitForURL(u => !u.pathname.endsWith('/create'));
        const edit = new URL(page.url()).pathname;
        if (!edit.endsWith('/edit')) {
            await page.locator('input[type="search"]:visible').last().fill('AUD Browser Press Prototype');
            await page.locator('tr').filter({hasText:'AUD Browser Press Prototype'}).locator('a[href$="/edit"]').click();
        }
        await name.fill('AUD Browser Press Updated');
        await page.locator('main button[type="submit"]').first().click();
        await page.waitForFunction(() => document.querySelectorAll('.fi-no-notification').length > 0).catch(() => undefined);
        const current = new URL(page.url()).pathname;
        if (current.endsWith('/edit')) {
            await page.reload();
            assert.equal(await name.inputValue(), 'AUD Browser Press Updated');
        } else {
            await page.locator('input[type="search"]:visible').last().fill('AUD Browser Press Updated');
            await page.getByText('AUD Browser Press Updated', {exact:true}).waitFor();
        }
        return 'Required-name constraint, create and update confirmed after reload or list re-query';
    });
    await run('UI-08', async () => {
        const planner = await browser.newPage();
        const end = await login(planner, urls[1]);
        const codes = { maintenance: await visit(planner, workspace), other: await visit(planner, '/maintenance/factories/audit-other'), admin: await visit(planner, '/admin'), hr: await visit(planner, '/hr/factories/tile') };
        assert.equal(codes.maintenance, 200);
        for (const code of [codes.other, codes.admin, codes.hr]) assert.ok([403,404].includes(code), JSON.stringify(codes));
        await planner.close();
        return {end,codes};
    });
    await run('UI-09', async () => {
        const mobile = await desktop.newPage({viewport:{width:390,height:844}});
        await mobile.setViewportSize({width:390,height:844});
        assert.equal(await visit(mobile, workspace + '/equipment'), 200);
        await screenshot(mobile, '06-equipment-mobile');
        const width = await mobile.evaluate(() => [innerWidth, document.documentElement.scrollWidth]);
        await mobile.close();
        assert.ok(width[1] <= width[0], JSON.stringify(width));
        return {width, note:'Root horizontal reflow only; not a touch/device/accessibility certification'};
    });
    await browser.close();
    fs.writeFileSync(path.join(evidence, 'logs', 'browser.json'), JSON.stringify({ results, pageErrorTypes:errors }, null, 2));
    console.log(JSON.stringify({ results, pageErrorTypes:errors }, null, 2));
    process.exitCode = results.some(x => x.result !== 'PASS') ? 1 : 0;
})().catch(error => { console.error(error.name + ': ' + String(error.message).split('\n')[0]); process.exitCode = 1; });
