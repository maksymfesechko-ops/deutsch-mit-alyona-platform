"""Sends the recordings of the engine to the running service: python3 check.py [folder with the recordings]."""

import json
import sys
import time
import urllib.request
from pathlib import Path
from urllib.parse import quote

HUETTE = "Ich möchte eine Hütte mieten."
CASES = [
    ("huette_native", HUETTE, {}),
    ("huette_isch_hut", HUETTE, {"Ich": "again", "Hütte": "again"}),
    ("huette_dropped_word", HUETTE, {"eine": "missed", "Hütte": "missed"}),
    ("bach_native", "Zwölf große Pferde springen über den Bach.", {}),
    ("bach_back_error", "Zwölf große Pferde springen über den Bach.", {"Bach.": "again"}),
    ("staat_native", "Der Staat baut eine neue Stadt.", {}),
]


def ask(body, text):
    request = urllib.request.Request("http://127.0.0.1:8095/check", body, {"X-Text": quote(text)})
    opener = urllib.request.build_opener(urllib.request.ProxyHandler({}))
    try:
        with opener.open(request, timeout=30) as answer:
            return answer.status, json.load(answer)
    except urllib.error.HTTPError as error:
        return error.code, json.load(error)


def wav(path):
    """The recordings have another rate, the service takes only 16 kHz."""
    import subprocess

    command = ["ffmpeg", "-v", "error", "-i", str(path), "-ac", "1", "-ar", "16000", "-c:a", "pcm_s16le", "-f", "wav", "-bitexact", "-"]
    data = bytearray(subprocess.run(command, check=True, capture_output=True).stdout)
    # ffmpeg cannot go back in a pipe to fill in the length.
    data[4:8] = (len(data) - 8).to_bytes(4, "little")
    data[40:44] = (len(data) - 44).to_bytes(4, "little")
    return bytes(data)


folder = Path(sys.argv[1] if len(sys.argv) > 1 else "/opt/school-pronunciation/samples")
bad = 0
for name, text, expected in CASES:
    start = time.time()
    code, answer = ask(wav(folder / f"{name}.wav"), text)
    found = {w["text"]: w["status"] for w in answer.get("words", []) if w["status"] in ("again", "missed")}
    right = code == 200 and found == expected
    bad += not right
    print("ok " if right else "BAD", name, code, found, f"{time.time() - start:.2f} s")
silence = wav(folder / "huette_native.wav")
silence = silence[:44] + bytes(len(silence) - 44)
for name, body, expected in [("silence", silence, 422), ("not a recording", b"RIFFxxxx", 422), ("too long", bytes(600000), 413)]:
    code, answer = ask(body, HUETTE)
    bad += code != expected
    print("ok " if code == expected else "BAD", name, code, answer)
sys.exit(1 if bad else 0)
