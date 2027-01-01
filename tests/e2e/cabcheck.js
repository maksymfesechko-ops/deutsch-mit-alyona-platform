// Pages behind the login, for each role: overflow, missing strings, accessibility (axe), eight languages.
const {chromium} = require('playwright-core');
const fs = require('fs');
const axe = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const U = process.env.SITE || 'http://localhost:8080';
const L = '/local/nika/';
const E = Object.fromEntries(
    fs
        .readFileSync('demo.env', 'utf8')
        .trim()
        .split(' ')
        .map((x) => x.split('=')),
);
const R = {
    schueler: [
        '/my/courses.php',
        L + 'schedule.php',
        L + 'trainer.php',
        L + 'pronunciation.php',
        L + 'progress.php',
        L + 'cards.php',
        L + 'classroom.php',
        L + 'training.php?topic=artikel',
        L + 'diagnose.php',
    ],
    lehrer: [
        '/my/courses.php',
        L + 'schedule.php',
        L + 'students.php',
        L + 'configure.php',
        L + 'map.php',
        L + 'journal.php?group=' + (E.GROUP || 1),
        L + 'materials.php',
        L + 'availability.php',
        L + 'teacher.php',
        L + 'requests.php',
        L + 'lesson.php?id=' + E.LESSON,
    ],
    leitung: [
        '/my/courses.php',
        L + 'panel.php',
        L + 'map.php',
        L + 'launch.php',
        L + 'economy.php',
        L + 'products.php',
        L + 'control.php',
        L + 'plan.php',
        L + 'requests.php',
        L + 'availability.php',
        L + 'teacher.php',
        L + 'money.php',
        L + 'money.php?order=' + E.ORDER,
        L + 'gates.php',
        L + 'configure.php?module=requests',
        L + 'configure.php?module=demo',
        L + 'configure.php?module=schedule',
        L + 'configure.php?module=classroom',
        L + 'configure.php?module=today',
        L + 'configure.php?module=duties',
        L + 'configure.php?module=ownduties',
        L + 'configure.php?module=service',
        L + 'configure.php?module=trainer',
        L + 'configure.php?module=cards',
        L + 'configure.php?module=homework',
        L + 'configure.php?module=admission',
        L + 'configure.php?module=pronunciation',
        L + 'configure.php?module=talk',
        L + 'configure.php?module=renewal',
        L + 'configure.php?module=money',
        L + 'configure.php?module=plan',
        L + 'configure.php?module=site',
    ],
};
(async () => {
    const b = await chromium.launch({
        executablePath: process.env.CHROME || '/usr/bin/google-chrome',
        args: ['--use-fake-ui-for-media-stream', '--use-fake-device-for-media-stream', '--no-proxy-server', '--no-sandbox'],
    });
    let n = 0;
    const bad = {};
    await Promise.all(
        Object.entries(R).map(async ([u, pages]) => {
            const p = await (await b.newContext({permissions: ['camera', 'microphone']})).newPage();
            await p.goto(U + '/login/index.php', {waitUntil: 'networkidle'});
            await p.fill('#username', u);
            await p.fill('#password', process.env.NIKA_PASSWORD);
            await p.click('#loginbtn');
            await p.waitForURL((x) => !x.pathname.includes('/login'));
            let page;
            pages.push(
                ...(u === 'schueler'
                    ? await (async () => {
                          await p.goto(U + L + 'schedule.php');
                          const c = (await p.content()).match(/classroom\.php\?id=(\d+)/)[1];
                          await p.goto(U + '/course/view.php?id=' + c);
                          return [
                              '/course/view.php?id=' + c,
                              ...(await p.evaluate(() =>
                                  ['page', 'quiz', 'assign'].map((k) =>
                                      document
                                          .querySelector(`.course-section:nth-of-type(3) a[href*="/mod/${k}/"],a[href*="/mod/${k}/"]`)
                                          .href.replace(location.origin, ''),
                                  ),
                              )),
                          ];
                      })()
                    : []),
            );
            for (const l of (process.env.LANGS || 'ru,uk,de,en,pl,tr,ar,ro').split(','))
                for (const q of pages) {
                    await p.setViewportSize({width: 390, height: 844});
                    await p.goto(U + q + (q.includes('?') ? '&' : '?') + 'lang=' + l, {waitUntil: 'networkidle'});
                    for (const w of [320, 390, 768, 1024, 1440]) {
                        await p.setViewportSize({width: w, height: 844});
                        n++;
                        const o = await p.evaluate(() => document.documentElement.scrollWidth - innerWidth);
                        if (o > 0) (bad['overflow ' + o + ' ' + q] ??= []).push(l + w);
                    }
                    const t = await p.evaluate(() => document.body.innerText);
                    const m = t.match(/\[\[.*?\]\]|multilang|undefined/);
                    if (m) (bad[m[0] + ' ' + q] ??= []).push(l);
                    if (l === 'ru')
                        for (const w of [390, 1440]) {
                            await p.setViewportSize({width: w, height: 844});
                            await p.evaluate(axe);
                            for (const v of await p.evaluate(() =>
                                axe.run({runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']}).then((r) =>
                                    r.violations.map(
                                        (v) =>
                                            v.id +
                                            ' ' +
                                            v.nodes
                                                .slice(0, 2)
                                                .map((x) => x.target.join())
                                                .join(' ; ')
                                                .slice(0, 150),
                                    ),
                                ),
                            ))
                                (bad[v] ??= []).push(u + w + q.slice(0, 28));
                        }
                }
        }),
    );
    console.log('checked', n);
    for (const [k, v] of Object.entries(bad)) console.log(k, '|', v.slice(0, 4).join(', '), v.length);
    await b.close();
})();
