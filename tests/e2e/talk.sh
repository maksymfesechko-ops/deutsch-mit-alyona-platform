#!/bin/bash
# The speaking partner: dialogues of the lessons with the real models, free conversations with a stand-in for Claude, no key, no costs.
# Called by run.sh, needs its website and video server. NIKA_PASSWORD, MOODLE, VIDEO_SECRET.
# PYTHON and TALK_MODELS: a ready program and its models, otherwise server/talk/models.sh fetches them.
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd)
talk=$here/../../server/talk
work=$(mktemp -d)
pids=()
stop() { [ ${#pids[@]} = 0 ] || kill "${pids[@]}" 2> /dev/null || true; wait 2> /dev/null || true; pids=(); }
trap 'stop; rm -rf "$work"' EXIT

if [ -z "${PYTHON:-}" ]; then
    python3 -m venv "$work/venv"
    "$work/venv/bin/pip" install -q --require-hashes --only-binary :all: -r "$talk/requirements.txt"
    PYTHON=$work/venv/bin/python
fi
if [ -z "${TALK_MODELS:-}" ]; then
    export TALK_MODELS=$work/models
    bash "$talk/models.sh" "$TALK_MODELS"
fi
export LIVEKIT_URL=ws://127.0.0.1:7880 LIVEKIT_API_KEY=ci LIVEKIT_API_SECRET=$VIDEO_SECRET SCHOOL_URL=http://localhost:8080 \
    ANTHROPIC_API_KEY=none ANTHROPIC_BASE_URL=http://127.0.0.1:8790 VOICES=$work
set_up() { php "$MOODLE/admin/cli/cfg.php" --component=local_nika --name="$1" --set="$2"; }
set_up talkopen 1

"$PYTHON" "$talk/agent.py" check
"$PYTHON" - "$talk" "$work" <<'PY'
import sys, wave
sys.path.insert(0, sys.argv[1])
import agent
lines = {"kaffee": "Ich möchte einen Kaffee, bitte.", "falsch": "Der Zug fährt heute nach Hamburg.", "danke": "Danke schön!"}
for name, text in lines.items():
    with wave.open(f"{sys.argv[2]}/{name}.wav", "wb") as file:
        file.setnchannels(1); file.setsampwidth(2); file.setframerate(agent.voice().config.sample_rate)
        file.writeframes(agent.pronounce(text))
PY

claude() { "$PYTHON" "$here/../talk/fake_claude.py" 8790 "$work/asked.log" > "$work/claude.log" 2>&1 & pids+=($!); }
partner() {
    "$PYTHON" "$talk/agent.py" start > "$work/partner.log" 2>&1 & pids+=($!)
    for _ in $(seq 60); do ! grep -q 'registered worker' "$work/partner.log" || return 0; sleep 0.5; done
    cat "$work/partner.log"; return 1
}
try() { node "$here/talk.js" "$1" || { cut -c1-1500 "$work/partner.log" | tail -25; return 1; }; }

claude; partner
"$PYTHON" "$talk/agent.py" claude
try dialogue
try free
# What people say must not get into the log of the program.
! grep -iE 'kaffee|hamburg|trinken' "$work/partner.log"
stop
export TALK_SILENCE=8
claude; partner; try silence; stop
unset TALK_SILENCE
export FAKE_TOKENS=2000000
claude; partner; try money; stop
partner; try broken; stop
try nobody
set_up talkfree 0
set_up talkopen 0
