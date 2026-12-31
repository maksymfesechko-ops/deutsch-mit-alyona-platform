// node load.js [seconds] : 10 signed-in people open the pages of the school at once. SITE, NIKA_PASSWORD, NIKA_USERS (comma list).
const https = require('https'),
    http = require('http');
const U = process.env.SITE,
    PW = process.env.NIKA_PASSWORD,
    us = process.env.NIKA_USERS.split(',');
const secs = +process.argv[2] || 60,
    N = 10,
    pages = ['/my/courses.php', '/local/nika/schedule.php', '/local/nika/trainer.php', '/local/nika/progress.php', '/?redirect=0'];
const ag = new (U.startsWith('https') ? https : http).Agent({keepAlive: true, rejectUnauthorized: false});
let refused = 0;
// A refused connection is counted and tried again after a second, so that one of them does not end the whole check.
const rq = async (jar, m, p, b) => {
    for (let left = 3; ; left--) {
        try {
            return await once(jar, m, p, b);
        } catch (e) {
            refused++;
            if (refused < 4) console.log(e.code || e.message, new Date().toISOString());
            if (!left) throw e;
            await new Promise((ok) => setTimeout(ok, 1000));
        }
    }
};
const once = (jar, m, p, b) =>
    new Promise((ok, no) => {
        const t = process.hrtime.bigint(),
            u = new URL(p, U),
            r = (u.protocol == 'https:' ? https : http).request(
                u,
                {
                    method: m,
                    agent: ag,
                    lookup: process.env.IP
                        ? (h, o, c) => (o.all ? c(null, [{address: process.env.IP, family: 4}]) : c(null, process.env.IP, 4))
                        : undefined,
                    headers: {
                        cookie: Object.entries(jar)
                            .map((x) => x.join('='))
                            .join('; '),
                        ...(b ? {'content-type': 'application/x-www-form-urlencoded', 'content-length': Buffer.byteLength(b)} : {}),
                    },
                },
                (s) => {
                    for (const c of s.headers['set-cookie'] || []) {
                        const [k, v] = c.split(';')[0].split('=');
                        jar[k] = v;
                    }
                    let d = '';
                    s.on('data', (x) => (d += x));
                    s.on('end', () => ok({s: s.statusCode, d, l: s.headers.location, ms: Number(process.hrtime.bigint() - t) / 1e6}));
                },
            );
        r.on('error', no);
        if (b) r.write(b);
        r.end();
    });
(async () => {
    const all = [];
    let bad = 0;
    await Promise.all(
        Array.from({length: N}, async (_, i) => {
            const j = {};
            const f = await rq(j, 'GET', '/login/index.php');
            const k = f.d.match(/name="logintoken" value="([^"]+)"/)[1];
            const l = await rq(
                j,
                'POST',
                '/login/index.php',
                new URLSearchParams({logintoken: k, username: us[i % us.length], password: PW}).toString(),
            );
            if (!/testsession/.test(l.l || '')) {
                console.log('login failed', us[i % us.length]);
                bad++;
                return;
            }
            await rq(j, 'GET', l.l);
            const end = Date.now() + secs * 1e3;
            for (let n = i; Date.now() < end; n++) {
                const r = await rq(j, 'GET', pages[n % pages.length]).catch((e) => ({s: 0, ms: 0}));
                all.push(r.ms);
                if (r.s !== 200) {
                    bad++;
                    if (bad < 4) console.log(r.s, pages[n % pages.length], r.l);
                }
            }
        }),
    );
    all.sort((a, b) => a - b);
    const q = (x) => Math.round(all[Math.floor(all.length * x)]);
    console.log({requests: all.length, failed: bad, refused, p50: q(0.5), p95: q(0.95), p99: q(0.99), max: Math.round(all.at(-1))});
})();
