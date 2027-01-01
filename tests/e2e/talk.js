// The speaking partner from the consent to the end of a talk, with tests/talk/fake_gemini.py in place of Google.
// Run by talk.sh. SHOTS: a folder for pictures of the page.
const {chromium} = require('playwright-core');
const {execFileSync} = require('child_process');
const {writeFileSync} = require('fs');
const U = process.env.SITE || 'http://localhost:8080';
const mode = process.argv[2] || 'talk';

// A voice: two seconds of changing tones, then six seconds of silence. Chrome plays it again and again.
const wave = (loud) => {
    const rate = 48000,
        n = rate * 8,
        b = Buffer.alloc(44 + n * 2);
    b.write('RIFF', 0);
    b.writeUInt32LE(36 + n * 2, 4);
    b.write('WAVEfmt ', 8);
    b.writeUInt32LE(16, 16);
    b.writeUInt16LE(1, 20);
    b.writeUInt16LE(1, 22);
    b.writeUInt32LE(rate, 24);
    b.writeUInt32LE(rate * 2, 28);
    b.writeUInt16LE(2, 32);
    b.writeUInt16LE(16, 34);
    b.write('data', 36);
    b.writeUInt32LE(n * 2, 40);
    for (let i = 0; loud && i < rate * 2; i++) {
        const t = i / rate,
            f = 140 + 40 * Math.sin(2 * Math.PI * 3 * t);
        let v = 0;
        for (let k = 1; k < 12; k++) v += Math.sin(2 * Math.PI * f * k * t) / k;
        b.writeInt16LE(Math.round(9000 * v * (0.55 + 0.45 * Math.sin(2 * Math.PI * 4 * t))), 44 + i * 2);
    }
    const file = `/tmp/voice-${loud ? 'loud' : 'quiet'}.wav`;
    writeFileSync(file, b);
    return file;
};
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
        args: [
            '--use-fake-ui-for-media-stream',
            '--use-fake-device-for-media-stream',
            `--use-file-for-fake-audio-capture=${wave(mode !== 'silence')}`,
            '--autoplay-policy=no-user-gesture-required',
            '--no-proxy-server',
            '--no-sandbox',
        ],
    });
    const p = await (await b.newContext({permissions: ['microphone'], viewport: {width: 1100, height: 850}})).newPage();
    const problems = [];
    p.on('pageerror', (e) => problems.push(e.message));
    const shot = async (name) => {
        if (!process.env.SHOTS) return;
        await p.screenshot({path: `${process.env.SHOTS}/${name}.png`});
        await p.setViewportSize({width: 390, height: 800});
        await p.screenshot({path: `${process.env.SHOTS}/${name}-phone.png`});
        await p.setViewportSize({width: 1100, height: 850});
    };
    const start = () => p.click('[data-action=start]:not([disabled])');
    const result = async (ms) => {
        await p.waitForSelector('[data-region=result]:not([hidden])', {timeout: ms});
        return p.textContent('[data-region=result]');
    };
    const settled = async (id) => {
        for (let i = 0; i < 20; i++) {
            const t = last();
            if (t.status === 'ended' && +t.id > id) return t;
            await p.waitForTimeout(500);
        }
        return last();
    };
    await p.goto(U + '/login/index.php', {waitUntil: 'networkidle'});
    await p.fill('#username', 'schueler');
    await p.fill('#password', process.env.NIKA_PASSWORD);
    await p.click('#loginbtn');
    await p.waitForURL((x) => !x.pathname.includes('/login'));
    php('$DB->delete_records("local_nika_talk");$DB->delete_records("local_nika_consent");');
    set('talkminutes', 10);
    set('talkweekly', 20);
    set('talkbudget', 10);
    await p.goto(U + '/local/nika/talk.php');
    ok('no talk before the consent', !(await p.locator('[data-action=start]').count()));
    await shot('1-consent');
    await p.click('form.nk-box button');
    ok('both boxes are needed', !(await p.locator('[data-action=start]').count()));
    await p.check('[name=adult]');
    await p.check('[name=agree]');
    await p.click('form.nk-box button');
    await p.waitForSelector('[data-action=start]:not([disabled])');
    await shot('2-choice');

    if (mode === 'talk') {
        await p.check('[name=topic][value=cafe]');
        await start();
        await p.waitForSelector('.nika-talk[data-state=room]');
        const t = Date.now();
        await p.waitForSelector('.nika-talk[data-partner=speaking]', {timeout: 20000});
        ok('the partner greets', true, `${Date.now() - t} ms`);
        await p.waitForSelector('[data-region=lines] li.is-own', {timeout: 20000});
        await p.waitForFunction(() => document.querySelectorAll('[data-region=lines] li:not(.is-own)').length > 1, null, {timeout: 20000});
        const sound = await p.evaluate(() => {
            const a = document.querySelector('.nika-talk audio');
            return !!a && !a.paused && a.srcObject.getAudioTracks()[0].readyState === 'live';
        });
        ok('the page plays the voice', sound);
        ok('words of both are shown', true, JSON.stringify(await p.locator('[data-region=lines] li').allTextContents()));
        ok('the clock runs', /^9:\d\d$/.test(await p.textContent('[data-region=clock]')));
        await shot('3-talk');
        ok('nobody else comes in', last().status === 'running');
        await p.click('[data-action=stop]');
        ok('the end is shown', !!(await result(5000)), await p.textContent('[data-region=result]'));
        const one = await settled(0);
        ok('time and money are counted', one.status === 'ended' && one.seconds > 5 && one.seconds < 60 && one.cost > 0 && one.cost < 200000, `${one.seconds} s, ${one.cost / 1e6} $`);

        // One minute is left for the week: the partner says goodbye and the talk ends by itself.
        php(`$DB->set_field("local_nika_talk","seconds",19*60-5,["id"=>${one.id}]);`);
        await p.reload();
        await start();
        const t2 = Date.now();
        const text = await result(80000);
        const took = Math.round((Date.now() - t2) / 1000);
        const two = await settled(+one.id);
        ok('the time limit ends the talk', took > 55 && took < 75 && +two.seconds <= 65, `${took} s, counted ${two.seconds}: ${text}`);
        await p.reload();
        ok('no minutes, no button', !(await p.locator('[data-action=start]').count()));
        await shot('4-nominutes');

        set('talkweekly', 60);
        set('talkbudget', 1);
        await p.reload();
        await start();
        ok('no money, no talk', !!(await result(5000)), await p.textContent('[data-region=result]'));
        set('talkbudget', 10);

        // The consent is withdrawn in another window.
        await p.reload();
        await start();
        await p.waitForSelector('.nika-talk[data-partner=speaking]', {timeout: 20000});
        const q = await p.context().newPage();
        await q.goto(U + '/local/nika/talk.php');
        await q.click('[name=withdraw] ~ button');
        await q.waitForSelector('[name=agree]');
        ok('withdrawing the consent ends the talk', !!(await result(5000)));
        await q.close();
        const three = await settled(+two.id);
        ok('the program leaves with the student', three.status === 'ended' && three.seconds < 30, `${three.seconds} s`);
        await start();
        ok('no consent, no talk', !!(await result(5000)), await p.textContent('[data-region=result]'));
    } else {
        // silence: nobody speaks. money: Google reports many tokens. nobody: the program is off. broken: Google does not answer.
        await start();
        const t = Date.now();
        const text = await result(45000);
        const talk = mode === 'nobody' ? last() : await settled(0);
        console.log(mode, Math.round((Date.now() - t) / 1000) + ' s', text, JSON.stringify(talk));
        const want = {silence: 'ended', money: 'ended', broken: 'ended', nobody: 'new'}[mode];
        ok(mode, talk.status === want && (mode !== 'broken' || talk.seconds === '0' || talk.seconds === 0) && (mode !== 'money' || talk.cost > 900000));
    }
    ok('no errors on the page', !problems.length, problems.join('; '));
    await b.close();
    process.exitCode = bad ? 1 : 0;
})().catch((e) => {
    console.log('BAD', e.message);
    process.exit(1);
});
