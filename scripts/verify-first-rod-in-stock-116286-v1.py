#!/usr/bin/env python3
"""GET-only check of the first rod guide and two titles. --preview tries it on the live text."""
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
STUB = "define('ABSPATH','x');require 'first-rod-in-stock-116286-v1.php';$c='NRY_First_Rod_In_Stock_116286_V1';"
PAGES = {116286: 'https://na-ryby.eu/jak-vybrat-prvni-prut-pro-zacatecnika/',
         118340: 'https://na-ryby.eu/shimano-ultegra-vs-daiwa-emblem-ktery-kaprovy-navijak-vyhraje-souboj-roku-2026/'}


def php(code, text=''):
    return subprocess.run(['php', '-r', STUB + code], input=text, text=True, capture_output=True, check=True, cwd=ROOT).stdout


def get(url):
    request = urllib.request.Request(url, headers={'Cache-Control': 'no-cache', 'User-Agent': 'NaRybyFirstRodReadback/1.0'})
    with guarded_urlopen(request, timeout=30) as response:
        return response.read(3_000_000).decode('utf-8', 'replace')


def need(ok, name):
    if not ok:
        raise RuntimeError(name)


def check_text(post, text):
    if post == 118340:
        need('Verdikt: který si vybrat' in text and 'vyhraje v roce 2026' not in text, 'REEL_HEADINGS')
        return
    need(text.count('data-nry-first-rod="v1"') == 1, 'MARKER')
    for path in ('Shimano-Prut-Sienna-AR-TEGT-Wrap-3-60m-40-80g', 'Zebco-Prut-Allround-Combo-3-m', 'Delphin-Prut-Lycan-TeleFeeder'):
        need(len(re.findall(r'href="https://www\.jdoqocy\.com/click-8287231-12347575\?[^"]*' + path, text)) == 1, path)
    need('Active-TeleCarp-II' not in text and 'Sasori-Tele-Ground' not in text, 'OLD_LINKS')


if '--preview' in sys.argv:
    for post in PAGES:
        before = json.loads(get('https://na-ryby.eu/wp-json/wp/v2/posts/%d?_fields=content' % post))['content']['rendered']
        check_text(post, php('echo $c::apply(stream_get_contents(STDIN),%d);' % post, before))
else:
    titles = json.loads(php('echo json_encode($c::titles());'))
    for post, url in PAGES.items():
        for attempt in range(3):
            page = get(url + '?nry_first_rod_check=%d' % time.time())
            try:
                check_text(post, page)
                need(html.unescape(re.search(r'<title>(.*?)</title>', page, re.S)[1]).strip() == titles[str(post)][1], 'TITLE')
                need('<link rel="canonical" href="%s"' % url in page, 'CANONICAL')
                break
            except RuntimeError:
                if attempt == 2:
                    raise
                time.sleep(5)
print('PASS')
