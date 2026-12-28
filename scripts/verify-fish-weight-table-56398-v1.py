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
    import difflib
    def fresh(url):
        request = urllib.request.Request(url, headers={'Cache-Control': 'no-cache', 'User-Agent': 'NaRybyWeightTableReadback/1.0'})
        start = time.time()
        with guarded_urlopen(request, timeout=30) as r:
            body = r.read(3_000_000).decode('utf-8', 'replace')
            print('headers', round(time.time() - start, 2), url[-60:], dict(r.headers.items()))
        return body
    one, two = fresh(URL + '?nry_weight_check=%d' % time.time()), fresh(URL + '?nry_other=%d' % time.time())
    a, b = one.splitlines(), two.splitlines()
    for line in list(difflib.unified_diff(a, b, n=0, lineterm=''))[:30]:
        print('DIFF', line[:260])
    import urllib.error
    for name in ('fish-weight-table-56398-v1.php', 'gear-category-links-v1.php', 'not-there-v1.php'):
        try:
            fresh('https://na-ryby.eu/wp-content/plugins/na-ryby-git-publisher/' + name)
            print('markers file', name, 'answers')
        except urllib.error.HTTPError as error:
            print('markers file', name, error.code)
    print('markers', two.count('data-nry-fish-weight'), re.findall(r'"?(?:nonce|datetime|time|generated)"?\s*[:=]\s*"[^"]{4,40}"', two)[:12])
    print('markers comments', re.findall(r'<!--(?!\[)[^>]{5,120}-->', two)[-8:])
    print('markers modules', sorted(set(re.findall(r'data-nry-[a-z0-9-]+', two))))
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
