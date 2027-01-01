// The whole way of a student in a browser: guest, test teacher, new student, test owner, administrator. Needs the demonstration data (reset.sh, demo.php).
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
        // ONLY="25 26" repeats single steps that need nothing from the others.
        if (process.env.ONLY && !process.env.ONLY.split(' ').includes(n.slice(0, 2))) return;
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
    await login(a, 'lehrer');
    await login(m, 'leitung');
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
    await step('01 гость проходит диагностику и отправляет заявку', async () => {
        await g.goto('/local/nika/diagnose.php');
        for (const q of await g.locator('.question').all()) await q.locator('input').nth(0).check();
        await g.click('.form button');
        // A page arrives in parts: without waiting for all of it, main is there but still empty.
        await g.waitForURL(/result=1/);
        const score = (await g.innerText('main')).match(/\d+ \/ 20/)[0];
        await g.locator('main a.btn[href*="trial.php"]').click();
        await g.waitForURL(/trial\.php/);
        assert((await g.innerText('main')).includes(score));
        await g.selectOption('[name=source]', 'friend');
        await g.fill('[name=name]', name);
        await g.fill('[name=contact]', mail);
        await g.selectOption('[name=level]', 'a1');
        await g.click('.form button');
        await g.waitForURL(/sent=1/);
        return score;
    });
    await step('02 преподаватель назначает демонстрацию', async () => {
        await a.goto('/local/nika/requests.php');
        assert.match(await card().innerText(), /\d+ \/ 20/);
        await a.fill('form:has(button[value=adddemo]) [name=start]', local(12e4));
        await a.check('form:has(button[value=adddemo]) [name=force]');
        await a.click('button[value=adddemo]');
        await ok(a);
        await card().locator('[name=demo]').selectOption({index: 1});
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
    await step('04 преподаватель встречает гостя', async () => {
        await a.goto('/local/nika/requests.php');
        await a.locator('.nk-box', {hasText: name}).locator('a[href*="demo="]').click();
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
        await g.waitForLoadState();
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
        assert.match(t, /Живой урок с/);
        assert(!/План урока/.test(t));
    });
    await step('10а преподаватель ведёт урок по плану, ученик этого не видит', async () => {
        if (!process.env.MOODLE) return 'пропущено, нужен доступ к серверу';
        const id = require('child_process').execFileSync('php', [__dirname + '/desk.php']).toString().match(/LESSON=(\d+)/)[1];
        await a.goto('/local/nika/lesson.php?id=' + id);
        await a.click('a[href*="lesson="]');
        await a.click('[data-action=join]');
        await a.waitForSelector('.dk-person.is-here');
        await a.click('[data-action=start]');
        await a.waitForSelector('.dk-steps .is-current');
        await a.click('[data-action=next]');
        await a.locator('.dk-person.is-here [data-action=mark]').first().click();
        await a.waitForFunction(() => document.querySelector('[data-region=saved]').textContent);
        assert.equal(await g.locator('[data-region=desk]').count(), 0);
        await a.reload();
        assert.equal(await a.locator('.dk-steps .is-done').count(), 1);
        assert.equal(await a.locator('[data-action=mark][data-value="2"]').count(), 1);
        await a.click('[data-action=join]');
        await a.click('[data-action=reset]');
        await a.waitForFunction(() => document.querySelector('[data-region=saved]').textContent);
    });
    await step('11 чужие страницы закрыты', async () => {
        for (const u of ['students', 'materials', 'requests', 'money', 'panel', 'gates', 'launch', 'economy', 'availability', 'teacher']) {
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
    await step('12а ошибка становится карточкой, её можно повторить и сообщить о ней', async () => {
        // On a server cron runs every minute. Without one, the tasks are started here.
        if (process.env.MOODLE) require('child_process').execFileSync('php', [process.env.MOODLE + '/admin/cli/adhoc_task.php', '--execute']);
        const link = g.locator('.nika-today a[href*="cards.php"]');
        for (let i = 0; i < 20; i++) {
            await g.goto('/my/courses.php');
            if (await link.count()) break;
            await g.waitForTimeout(6000);
        }
        await link.click();
        const face = g.locator('.nk-cards [data-region=front]');
        await g.waitForSelector('.nk-cards [data-action=flip]:visible');
        const front = await face.innerText();
        assert(!/[іїєґ]/i.test(front), 'два языка на карточке: ' + front);
        const left = async () => +(await g.innerText('.nk-cards [data-region=progress]')).match(/\d+/)[0];
        const n = await left();
        await g.click('.nk-cards [data-action=flag]');
        await g.selectOption('.nk-cards [name=reason]', 'wrong');
        await g.click('.nk-cards [data-region=flag-form] [type=submit]');
        await g.waitForSelector('.nk-cards [data-region=flag-form]', {state: 'hidden'});
        for (let i = 0; i < n; i++) {
            await g.click('.nk-cards [data-action=flip]');
            await g.click(`.nk-cards [data-rating="${i ? 3 : 1}"]`);
            await g.waitForSelector('.nk-cards [data-action=flip]:visible, .nk-cards [data-region=done]:visible');
        }
        await g.waitForSelector('.nk-cards [data-region=done]:visible');
        // Somebody else does not see them, the teacher sees the report.
        await x.goto('/local/nika/cards.php');
        assert.equal(await x.locator('.nk-cards').count(), 0);
        await a.goto('/my/courses.php');
        await a.locator('.nika-today a[href*="manage_deck.php"]').click();
        await a.waitForSelector('text=Ответ неверный');
        return n + ' карточек';
    });
    await step('13 домашнее задание', async () => {
        await g.goto(hw, {waitUntil: 'networkidle'});
        await g.locator('button:has-text("Добавить ответ")').first().click();
        await g.waitForLoadState('networkidle');
        await g.waitForTimeout(1500);
        const f = g.frameLocator('iframe.tox-edit-area__iframe').locator('body');
        if (await g.locator('iframe.tox-edit-area__iframe').count()) await f.fill('Guten Tag! Ich heiße Olena. Heute ich gehe in die Schule. Ich trinke Kaffe.');
        else await g.fill('textarea[name="onlinetext_editor[text]"]', 'Guten Tag! Ich heiße Olena. Heute ich gehe in die Schule. Ich trinke Kaffe.');
        await g.click('#id_submitbutton');
        await g.waitForLoadState('networkidle');
        assert.match(await g.innerText('#region-main'), /Ich heiße Olena/);
    });
    await step('14 преподаватель видит работу и ставит оценку', async () => {
        await a.goto('/my/courses.php');
        await a.locator('.nika-today li a', {hasText: 'Тестова'}).click();
        await a.waitForSelector('#id_grade');
        await a.waitForTimeout(1500);
        // The checker marks two mistakes, the teacher shows one of them.
        const hints = a.locator('.nika-hints');
        assert.equal(await hints.count(), 2);
        assert.equal(await a.locator('input[name^="assignfeedbacknika_"][name$="_right"]').first().inputValue(), 'gehe ich');
        await a.locator('input[type=checkbox][name^="assignfeedbacknika_"]').first().check();
        await a.fill('#id_grade', '9');
        await a.click('[name=savechanges]');
        await a.waitForTimeout(2500);
        await g.goto('/my/courses.php');
        assert.match(await g.innerText('.nika-today'), /9 из 10/);
        await g.goto(hw);
        const shown = await g.innerText('.nika-hints');
        assert.match(shown, /gehe ich/);
        assert.match(shown, /втором месте/);
        assert(!/Kaffe/.test(shown));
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
    await step('15а чтение вслух: запись проверена, слово с ошибкой красное, есть подсказка', async () => {
        await g.goto('/local/nika/pronunciation.php', {waitUntil: 'networkidle'});
        await g.click('[data-action=record]');
        await g.waitForSelector('[data-action=record].is-recording');
        await g.waitForTimeout(2000);
        await g.click('[data-action=record]');
        await g.waitForSelector('.rd-word');
        assert.equal(await g.locator('.rd-word.is-again').count(), 1);
        assert.match(await g.innerText('[data-region=hints]'), /хитрый/);
    });
    await step('16 преподаватель отмечает прошедший урок', async () => {
        await a.goto('/local/nika/students.php');
        const l = a.locator('.nk-todo a').first();
        await l.click();
        const row = a.locator('.dk-person', {hasText: 'Марина'});
        await row.locator('select').selectOption('excused');
        const mark = a.locator('.dk-person', {hasText: 'Оксана'}).locator('[data-action=mark]').first();
        await mark.click();
        await a.fill('[name=note]', 'Числа и время');
        await a.click('.nk-form button[type=submit]');
        await ok(a);
    });
    await step('17 урок стал доходом только у тех, кто был или не предупредил', async () => {
        await m.goto('/local/nika/money.php');
        await m.locator('tr', {hasText: 'Оксана'}).locator('a').click();
        assert.match(await m.innerText('.nk-figures'), /32,25.€/);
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
        await pay('129,00', 'J' + stamp);
        await pay('129', 'J' + stamp);
        assert.match(await m.innerText('.nk-figures'), /Получено\s+129.€|129.€\s+Получено/);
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
        assert.equal(await m.inputValue('details[open] [name=amount]'), '32,25');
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
        assert.match(await m.innerText('.nk-figures'), /96,75.€/);
    });
    const status = async (value, note = '') => {
        await a.selectOption('[name=status]', value);
        await a.fill('[name=note]', note);
        await a.locator('form', {has: a.locator('[name=status]')}).locator('button').click();
        await a.waitForLoadState('networkidle');
    };
    await step('20 утверждение, публикация и отзыв урока', async () => {
        await a.goto('/local/nika/materials.php');
        await a.locator('.nk-rows a', {hasText: /^1\. /}).click();
        assert.equal(await a.locator('[name=status] option[value=published]').count(), 0, 'публикация до утверждения');
        await status('approved');
        await status('published');
        assert(await a.isVisible('.nk-state.is-m-published'));
        await x.goto(quiz);
        assert(await x.locator('.quizstartbuttondiv').count());
        await status('outdated');
        assert.equal(await a.locator('.alert-danger').count(), 1, 'отзыв без причины');
        await status('outdated', 'Проверка отзыва');
        await x.goto('/course/view.php?id=' + room.match(/id=(\d+)/)[1]);
        await status('testing');
        assert.match(await a.innerText('.nk-part:last-of-type'), /Проверка отзыва/);
    });
    await step('21 расписание: вне часов, пересечение, перенос, отмена', async () => {
        const list = a.locator('.nika-schedule > ul > li');
        const add = async (time, force) => {
            await a.goto('/local/nika/schedule.php');
            const n = await list.count();
            await a.fill('.add [name=start]', time);
            if (force) await a.check('.add [name=force]');
            await a.click('.add button');
            await a.waitForLoadState('networkidle');
            const problem = await a.locator('.alert-danger').count();
            return [(await list.count()) - n, problem];
        };
        const day = local(40 * 864e5).slice(0, 11);
        assert.deepEqual(await add(day + '03:00'), [0, 1], 'вне рабочих часов');
        assert.deepEqual(await add(day + '03:00', true), [1, 0]);
        assert.deepEqual(await add(day + '03:30', true), [0, 1], 'пересечение');
        const last = list.last();
        await last.locator('summary').click();
        await last.locator('[name=start]').fill(day + '05:00');
        await last.locator('[name=reason]').fill('Проверка переноса');
        await last.locator('[name=force]').check();
        await last.locator('.move button').click();
        await ok(a);
        assert.match(await list.last().innerText(), /05:00/);
        const n = await list.count();
        await list.last().locator('button[name=delete]').click();
        await ok(a);
        assert.equal(await list.count(), n - 1);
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
    await step('22а настройки школы', async () => {
        const page = '/local/nika/configure.php?module=trainer';
        const round = '#field-trainer_round';
        await m.goto(page);
        await m.fill('#field-trainer_days', '5, 2');
        await m.click('#nk-set-form button');
        await m.waitForLoadState('networkidle');
        assert(await m.locator('.alert-danger').count(), 'дни не по порядку не должны сохраняться');
        await m.goto(page);
        await m.fill(round, '7');
        await m.click('#nk-set-form button');
        await ok(m);
        assert.equal(await m.inputValue(round), '7');
        await m.click('form:has(input[name=usual]) button');
        await ok(m);
        assert.equal(await m.inputValue(round), '10');
        await g.goto(page);
        assert.equal(await g.locator('#nk-set-form').count(), 0, 'ученик настройки не видит');
    });
    await step('22б регулярные дела: галочка и обратно', async () => {
        await a.goto('/my/courses.php');
        const first = a.locator('.today-duties button').first();
        assert.match(await a.innerText('.today-duties'), /предложение/);
        await first.click();
        await ok(a);
        assert.equal(await first.getAttribute('aria-pressed'), 'true');
        await first.click();
        await ok(a);
        assert.equal(await first.getAttribute('aria-pressed'), 'false');
        await g.goto('/my/courses.php');
        assert.equal(await g.locator('.today-duties').count(), 0, 'ученик дел школы не видит');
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
    await step('25 рабочие часы и выходной: добавляется и снимается', async () => {
        await a.goto('/local/nika/availability.php');
        const next = await a.evaluate(() => document.body.innerText.length);
        assert(next > 100);
        await a.locator('form', {has: a.locator('[name=first]')}).locator('[name=first]').fill(local(200 * 864e5).slice(0, 10));
        await a.locator('form', {has: a.locator('[name=first]')}).locator('button').click();
        await ok(a);
        const off = a.locator('button[name=delete], button[value=delete]').first();
        await off.click();
        await ok(a);
    });
    await step('26 калькулятор пересчитывает сразу', async () => {
        await m.goto('/local/nika/economy.php', {waitUntil: 'networkidle'});
        const before = await m.innerText('.nk-figures');
        assert.match(before, /117,77/);
        await m.fill('[name="value[rate]"]', '30');
        await m.waitForFunction(() => /65,27/.test(document.querySelector('.nk-figures').innerText));
        await m.goto('/local/nika/economy.php');
        assert.match(await m.innerText('.nk-figures'), /117,77/, 'без кнопки ничего не сохраняется');
    });
    await step('27 мастер: цена подтверждается, школа не открывается', async () => {
        const offer = async (price) => {
            await m.goto('/local/nika/products.php');
            const form = m.locator('#START form');
            await form.locator('[name="value[price]"]').fill(price);
            await form.locator('button').click();
            await ok(m);
            await m.goto('/local/nika/launch.php');
        };
        await offer('129');
        await m.click('#price button[value=price]');
        await ok(m);
        assert(await m.locator('#price.is-done').count());
        assert.equal(await m.locator('button[value=open]:enabled').count(), 0);
        assert.equal(await m.locator('button[value=schedule], button[value=teacher], button[value=materials]').count(), 0);
        await offer('130');
        assert.equal(await m.locator('#price.is-done').count(), 0, 'новая цена требует нового подтверждения');
        await offer('110');
        await m.click('#price button[value=price]');
        await m.waitForLoadState('networkidle');
        assert.match(await m.innerText('.alert-danger'), /Маржа новой группы ниже/);
        await offer('129');
    });
    await step('28 профиль преподавателя: без имени и согласия ничего не видно', async () => {
        await a.goto('/local/nika/teacher.php');
        for (const box of await a.locator('.nk-checks input').all()) await box.check();
        await a.locator('form', {has: a.locator('.nk-checks')}).locator('button').last().click();
        await a.waitForLoadState('networkidle');
        assert.equal(await a.locator('.alert-danger').count(), 1);
        const p = await tab({width: 390, height: 780});
        await p.goto('/?lang=ru');
        assert.equal(await p.locator('.teacher-photo, .portrait, .face').count(), 0);
        assert.match(await p.innerText('h1'), /Алён/);
    });
    await step('29 продление после шести уроков', async () => {
        if (!process.env.MOODLE) return 'пропущено, нужен доступ к серверу';
        const id = require('child_process').execFileSync('php', [__dirname + '/renewal.php']).toString().match(/ORDER=(\d+)/)[1];
        await m.goto('/local/nika/money.php?order=' + id);
        await m.click('button[value=renew]');
        await m.waitForLoadState('networkidle');
        assert.match(await m.innerText('.alert-danger'), /решение преподавателя о допуске/);
        await a.goto('/local/nika/students.php');
        await a.locator('a[href*="journal.php"]').first().click();
        const card = a.locator('.dk-admission', {hasText: 'Оксана'});
        await card.locator('input[value=yes]').check();
        await card.locator('button').click();
        await ok(a);
        await m.goto('/local/nika/money.php?order=' + id);
        await m.click('button[value=renew]');
        await ok(m);
        await m.goto('/local/nika/money.php');
        await m.locator('tr', {hasText: 'Оксана'}).first().locator('a').click();
        assert(!m.url().endsWith('order=' + id));
        assert.match(await m.innerText('.nk-lead'), /0 из 8/);
    });
    await step('29а следующий модуль: оплата, расписание, урок ученика, доход', async () => {
        if (!process.env.MOODLE) return 'пропущено, нужен доступ к серверу';
        const next = m.url();
        await m.locator('summary', {hasText: 'Записать оплату'}).click();
        await m.fill('details[open] [name=amount]', '139');
        await m.fill('details[open] [name=reference]', 'N' + stamp);
        await m.click('details[open] button');
        await ok(m);
        // The teacher is led to the new group.
        await a.goto('/my/courses.php');
        await a.locator('li', {hasText: 'Назначить уроки группе'}).filter({hasText: 'START 2'}).locator('a').click();
        await a.selectOption('[name=who]', {label: 'START 2 (START 1)'});
        const day = new Date(Date.now() + 40 * 864e5).toISOString().slice(0, 10);
        await a.fill('#add [name=start]', day + 'T12:00');
        await a.check('#add [name=force]');
        await a.click('#add button');
        await ok(a);
        const id = require('child_process').execFileSync('php', [__dirname + '/nextlesson.php']).toString().match(/LESSON=(\d+)/)[1];
        const s = await tab({width: 390, height: 844});
        await login(s, 'schueler');
        await s.goto('/my/courses.php');
        await s.locator('.today-next a').click();
        await s.waitForSelector('[data-action=join]');
        assert.match(await s.innerText('body'), /START 2/);
        await s.close();
        await a.goto('/local/nika/students.php');
        await a.locator('.nk-tabs a', {hasText: 'START 2'}).click();
        await a.locator('.nk-todo a').first().click();
        assert(a.url().includes('id=' + id));
        await a.locator('.dk-person', {hasText: 'Оксана'}).locator('select').selectOption('present');
        await a.click('.nk-form button[type=submit]');
        await ok(a);
        await m.goto(next);
        assert.match(await m.innerText('.nk-lead'), /1 из 8/);
        assert.match(await m.innerText('.nk-figures'), /17,38.€/);
    });
    await step('30 администратор: заявки и уроки видны, утвердить нельзя', async () => {
        const v = await tab({width: 1366, height: 768});
        await login(v, 'verwaltung');
        for (const page of ['requests', 'materials', 'schedule']) assert((await v.goto(`/local/nika/${page}.php`)).ok(), page);
        await v.goto('/local/nika/materials.php');
        await v.locator('.nk-rows a').first().click();
        assert.equal(await v.locator('[name=status] option[value=approved]').count(), 0);
    });
    await step('31 вторая группа ждёт решения руководителя', async () => {
        await a.goto('/local/nika/students.php');
        const form = a.locator('form', {has: a.locator('[name=seats]')});
        if (!(await form.isVisible())) await a.locator('summary', {has: a.locator('xpath=..//input[@name="seats"]')}).first().click();
        await form.locator('input:not([type=hidden])').first().fill('START X');
        await form.locator('button').click();
        await a.waitForLoadState('networkidle');
        assert.match(await a.innerText('.alert-danger'), /Первая группа ещё не всё подтвердила/);
        await m.goto('/local/nika/plan.php');
        assert.match(await m.innerText('main, #region-main'), /Результат групп/);
    });
    await step('32 тренировка темы: шесть вопросов, следующая позже', async () => {
        await g.goto('/local/nika/training.php?topic=artikel&lang=ru');
        for (const q of await g.locator('.nk-quiz fieldset').all()) await q.locator('input').first().check();
        await g.click('.nk-quiz button');
        await g.waitForLoadState();
        assert.match(await g.innerText('.nk-lead[role=status]'), /Правильно: \d из 6/);
        assert.equal(await g.locator('.nk-mistake').count(), 6);
    });
    console.log(good + ' ok, ' + bad + ' bad; errors:', [...new Set(er)]);
    await b.close();
    process.exit(bad || er.length ? 1 : 0);
})();
