// node sitecheck.js : every public page x language x width: overflow, small targets, mixed languages, console errors, axe-like basics
const {chromium} = require('playwright-core');
const fs = require('fs');
const axe = fs.existsSync('node_modules/axe-core/axe.min.js') ? fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8') : null;
const P = [
    '/?redirect=0',
    '/local/nika/diagnose.php?x=1',
    '/local/nika/trial.php?x=1',
    ...['goals', 'courses', 'program', 'method', 'about', 'saturday', 'prices', 'faq', 'contacts', 'impressum', 'datenschutz'].map(
        (p) => '/local/nika/page.php?p=' + p,
    ),
];
const W = [
    [320, 568],
    [375, 812],
    [390, 844],
    [430, 932],
    [768, 1024],
    [1024, 768],
    [1440, 900],
    [1920, 1080],
    [844, 390],
];
(async () => {
    const b = await chromium.launch({executablePath: process.env.CHROME || '/usr/bin/google-chrome', args: ['--no-sandbox']});
    let n = 0,
        bad = 0;
    const say = (...a) => {
        bad++;
        console.log(...a);
    };
    await Promise.all(
        (process.env.LANGS || 'ru,uk,de,en,pl,tr,ar,ro').split(',').map(async (l) => {
            const c = await b.newContext();
            const p = await c.newPage();
            let where = '';
            p.on('pageerror', (e) => say(where, 'JS', e.message));
            p.on('console', (m) => {
                if (m.type() === 'error') say(where, 'console', m.text());
            });
            p.on('response', (r) => {
                if (r.status() > 399) say(where, r.status(), r.url());
            });
            for (const u of P) {
                for (const [w, h] of W) {
                    where = `${l} ${u} ${w}`;
                    await p.setViewportSize({width: w, height: h});
                    if (w === 320) await p.goto((process.env.SITE || 'http://localhost:8080') + u + '&lang=' + l, {waitUntil: 'load'});
                    n++;
                    const r = await p.evaluate(() => {
                        const o = [];
                        const d = document.documentElement;
                        if (d.scrollWidth > d.clientWidth) o.push('overflow ' + d.scrollWidth);
                        for (const e of document.querySelectorAll('a,button,summary,input,select')) {
                            // A radio button is pressed through its label.
                            const target = (/radio|checkbox/.test(e.type) && e.closest('label')) || e;
                            const s = target.getBoundingClientRect();
                            if (!s.width || e.closest('.trap,.skip,p,[hidden]') || e.type === 'hidden') continue;
                            if (s.height < 36 && !e.closest('.legal'))
                                o.push('small ' + Math.round(s.height) + ' ' + (e.textContent || e.name).trim().slice(0, 25));
                        }
                        const h1 = document.querySelectorAll('h1').length;
                        if (h1 !== 1) o.push('h1 ' + h1);
                        return o;
                    });
                    r.forEach((x) => say(where, x));
                    if (u.startsWith('/?') && (w === 375 || w === 390)) {
                        const v = await p.evaluate(() =>
                            [...document.querySelectorAll('.hero h1,.hero .proof,.hero .btn')].map((e) =>
                                Math.round(e.getBoundingClientRect().bottom),
                            ),
                        );
                        if (Math.max(...v) > h) say(where, 'hero below fold', v);
                    }
                    if (axe && (w === 390 || w === 1440)) {
                        await p.evaluate(axe);
                        const a = await p.evaluate(() =>
                            axe
                                .run({runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']})
                                .then((r) =>
                                    r.violations.map(
                                        (v) =>
                                            v.id + ' ' + v.nodes.length + ' ' + v.nodes[0].target + ' ' + (v.nodes[0].any[0] || {}).message,
                                    ),
                                ),
                        );
                        a.forEach((x) => say(where, 'axe', x));
                    }
                }
                const t = await p.evaluate(() => {
                    const w = document.createTreeWalker(document.body, 4);
                    let s = '';
                    while (w.nextNode()) {
                        const e = w.currentNode.parentElement;
                        if (!e.closest('script,.menu-lang')) s += w.currentNode.data + ' ';
                    }
                    return s + document.title;
                });
                if (!['ru', 'uk'].includes(l) && /[а-яё]/i.test(t)) say(where, 'cyrillic', t.match(/.{0,20}[а-яё]+/i)[0]);
                if (l === 'uk' && /[ыэъё]/i.test(t)) say(where, 'russian letters', t.match(/.{0,20}[ыэъё].{0,20}/i)[0]);
                if (l === 'ru' && /[іїєґ]/i.test(t)) say(where, 'ukrainian', t.match(/.{0,20}[іїєґ].{0,20}/i)[0]);
                if (/112|129|139|09\.02|февраля 2027|\{[a-z]+\}|\[\[/.test(t))
                    say(where, 'fact', t.match(/.{0,20}(112|129|139|09\.02|\{[a-z]+\}|\[\[).{0,20}/));
            }
            await c.close();
        }),
    );
    console.log('checked', n, 'problems', bad);
    await b.close();
    process.exitCode = bad ? 1 : 0;
})();
