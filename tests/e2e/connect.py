#!/usr/bin/env python3
"""Opens many connections to the site at once and counts refused ones. Nothing is asked over them.

connect.py HOST [PORT] [ROUNDSxSIZE ...]   without sizes 5x10 and 2x50: about as many as a few full groups
Prints for every refusal how many milliseconds it took: far below the way to the server and back means that
the server has never seen it. remote.sh also compares with the counters of the server.
"""
import asyncio
import collections
import socket
import sys
import time

host, port = sys.argv[1], int((sys.argv[2:] or [443])[0])
plan = [[int(n) for n in part.split('x')] for part in sys.argv[3:] or ['5x10', '2x50']]


async def one(address):
    start = time.monotonic()
    try:
        _, writer = await asyncio.wait_for(asyncio.open_connection(address, port), 10)
    except OSError as error:
        return type(error).__name__, (time.monotonic() - start) * 1000
    spent = (time.monotonic() - start) * 1000
    await asyncio.sleep(0.2)
    writer.close()
    return 'ok', spent


async def main():
    address = socket.gethostbyname(host)
    bad = total = 0
    for rounds, size in plan:
        found = collections.defaultdict(list)
        for _ in range(rounds):
            for kind, spent in await asyncio.gather(*(one(address) for _ in range(size))):
                found[kind].append(spent)
            await asyncio.sleep(0.5)
        for kind, times in sorted(found.items()):
            times.sort()
            print(f'{size} at once, {kind}: {len(times)}, {times[0]:.1f} / {times[len(times) // 2]:.1f} / {times[-1]:.1f} ms')
            total += len(times)
            bad += len(times) if kind != 'ok' else 0
    print(f'{total} connections, {bad} failed')


asyncio.run(main())
