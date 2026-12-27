#!/bin/bash
# Временный сервер для проверок в Google Cloud, запускать в Cloud Shell. Без данных настоящих учеников.
#   bash google-test-server.sh ПРОЕКТ          показать квоты и образ, ничего не создавать
#   bash google-test-server.sh ПРОЕКТ create   создать правило файрвола и машину
#   bash google-test-server.sh ПРОЕКТ delete   удалить их
# Машина удаляется сама вместе с диском через 30 дней. Внешний адрес временный: он живёт, пока машина работает,
# и отдельной платы после удаления не оставляет.
set -euo pipefail
project=${1:?Укажите проект Google Cloud}
region=europe-west4
zone=$region-a
name=schule-test
gc() { gcloud --project="$project" "$@"; }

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
    gc compute firewall-rules create $name --network=default --target-tags=$name \
        --allow=tcp:80,tcp:443,udp:443,tcp:7881,udp:3478,udp:50000-50200
    gc compute instances create $name --zone=$zone --machine-type=e2-custom-4-8192 --tags=$name \
        --image-family=ubuntu-2604-lts-amd64 --image-project=ubuntu-os-cloud \
        --boot-disk-size=30GB --boot-disk-type=pd-balanced --no-service-account --no-scopes \
        --max-run-duration=30d --instance-termination-action=DELETE
    ;;
delete)
    gc compute instances delete $name --zone=$zone --quiet
    gc compute firewall-rules delete $name --quiet
    ;;
*) echo 'check, create или delete' >&2; exit 1 ;;
esac
