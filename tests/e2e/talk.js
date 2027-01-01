// The speaking partner in Chrome: a dialogue of a lesson with real words, and the free conversation with tests/talk/fake_claude.py
// in place of Claude. Run by talk.sh. VOICES: a folder with the spoken lines. SHOTS: a folder for pictures of the page.
const {chromium} = require('playwright-core');
const {execFileSync} = require('child_process');
const {readFileSync} = require('fs');
const U = process.env.SITE || 'http://localhost:8080';
const mode = process.argv[2] || 'dialogue';
const php = (code) =>
    execFileSync('php', ['-r', `define("CLI_SCRIPT",true);require "${process.env.MOODLE}/config.php";${code}`]).toString();
const last = () => JSON.parse(php('echo json_encode(current($DB->get_records("local_nika_talk",null,"id DESC","*",0,1)));'));
const set = (name, value) => php(`set_config("${name}",${value},"local_nika");`);
let bad = 0;
const ok = (what, good, more = '') => {
    console.log(good ? 'ok ' : 'BAD', what, more);
    if (!good) bad++;
};

(async () => {
    const b = await chromium.launch({
        executablePath: process.env.CHROME || '/usr/bin/google-chrome',
        args: ['--autoplay-policy=no-user-gesture-required', '--no-proxy-server', '--no-sandbox'],
    });
    const context = await b.newContext({permissions: ['microphone'], viewport: {width: 1100, height: 850}});
    // A microphone that is silent until the test speaks into it.
    await context.addInitScript(() => {
        let sound = null;
        let out = null;
        navigator.mediaDevices.getUserMedia = async () => {
            sound = new AudioContext();
            out = sound.createMediaStreamDestination();
            return out.stream;
        };
        window.speakUp = async (data) => {
            const source = sound.createBufferSource();
            source.buffer = await sound.decodeAudioData(Uint8Array.from(atob(data), (c) => c.charCodeAt(0)).buffer);
            source.connect(out);
            source.start();
        };
    });
    const p = await context.newPage();
    const problems = [];
    p.on('pageerror', (e) => problems.push(e.message));
    const say = (name) => p.evaluate((data) => window.speakUp(data), readFileSync(`${process.env.VOICES}/${name}.wav`).toString('base64'));
    const shot = async (name) => {
        if (!process.env.SHOTS) return;
        await p.screenshot({path: `${process.env.SHOTS}/${name}.png`, fullPage: true});
        await p.setViewportSize({width: 390, height: 800});
        await p.screenshot({path: `${process.env.SHOTS}/${name}-phone.png`, fullPage: true});
        await p.setViewportSize({width: 1100, height: 850});
    };
    const free = () => p.click('[data-action=free]:not([disabled])');
    const speaks = () => p.waitForSelector('.nika-talk[data-state=room][data-partner=speaking]', {timeout: 20000});
    const listens = () => p.waitForSelector('.nika-talk[data-state=room][data-partner=listening]', {timeout: 20000});
    const line = (text) => p.waitForFunction((t) => {
        const e = document.querySelector('[data-region=line]');
        return !e.hidden && e.lastChild.textContent === t;
    }, text, {timeout: 20000});
    const result = async (ms) => {
        await p.waitForSelector('[data-region=result]:not([hidden])', {timeout: ms});
        return p.textContent('[data-region=result]');
    };
    const settled = async (id = 0) => {
        for (let i = 0; i < 20; i++) {
            const t = last();
            if (t.status === 'ended' && +t.id > id) return t;
            await p.waitForTimeout(500);
        }
        return last();
    };
    const agree = async () => {
        await p.check('[name=adult]');
        await p.check('[name=agree]');
        await p.click('[data-region=free] form button');
        await p.waitForSelector('[data-action=free]:not([disabled])');
    };
    await p.goto(U + '/login/index.php', {waitUntil: 'networkidle'});
    await p.fill('#username', 'schueler');
    await p.fill('#password', process.env.NIKA_PASSWORD);
    await p.click('#loginbtn');
    await p.waitForURL((x) => !x.pathname.includes('/login'));
    php('$DB->delete_records("local_nika_talk");$DB->delete_records("local_nika_consent");');
    set('talkminutes', 10);
    set('talkweekly', 20);
    set('talkbudget', 5);
    set('talkfree', mode === 'dialogue' ? 0 : 1);
    await p.goto(U + '/local/nika/talk.php');
    await p.waitForSelector('[data-action=dialogue]:not([disabled])');

    if (mode === 'dialogue') {
        ok('without a key there are only dialogues', !(await p.locator('[data-region=free]').count()));
        ok('the roles are named', /Kellnerin/.test(await p.textContent('[data-region=dialogue] fieldset')) && /Gast/.test(await p.textContent('[data-region=dialogue] fieldset')));
        await shot('1-dialogue');
        await p.click('[data-action=dialogue]');
        const t = Date.now();
        await speaks();
        ok('the partner begins', true, `${Date.now() - t} ms`);
        await line('Ich möchte einen Kaffee, bitte.');
        const playing = await p.evaluate(() => {
            const a = document.querySelector('.nika-talk audio');
            return !!a && !a.paused && a.srcObject.getAudioTracks()[0].readyState === 'live';
        });
        ok('the page plays the voice', playing);
        await shot('2-line');
        await say('kaffee');
        await line('Ja, mit Milch und Zucker.');
        ok('a line that was said leads on', true);
        // Something else: the partner repeats the line once, then goes on.
        await say('falsch');
        await p.waitForFunction(() => /Noch einmal/.test(document.querySelector('[data-region=lines]').textContent), null, {timeout: 20000});
        await listens();
        ok('a wrong line is asked for again', true);
        await say('falsch');
        await line('Danke schön!');
        ok('the second time the talk goes on', true);
        await say('danke');
        const text = await result(25000);
        ok('the end shows how many lines were said', /2\/3/.test(text), text);
        ok('the roles are swapped for the next time', await p.isChecked('[name=role][value="0"]'));
        const one = await settled();
        ok('it costs nothing and is counted', one.status === 'ended' && +one.cost === 0 && +one.seconds > 10 && /^lesson-\d+-1$/.test(one.topic), JSON.stringify(one));
        await p.click('[data-action=dialogue]');
        await line('Guten Tag! Was möchten Sie trinken?');
        ok('the student can begin too', true);
        await p.click('[data-action=stop]');
        await result(5000);
        await settled(+one.id);
    } else if (mode === 'free') {
        ok('no talk before the consent', !(await p.locator('[data-action=free]').count()));
        await shot('3-consent');
        await p.click('[data-region=free] form button');
        ok('both boxes are needed', !(await p.locator('[data-action=free]').count()));
        await agree();
        await shot('4-free');
        await p.check('[name=topic][value=cafe]');
        await free();
        await speaks();
        await listens();
        const t = Date.now();
        await say('kaffee');
        await p.waitForFunction(() => /auch etwas essen/.test(document.querySelector('[data-region=lines]').textContent), null, {timeout: 20000});
        ok('Claude answers what was said', /Kaffee/.test(await p.textContent('[data-region=lines] .is-own')), `${Date.now() - t} ms from the first word of the student`);
        await shot('5-talk');
        await p.click('[data-action=stop]');
        await result(5000);
        const one = await settled();
        ok('time and money are counted', +one.seconds > 3 && +one.seconds < 60 && +one.cost > 100 && +one.cost < 2000, `${one.seconds} s, ${one.cost / 1e6} $`);

        // One minute is left for the week: the partner says goodbye and the talk ends by itself.
        php(`$DB->set_field("local_nika_talk","seconds",19*60-5,["id"=>${one.id}]);`);
        await p.reload();
        await free();
        const t2 = Date.now();
        const text = await result(80000);
        const took = Math.round((Date.now() - t2) / 1000);
        const two = await settled(+one.id);
        ok('the time limit ends the talk', took > 55 && took < 75 && +two.seconds <= 65, `${took} s, counted ${two.seconds}: ${text}`);
        await p.reload();
        ok('no minutes, no free talk, but dialogues', !(await p.locator('[data-action=free]').count()) && !!(await p.locator('[data-action=dialogue]').count()));
        php('$DB->set_field("local_nika_talk","cost",4950000);');
        set('talkweekly', 60);
        await p.reload();
        await free();
        ok('no money, no talk', !!(await result(5000)), await p.textContent('[data-region=result]'));
        php('$DB->set_field("local_nika_talk","cost",0);');

        // The consent is withdrawn in another window.
        await p.reload();
        await free();
        await speaks();
        const q = await context.newPage();
        await q.goto(U + '/local/nika/talk.php');
        await q.click('[name=withdraw] ~ button');
        await q.waitForSelector('[name=agree]');
        ok('withdrawing the consent ends the talk', !!(await result(5000)));
        await q.close();
        const three = await settled(+two.id);
        ok('the program leaves with the student', three.status === 'ended' && three.seconds < 30, `${three.seconds} s`);
        await free();
        ok('no consent, no talk', !!(await result(5000)), await p.textContent('[data-region=result]'));
    } else {
        // silence: nobody speaks. money: Claude reports many tokens. broken: Claude does not answer. nobody: the program is off.
        await agree();
        await free();
        const t = Date.now();
        const text = await result(45000);
        const talk = mode === 'nobody' ? last() : await settled();
        console.log(mode, Math.round((Date.now() - t) / 1000) + ' s', text, JSON.stringify(talk));
        const want = {
            silence: talk.status === 'ended' && +talk.cost < 2000,
            money: talk.status === 'ended' && +talk.cost >= 100000,
            broken: talk.status === 'ended' && +talk.seconds === 0,
            nobody: talk.status === 'new',
        };
        ok(mode, want[mode]);
    }
    ok('no errors on the page', !problems.length, problems.join('; '));
    await b.close();
    process.exitCode = bad ? 1 : 0;
})().catch((e) => {
    console.log('BAD', e.message);
    process.exit(1);
});
