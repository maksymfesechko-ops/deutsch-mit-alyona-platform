"""The pronunciation check without the model, for tests/e2e: the second word of every sentence has a mistake."""

import os
from http.server import ThreadingHTTPServer

import serve


class FakeEngine:
    """Answers like the engine, hears nothing."""

    scorer = True

    def check(self, samples, text):
        seconds = len(samples) / serve.RATE
        words = text.split()
        step = seconds / len(words)
        return {
            "words": [
                {
                    "text": word,
                    "status": "again" if i == 1 else "good",
                    "start": round(i * step, 3),
                    "end": round((i + 1) * step, 3),
                    "sounds": [{"expected": "ç", "heard": "ʃ", "length": None}] if i == 1 else [],
                }
                for i, word in enumerate(words)
            ]
        }


serve.Handler.engine = FakeEngine()
ThreadingHTTPServer(("127.0.0.1", int(os.environ.get("PORT", "8095"))), serve.Handler).serve_forever()
