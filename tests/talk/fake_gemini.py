"""Stands in for Gemini Live in tests: hears sound, answers with a tone and a sentence, counts tokens. Costs nothing.

    python fake_gemini.py CERTIFICATE KEY [port] [log]    FAKE_TOKENS: tokens reported for each turn, to try the limit of money

The program of the partner finds it through GOOGLE_GEMINI_BASE_URL=https://localhost:8790 and trusts it through SSL_CERT_FILE.
The log keeps what was asked of Gemini, never the sound.
"""

import array
import asyncio
import base64
import json
import math
import os
import ssl
import sys

from websockets.asyncio.server import serve

PORT = int(sys.argv[3]) if len(sys.argv) > 3 else 8790
LOG = sys.argv[4] if len(sys.argv) > 4 else "/tmp/fake-gemini.log"
TOKENS = int(os.environ.get("FAKE_TOKENS", 1000))
RATE = 24000
TONE = array.array("h", (int(8000 * math.sin(2 * math.pi * 330 * n / RATE)) for n in range(RATE // 10))).tobytes()


def note(kind: str, data) -> None:
    with open(LOG, "a") as file:
        file.write(json.dumps({kind: data}, ensure_ascii=False) + "\n")


def camel(data):
    """The client writes some names with underscores. Google understands both."""
    if isinstance(data, list):
        return [camel(item) for item in data]
    if not isinstance(data, dict):
        return data
    words = {key: key.split("_") for key in data}
    return {words[key][0] + "".join(word.title() for word in words[key][1:]): camel(value) for key, value in data.items()}


async def talk(socket) -> None:
    setup = camel(json.loads(await socket.recv()))["setup"]
    note("setup", setup)
    await socket.send(json.dumps({"setupComplete": {}}))
    turns = 0
    loud = quiet = 0.0
    seconds = 0.0

    async def say(heard: str = "") -> None:
        nonlocal turns
        turns += 1
        if heard:
            await socket.send(json.dumps({"serverContent": {"inputTranscription": {"text": heard}}}))
        for piece in ("Guten Tag! ", "Was möchten ", "Sie trinken?"):
            sound = {"inlineData": {"mimeType": f"audio/pcm;rate={RATE}", "data": base64.b64encode(TONE * 5).decode()}}
            await socket.send(json.dumps({"serverContent": {"modelTurn": {"parts": [sound]}, "outputTranscription": {"text": piece}}}))
            await asyncio.sleep(0.1)
        await socket.send(json.dumps({"serverContent": {"generationComplete": True}}))
        await socket.send(
            json.dumps(
                {
                    "serverContent": {"turnComplete": True},
                    "usageMetadata": {
                        "promptTokenCount": TOKENS * turns,
                        "responseTokenCount": 40,
                        "totalTokenCount": TOKENS * turns + 40,
                        "promptTokensDetails": [
                            {"modality": "AUDIO", "tokenCount": TOKENS * turns - 100},
                            {"modality": "TEXT", "tokenCount": 100},
                        ],
                        "responseTokensDetails": [{"modality": "AUDIO", "tokenCount": 40}],
                    },
                }
            )
        )

    async for message in socket:
        data = camel(json.loads(message))
        if text := data.get("realtimeInput", {}).get("text"):
            note("text", text)
            await say()
        elif content := data.get("clientContent"):
            note("content", content)
            if content.get("turnComplete"):
                await say()
        elif sound := data.get("realtimeInput", {}).get("audio"):
            samples = array.array("h", base64.urlsafe_b64decode(sound["data"]))
            length = len(samples) / 16000
            seconds += length
            if max(map(abs, samples), default=0) > 1500:
                loud, quiet = loud + length, 0.0
            else:
                quiet += length
            if loud > 0.5 and quiet > 0.8:
                loud = 0.0
                await say("Ich möchte einen Kaffee, bitte.")
    note("closed", {"turns": turns, "seconds of sound": round(seconds)})


async def main() -> None:
    secure = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    secure.load_cert_chain(sys.argv[1], sys.argv[2])
    async with serve(talk, "127.0.0.1", PORT, max_size=None, ssl=secure):
        await asyncio.Future()


asyncio.run(main())
