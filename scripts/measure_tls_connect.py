#!/usr/bin/env python3
"""Measure how often a new secure connection to our sites fails.

Opens a TCP connection and completes the TLS handshake, then closes it. No HTTP
request is sent: no page load, WordPress work, analytics event or merchant call.
Attempts are sequential and paced. The control host shows whether the runner's
own network is at fault.
"""
import collections
import json
import socket
import ssl
import sys
import time

SITES = ("na-ryby.eu", "chytryrybar.cz")
CONTROL = "api.github.com"
ATTEMPTS = 24
TIMEOUT = 8.0
PAUSE = 0.4


def connect_once(host, timeout=TIMEOUT):
    """Return (phase, seconds, address); phase is OK or the step that failed."""
    started = time.monotonic()
    phase, address = "DNS", None
    try:
        family, kind, proto, _, target = socket.getaddrinfo(
            host, 443, type=socket.SOCK_STREAM)[0]
        address = target[0]
        phase = "TCP"
        with socket.socket(family, kind, proto) as raw:
            raw.settimeout(timeout)
            raw.connect(target)
            phase = "TLS"
            with ssl.create_default_context().wrap_socket(raw, server_hostname=host):
                phase = "OK"
    except OSError as error:
        phase += ":" + type(error).__name__
    return phase, time.monotonic() - started, address


def summarise(samples):
    good = sorted(seconds for phase, seconds, _ in samples if phase == "OK")
    return {
        "attempts": len(samples),
        "failed": len(samples) - len(good),
        "phases": dict(collections.Counter(phase for phase, _, _ in samples)),
        "median_s": round(good[len(good) // 2], 3) if good else None,
        "slowest_ok_s": round(good[-1], 3) if good else None,
        "addresses": sorted({address for _, _, address in samples if address}),
    }


def measure(hosts, attempts=ATTEMPTS, connect=connect_once, sleep=time.sleep):
    samples = {host: [] for host in hosts}
    for _ in range(attempts):
        for host in hosts:
            samples[host].append(connect(host))
            sleep(PAUSE)
    return {host: summarise(rows) for host, rows in samples.items()}


def selftest():
    replies = iter([("OK", 0.1, "192.0.2.1"), ("TLS:TimeoutError", 8.0, "192.0.2.1"),
                    ("OK", 0.3, "192.0.2.2")])
    result = measure(("x",), 3, lambda host: next(replies), lambda seconds: None)["x"]
    assert result["attempts"] == 3 and result["failed"] == 1
    assert result["phases"] == {"OK": 2, "TLS:TimeoutError": 1}
    assert result["slowest_ok_s"] == 0.3 and len(result["addresses"]) == 2
    assert summarise([("TCP:TimeoutError", 8.0, None)])["median_s"] is None
    print("PASS TLS connection measurement selftest")


if __name__ == "__main__":
    if "--selftest" in sys.argv:
        selftest()
    else:
        for name, row in measure(SITES + (CONTROL,)).items():
            print("CONNECT", name, json.dumps(row, sort_keys=True), flush=True)
