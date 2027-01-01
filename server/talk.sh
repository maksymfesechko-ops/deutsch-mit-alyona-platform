#!/bin/bash
# ИИ-собеседник: ученик говорит по-немецки с программой, отвечает Gemini. Каждый разговор стоит денег.
# Нужны установленная школа (install.sh) и платный ключ Gemini API: https://aistudio.google.com/apikey
# Бесплатный ключ не подходит: в ЕС Google разрешает предлагать людям только платный сервис.
#   bash talk.sh          поставить, проверить ключ и включить. Ключ скрипт спросит сам, на экране его не видно.
#   bash talk.sh off      выключить и удалить ключ с сервера
#   bash talk.sh update   обновить программу, вызывает install.sh
set -euo pipefail
umask 022
CODE=/var/www/moodle
HOME_DIR=/opt/school-talk
SETTINGS=/etc/school-talk.env

say() { echo; echo "== $*"; }
fail() { echo "Ошибка: $*" >&2; exit 1; }
here=$(cd "$(dirname "$0")" && pwd)
cd /
config() { runuser -u www-data -- php "$CODE/admin/cli/cfg.php" --component=local_nika "$@"; }

[ "$(id -u)" = 0 ] || fail "запустите от root."
[ -f /root/.school-installed ] || fail "сначала поставьте школу: bash install.sh"

copy_program() {
    install -d -m 755 "$HOME_DIR"
    install -m 644 "$here/talk/agent.py" "$here/talk/requirements.txt" "$HOME_DIR/"
    [ -x "$HOME_DIR/venv/bin/python" ] || python3 -m venv "$HOME_DIR/venv"
    # Только готовые пакеты и только с известными суммами.
    "$HOME_DIR/venv/bin/pip" install -q --disable-pip-version-check --require-hashes --only-binary :all: -r "$HOME_DIR/requirements.txt"
    install -m 644 "$here/talk/school-talk.service" /etc/systemd/system/
    systemctl daemon-reload
}

case "${1:-on}" in
off)
    config --name=talkopen --set=0
    systemctl disable -q --now school-talk 2> /dev/null || true
    rm -f "$SETTINGS"
    say "Собеседник выключен, ключ с сервера удалён. Сам ключ отзовите в Google AI Studio."
    exit
    ;;
update)
    [ -f "$SETTINGS" ] || exit 0
    say "Обновляю ИИ-собеседника"
    copy_program
    systemctl restart school-talk
    exit
    ;;
on) ;;
*) fail "не знаю команду $1." ;;
esac

[ -n "$(config --name=videosecret)" ] || fail "видеосервер не настроен."
read -rsp "Платный ключ Gemini API: " key
echo
[[ $key =~ ^[A-Za-z0-9_.-]{20,}$ ]] || fail "это не похоже на ключ."

say "Программа"
export DEBIAN_FRONTEND=noninteractive
apt-get install -yq --no-install-recommends python3-venv > /dev/null
id school-talk > /dev/null 2>&1 || useradd --system --no-create-home --shell /usr/sbin/nologin school-talk
copy_program

say "Ключ"
new=$(mktemp)
trap 'rm -f "$new"' EXIT
cat > "$new" <<ENV
LIVEKIT_URL=ws://127.0.0.1:7880
LIVEKIT_API_KEY=$(config --name=videokey)
LIVEKIT_API_SECRET=$(config --name=videosecret)
SCHOOL_URL=$(runuser -u www-data -- php "$CODE/admin/cli/cfg.php" --name=wwwroot)
GOOGLE_API_KEY=$key
ENV
# Одна короткая фраза, доли цента. Без ответа ничего не включается.
(set -a; . "$new"; exec "$HOME_DIR/venv/bin/python" "$HOME_DIR/agent.py" check) || fail "ключ не работает, собеседник не включён."
install -m 600 "$new" "$SETTINGS"
systemctl enable -q school-talk
systemctl restart school-talk
for _ in $(seq 20); do
    ! curl -fs -m 2 -o /dev/null http://127.0.0.1:8081/ || break
    sleep 1
done
curl -fs -m 2 -o /dev/null http://127.0.0.1:8081/ || fail "программа не запустилась: journalctl -u school-talk"
config --name=talkopen --set=1
say "Собеседник включён. Минуты и деньги в месяц: Администрирование, Плагины, «Ника»."
