#!/bin/bash
# Временный сервер для проверок в Google Cloud, запускать в Cloud Shell. Без данных настоящих учеников.
#   bash google-test-server.sh ПРОЕКТ          показать квоты и образ, ничего не создавать
#   bash google-test-server.sh ПРОЕКТ create   создать правило файрвола и машину
#   bash google-test-server.sh ПРОЕКТ install  поставить школу; папку content взять из ~/content.tar.xz, если она там есть
#   bash google-test-server.sh ПРОЕКТ update   обновить школу, наполнить заново и проверить; идёт в фоне, итог в ~/update.log
#   bash google-test-server.sh ПРОЕКТ quick    обновить и наполнить без долгих проверок, показать ход и ссылки для видео; удобно с телефона
#   bash google-test-server.sh ПРОЕКТ follow [ХОЗЯИН/УРОКИ] [ВЕТКА]   один раз: дальше сервер сам берёт новый код и уроки
#   В Cloud Shell проект можно не писать: bash server/google-test-server.sh follow
#   bash google-test-server.sh ПРОЕКТ status   работает ли школа и что было перед сбоем, ничего не меняет
#   bash google-test-server.sh ПРОЕКТ links    две личные ссылки для проверки видео с телефона и компьютера
#   bash google-test-server.sh ПРОЕКТ log      показать, как идёт установка
#   bash google-test-server.sh ПРОЕКТ run ...  выполнить команду на сервере от root
#   bash google-test-server.sh ПРОЕКТ delete   удалить машину и правило
# Ключ входа записывается только в эту машину, остальные серверы проекта его не получают.
# Машина удаляется сама вместе с диском через 30 дней. Внешний адрес временный: он живёт, пока машина работает,
# и отдельной платы после удаления не оставляет.
set -euo pipefail
[ "${1:-}" != follow ] || set -- "${DEVSHELL_PROJECT_ID:?Укажите проект Google Cloud}" "$@"
project=${1:?Укажите проект Google Cloud}
region=europe-west4
zone=$region-a
name=schule-test
key=$HOME/.ssh/$name
here=$(cd "$(dirname "$0")" && pwd)
gc() { gcloud --project="$project" "$@"; }
address() { gc compute instances describe $name --zone=$zone --format='value(networkInterfaces[0].accessConfigs[0].natIP)'; }
on() { ssh -i "$key" -o StrictHostKeyChecking=accept-new -o ServerAliveInterval=30 "schule@$(address)" "$@"; }

case ${2:-check} in
check)
    gc compute regions describe $region --flatten=quotas \
        --format='table(quotas.metric,quotas.usage,quotas.limit)' | grep -E 'METRIC|^(CPUS|E2_CPUS|SSD_TOTAL_GB|IN_USE_ADDRESSES|INSTANCES) '
    gc compute project-info describe --flatten=quotas \
        --format='table(quotas.metric,quotas.usage,quotas.limit)' | grep -E '^(CPUS_ALL_REGIONS|IN_USE_ADDRESSES) ' || true
    gc compute images describe-from-family ubuntu-2604-lts-amd64 --project=ubuntu-os-cloud --format='value(name)'
    gc compute instances list
    ;;
create)
    mkdir -p -m 700 "$HOME/.ssh"
    [ -f "$key" ] || ssh-keygen -q -t ed25519 -N '' -C schule -f "$key"
    gc compute firewall-rules create $name --network=default --target-tags=$name \
        --allow=tcp:80,tcp:443,udp:443,tcp:7881,udp:3478,udp:50000-50200
    gc compute instances create $name --zone=$zone --machine-type=e2-custom-4-8192 --tags=$name \
        --image-family=ubuntu-2604-lts-amd64 --image-project=ubuntu-os-cloud \
        --boot-disk-size=30GB --boot-disk-type=pd-balanced --no-service-account --no-scopes \
        --max-run-duration=30d --instance-termination-action=DELETE \
        --metadata="block-project-ssh-keys=TRUE,ssh-keys=schule:$(cat "$key.pub")"
    ;;
install)
    ip=$(address)
    folder=$(mktemp -d)
    git -C "$here/.." archive HEAD | tar -xf - -C "$folder"
    [ ! -f "$HOME/content.tar.xz" ] || tar -xJf "$HOME/content.tar.xz" -C "$folder"
    if [ -n "${MAIL_ADMIN:-}" ]; then
        # Временное имя, которое ведёт на адрес машины. Своё имя: SITE=... перед командой.
        cat > "$folder/server/school.conf" <<CONF
SITE=${SITE:-${ip//./-}.sslip.io}
ADMIN_EMAIL=$MAIL_ADMIN
TEACHER_EMAIL=${MAIL_TEACHER:?Укажите MAIL_ADMIN, MAIL_TEACHER и MAIL_OWNER}
OWNER_EMAIL=${MAIL_OWNER:?}
PREVIEW=yes
CONF
    else
        # Обновление: настройки уже на сервере.
        on 'sudo cat /root/school/server/school.conf' < /dev/null > "$folder/server/school.conf" ||
            { echo 'Для первой установки укажите MAIL_ADMIN, MAIL_TEACHER и MAIL_OWNER' >&2; exit 1; }
    fi
    tar -cJf - -C "$folder" . | on 'sudo rm -rf /root/school && sudo mkdir /root/school && sudo tar -xJf - -C /root/school'
    rm -rf "$folder"
    on 'sudo systemd-run --collect '"${WAIT:-}"' --unit=school-install --setenv=HOME=/root -p StandardOutput=file:/root/install.log \
        -p StandardError=file:/root/install.log bash /root/school/server/install.sh'
    ;;
update | quick)
    log=$HOME/update.log
    if [ "${3:-}" != now ]; then
        # В фоне, чтобы обрыв связи или закрытая страница не остановили обновление на середине.
        nohup bash "$0" "$project" "$2" now > "$log" 2>&1 < /dev/null &
        if [ "$2" = quick ]; then
            echo 'Обновляю, это займёт несколько минут. Не закрывайте страницу.'
            tail --pid=$! -n +1 -f "$log"
        else
            echo 'Обновляю. Как идёт: tail ~/update.log'
        fi
        exit
    fi
    broken() {
        on 'sudo tail -n 8 /root/install.log' < /dev/null || true
        echo 'НЕ ПОЛУЧИЛОСЬ. Пришлите снимок этого экрана.'
    }
    trap '[ $? = 0 ] || broken' EXIT
    echo '1 из 3: копия и новая версия'
    WAIT=--wait bash "$0" "$project" install
    echo '2 из 3: наполняю школу выдуманными учениками'
    if [ "$2" = quick ]; then
        CHECKS=no bash "$here/../tests/e2e/remote.sh" "$project" fresh
        echo '3 из 3: ссылки для проверки видео, они действуют два дня'
        bash "$0" "$project" links
    else
        bash "$here/../tests/e2e/remote.sh" "$project" fresh journey load
    fi
    echo ГОТОВО
    ;;
follow)
    # Ключ только на чтение уроков создаётся на сервере и его не покидает. Открытую половину добавить в репозиторий
    # с уроками (Settings, Deploy keys) без права записи. Пока её там нет, сервер ждёт и пробует снова.
    code=$(git -C "$here" remote get-url origin | sed -E 's#^(https://github.com/|git@github.com:)##; s#\.git$##')
    lessons=${3:-${code%-platform}}
    [ "$lessons" != "$code" ] || { echo 'Укажите репозиторий с уроками.' >&2; exit 1; }
    folder=$(mktemp -d)
    trap 'rm -rf "$folder"' EXIT
    cp "$here/school-follow" "$here/school-follow.service" "$here/school-follow.timer" "$folder"
    cat > "$folder/school-follow.conf" <<CONF
CODE_URL=https://github.com/$code.git
CODE_BRANCH=main
CHECKS_URL=https://api.github.com/repos/$code/commits
LESSONS_URL=git@github.com:$lessons.git
LESSONS_BRANCH=${4:-feature/r1-site}
CONF
    tar -cf - -C "$folder" . | on 'sudo rm -rf /root/follow && sudo mkdir /root/follow && sudo tar -xf - --no-same-owner -C /root/follow'
    on 'sudo bash -s' <<'SH'
set -e
cd /root/follow
mkdir -p -m 700 /root/.ssh
[ -f /root/.ssh/lessons ] || ssh-keygen -q -t ed25519 -N '' -C school-lessons -f /root/.ssh/lessons
install -m 644 school-follow.conf /etc/school-follow.conf
install -m 700 school-follow /usr/local/sbin/school-follow
install -m 644 school-follow.service school-follow.timer /etc/systemd/system/
rm -r /root/follow
systemctl daemon-reload
systemctl enable -q school-follow.timer
systemctl restart school-follow.timer
cat /root/.ssh/lessons.pub
SH
    echo 'ГОТОВО. Дальше сервер обновляется сам, состояние: /school-version.txt на его сайте.'
    ;;
status)
    # Снаружи: по одному соединению и десять сразу. Показывает, отказывает сервер или сеть этой машины.
    site=https://$(address | tr . -).sslip.io/login/index.php
    ask() { curl -4 -s -o /dev/null -m 15 -w '%{http_code} %{time_total}s %{errormsg}\n' "$site" || true; }
    echo "по одному: $(ask) | $(ask) | $(ask)"
    echo 'десять сразу:'
    (for _ in {1..10}; do ask & done; wait) | sort | cut -d' ' -f1,3- | uniq -c
    on 'sudo bash -s' <<'SH'
date; uptime; free -m | head -2; df -h / | tail -1
systemctl is-active caddy postgresql livekit "$(systemctl list-units --plain --no-legend 'php*-fpm*' | cut -d' ' -f1)"
systemctl --failed --no-legend --plain
ss -tlnp | grep -c :443
journalctl -u caddy --since -90min --no-pager -o cat | grep -viE '"level":"info"' | tail -12 | cut -c1-240
journalctl --since -90min --no-pager | grep -iE '\boom\b|killed|Started apt|Stopp(ed|ing) caddy|Start(ed|ing) caddy|unattended|reboot' | tail -15 | cut -c1-160
SH
    ;;
links)
    on 'cd /tmp && sudo -u www-data php /var/www/moodle/public/local/nika/cli/video_check.php' < /dev/null
    ;;
log)
    on 'sudo tail -n 25 /root/install.log; systemctl show school-install -p ActiveState -p Result'
    ;;
run)
    shift 2
    on sudo "$@"
    ;;
delete)
    gc compute instances delete $name --zone=$zone --quiet
    gc compute firewall-rules delete $name --quiet
    ;;
*) echo 'check, create, install, update, quick, links, follow, status, log, run или delete' >&2; exit 1 ;;
esac
