#!/bin/bash
# ИИ-собеседник: ученик говорит по-немецки вслух. Ставится вместе со школой (install.sh), отдельно запускать не нужно.
#   bash talk.sh          поставить и включить диалоги уроков. Всё работает на этом сервере, бесплатно.
#   bash talk.sh claude   включить ещё и свободный разговор. Отвечает Claude, каждый разговор стоит денег.
#                         Нужен ключ Claude API: https://platform.claude.com. Скрипт спросит его сам, на экране ключа не видно.
#   bash talk.sh off      выключить собеседника и удалить ключ с сервера. Обновления школы его не включат.
#   bash talk.sh update   поставить или обновить, вызывает install.sh. То, что выключено, остаётся выключенным.
set -euo pipefail
umask 022
CODE=/var/www/moodle
HOME_DIR=/opt/school-talk
SETTINGS=/etc/school-talk.env
OFF=/etc/school-talk.off

say() { echo; echo "== $*"; }
fail() { echo "Ошибка: $*" >&2; exit 1; }
here=$(cd "$(dirname "$0")" && pwd)
cd /
config() { runuser -u www-data -- php "$CODE/admin/cli/cfg.php" --component=local_nika "$@"; }
agent() { (set -a; . "$1"; exec "$HOME_DIR/venv/bin/python" "$HOME_DIR/agent.py" "$2"); }

[ "$(id -u)" = 0 ] || fail "запустите от root."
[ -f "$CODE/config.php" ] || fail "сначала поставьте школу: bash install.sh"
new=$(mktemp)
trap 'rm -f "$new"' EXIT

restart() {
    install -m 600 "$new" "$SETTINGS"
    systemctl enable -q school-talk
    systemctl restart school-talk
    for _ in $(seq 60); do
        ! curl -fs -m 2 --noproxy 127.0.0.1 -o /dev/null http://127.0.0.1:8083/ || return 0
        sleep 1
    done
    fail "программа не запустилась: journalctl -u school-talk"
}

command=${1:-on}
case "$command" in
off)
    config --name=talkopen --set=0
    config --name=talkfree --set=0
    systemctl disable -q --now school-talk 2> /dev/null || true
    rm -f "$SETTINGS"
    touch "$OFF"
    say "Собеседник выключен, ключ с сервера удалён. Сам ключ отзовите на platform.claude.com."
    exit
    ;;
claude)
    [ -f "$SETTINGS" ] || fail "сначала поставьте собеседника: bash talk.sh"
    read -rsp "Ключ Claude API: " key
    echo
    [[ $key =~ ^[A-Za-z0-9_-]{20,}$ ]] || fail "это не похоже на ключ."
    grep -v '^ANTHROPIC_API_KEY=' "$SETTINGS" > "$new"
    echo "ANTHROPIC_API_KEY=$key" >> "$new"
    # Один короткий вопрос, доли цента. Без ответа ничего не включается.
    agent "$new" claude || fail "ключ не работает, свободный разговор не включён."
    restart
    config --name=talkfree --set=1
    say "Свободный разговор включён. Минуты и деньги в месяц: Администрирование, Плагины, «Ника»."
    exit
    ;;
update) [ ! -f "$OFF" ] || exit 0 ;;
on) ;;
*) fail "не знаю команду $command." ;;
esac

say "ИИ-собеседник"
[ -n "$(config --name=videosecret)" ] || fail "видеосервер не настроен."
python3 -c 'import ensurepip' 2> /dev/null || { apt-get update -q > /dev/null; DEBIAN_FRONTEND=noninteractive apt-get install -yq --no-install-recommends python3-venv > /dev/null; }
id school-talk > /dev/null 2>&1 || useradd --system --no-create-home --shell /usr/sbin/nologin school-talk
install -d -m 755 "$HOME_DIR"
install -m 644 "$here/talk/agent.py" "$here/talk/requirements.txt" "$HOME_DIR/"
# После обновления системы Python другой, старая папка с пакетами тогда не работает.
"$HOME_DIR/venv/bin/python" -m pip --version > /dev/null 2>&1 || python3 -m venv --clear "$HOME_DIR/venv"
# Только готовые пакеты и только с известными суммами.
"$HOME_DIR/venv/bin/python" -m pip install -q --disable-pip-version-check --require-hashes --only-binary :all: -r "$HOME_DIR/requirements.txt"
bash "$here/talk/models.sh" "$HOME_DIR/models"
install -m 644 "$here/talk/school-talk.service" /etc/systemd/system/
systemctl daemon-reload

cat > "$new" <<ENV
LIVEKIT_URL=ws://127.0.0.1:7880
LIVEKIT_API_KEY=$(config --name=videokey)
LIVEKIT_API_SECRET=$(config --name=videosecret)
SCHOOL_URL=$(runuser -u www-data -- php "$CODE/admin/cli/cfg.php" --name=wwwroot)
TALK_MODELS=$HOME_DIR/models
ENV
first=
if [ -f "$SETTINGS" ]; then grep '^ANTHROPIC_API_KEY=' "$SETTINGS" >> "$new" || true; else first=yes; fi
# Программа говорит фразу и сама её распознаёт.
agent "$new" check || fail "собеседник не слышит или не говорит, он не включён."
restart
rm -f "$OFF"
# Что руководитель выключил в настройках сайта, обновление не включает.
[ "$command" = update ] && [ -z "$first" ] || config --name=talkopen --set=1
say "Диалоги уроков можно читать вслух с собеседником."
