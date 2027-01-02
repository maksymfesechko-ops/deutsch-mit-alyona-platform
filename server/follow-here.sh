#!/bin/bash
# Включает автоматическое обновление на самом сервере проверки. Обычно это делает google-test-server.sh follow.
# Без Cloud Shell: git clone https://github.com/maksymfesechko-ops/deutsch-mit-alyona-platform s; sudo bash s/server/follow-here.sh
#   bash follow-here.sh [КОД] [УРОКИ] [ВЕТКА УРОКОВ]
set -euo pipefail
umask 022
here=$(cd "$(dirname "$0")" && pwd)
code=${1:-maksymfesechko-ops/deutsch-mit-alyona-platform}
lessons=${2:-${code%-platform}}
[ "$(id -u)" = 0 ] || { echo 'Запустите от root.' >&2; exit 1; }
[ "$lessons" != "$code" ] || { echo 'Укажите репозиторий с уроками.' >&2; exit 1; }
grep -qx 'PREVIEW=yes' /root/school/server/school.conf || { echo 'Это не сервер для проверки.' >&2; exit 1; }
mkdir -p -m 700 /root/.ssh
[ -f /root/.ssh/lessons ] || ssh-keygen -q -t ed25519 -N '' -C school-lessons -f /root/.ssh/lessons
cat > /etc/school-follow.conf <<CONF
CODE_URL=https://github.com/$code.git
CODE_BRANCH=main
CHECKS_URL=https://api.github.com/repos/$code/commits
LESSONS_URL=git@github.com:$lessons.git
LESSONS_BRANCH=${3:-feature/r1-site}
CONF
install -m 700 "$here/school-follow" /usr/local/sbin/school-follow
install -m 644 "$here/school-follow.service" "$here/school-follow.timer" /etc/systemd/system/
systemctl daemon-reload
systemctl enable -q school-follow.timer
systemctl restart school-follow.timer
cat /root/.ssh/lessons.pub
