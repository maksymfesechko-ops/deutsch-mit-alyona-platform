// node mfa.js : the second step for teacher and owner, none for a student. Password in NIKA_PASSWORD.
const {chromium} = require('playwright-core'),
    c = require('crypto');
const B = process.env.SITE || 'http://localhost:8080',
    P = process.env.NIKA_PASSWORD;
function totp(s) {
    const A = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    let b = '';
    for (const x of s.replace(/[^A-Z2-7]/g, '')) b += A.indexOf(x).toString(2).padStart(5, '0');
    const k = Buffer.from(b.match(/.{8}/g).map((x) => parseInt(x, 2))),
        t = Buffer.alloc(8);
    t.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000)));
    const h = c.createHmac('sha1', k).update(t).digest(),
        o = h[19] & 15;
    return String((h.readUInt32BE(o) & 0x7fffffff) % 1e6).padStart(6, '0');
}
(async () => {
    const br = await chromium.launch({
        executablePath: process.env.CHROME || '/usr/bin/google-chrome',
        args: ['--no-sandbox', '--ignore-certificate-errors'],
    });
    const login = async (u) => {
        const x = await br.newContext({ignoreHTTPSErrors: true}),
            p = await x.newPage();
        await p.goto(B + '/login/index.php');
        await p.fill('#username', u);
        await p.fill('#password', P);
        await p.click('#loginbtn');
        await p.waitForLoadState('networkidle');
        return p;
    };
    let p = await login('schueler');
    console.log('student', p.url());
    p = await login('alyona');
    console.log('teacher first', p.url());
    await p.goto(B + '/admin/tool/mfa/user_preferences.php');
    console.log('prefs', p.url());
    await p.goto(B + '/admin/tool/mfa/action.php?action=setup&factor=totp');
    await p.screenshot({path: '/tmp/mfa1.png', fullPage: true});
    const sec = await p.evaluate(() => document.querySelector('[name=secret]').value);
    await p.fill('[name=devicename]', 'Test');
    await p.fill('[name=verificationcode]', totp(sec));
    await p.click('[name=submitbutton]');
    await p.waitForLoadState('networkidle');
    console.log('after setup', p.url(), (await p.locator('.alert').allInnerTexts()).join('|').slice(0, 200));
    p = await login('alyona');
    console.log('teacher second', p.url());
    await p.screenshot({path: '/tmp/mfa2.png'});
    await p.goto(B + '/local/nika/students.php');
    console.log('students without the code', p.url());
    await p.fill('[name=verificationcode]', '000000');
    await p.click('#id_submitbutton,[name=submitbutton]').catch(() => {});
    await p.waitForLoadState('networkidle');
    console.log('wrong code', p.url());
    await p.waitForTimeout(31000);
    await p.fill('[name=verificationcode]', totp(sec));
    await p.waitForTimeout(1500);
    if (p.url().includes('mfa')) await p.click('#id_submitbutton,[name=submitbutton]').catch(() => {});
    await p.waitForLoadState('networkidle');
    console.log('right code', p.url());
    await br.close();
})().catch((e) => {
    console.log(e.message);
    process.exit(1);
});
