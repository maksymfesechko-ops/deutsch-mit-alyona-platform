// node video.js [seconds] : the teacher and four students in one lesson. Prints what everybody receives, by the numbers of the browser.
// SITE, NIKA_PASSWORD, NIKA_USERS (comma list). RELAY=yes leaves only TCP and TURN, as in a network that blocks UDP.
const {chromium} = require('playwright-core');
const U = process.env.SITE || 'http://localhost:8080',
    seconds = +process.argv[2] || 60,
    users = (process.env.NIKA_USERS || 'lehrer,schueler,test1,test2,test3').split(',');
(async () => {
    const b = await chromium.launch({
        executablePath: process.env.CHROME || '/usr/bin/google-chrome',
        args: [
            '--use-fake-ui-for-media-stream',
            '--use-fake-device-for-media-stream',
            '--no-proxy-server',
            '--no-sandbox',
            ...(process.env.RELAY ? ['--force-webrtc-ip-handling-policy=disable_non_proxied_udp'] : []),
        ],
    });
    const pages = await Promise.all(
        users.map(async (user) => {
            const c = await b.newContext({viewport: {width: 1000, height: 700}, permissions: ['camera', 'microphone'], baseURL: U});
            await c.addInitScript(() => {
                const Peer = window.RTCPeerConnection;
                window.peers = [];
                window.RTCPeerConnection = class extends Peer {
                    constructor(...a) {
                        super(...a);
                        window.peers.push(this);
                    }
                };
            });
            const p = await c.newPage();
            await p.goto('/login/index.php', {waitUntil: 'networkidle'});
            await p.fill('#username', user);
            await p.fill('#password', process.env.NIKA_PASSWORD);
            await p.click('#loginbtn');
            await p.waitForURL((x) => !x.pathname.includes('/login'));
            await p.goto('/local/nika/classroom.php');
            const from = Date.now();
            await p.click('[data-action=join]');
            await p.waitForSelector('[data-state=room]');
            return {user, p, joined: Date.now() - from};
        }),
    );
    const read = (p) =>
        p.evaluate(async () => {
            const r = {frames: 0, audio: 0, lost: 0, packets: 0, freeze: 0, videos: 0, rtt: 0, way: ''};
            for (const peer of window.peers) {
                const all = [...(await peer.getStats()).values()];
                for (const s of all) {
                    if (s.type === 'inbound-rtp') {
                        r.lost += s.packetsLost;
                        r.packets += s.packetsReceived;
                        if (s.kind === 'video') {
                            r.videos++;
                            r.frames += s.framesDecoded || 0;
                            r.freeze += s.totalFreezesDuration || 0;
                        } else r.audio += s.packetsReceived;
                    }
                    if (s.type === 'candidate-pair' && s.nominated && s.state === 'succeeded') {
                        r.rtt = Math.max(r.rtt, Math.round(s.currentRoundTripTime * 1000));
                        const l = all.find((x) => x.id === s.localCandidateId);
                        r.way = l.relayProtocol || l.protocol;
                    }
                }
            }
            return r;
        });
    await pages[0].p.waitForTimeout(6000);
    const before = await Promise.all(pages.map((x) => read(x.p)));
    await pages[0].p.waitForTimeout(seconds * 1000);
    let bad = 0;
    for (const [i, x] of pages.entries()) {
        const n = await read(x.p),
            o = before[i],
            fps = (n.frames - o.frames) / seconds / (n.videos || 1),
            loss = (100 * (n.lost - o.lost)) / Math.max(1, n.packets - o.packets),
            good = n.videos >= users.length - 1 && fps > 5 && n.audio > o.audio && loss < 2;
        if (!good) bad++;
        console.log(
            `${good ? 'ok ' : 'BAD'} ${x.user}: joined ${x.joined} ms, ${n.videos} videos, ${fps.toFixed(1)} fps each, ` +
                `lost ${loss.toFixed(2)}%, frozen ${(n.freeze - o.freeze).toFixed(1)} s, rtt ${n.rtt} ms, ${n.way}`,
        );
    }
    await pages[0].p.screenshot({path: process.env.SHOT || '/tmp/video.png'});
    await b.close();
    process.exitCode = bad ? 1 : 0;
})().catch((e) => {
    console.log(e.message);
    process.exit(1);
});
