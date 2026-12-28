#!/usr/bin/env python3
"""GET-only: every module that the released loader requires must be on the public server.

On 2026-12-28 a release reported success although the server had the previous
plugin directory again within minutes, without the new module. Each module exits
at once when it is opened directly, so the site answers 200 with an empty body
when the file is there and 404 when it is not.
"""
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
import re
import sys
import time
import urllib.error
import urllib.request

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from scripts.readonly_urlopen_retry import guarded_urlopen  # noqa: E402

ROOT = Path(__file__).resolve().parents[1]
BASE = 'https://na-ryby.eu/wp-content/plugins/na-ryby-git-publisher/'


def modules(loader):
    return re.findall(r"^require_once __DIR__ \. '/([a-z0-9-]+\.php)';", loader, re.M)


def present(name, opener=guarded_urlopen):
    request = urllib.request.Request(BASE + name + '?release=%d' % time.time(), headers={
        'Cache-Control': 'no-cache', 'User-Agent': 'NaRybyReleaseFiles/1.0'})
    try:
        with opener(request, timeout=20) as response:
            return response.status == 200
    except urllib.error.HTTPError as error:
        if error.code == 404:
            return False
        raise


def missing(names, opener=guarded_urlopen):
    # Three at a time, like the other checks: the hosting refuses bursts.
    with ThreadPoolExecutor(3) as pool:
        found = list(pool.map(lambda name: present(name, opener), names))
    return [name for name, there in zip(names, found) if not there]


if __name__ == '__main__':
    names = modules((ROOT / 'na-ryby-git-publisher.php').read_text(encoding='utf-8'))
    gone = missing(names)
    if not names or gone:
        raise SystemExit('BLOCKED: the server does not have the released plugin, missing: ' + ', '.join(gone or ['loader']))
    print('PASS: all %d released modules are on the public server' % len(names))
