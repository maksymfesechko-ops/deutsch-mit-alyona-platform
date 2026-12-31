#!/bin/bash
# Checks the test server of the school from outside, through the internet. For Google Cloud Shell, after google-test-server.sh install.
#   bash remote.sh PROJECT [fresh|video|pair|relay|journey|load|machines|udp|connect ...]
# fresh empties the test school and fills it again: after an update that changes the lessons or the products.
# Fills the server with invented people first. The password stays in this process and on the server.
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd)
project=${1:?Project}
shift
server() { bash "$here/../../server/google-test-server.sh" "$project" run "$@"; }
SITE=$(server sed -n 's/^Сайт:.//p' /root/school-access.txt < /dev/null)
NIKA_PASSWORD=$(server cat /root/school-access.txt < /dev/null | sed -n 's/^Тестовые люди.*пароль //p')
export SITE NIKA_PASSWORD
[ -n "$SITE" ] && [ -n "$NIKA_PASSWORD" ]

if [ "${1:-}" = fresh ]; then
    shift
    server bash -s <<SH
cd /tmp
cp /root/school/tests/e2e/reset.php /tmp/reset.php
MOODLE=/var/www/moodle runuser -u www-data -- php /tmp/reset.php
NIKA_PASSWORD=$NIKA_PASSWORD runuser -u www-data -- php /var/www/moodle/public/local/nika/cli/setup.php --demo | tail -3
rm -f /tmp/reset.php /root/.school-demo
SH
    set -- "${@:-machines}"
fi

server bash -s <<SH
[ ! -f /root/.school-demo ] || exit 0
cp /root/school/tests/e2e/demo.php /tmp/demo.php
MOODLE=/var/www/moodle NIKA_PASSWORD=$NIKA_PASSWORD runuser -u www-data -- php /tmp/demo.php
rm /tmp/demo.php
touch /root/.school-demo
SH
# Only fill the school, without the browser on this machine.
[ "${CHECKS:-}" != no ] || exit 0

if ! command -v google-chrome > /dev/null; then
    curl -fsSL -o /tmp/chrome.deb https://dl.google.com/linux/direct/google-chrome-stable_current_amd64.deb
    sudo apt-get update -qq
    sudo apt-get install -yqq /tmp/chrome.deb > /dev/null
fi
cd "$here"
[ -d node_modules ] || npm ci --no-audit --no-fund --silent
# Packets the machines themselves have dropped, and how busy they are: tells a slow checking machine from a slow server.
state='nstat -asz UdpRcvbufErrors UdpSndbufErrors | tail -n +2; echo "load $(cut -d" " -f1 /proc/loadavg) of $(nproc)"; sysctl net.core.rmem_max'
machines() {
    echo "server:" $(server bash -s <<< "$state")
    echo "here:" $(bash -c "$state")
}
# Whether the web server has been running all the time, and what its machine has refused or could not take in.
door='systemctl show caddy -p ActiveEnterTimestamp -p NRestarts --value | xargs; nstat -asz TcpPassiveOpens TcpOutRsts TcpExtListenOverflows TcpExtListenDrops | tail -n +2'
door() { echo "server:" $(server bash -s <<< "$door"); }
for check in "${@:-video journey load}"; do
    for one in $check; do
        echo "== $one"
        case $one in
        video) machines; node video.js 60 || true; machines ;;
        # One teacher and one student: as much as a small checking machine can show without stuttering itself.
        pair) machines; NIKA_USERS=lehrer,schueler node video.js 40 || true; machines ;;
        machines) machines ;;
        relay) RELAY=yes node video.js 30 || true ;;
        udp)
            # The last port of the video range. If this loses packets too, the network does it and not the school.
            for burst in 1 40 150; do
                server python3 - serve 50200 < udp.py &
                sleep 6
                python3 udp.py ask "$(cut -d/ -f3 <<< "$SITE")" 50200 $burst
                wait
            done
            ;;
        journey) node journey.js || true ;;
        load) door; NIKA_USERS=schueler,test1,test2,test3 node load.js 40 || true; door ;;
        connect) door; python3 connect.py "$(cut -d/ -f3 <<< "$SITE")"; door ;;
        esac
    done
done
