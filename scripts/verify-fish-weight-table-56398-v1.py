#!/usr/bin/env python3
"""GET-only check of the corrected fish weight table. --preview tries it on the live text."""
import html
import json
from pathlib import Path
import re
import subprocess
import sys
import time
import urllib.request

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from scripts.readonly_urlopen_retry import guarded_urlopen  # noqa: E402

ROOT = Path(__file__).resolve().parents[1]
URL = 'https://na-ryby.eu/orientacni-tabulka-pro-delky-a-vahy-ryb/'
STUB = "define('ABSPATH','x');require 'fish-weight-table-56398-v1.php';$c='NRY_Fish_Weight_Table_56398_V1';"


def php(code, text=''):
    return subprocess.run(['php', '-r', STUB + code], input=text, text=True, capture_output=True, check=True, cwd=ROOT).stdout


def get(url):
    request = urllib.request.Request(url, headers={'Cache-Control': 'no-cache', 'User-Agent': 'NaRybyWeightTableReadback/1.0'})
    with guarded_urlopen(request, timeout=30) as response:
        return response.read(3_000_000).decode('utf-8', 'replace')


def need(ok, name):
    if not ok:
        raise RuntimeError(name)


def check_text(text):
    need(text.count('data-nry-fish-weight="v1"') == 1, 'TABLE_COUNT')
    need(len(re.findall(r'<h3[^>]*>Váha [^<]+ podle délky', text)) == 13, 'SPECIES')
    need(re.search(r'100 cm</td><td[^>]*>6,0 kg', text), 'CATFISH_100')
    need('Tady nejde o přesnou vědu' not in text and '<td>20 kg</td>' not in text, 'OLD_TEXT')


if '--diagnose' in sys.argv:
    page = get(URL + '?nry_weight_check=%d' % time.time())
    print('markers', page.count('data-nry-fish-weight'), 'title', re.search(r'<title>(.*?)</title>', page, re.S)[1], 'desc', re.findall(r'<meta name="description"[^>]*>', page))
    for pattern in ('Tady nejde o přesnou vědu', 'Orientační tabulka: délka a váha ryb', 'odhad 3,5', '<figure[^>]*>', '100 cm</td>'):
        for m in list(re.finditer(pattern, page))[:4]:
            print(repr(pattern), repr(page[max(0, m.start() - 160):m.end() + 100]))
    print('markers gear', page.count('data-nry-gear-categories'), 'sid', page.count('sid=nr-56398'), 'cache', re.findall(r'<!--[^>]*(?:cache|LiteSpeed)[^>]*-->', page)[-3:])
    def head(url):
        request = urllib.request.Request(url, headers={'Cache-Control': 'no-cache', 'User-Agent': 'NaRybyWeightTableReadback/1.0'})
        with guarded_urlopen(request, timeout=30) as r:
            print('headers', url[:90], r.status, {k: v for k, v in r.headers.items() if k.lower() in ('age', 'date', 'x-cache', 'x-litespeed-cache', 'last-modified', 'server', 'x-powered-by', 'cache-control', 'vary')})
            return r.read(3_000_000).decode('utf-8', 'replace')
    for probe in (URL, URL + '?nry_weight_check=%d' % (time.time() + 9)):
        body = head(probe)
        print('markers', body.count('data-nry-fish-weight'), len(body))
    sys.exit()
if '--preview' in sys.argv:
    before = json.loads(get('https://na-ryby.eu/wp-json/wp/v2/posts/56398?_fields=content'))['content']['rendered']
    after = php('echo $c::apply(stream_get_contents(STDIN));', before)
    check_text(after)
    links = [re.findall(r'href="([^"]+)"', t) for t in (before, after)]
    gone, added = set(links[0]) - set(links[1]), set(links[1]) - set(links[0])
    print('PREVIEW links gone', sorted(gone), 'added', sorted(added))
    need(added == {'#vaha-podle-delky', 'https://www.fishbase.se/'} and all('wikipedia.org' in x for x in gone), 'LINKS')
else:
    title, description = json.loads(php('echo json_encode(array($c::TITLE,$c::DESCRIPTION));'))
    for attempt in range(3):
        page = get(URL + '?nry_weight_check=%d' % time.time())
        try:
            check_text(page)
            need(html.unescape(re.search(r'<title>(.*?)</title>', page, re.S)[1]).strip() == title, 'TITLE')
            need(re.findall(r'<meta name="description" content="([^"]*)"', page) == [description], 'DESCRIPTION')
            need('<link rel="canonical" href="%s"' % URL in page, 'CANONICAL')
            break
        except RuntimeError:
            if attempt == 2:
                raise
            time.sleep(5)
print('PASS')
