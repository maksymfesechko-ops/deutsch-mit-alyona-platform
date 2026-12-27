// The whole way of a student in a browser: guest, Alyona, new student, Maksym. Needs the demonstration data (reset.sh, demo.php).
const {chromium} = require('playwright-core');
const assert = require('assert');
const U = process.env.SITE || 'http://localhost:8080',
    PW = process.env.NIKA_PASSWORD,
    er = [],
    stamp = Date.now().toString().slice(-6);
(async () => {
    const b = await chromium.launch({
        executablePath: process.env.CHROME || '/usr/bin/google-chrome',
        args: ['--use-fake-ui-for-media-stream', '--use-fake-device-for-media-stream', '--no-proxy-server', '--no-sandbox'],
    });
    const tab = async (vp, lang = 'ru') => {
        const c = await b.newContext({locale: lang, viewport: vp, permissions: ['camera', 'microphone'], baseURL: U});
        const p = await c.newPage();
        p.setDefaultTimeout(15000);
        p.on('pageerror', (e) => er.push(p.url() + ' ' + e.message));
        p.on('response', (r) => r.status() >= 500 && er.push(r.status() + ' ' + r.url()));
        return p;
    };
    const login = async (p, u, pw = PW) => {
        await p.goto('/login/index.php?lang=ru', {waitUntil: 'networkidle'});
        await p.fill('#username', u);
        await p.fill('#password', pw);
        await p.click('#loginbtn');
        await p.waitForURL((x) => !x.pathname.includes('/login'));
    };
    let good = 0,
        bad = 0;
    const step = async (n, f) => {
        try {
            const r = await f();
            good++;
            console.log('ok  ' + n + (r ? ': ' + r : ''));
        } catch (e) {
            bad++;
            console.log('BAD ' + n + ': ' + e.message.split('\n').slice(0, 4).join(' ').slice(0, 400));
            for (const [k, p] of Object.entries({g, a, m})) await p.screenshot({path: `/tmp/j_${k}.png`}).catch(() => {});
        }
    };
    const g = await tab({width: 390, height: 780}),
        a = await tab({width: 1366, height: 768}),
        m = await tab({width: 1366, height: 768}),
        x = await tab({width: 390, height: 780});
    await login(a, 'alyona');
    await login(m, 'maksym');
    await login(x, 'test1');
    const local = (ms) => {
        const d = new Date(Date.now() + ms);
        return new Intl.DateTimeFormat('sv-SE', {timeZone: 'Europe/Berlin', dateStyle: 'short', timeStyle: 'short'})
            .format(d)
            .replace(' ', 'T');
    };
    const ok = async (p) => {
        await p.waitForLoadState('networkidle');
        const e = await p.locator('.alert-danger').allInnerTexts();
        assert.equal(e.length, 0, e.join());
    };
    const name = 'Олена ' + stamp,
        mail = `olena${stamp}@example.invalid`;
    let link, order, room;
    const card = () => a.locator('.nika-requests article', {hasText: name});
    await step('01 гость отправляет заявку', async () => {
        await g.goto('/local/nika/trial.php');
        await g.fill('[name=name]', name);
        await g.fill('[name=contact]', mail);
        await g.selectOption('[name=level]', 'a1');
        await g.click('.form button');
        await g.waitForURL(/sent=1/);
    });
    await step('02 Алёна назначает пробный урок', async () => {
        await a.goto('/local/nika/requests.php');
        await card().locator('[name=trialtime]').fill(local(6e4));
        await card().locator('button').click();
        await ok(a);
        link = (await card().locator('textarea').inputValue()).match(/https?:\S+/)[0];
    });
    await step('03 гость видит время и входит в комнату без регистрации', async () => {
        await g.goto(link);
        await g.click('a[href*="enter=1"]');
        await g.click('[data-action=join]');
        await g.waitForSelector('[data-state=room]');
        await g.waitForSelector('.cl-tile');
    });
    await step('04 Алёна встречает гостя', async () => {
        await a.goto('/local/nika/requests.php');
        await card().locator('a[href*="trial="]').click();
        await a.click('[data-action=join]');
        await a.waitForFunction(() => document.querySelectorAll('.cl-tile').length >= 2);
        await g.waitForFunction(() => document.querySelectorAll('.cl-tile').length >= 2);
    });
    await step('05 новая группа, в полной группе только лист ожидания', async () => {
        await a.goto('/local/nika/requests.php');
        await card().locator('[name=status]').selectOption('student');
        await card().locator('button').click();
        await ok(a);
        assert.match(await card().innerText(), /Лист ожидания/);
        assert.equal(await card().locator('textarea').count(), 0);
        await g.goto(link);
        assert.equal(await g.locator('[name=password]').count(), 0);
    });
    await step('06 место освобождается, заявка получает его', async () => {
        await m.goto('/local/nika/money.php');
        await m.locator('tr', {hasText: 'Игорь'}).locator('a').click();
        await m.locator('summary', {hasText: 'Отменить уроки'}).click();
        await m.fill('details[open] [name=reason]', 'Проверка');
        await m.click('details[open] button');
        await ok(m);
        await m.goto('/local/nika/money.php');
        await m.locator('tr', {hasText: name}).locator('a').click();
        order = m.url();
        await m.click('button[value=admit]');
        await ok(m);
        assert.match(await m.innerText('.nk-lead'), /Место закреплено/);
    });
    await step('07 ученик создаёт вход', async () => {
        await g.goto(link);
        await g.fill('[name=lastname]', 'Тестова');
        await g.fill('[name=email]', mail);
        await g.fill('[name=password]', 'kurz');
        await g.click('form button');
        assert.match(await g.innerText('main'), /10/);
        await g.fill('[name=password]', 'langes-passwort-1');
        await g.click('form button');
        await g.waitForURL(/my\/courses/);
        assert(await g.isVisible('.nika-today'));
    });
    await step('08 ссылка из заявки второй раз не работает', async () => {
        const p = await tab({width: 390, height: 780});
        await p.goto(link);
        assert.equal(await p.locator('[name=password]').count(), 0);
    });
    await step('09 вход в класс группы', async () => {
        await g.click('.today-next .btn');
        await g.waitForSelector('[data-action=join]');
        room = g.url();
        assert.match(room, /group=/);
        await g.click('[data-action=join]');
        await g.waitForSelector('[data-state=room]');
        await a.goto(room);
        await a.click('[data-action=join]');
        await a.waitForFunction(() => document.querySelectorAll('.cl-tile').length >= 2);
    });
    await step('10 материалы урока в классе', async () => {
        await a.click('[data-tab=lesson]');
        await a.selectOption('#cl-lesson', '1');
        await g.waitForFunction(() => /Ситуация/.test(document.querySelector('.cl-side').innerText));
        const t = await g.innerText('.cl-side');
        assert(!/undefined|\[\[/.test(t));
        assert.match(t, /Живой урок с Алёной/);
        assert(!/План урока/.test(t));
    });
    await step('11 чужие страницы закрыты', async () => {
        for (const u of ['students', 'materials', 'requests', 'money', 'panel', 'gates']) {
            const r = await x.goto(`/local/nika/${u}.php`);
            assert(!/nk-table|nk-part/.test(await x.content()) && r.status() >= 400, u + ' ' + r.status());
        }
        const id = room.match(/id=(\d+)/)[1];
        const r = await x.goto(`/local/nika/classroom.php?id=${id}&student=2`);
        assert(!/data-action="join"/.test(await x.content()));
        const p = await x.goto('/local/nika/progress.php?user=2');
        assert(p.status() >= 400);
    });
    let quiz, hw;
    await step('12 тест: ошибка попадает в журнал ошибок', async () => {
        await g.goto('/course/view.php?id=' + room.match(/id=(\d+)/)[1], {waitUntil: 'networkidle'});
        [quiz, hw] = await g.evaluate(() => {
            const s = [...document.querySelectorAll('.course-section')].find((x) =>
                /^\s*1\./.test(x.querySelector('.sectionname')?.innerText || ''),
            );
            return ['quiz', 'assign'].map((k) => s.querySelector(`a[href*="/mod/${k}/view"]`).href);
        });
        await g.goto(quiz);
        await g.click('.quizstartbuttondiv button');
        await g.waitForLoadState('networkidle');
        for (let i = 0; i < 20 && /attempt\.php/.test(g.url()); i++) {
            for (const s of await g.locator('.que select').all()) await s.selectOption({index: 1});
            const r = g.locator('.que .answer input[type=radio]');
            if (await r.count()) await r.nth((await r.count()) - 1).check();
            const t = g.locator('.que input[type=text]');
            if (await t.count()) await t.first().fill('xyz');
            await g.click('.mod_quiz-next-nav');
            await g.waitForLoadState('networkidle');
        }
        await g.locator('button:has-text("Отправить")').first().click();
        await g.locator('.modal button:has-text("Отправить")').click();
        await g.waitForURL(/review/);
        await g.goto('/local/nika/progress.php');
        const n = await g.locator('.nk-mistake').count();
        assert(n > 0);
        const t = await g.innerText('.nk-mistake >> nth=0');
        assert(!/<|multilang/.test(t));
        return n + ' ошибок';
    });
    await step('13 домашнее задание', async () => {
        await g.goto(hw, {waitUntil: 'networkidle'});
        await g.locator('button:has-text("Добавить ответ")').first().click();
        await g.waitForLoadState('networkidle');
        await g.waitForTimeout(1500);
        const f = g.frameLocator('iframe.tox-edit-area__iframe').locator('body');
        if (await g.locator('iframe.tox-edit-area__iframe').count()) await f.fill('Guten Tag! Ich heiße Olena.');
        else await g.fill('textarea[name="onlinetext_editor[text]"]', 'Guten Tag! Ich heiße Olena.');
        await g.click('#id_submitbutton');
        await g.waitForLoadState('networkidle');
        assert.match(await g.innerText('#region-main'), /Ich heiße Olena/);
    });
    await step('14 Алёна видит работу и ставит оценку', async () => {
        await a.goto('/my/courses.php');
        await a.locator('.nika-today li a', {hasText: 'Тестова'}).click();
        await a.waitForSelector('#id_grade');
        await a.waitForTimeout(1500);
        await a.fill('#id_grade', '9');
        await a.click('[name=savechanges]');
        await a.waitForTimeout(2500);
        await g.goto('/my/courses.php');
        assert.match(await g.innerText('.nika-today'), /9 из 10/);
    });
    await step('15 Орешки: слово с ошибкой возвращается, раунд заканчивается', async () => {
        await g.goto('/local/nika/trainer.php', {waitUntil: 'networkidle'});
        const known = {};
        let n = 0;
        const done = g.locator('[data-region=done]:visible');
        for (; n < 120 && !(await done.count()); n++) {
            const rate = g.locator('[data-known]:visible');
            if (await rate.count()) {
                await Promise.all([rate.last().click(), g.waitForTimeout(400)]);
                continue;
            }
            const word = await g.innerText('[data-region=prompt]');
            if (known[word]) await g.click(`[data-article=${known[word]}]`);
            else {
                const c = g.locator('[data-region=ask-article] button:visible:enabled').first();
                if (await c.count()) {
                    known[word + '?'] = await c.getAttribute('data-article');
                    await c.click();
                    if (await rate.count()) known[word] = known[word + '?'];
                } else await g.locator('[data-region=ask-crack] button').click();
            }
        }
        assert(await done.count());
        return n + ' нажатий';
    });
    await step('16 Алёна отмечает прошедший урок', async () => {
        await a.goto('/local/nika/students.php');
        const l = a.locator('.nk-todo a').first();
        await l.click();
        await a.locator('label', {hasText: 'Марина'}).locator('select').selectOption('excused');
        await a.fill('[name=note]', 'Числа и время');
        await a.click('.nk-form button');
        await ok(a);
    });
    await step('17 урок стал доходом только у тех, кто был или не предупредил', async () => {
        await m.goto('/local/nika/money.php');
        await m.locator('tr', {hasText: 'Оксана'}).locator('a').click();
        assert.match(await m.innerText('.nk-figures'), /28.€/);
        await m.goto('/local/nika/money.php');
        await m.locator('tr', {hasText: 'Марина'}).locator('a').click();
        assert.match(await m.innerText('.nk-lead'), /0 из 8/);
    });
    await step('18 оплата, повтор той же оплаты, неверная сумма', async () => {
        const pay = async (s, r) => {
            await m.goto(order);
            await m.locator('summary', {hasText: 'Записать оплату'}).click();
            await m.fill('details[open] [name=amount]', s);
            await m.fill('details[open] [name=reference]', r);
            await m.click('details[open] button');
            await m.waitForLoadState('networkidle');
        };
        await pay('112,00', 'J' + stamp);
        await pay('112', 'J' + stamp);
        assert.match(await m.innerText('.nk-figures'), /Получено\s+112.€|112.€\s+Получено/);
        assert.equal(await m.locator('.nk-rows li', {hasText: 'Оплата'}).count(), 1);
        await pay('-5', 'K' + stamp);
        assert.equal(await m.locator('.alert-danger').count(), 1);
    });
    await step('19 отмена двух уроков, возврат подтверждает второй человек', async () => {
        await m.goto(order);
        await m.locator('summary', {hasText: 'Отменить уроки'}).click();
        await m.fill('details[open] [name=lessons]', '2');
        await m.fill('details[open] [name=reason]', 'Отпуск');
        await m.click('details[open] button');
        await ok(m);
        await m.locator('summary', {hasText: 'Запросить возврат'}).click();
        assert.equal(await m.inputValue('details[open] [name=amount]'), '28,00');
        await m.fill('details[open] [name=reason]', 'Отпуск');
        await m.click('details[open] button');
        await ok(m);
        assert.equal(await m.locator('button[value=approve]').count(), 0);
        await a.goto(order);
        await a.click('button[value=approve]');
        await ok(a);
        await m.goto(order);
        await m.click('button[value=payrefund]');
        await ok(m);
        assert.match(await m.innerText('.nk-figures'), /84.€/);
    });
    await step('20 Алёна отзывает утверждение, урок закрывается', async () => {
        await a.goto('/local/nika/materials.php');
        const s = a.locator('.nk-part', {hasText: /^\s*1\. /});
        await s.locator('button[value=withdraw]').click();
        await ok(a);
        const r = await x.goto(quiz);
        assert(!(await x.locator('.quizstartbuttondiv').count()));
        await a
            .locator('.nk-part', {hasText: /^\s*1\. /})
            .locator('button[value=approve]')
            .click();
        await ok(a);
        await a
            .locator('.nk-part', {hasText: /^\s*1\. /})
            .locator('button[value=open]')
            .click();
        await ok(a);
    });
    await step('21 расписание: пересечение не добавляется', async () => {
        await a.goto('/local/nika/schedule.php');
        const n = await a.locator('.nika-schedule > ul > li').count();
        const add = async () => {
            await a.fill('.add [name=start]', local(40 * 864e5).slice(0, 11) + '10:00');
            await a.click('.add button');
            await a.waitForLoadState('networkidle');
        };
        await add();
        assert.equal(await a.locator('.nika-schedule > ul > li').count(), n + 1);
        await add();
        assert.equal(await a.locator('.nika-schedule > ul > li').count(), n + 1);
        assert(await a.locator('.alert-danger').count());
    });
    await step('22 панель и допуски', async () => {
        await m.goto('/local/nika/panel.php');
        assert.match(await m.innerText('main, #region-main'), /NO-GO/);
        await m.goto('/local/nika/gates.php');
        const s = m.locator('#BR01');
        await s.locator('summary').click();
        await s.locator('select').selectOption('pass');
        await s.locator('button').click();
        await m.waitForLoadState('networkidle');
        assert(await m.locator('.alert-danger').count(), 'допуск без доказательства не должен проходить');
    });
    await step('23 выгрузка журнала', async () => {
        await m.goto('/local/nika/money.php');
        const [d] = await Promise.all([m.waitForEvent('download'), m.click('a[href*="export=1"]')]);
        const t = require('fs').readFileSync(await d.path(), 'utf8');
        assert(t.split('\n').length > 10);
    });
    await step('24 украинский интерфейс', async () => {
        await g.goto('/my/courses.php?lang=uk');
        assert.match(await g.innerText('.nika-today'), /Продовжити|Усі уроки/);
        await g.goto('/course/view.php?id=' + room.match(/id=(\d+)/)[1]);
        const t = await g.innerText('.course-content');
        assert.match(t, /Ситуація, фрази та діалог/);
        assert(!/Ситуация, фразы/.test(t));
    });
    console.log(good + ' ok, ' + bad + ' bad; errors:', [...new Set(er)]);
    await b.close();
    process.exit(bad || er.length ? 1 : 0);
})();
