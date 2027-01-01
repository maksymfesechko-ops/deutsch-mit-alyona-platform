#!/bin/bash
# Ставит сайт, платформу и видеосервер школы на чистый сервер с Ubuntu 26.04.
# Повторный запуск обновляет только дополнения школы, данные остаются.
#   cp school.conf.example school.conf   (заполнить)
#   bash install.sh
set -euo pipefail
umask 022

MOODLE_TAG=v5.3.2
LIVEKIT=1.14.1
declare -A LIVEKIT_SHA=(
    [amd64]=29343c0fec9fd0ef87e68fd339eb7aae4b8c9c22217db7b5695bb0290f91eb54
    [arm64]=b1c0e69aee187f43b31bf819abd269458a1d592cea10a6b2e7b839739740d21b
)
CODE=/var/www/moodle
DATA=/var/moodledata
ACCESS=/root/school-access.txt

say() { echo; echo "== $*"; }
fail() { echo "Ошибка: $*" >&2; exit 1; }
here=$(cd "$(dirname "$0")" && pwd)
cd /
moodle() { runuser -u www-data -- php "$CODE/$@"; }
# Проверка произношения не обязательна: без неё школа работает, только страницы «Чтение вслух» нет.
pronunciation() {
    say "Проверка произношения"
    if bash "$here/pronunciation/install.sh"; then
        moodle admin/cli/cfg.php --component=local_nika --name=pronunciationurl --set=http://127.0.0.1:8095
    else
        echo "Проверка произношения не поставлена, школа работает без неё. Повторить: bash $here/pronunciation/install.sh" >&2
    fi
}

[ "$(id -u)" = 0 ] || fail "запустите от root."
. /etc/os-release
[ "$ID $VERSION_ID" = "ubuntu 26.04" ] || fail "нужна Ubuntu 26.04, а здесь $PRETTY_NAME."
[ -d "$here/../public/local/nika" ] || fail "рядом нет папки public. Распакуйте архив целиком."

copy_plugins() {
    for plugin in theme/nika local/nika mod/assign/feedback/nika blocks/spacedeck; do
        rm -rf "${CODE:?}/public/$plugin"
        cp -r "$here/../public/$plugin" "$CODE/public/$plugin"
    done
    # Тексты уроков лежат вне папки, которую видит веб-сервер.
    # content и звук audio есть только у самой школы, в открытом репозитории вместо них sample с учебным примером.
    for folder in content sample audio; do
        rm -rf "${CODE:?}/$folder"
        mkdir "$CODE/$folder"
        [ ! -d "$here/../$folder" ] || cp -r "$here/../$folder/." "$CODE/$folder"
    done
    local ours=("$CODE/public/theme/nika" "$CODE/public/local/nika" "$CODE/public/mod/assign/feedback/nika" "$CODE/public/blocks/spacedeck" "$CODE/content" "$CODE/sample" "$CODE/audio")
    chown -R root:root "${ours[@]}"
    chmod -R u=rwX,go=rX "${ours[@]}"
    install -m 700 "$here/school-backup" "$here/school-restore" /usr/local/sbin/
    # Есть только на сервере проверки, см. google-test-server.sh follow.
    [ ! -f /usr/local/sbin/school-follow ] || install -m 700 "$here/school-follow" /usr/local/sbin/
}

# Проверка ошибок в домашних работах. Без неё школа работает, только подсказок преподавателю нет,
# поэтому неудача здесь не останавливает установку. Следующий запуск попробует снова.
install_languagetool() {
    say "Проверка ошибок LanguageTool"
    if command -v java > /dev/null || { apt-get update -q && DEBIAN_FRONTEND=noninteractive apt-get install -yq --no-install-recommends default-jre-headless; } &&
        bash "$here/languagetool/fetch.sh" /opt/languagetool &&
        install -m 644 "$here/languagetool/languagetool.service" /etc/systemd/system/ &&
        systemctl daemon-reload && systemctl enable -q languagetool && systemctl restart languagetool
    then
        moodle admin/cli/cfg.php --component=assignfeedback_nika --name=url --set=http://127.0.0.1:8081
    else
        echo "Проверка ошибок не установлена, остальное работает." >&2
    fi
}

# Языки сайта и кабинета. Ставит только те, которых ещё нет.
install_languages() {
    local lang
    for lang in ru uk de pl tr ar ro; do
        [ ! -d "$DATA/lang/$lang" ] || continue
        curl -fsSL --retry 3 -o "/tmp/$lang.zip" "https://download.moodle.org/download.php/direct/langpack/5.3/$lang.zip"
        unzip -q "/tmp/$lang.zip" -d "$DATA/lang"
        rm "/tmp/$lang.zip"
        chown -R www-data:www-data "$DATA/lang/$lang"
    done
}

# ИИ-собеседник тоже не останавливает установку.
install_talk() { bash "$here/talk.sh" update || echo "Собеседник не установлен, остальное работает." >&2; }

if [ -f /root/.school-installed ]; then
    say "Обновляю дополнения школы"
    /usr/local/sbin/school-backup
    moodle admin/cli/maintenance.php --enable
    copy_plugins
    install_languages
    moodle admin/cli/upgrade.php --non-interactive
    moodle admin/cli/purge_caches.php
    systemctl reload php*-fpm
    moodle admin/cli/maintenance.php --disable
    install_languagetool
    pronunciation
    install_talk
    exit
fi

[ -f "$here/school.conf" ] || fail "нет файла school.conf. Скопируйте school.conf.example и заполните."
. "$here/school.conf"
for name in SITE ADMIN_EMAIL TEACHER_EMAIL OWNER_EMAIL; do
    [ -n "${!name:-}" ] && [[ "${!name}" != *example.com ]] || fail "заполните $name в school.conf."
done
[ ! -e "$CODE" ] || fail "папка $CODE уже есть: прошлая установка не закончилась. Начните с чистого сервера."
address=${ADDRESS:-$(ip -4 route get 1.1.1.1 | sed -n 's/.* src \([0-9.]*\).*/\1/p')}
if [[ $address =~ ^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.) ]] && [ -z "${TEST_CERTIFICATES:-}" ]; then
    # Облако: у машины внутренний адрес, а внешний знает только служба облака.
    inner=$address
    address=$(curl -fs -m 5 -H 'Metadata-Flavor: Google' \
        http://169.254.169.254/computeMetadata/v1/instance/network-interfaces/0/access-configs/0/external-ip) ||
        fail "у сервера внутренний адрес $inner. Впишите внешний в school.conf: ADDRESS=..."
fi
[ -n "$address" ] || fail "у сервера нет адреса IPv4."
if [ -z "${TEST_CERTIFICATES:-}" ]; then
    getent ahostsv4 "$SITE" | grep -q "^$address " || fail "$SITE пока не ведёт на $address. Проверьте запись A у регистратора домена."
fi

say "Программы"
export DEBIAN_FRONTEND=noninteractive
apt-get update -q
apt-get install -yq --no-install-recommends ca-certificates curl git unzip openssl cron ufw unattended-upgrades \
    caddy postgresql composer php-fpm php-cli php-pgsql php-curl php-gd php-intl php-mbstring php-soap php-xml php-zip
php=$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')
for kind in fpm cli; do
    cat > "/etc/php/$php/$kind/conf.d/90-school.ini" <<INI
max_input_vars = 6000
memory_limit = 256M
upload_max_filesize = 64M
post_max_size = 64M
opcache.memory_consumption = 192
opcache.max_accelerated_files = 20000
INI
done
systemctl enable -q --now postgresql cron
systemctl restart "php$php-fpm"

say "Moodle ${MOODLE_TAG#v}"
git -c advice.detachedHead=false clone -q --depth 1 -b "$MOODLE_TAG" https://github.com/moodle/moodle.git "$CODE"
COMPOSER_ALLOW_SUPERUSER=1 composer install -q --no-dev --no-interaction --working-dir="$CODE"
copy_plugins
install -d -o www-data -g www-data -m 750 "$DATA" "$DATA/lang"
install_languages

say "База данных и сайт"
secret() { openssl rand -hex "$1"; }
db_password=$(secret 24)
admin_password=$(secret 10)
teacher_password=$(secret 6)
owner_password=$(secret 6)
video_key=school$(secret 4)
video_secret=$(secret 32)
runuser -u postgres -- psql -qv ON_ERROR_STOP=1 <<SQL
CREATE ROLE moodle LOGIN PASSWORD '$db_password';
CREATE DATABASE moodle OWNER moodle ENCODING 'UTF8' TEMPLATE template0;
SQL
# Установщик создаёт config.php сам, поэтому папка на это время принадлежит ему.
chown www-data "$CODE"
moodle admin/cli/install.php --non-interactive --agree-license --lang=en --wwwroot="https://$SITE" --dataroot="$DATA" \
    --dbtype=pgsql --dbhost=127.0.0.1 --dbname=moodle --dbuser=moodle --dbpass="$db_password" \
    --fullname="Deutsch mit Alyona" --shortname="Deutsch mit Alyona" --adminuser=admin --adminpass="$admin_password" --adminemail="$ADMIN_EMAIL"
chown root "$CODE"
sed -i 's/^\$CFG->routerconfigured = false;/$CFG->routerconfigured = true;/' "$CODE/config.php"
chown root:www-data "$CODE/config.php"
chmod 640 "$CODE/config.php"
people=(--email="$TEACHER_EMAIL" --owner="$OWNER_EMAIL")
# Сервер для проверки: вместо Алёны и Максима тестовые люди всех ролей, неутверждённые уроки видны с пометкой.
[ "${PREVIEW:-}" != yes ] || people=(--demo)
runuser -u www-data -- env NIKA_PASSWORD="$teacher_password" NIKA_OWNER_PASSWORD="$owner_password" \
    php "$CODE/public/local/nika/cli/setup.php" "${people[@]}"
config() { moodle admin/cli/cfg.php "$@"; }
config --component=local_nika --name=videourl --set="wss://$SITE"
config --component=local_nika --name=videokey --set="$video_key"
config --component=local_nika --name=videosecret --set="$video_secret"
config --name=supportemail --set="$TEACHER_EMAIL"
config --name=cookiesecure --set=1
if [ -n "${SMTP_HOST:-}" ]; then
    config --name=smtphosts --set="$SMTP_HOST:587"
    config --name=smtpsecure --set=tls
    config --name=smtpuser --set="$SMTP_USER"
    config --name=smtppass --set="$SMTP_PASSWORD"
    config --name=noreplyaddress --set="$SMTP_FROM"
else
    config --name=noemailever --set=1
fi

say "Видеосервер LiveKit $LIVEKIT"
arch=$(dpkg --print-architecture)
curl -fsSL -o /tmp/livekit.tar.gz "https://github.com/livekit/livekit/releases/download/v$LIVEKIT/livekit_${LIVEKIT}_linux_$arch.tar.gz"
echo "${LIVEKIT_SHA[$arch]}  /tmp/livekit.tar.gz" | sha256sum -c --quiet
tar -xzf /tmp/livekit.tar.gz -C /usr/local/bin livekit-server
rm /tmp/livekit.tar.gz
useradd --system --no-create-home --shell /usr/sbin/nologin livekit
echo "$address" > /etc/school-address
sed -e "s/@ADDRESS@/$address/" -e "s/@KEY@/$video_key/" -e "s/@SECRET@/$video_secret/" "$here/livekit.yaml" > /etc/livekit.yaml
chown root:livekit /etc/livekit.yaml
chmod 640 /etc/livekit.yaml
# Видео идёт пачками пакетов, обычного буфера системы для них мало.
printf 'net.core.rmem_max=5000000\nnet.core.wmem_max=5000000\n' > /etc/sysctl.d/60-school-video.conf
sysctl -q -p /etc/sysctl.d/60-school-video.conf || true
cp "$here/livekit.service" /etc/systemd/system/
systemctl daemon-reload
systemctl enable -q --now livekit

install_languagetool
install_talk

say "Веб-сервер, расписание задач, копии"
sed -e "s/@SITE@/$SITE/" -e "s/@PHP@/$php/" "$here/Caddyfile" > /etc/caddy/Caddyfile
if [ -n "${TEST_CERTIFICATES:-}" ]; then
    sed -i '1i { \n\tlocal_certs\n}' /etc/caddy/Caddyfile
fi
systemctl restart caddy
echo "* * * * * www-data /usr/bin/php $CODE/admin/cli/cron.php > /dev/null" > /etc/cron.d/school
echo "30 2 * * * root /usr/local/sbin/school-backup" > /etc/cron.d/school-backup
echo "*/10 * * * * www-data /usr/bin/php $CODE/public/local/nika/cli/check.php --notify > /dev/null" > /etc/cron.d/school-check

printf 'APT::Periodic::Update-Package-Lists "1";\nAPT::Periodic::Unattended-Upgrade "1";\n' > /etc/apt/apt.conf.d/20auto-upgrades

say "Файрвол"
for rule in OpenSSH 80/tcp 443 7881/tcp 3478/udp 50000:50200/udp; do
    ufw allow "$rule" > /dev/null
done
ufw --force enable

install -m 600 /dev/null "$ACCESS"
logins="Алёна: alyona или $TEACHER_EMAIL, пароль $teacher_password
Максим: maksym или $OWNER_EMAIL, пароль $owner_password"
[ "${PREVIEW:-}" != yes ] || logins="Тестовые люди: leitung (руководитель), verwaltung (администратор), lehrer (преподаватель), schueler (ученик), у всех пароль $teacher_password"
cat > "$ACCESS" <<TXT
Сайт: https://$SITE
Администратор сервера: admin, пароль $admin_password
$logins
После первого входа смените пароли и удалите этот файл. В первый час сайт попросит всех, кроме учеников,
подключить приложение с кодами (2FAS, Google Authenticator): дальше без кода войти нельзя.
TXT
touch /root/.school-installed
pronunciation
say "Готово. Адрес и пароли: cat $ACCESS"
