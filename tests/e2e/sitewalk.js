// node sitewalk.js : what a visitor does on the public website
const {chromium} = require('playwright-core');
const assert = require('assert');
(async () => {
    const b = await chromium.launch({executablePath: process.env.CHROME || '/usr/bin/google-chrome', args: ['--no-sandbox']});
    let ok = 0;
    const step = async (n, f) => {
        try {
            await f();
            ok++;
            console.log('ok  ', n);
        } catch (e) {
            process.exitCode = 1;
            console.log('FAIL', n, e.message.split('\n')[0]);
        }
    };
    const c = await b.newContext({viewport: {width: 390, height: 844}, hasTouch: true});
    const p = await c.newPage();
    const U = process.env.SITE || 'http://localhost:8080';
    await p.goto(U + '/?redirect=0&lang=ru');
    await step('talk: wrong answer is explained, card keeps its size', async () => {
        const h = await p.locator('.talk').evaluate((e) => e.offsetHeight);
        await p.click('text=Ich bin Brötchen.');
        assert.match(await p.textContent('[data-hint]'), /булочка/);
        assert.equal(await p.locator('.talk').evaluate((e) => e.offsetHeight), h);
        await p.click('.chip:has-text("Zwei Brötchen")');
        await p.click('.chip:has-text("Ja, ich heiße")');
        assert.equal(await p.locator('.talk').evaluate((e) => e.offsetHeight), h);
        await p.click('.chip:has-text("Nein, danke")');
        assert.match(await p.textContent('[data-hint]'), /купили/);
        assert.equal(await p.locator('.talk-log li').count(), 5);
        await p.screenshot({path: '/tmp/talk.png'});
        await p.click('.chip');
        assert.equal(await p.locator('.talk-log li').count(), 1);
        assert.equal(await p.locator('.talk').evaluate((e) => e.offsetHeight), h);
    });
    await step('tabs with keyboard', async () => {
        await p.focus('#tab-class');
        await p.keyboard.press('ArrowRight');
        assert(await p.isVisible('#panel-cabinet'));
        assert(!(await p.isVisible('#panel-class')));
        await p.keyboard.press('ArrowRight');
        assert(await p.isVisible('#panel-nuts'));
    });
    await step('nuts open, finish and close again without a jump', async () => {
        const h = await p.locator('.nuts').evaluate((e) => e.offsetHeight);
        for (const n of await p.locator('.nut').all()) await n.click();
        assert.match(await p.textContent('[data-nuts-hint]'), /три слова/);
        await p.waitForTimeout(500);
        await p.locator('.nuts').screenshot({path: '/tmp/nuts.png'});
        assert.equal(await p.locator('.nuts').evaluate((e) => e.offsetHeight), h);
        await p.click('[data-nuts-reset]');
        assert.equal(await p.locator('.nut[aria-pressed=true]').count(), 0);
    });
    await step('menu: opens, Escape returns the focus', async () => {
        await p.evaluate(() => scrollTo(0, 0));
        await p.click('.burger summary');
        assert(await p.isVisible('.burger nav'));
        await p.screenshot({path: '/tmp/menu.png'});
        await p.keyboard.press('Escape');
        assert(!(await p.isVisible('.burger nav')));
        assert.equal(await p.evaluate(() => document.activeElement.parentElement.className), 'menu burger');
    });
    await step('language: every page keeps its place', async () => {
        await p.goto(U + '/local/nika/page.php?p=program');
        await p.click('.menu-lang summary');
        await p.click('.menu-lang a[lang=uk]');
        await p.waitForURL(/p=program.*lang=uk/);
        assert.equal(await p.getAttribute('html', 'lang'), 'uk');
        assert.match(await p.textContent('h1'), /Програма/);
    });
    await step('animation can be switched off and stays off', async () => {
        await p.click('[data-calm]');
        await p.reload();
        assert.equal(await p.getAttribute('[data-calm]', 'aria-pressed'), 'true');
    });
    await step('form: empty form explains itself in Ukrainian', async () => {
        await p.goto(U + '/local/nika/trial.php');
        await p.click('.form button');
        await p.waitForSelector('.note-bad');
        assert.equal(await p.locator('.bad').count(), 3);
        assert.equal(await p.inputValue('[name=name]'), '');
    });
    await step('form: keeps what was typed', async () => {
        await p.fill('[name=name]', 'Тест Тестенко');
        await p.click('.form button');
        await p.waitForSelector('.note-bad');
        assert.equal(await p.inputValue('[name=name]'), 'Тест Тестенко');
        assert.equal(await p.locator('.bad').count(), 2);
    });
    await step('form: request is saved, reload does not send it twice', async () => {
        await p.fill('[name=contact]', 'test@example.com');
        await p.selectOption('[name=level]', 'a1');
        await p.click('.form button');
        await p.waitForURL(/sent=1/);
        await p.reload();
        assert(await p.isVisible('.note-ok'));
    });
    await step('works without JavaScript', async () => {
        const n = await b.newContext({javaScriptEnabled: false, viewport: {width: 390, height: 844}});
        const q = await n.newPage();
        await q.goto(U + '/?redirect=0');
        assert(await q.isVisible('#panel-nuts'));
        await q.click('.burger summary');
        assert(await q.isVisible('.burger nav'));
        await n.close();
    });
    await step('unknown page says so', async () => {
        const r = await p.goto(U + '/local/nika/page.php?p=nothing');
        assert(r.status() >= 400);
    });
    console.log(ok, 'steps passed');
    await b.close();
})();
