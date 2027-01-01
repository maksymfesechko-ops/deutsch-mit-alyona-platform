#!/bin/bash
# The speaking partner with a stand-in for Google: no key, no costs. Called by run.sh, needs its website and video server.
# NIKA_PASSWORD, MOODLE, VIDEO_SECRET.
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd)
work=$(mktemp -d)
pids=()
stop() { [ ${#pids[@]} = 0 ] || kill "${pids[@]}" 2> /dev/null || true; wait 2> /dev/null || true; pids=(); }
trap 'stop; rm -rf "$work"' EXIT

PYTHON=${PYTHON:-}
if [ -z "$PYTHON" ]; then
    python3 -m venv "$work/venv"
    "$work/venv/bin/pip" install -q --require-hashes --only-binary :all: -r "$here/../../server/talk/requirements.txt"
    PYTHON=$work/venv/bin/python
fi
openssl req -x509 -newkey rsa:2048 -nodes -days 2 -subj /CN=localhost -addext subjectAltName=DNS:localhost \
    -keyout "$work/key.pem" -out "$work/cert.pem" 2> /dev/null
export LIVEKIT_URL=ws://127.0.0.1:7880 LIVEKIT_API_KEY=ci LIVEKIT_API_SECRET=$VIDEO_SECRET SCHOOL_URL=http://localhost:8080 \
    GOOGLE_API_KEY=none SSL_CERT_FILE=$work/cert.pem GOOGLE_GEMINI_BASE_URL=https://localhost:8790
php "$MOODLE/admin/cli/cfg.php" --component=local_nika --name=talkopen --set=1

google() { "$PYTHON" "$here/../talk/fake_gemini.py" "$work/cert.pem" "$work/key.pem" 8790 "$work/asked.log" > "$work/google.log" 2>&1 & pids+=($!); }
partner() {
    : > "$work/partner.log"
    "$PYTHON" "$here/../../server/talk/agent.py" start > "$work/partner.log" 2>&1 & pids+=($!)
    for _ in $(seq 60); do ! grep -q 'registered worker' "$work/partner.log" || return 0; sleep 0.5; done
    cat "$work/partner.log"; return 1
}
try() { node "$here/talk.js" "$1" || { grep -v libwebrtc "$work/partner.log" | cut -c1-1500 | tail -20; return 1; }; }

export FAKE_TOKENS=250
google; partner
"$PYTHON" "$here/../../server/talk/agent.py" check
try talk
# What people say must not get into the log of the program.
! grep -iE 'Kaffee|trinken' "$work/partner.log"
stop
export TALK_SILENCE=8
google; partner; try silence; stop
unset TALK_SILENCE
export FAKE_TOKENS=300000
google; partner; try money; stop
partner; try broken; stop
try nobody
php "$MOODLE/admin/cli/cfg.php" --component=local_nika --name=talkopen --set=0
