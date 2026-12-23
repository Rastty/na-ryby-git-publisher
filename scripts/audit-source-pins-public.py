#!/usr/bin/env python3
"""GET-only audit: which render modules are switched off by a stale source pin.

A module pinned to `post_modified_gmt` stops rendering, silently, once anyone
edits its post. For each root PHP module this compares every pinned timestamp
with the public modified_gmt of the post IDs named in the same file.
"""
import json
from pathlib import Path
import re
import sys
import urllib.request

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT))
from scripts.readonly_urlopen_retry import guarded_urlopen

# One-time release code: its pin is the source before its own write, so a newer
# live timestamp is expected. The barrow module pins posts by slug, not by ID,
# and has its own public verifier.
IGNORED = frozenset({
    'advisor-existing-page-release-v1.php', 'barrow-buyer-trust-v1.php',
    'carp-pillar-trust-cleanup-118541-v1.php', 'home-trust-cleanup-118641-v1.php',
    'na-ryby-git-publisher.php', 'receiver-buyer-guide-release-46573-v1.php',
    'seo-pipaky-advanced-description-36702-v1.php', 'seo-pipaky-beginner-35755-v1.php',
    'seo-snippet-pilot.php',
})
STAMP = re.compile(r"'(20\d\d-\d\d-\d\d \d\d:\d\d:\d\d)'")
POST_ID = re.compile(r'(?<![\w.#-])([1-9]\d{4,5})(?![\w.-])')


def pins(root=ROOT):
    found = {}
    for path in sorted(root.glob('*.php')):
        text = path.read_text(encoding='utf-8')
        stamps = set(STAMP.findall(text))
        if stamps and 'post_modified_gmt' in text and path.name not in IGNORED:
            found[path.name] = (stamps, {int(x) for x in POST_ID.findall(text)})
    return found


def live_modified(ids):
    result = {}
    ordered = sorted(ids)
    for kind in ('posts', 'pages'):
        for start in range(0, len(ordered), 100):
            url = ('https://na-ryby.eu/wp-json/wp/v2/%s?per_page=100&_fields=id,modified_gmt&include=%s'
                   % (kind, ','.join(map(str, ordered[start:start + 100]))))
            request = urllib.request.Request(url, headers={
                'Cache-Control': 'no-cache', 'User-Agent': 'NaRybySourcePinAudit/1.0'})
            with guarded_urlopen(request, timeout=40) as response:
                for row in json.loads(response.read(500_000)):
                    result[row['id']] = row['modified_gmt'].replace('T', ' ')
    return result


def stale(found, live):
    report = []
    for name, (stamps, ids) in found.items():
        current = {i: live[i] for i in sorted(ids) if i in live}
        old = sorted(stamps - set(current.values()))
        if old:
            report.append({'module': name, 'unmatched_pins': old,
                           'live': {i: t for i, t in current.items() if t not in stamps}})
    return report


def selftest():
    found = {'a.php': ({'2026-01-01 00:00:00'}, {11111}),
             'b.php': ({'2026-01-02 00:00:00'}, {22222, 33333})}
    live = {11111: '2026-01-01 00:00:00', 22222: '2026-02-02 00:00:00'}
    assert stale(found, live) == [{'module': 'b.php', 'unmatched_pins': ['2026-01-02 00:00:00'],
                                   'live': {22222: '2026-02-02 00:00:00'}}]
    assert len(pins()) > 20 and all((ROOT / name).is_file() for name in IGNORED)
    print('PASS offline selftest, pinned modules:', len(pins()))


if __name__ == '__main__':
    if '--selftest' in sys.argv:
        selftest()
    else:
        modules = pins()
        rows = stale(modules, live_modified(set().union(*(ids for _, ids in modules.values()))))
        for row in rows:
            print(json.dumps(row, ensure_ascii=False))
        print('MODULES', len(modules), 'WITH_UNMATCHED_PINS', len(rows))
        if rows:
            raise SystemExit('BLOCKED: the modules above no longer render')
