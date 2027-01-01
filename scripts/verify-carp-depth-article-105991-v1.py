#!/usr/bin/env python3
"""GET-only check of the carp depth article. --preview tries the module on the live text."""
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
STUB = "define('ABSPATH','x');require 'carp-depth-article-105991-v1.php';$c='NRY_Carp_Depth_Article_105991_V1';"
URL = 'https://na-ryby.eu/jaka-hloubka-je-idealni-pro-lov-kapru/'


def php(code, text=''):
    return subprocess.run(['php', '-r', STUB + code], input=text, text=True, capture_output=True, check=True, cwd=ROOT).stdout


def get(url):
    request = urllib.request.Request(url, headers={'Cache-Control': 'no-cache', 'User-Agent': 'NaRybyCarpDepthReadback/1.0'})
    with guarded_urlopen(request, timeout=30) as response:
        return response.read(3_000_000).decode('utf-8', 'replace')


def need(ok, name):
    if not ok:
        raise RuntimeError(name)


def check_text(text):
    need(text.count('data-nry-carp-depth="v1"') == 1, 'MARKER')
    need('techniku deštníku' not in text and 'udržitelného rozvoje' not in text, 'OLD_TEXT')
    need('průměrně v 5,2 metru' in text and 'PMC10502983' in text, 'NEW_TEXT')
    need(len(re.findall(r'<a [^>]*href="https://na-ryby\.eu/lov-kapra"', text)) >= 2, 'BUTTONS')
    need(text.count('z nákupu můžeme mít provizi') >= 2, 'DISCLOSURE')
    need('daniele-mattiolo' in text and 'seif-ak' in text, 'PICTURES')


if '--preview' in sys.argv:
    post = json.loads(get('https://na-ryby.eu/wp-json/wp/v2/posts/105991?_fields=content'))
    check_text(php('echo $c::apply(stream_get_contents(STDIN));', post['content']['rendered']))
else:
    title, description = json.loads(php('echo json_encode(array($c::TITLE,$c::DESCRIPTION));'))
    for attempt in range(3):
        page = get(URL + '?nry_carp_depth_check=%d' % time.time())
        try:
            check_text(page)
            need(html.unescape(re.search(r'<title>(.*?)</title>', page, re.S)[1]).strip() == title, 'TITLE')
            need(html.unescape(re.search(r'<meta name="description" content="([^"]*)"', page)[1]) == description, 'DESCRIPTION')
            need('<link rel="canonical" href="%s"' % URL in page, 'CANONICAL')
            break
        except RuntimeError:
            if attempt == 2:
                raise
            time.sleep(5)
print('PASS')
