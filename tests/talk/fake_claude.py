"""A stand-in for the Claude API: streams one short German answer to every request. For tests only, no key and no costs.

python fake_claude.py PORT LOG      FAKE_TOKENS: tokens of input it reports
Writes the last message of every request to LOG, so that a test sees what reached it.
"""

import json
import os
import sys
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

TOKENS = int(os.environ.get("FAKE_TOKENS", 900))


class Claude(BaseHTTPRequestHandler):
    def do_POST(self):
        asked = json.loads(self.rfile.read(int(self.headers["Content-Length"])))
        # What the real one refuses too: unknown models, and two things Claude Haiku 5.5 does not take.
        if self.path != "/v1/messages" or asked["model"] != "claude-haiku-5-5" or "temperature" in asked or asked["messages"][-1]["role"] != "user":
            self.send_error(400)
            return
        with open(sys.argv[2], "a") as log:
            log.write(asked["messages"][-1]["content"] + "\n")
        self.send_response(200)
        self.send_header("Content-Type", "text/event-stream")
        self.end_headers()
        usage = {"input_tokens": TOKENS, "output_tokens": 1}
        message = {"id": "msg_1", "type": "message", "role": "assistant", "model": asked["model"], "content": [], "stop_reason": None, "stop_sequence": None, "usage": usage}
        text = "Guten Tag! Was möchten Sie trinken?" if len(asked["messages"]) == 1 else "Gern. Möchten Sie auch etwas essen?"
        self.event("message_start", message=message)
        self.event("content_block_start", index=0, content_block={"type": "text", "text": ""})
        for word in text.split(" "):
            self.event("content_block_delta", index=0, delta={"type": "text_delta", "text": word + " "})
        self.event("content_block_stop", index=0)
        self.event("message_delta", delta={"stop_reason": "end_turn", "stop_sequence": None}, usage={"output_tokens": 20})
        self.event("message_stop")

    def event(self, kind, **more):
        self.wfile.write(f"event: {kind}\ndata: {json.dumps({'type': kind, **more})}\n\n".encode())
        self.wfile.flush()

    def log_message(self, *_):
        pass


ThreadingHTTPServer(("127.0.0.1", int(sys.argv[1])), Claude).serve_forever()
