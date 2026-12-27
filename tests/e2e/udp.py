#!/usr/bin/env python3
"""Counts packets lost between two machines, without a browser and without the video server.

Server: udp.py serve PORT        sends every packet back for 25 seconds
Client: udp.py ask HOST PORT [BURST]  sends 2 Mbit/s for 10 seconds in packets of the size video uses,
                                 BURST packets at once: a new full picture comes as such a burst
"""
import socket
import struct
import sys
import time


def serve(port):
    link = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
    link.bind(('0.0.0.0', port))
    link.settimeout(25)
    got = 0
    try:
        while True:
            data, sender = link.recvfrom(2000)
            got += 1
            link.sendto(struct.pack('!I', got) + data[4:], sender)
            link.settimeout(5)
    except TimeoutError:
        print(f'server got {got} packets')


def ask(host, port, burst=1, rate=200, seconds=10):
    link = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
    link.connect((host, port))
    link.setblocking(False)
    back = there = sent = 0
    start = time.monotonic()
    while (now := time.monotonic() - start) < seconds + 2:
        if now < seconds and sent < now * rate:
            for _ in range(burst):
                link.send(bytes(1200))
            sent += burst
        try:
            there = max(there, struct.unpack('!I', link.recv(2000)[:4])[0])
            back += 1
        except BlockingIOError:
            time.sleep(0.001)
    print(f'bursts of {burst}: sent {sent}, arrived at least {there}, came back {back}: lost {100 - 100 * back / sent:.1f}% of round trips')


if sys.argv[1] == 'serve':
    serve(int(sys.argv[2]))
else:
    ask(sys.argv[2], int(sys.argv[3]), *map(int, sys.argv[4:]))
