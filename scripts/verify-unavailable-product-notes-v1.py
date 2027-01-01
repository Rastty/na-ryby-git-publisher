#!/usr/bin/env python3
"""GET-only check of the notes on unavailable products. --preview tries them on all live articles."""
from concurrent.futures import ThreadPoolExecutor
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


def category(name):
    try:
        page = report.get('https://www.chytapust.cz/%s/' % name)[0]
    except OSError as error:
        return '%s: %s' % (name, error), False
    stock = page.count('InStock')
    title = re.search(r'<title>(.*?)</title>', page, re.S)
    return '%s: in stock %d, %s' % (name, stock, title and title[1].strip()), stock > 0


def article_page(number, listed, excluded):
    body, headers = report.get(report.API % number)
    lines, bad, noted = [], [], 0
    for post in json.loads(body):
        text = post['content']['rendered']
        expected = len(report.products(text) & listed)
        if not expected or post['id'] in excluded:
            continue
        after = php('echo $c::apply(stream_get_contents(STDIN));', text)
        if re.sub(r'<small %s.*?</small>' % MARKER, '', after, flags=re.S) != text:
            bad.append(post['link'])
        count = after.count(MARKER)
        noted += count > 0
        if count != expected:
            lines.append('%s: %d of %d products noted' % (post['link'], count, expected))
    return int(headers['X-WP-TotalPages']), lines, bad, noted


def preview():
    bad, noted = [], 0
    names = json.loads(php('$m=$c::MOVED;echo json_encode(array_values(array_unique(array_map(function($n)use($m){return isset($m[$n])?$m[$n]:$n;},array_keys($c::GONE)))));'))
    listed, excluded = report.listed(), json.loads(php('echo json_encode($c::EXCLUDED);'))
    with ThreadPoolExecutor(4) as shop, ThreadPoolExecutor(3) as site:
        categories = shop.map(category, names)
        first = article_page(1, listed, excluded)
        rest = site.map(lambda number: article_page(number, listed, excluded), range(2, first[0] + 1))
        for name, (line, ok) in zip(names, categories):
            print('category ' + line, flush=True)
            bad += [] if ok else [name]
        for _, lines, wrong, count in [first, *rest]:
            print('\n'.join(lines), end='\n' if lines else '', flush=True)
            bad, noted = bad + wrong, noted + count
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
