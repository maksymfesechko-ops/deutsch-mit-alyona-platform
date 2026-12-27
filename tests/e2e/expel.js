// A student who loses the place in the group leaves the running lesson at once and cannot come back.
const {chromium} = require('playwright-core');
const {execSync} = require('child_process');
(async () => {
    const b = await chromium.launch({
        executablePath: process.env.CHROME || '/usr/bin/google-chrome',
        args: ['--use-fake-ui-for-media-stream', '--use-fake-device-for-media-stream', '--no-proxy-server', '--no-sandbox'],
    });
    const U = process.env.SITE || 'http://localhost:8080';
    const p = await (await b.newContext({permissions: ['camera', 'microphone']})).newPage();
    await p.goto(U + '/login/index.php', {waitUntil: 'networkidle'});
    await p.fill('#username', 'test2');
    await p.fill('#password', process.env.NIKA_PASSWORD);
    await p.click('#loginbtn');
    await p.waitForLoadState('networkidle');
    await p.goto(U + '/local/nika/classroom.php');
    await p.click('[data-action=join]');
    await p.waitForSelector('[data-state=room]');
    await p.waitForTimeout(1500);
    const t = Date.now();
    const group = execSync(
        // The number of the group is printed, the address of its room is tried afterwards.
        `php -r 'define("CLI_SCRIPT",true);require "${process.env.MOODLE}/config.php";require_once($CFG->dirroot."/group/lib.php");$u=$DB->get_field("user","id",["username"=>"test2"]);foreach(groups_get_all_groups(local_nika\\request::courseid(),$u) as $g){groups_remove_member($g->id,$u);echo $g->id;}'`,
    ).toString();
    await p
        .waitForSelector('[data-state=room]', {state: 'detached', timeout: 9000})
        .then(() => console.log('out after', Date.now() - t, 'ms'))
        .catch(() => {
            console.log('STILL IN');
            process.exitCode = 1;
        });
    const r = await p.goto(`${U}/local/nika/classroom.php?group=${group}`);
    const doors = await p.locator('[data-action=join]').count();
    console.log('back:', r.status(), doors);
    if (doors) {
        process.exitCode = 1;
    }
    await b.close();
})();
