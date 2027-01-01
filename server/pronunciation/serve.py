"""Pronunciation check of the school: a small local service around the engine German Aussprache Lab.

POST /check   body: WAV, 16 kHz, mono, 16 bit; header X-Text: the German sentence, percent-encoded
GET  /health  200 once the model is loaded, otherwise 503

Listens on this machine only. Nothing is written to the disk or to the journal, neither the voice nor the sentence.
"""

import io
import json
import os
import sys
import threading
import wave
from array import array
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import unquote

RATE = 16000
MOST_SECONDS = 15
MOST_BYTES = RATE * 2 * MOST_SECONDS + 4096
MOST_TEXT = 200
WAIT = 12  # Seconds a request waits for its turn. The website gives up after 20.


class Refused(Exception):
    """A recording that cannot be checked. The message is a code for the website."""


def read_wav(body):
    """The samples of a recording as floats, without its constant offset."""
    try:
        with wave.open(io.BytesIO(body)) as sound:
            if (sound.getframerate(), sound.getnchannels(), sound.getsampwidth()) != (RATE, 1, 2):
                raise Refused("format")
            frames = sound.readframes(RATE * MOST_SECONDS + 1)
    except (wave.Error, EOFError) as error:
        raise Refused("format") from error
    samples = array("h", frames[: len(frames) // 2 * 2])
    if len(samples) > RATE * MOST_SECONDS:
        raise Refused("long")
    if len(samples) < RATE * 0.4:
        raise Refused("short")
    offset = sum(samples) / len(samples)
    samples = array("f", ((x - offset) / 32768 for x in samples))
    # The engine itself refuses only below -55 dB, which a quiet room already exceeds.
    if sum(x * x for x in samples) / len(samples) < 0.003**2:
        raise Refused("silent")
    return samples


# Sounds that lessons teach on purpose. Only a mistake in one of them makes a word red.
TAUGHT = {"ç", "x", "ʏ", "y", "yː", "œ", "ø", "øː", "ʃ", "ts", "pf", "ŋ", "aɪ", "ɔʏ", "aʊ", "iː"}
# Sounds that Germans themselves swallow in fluent speech: "habm" for "haben".
SWALLOWED = {"ə", "ɐ", "ʁ", "ɾ", "r", "n", "t", "h", "l", "d", "ɪ"}
# How far another sound must be ahead of the expected one. Processors round the small model differently, up to 0.4:
# the recordings of check.py keep that distance from the border.
CLEAR = -3.3
HURRIED = 50  # A long vowel below this many milliseconds is too short for sure.


def judge(word):
    """Whether a word is good, fair, again or missed, and the sounds to blame.

    The engine's own verdict averages over the word, so one wrong sound in a long word stays hidden, and it blames
    natives for fluent speech. These rules were chosen on one half of 113 sentences read by Germans and checked on the
    other half, see docs/TESTING.md.
    """
    if word.status == "omitted":
        return "missed", []
    wrong = [p for p in word.phonemes if p.status == "error" and not p.length_issue]
    clear = [
        p
        for p in word.phonemes
        if p.status in ("error", "fair")
        and p.logit_gop <= CLEAR
        and p.expected_ipa in TAUGHT
        and p.heard_ipa not in (None, p.expected_ipa)
    ]
    if clear:
        return "again", clear
    dropped = [p for p in word.phonemes if p.status == "omitted" and p.expected_ipa not in SWALLOWED]
    length = [p for p in word.phonemes if p.length_issue == "too_long" or p.length_issue and p.duration_ms < HURRIED]
    doubtful = length + wrong + dropped
    return ("fair", doubtful) if doubtful else ("good", [])


def brief(result):
    """What the website needs: words with the sounds to repeat, no points."""
    words = []
    for word in result.words:
        status, sounds = judge(word)
        words.append(
            {
                "text": word.word,
                "status": status,
                "start": word.start_s,
                "end": word.end_s,
                "sounds": [{"expected": p.expected_ipa, "heard": p.heard_ipa, "length": p.length_issue} for p in sounds],
            }
        )
    return {"words": words}


class Engine:
    """The model, one check at a time."""

    def __init__(self, folder):
        self.folder = folder
        self.turn = threading.Lock()
        self.scorer = None

    def load(self):
        import torch
        from german_aussprachen import phonetics
        from german_aussprachen.scorer import GermanPronunciationScorer
        from phonemizer.backend import EspeakBackend
        from transformers import AutoModelForCTC

        torch.set_num_threads(int(os.environ.get("THREADS", "2")))
        # For English words the engine takes the marks "(en)" and "(de)" for sounds. Its own backend keeps them.
        phonetics._get_espeak_backend()
        phonetics._ESPEAK_BACKEND = EspeakBackend("de", language_switch="remove-flags")
        scorer = GermanPronunciationScorer(self.folder, device="cpu")
        # The engine would load the full model of 1.3 GB. prepare.py has left a smaller one, made on this server.
        small = torch.load(os.path.join(self.folder, "small.pt"), weights_only=False, mmap=True)
        original = AutoModelForCTC.from_pretrained
        AutoModelForCTC.from_pretrained = lambda *_, **__: small
        try:
            scorer.ensure_loaded()
        finally:
            AutoModelForCTC.from_pretrained = original
        self.scorer = scorer

    def check(self, samples, text):
        import numpy

        if not self.turn.acquire(timeout=WAIT):
            raise TimeoutError
        try:
            return brief(self.scorer.score_waveform(numpy.array(samples), text))
        except ValueError as error:
            # More sounds in the sentence than moments in the recording, or a text without German words.
            raise Refused("short") from error
        finally:
            self.turn.release()


class Handler(BaseHTTPRequestHandler):
    engine = None
    timeout = 20

    def answer(self, code, data):
        body = json.dumps(data, ensure_ascii=False).encode()
        self.send_response(code)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def do_GET(self):
        if self.path != "/health":
            return self.answer(404, {"error": "path"})
        ready = self.engine.scorer is not None
        self.answer(200 if ready else 503, {"ready": ready})

    def do_POST(self):
        if self.path != "/check":
            return self.answer(404, {"error": "path"})
        length = self.headers.get("Content-Length", "")
        if not length.isdigit() or not 0 < int(length) <= MOST_BYTES:
            self.close_connection = True
            return self.answer(413, {"error": "long"})
        body = self.rfile.read(int(length))
        text = unquote(self.headers.get("X-Text", "")).strip()
        if not text or len(text) > MOST_TEXT:
            return self.answer(400, {"error": "text"})
        if self.engine.scorer is None:
            return self.answer(503, {"error": "busy"})
        try:
            self.answer(200, self.engine.check(read_wav(body), text))
        except Refused as error:
            self.answer(422, {"error": str(error)})
        except TimeoutError:
            self.answer(503, {"error": "busy"})

    def log_message(self, *_):
        """Keep quiet: the journal must not show who spoke when."""


def main():
    Handler.engine = Engine(os.environ["MODEL"])
    server = ThreadingHTTPServer(("127.0.0.1", int(os.environ.get("PORT", "8095"))), Handler)
    threading.Thread(target=server.serve_forever, daemon=True).start()
    Handler.engine.load()
    print("ready", flush=True)
    threading.Event().wait()


if __name__ == "__main__":
    sys.exit(main())
