#!/bin/bash
# Ставит проверку произношения: движок German Aussprache Lab (Apache 2.0) и модель facebook/wav2vec2-xlsr-53-espeak-cv-ft
# (Apache 2.0). Всё закреплено по версиям и контрольным суммам. Служба слушает только этот сервер, в интернет не ходит.
# Повторный запуск ничего не скачивает, если версии те же. Нужно около 3,5 ГБ диска на время установки.
set -euo pipefail
umask 022

ENGINE_URL=https://github.com/PabloMoralesEscandon/german-aussprachen.git
ENGINE=f339d7d2831fe6cca4330735c37d37eab24e6739
UV=0.11.32
MODEL_URL=https://huggingface.co/facebook/wav2vec2-xlsr-53-espeak-cv-ft/resolve/2c733782da5604684829819a5eb744c193fe9398
MODEL_SUMS='4609fb49b7e1d28aecb2840da1926c40bd915bc6f1120a940afacf7159bbfb13  config.json
a2254a5b58f72cd4de3632f8eee64f3f098b7c1402128d2f419e7d00ae13e335  preprocessor_config.json
bb7068de1150661a10b55f9e4b12a0e77af8bf91f5e45e1b58afaf1d0e17f675  special_tokens_map.json
d663833dacef7d29f563e23029d448fe41415dbe5e8e6d5a98b598a5258c18d8  tokenizer_config.json
d732ab2456c0c017930001dc9af0b41b3b93d25b2eb9740bf9d925508d7d87d0  vocab.json
67001b62358a325ca351b7ebeb8d965188863d57804f74b0a46af5cbf3891124  pytorch_model.bin'
ROOT=/opt/school-pronunciation
here=$(cd "$(dirname "$0")" && pwd)

[ "$(id -u)" = 0 ] || { echo "Запустите от root." >&2; exit 1; }
memory=$(awk '/^MemTotal/ {print int($2 / 1024)}' /proc/meminfo)
[ "$memory" -ge 5500 ] || { echo "Памяти $memory МБ, а нужно не меньше 6 ГБ на весь сервер." >&2; exit 1; }

version=$(echo "$ENGINE $UV $MODEL_URL $MODEL_SUMS $(sha256sum < "$here/prepare.py")" | sha256sum | cut -d' ' -f1)
if [ "$(cat "$ROOT/version" 2> /dev/null)" != "$version" ]; then
    export DEBIAN_FRONTEND=noninteractive
    apt-get install -yq --no-install-recommends git curl python3-venv > /dev/null
    new=$ROOT.new
    rm -rf "$new"
    trap 'rm -rf "$new"' EXIT
    mkdir -p "$new/model" "$new/engine"
    git -C "$new/engine" init -q
    git -C "$new/engine" fetch -q --depth 1 "$ENGINE_URL" "$ENGINE"
    git -C "$new/engine" -c advice.detachedHead=false checkout -q FETCH_HEAD
    python3 -m venv "$new/uv"
    "$new/uv/bin/pip" install -q --disable-pip-version-check "uv==$UV"
    # Версии и суммы всех библиотек записаны в uv.lock движка. Движку нужен Python 3.12, его берёт uv.
    # Окружение сразу создаётся на своём месте: после переноса папки оно не работает.
    systemctl stop school-pronunciation 2> /dev/null || true
    rm -rf "$ROOT"
    mkdir -p "$ROOT"
    UV_PROJECT_ENVIRONMENT=$ROOT/venv UV_PYTHON_INSTALL_DIR=$ROOT/python UV_CACHE_DIR=$new/cache UV_LINK_MODE=copy \
        "$new/uv/bin/uv" sync -q --project "$new/engine" --frozen --no-editable --python 3.12 --managed-python
    while read -r _ file; do
        curl -fsSL --retry 5 --retry-delay 30 -o "$new/model/$file" "$MODEL_URL/$file"
    done <<< "$MODEL_SUMS"
    (cd "$new/model" && sha256sum -c --quiet <<< "$MODEL_SUMS")
    "$ROOT/venv/bin/python" "$here/prepare.py" "$new/model" 2> "$new/prepare.log" || { cat "$new/prepare.log" >&2; exit 1; }
    rm "$new/model/pytorch_model.bin"
    mv "$new/model" "$ROOT/model"
    mv "$new/engine/samples" "$ROOT/samples"
    echo "$version" > "$ROOT/version"
fi
install -m 644 "$here/serve.py" "$ROOT/serve.py"
install -m 644 "$here/school-pronunciation.service" /etc/systemd/system/
systemctl daemon-reload
systemctl enable -q school-pronunciation
systemctl restart school-pronunciation
for _ in $(seq 60); do
    ! curl -fs -m 2 --noproxy 127.0.0.1 http://127.0.0.1:8095/health > /dev/null || { echo "Проверка произношения работает."; exit 0; }
    sleep 1
done
journalctl -u school-pronunciation -n 20 --no-pager >&2
exit 1
