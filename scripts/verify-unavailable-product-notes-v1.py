#!/usr/bin/env python3
"""GET-only check of the notes on unavailable products. --preview tries them on all live articles."""
import importlib.util
import json
from pathlib import Path
import re
import subprocess
import sys
import time

ROOT = Path(__file__).resolve().parents[1]
spec = importlib.util.spec_from_file_location('report', ROOT / 'scripts/report-unavailable-products.py')
report = importlib.util.module_from_spec(spec)
spec.loader.exec_module(report)
STUB = "define('ABSPATH','x');require 'unavailable-product-notes-v1.php';$c='NRY_Unavailable_Product_Notes_V1';"
MARKER = 'data-nry-unavailable="v1"'
SAMPLES = ('https://na-ryby.eu/premiove-rybarske-lehatko-do-10-000-kc-kde-je-hranice-rozumneho-nakupu/',
           'https://na-ryby.eu/echolot-na-mobil-a-tablet-maji-levne-wi-fi-sondy-smysl/')


def php(code, text=''):
    return subprocess.run(['php', '-r', STUB + code], input=text, text=True, capture_output=True, check=True, cwd=ROOT).stdout


def preview():
    bad = []
    moved = json.loads(php('echo json_encode((object)$c::MOVED);'))
    for category in sorted({moved.get(name, name) for name in json.loads(php('echo json_encode(array_keys($c::GONE));'))}):
        try:
            page = report.get('https://www.chytapust.cz/%s/' % category)[0]
            goods = len(set(re.findall(r'href="(?:https://www\.chytapust\.cz)?(/%s/[^"/?#]+)"' % re.escape(category), page)))
            title = re.search(r'<title>(.*?)</title>', page, re.S)
            print('category %s: %d goods, in stock %d, %s' % (category, goods, page.lower().count('skladem'), title and title[1].strip()), flush=True)
            if not goods or 'skladem' not in page.lower():
                bad.append(category)
        except OSError as error:
            print('category %s: %s' % (category, error), flush=True)
            bad.append(category)
        time.sleep(0.5)
    listed, excluded = report.listed(), json.loads(php('echo json_encode($c::EXCLUDED);'))
    page, pages, noted = 1, 1, 0
    while page <= pages:
        body, headers = report.get(report.API % page)
        pages, page = int(headers['X-WP-TotalPages']), page + 1
        for post in json.loads(body):
            text = post['content']['rendered']
            expected = len(report.products(text) & listed)
            if not expected or post['id'] in excluded:
                continue
            after = php('echo $c::apply(stream_get_contents(STDIN));', text)
            if re.sub(r'<small %s.*?</small>' % MARKER, '', after, flags=re.S) != text:
                bad.append(post['link'])
            noted += after.count(MARKER) > 0
            if after.count(MARKER) != expected:
                print('%s: %d of %d products noted' % (post['link'], after.count(MARKER), expected), flush=True)
    print('%d articles get a note' % noted)
    if bad or not noted:
        raise SystemExit('FAIL ' + ', '.join(bad))


def live():
    for url in SAMPLES:
        for attempt in range(3):
            page = report.get(url + '?nry_unavailable_check=%d' % time.time())[0]
            if MARKER in page and '<link rel="canonical" href="%s"' % url in page:
                break
            if attempt == 2:
                raise SystemExit('FAIL ' + url)
            time.sleep(5)


preview() if '--preview' in sys.argv else live()
print('PASS')
