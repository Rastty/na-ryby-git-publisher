#!/usr/bin/env python3
"""GET-only public check of the in-stock picks. Never opens a shop or CJ link."""
import json
from pathlib import Path
import re
import subprocess
import sys
import time
import urllib.request

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from scripts.readonly_urlopen_retry import guarded_urlopen  # noqa: E402

SITE = 'https://na-ryby.eu'
POSTS = (48584, 42419, 47222, 36350)
SECTION = re.compile(r'<section data-nry-gear-picks="v1".*?</section>', re.S)


def get(url):
    request = urllib.request.Request(url, headers={'Cache-Control': 'no-cache', 'User-Agent': 'NaRybyPicksReadback/1.0'})
    with guarded_urlopen(request, timeout=30) as response:
        return response.read(3_000_000).decode('utf-8', 'replace')


def check(post_id, page, sid):
    found = SECTION.findall(page)
    links = re.findall(r'href="(https://www\.tkqlhce\.com/click-8287231-(?:12347575|12923227)\?[^"]+)"', ''.join(found))
    if len(found) != 1 or len(links) != 3:
        raise RuntimeError('PICKS_%d sections=%d links=%d' % (post_id, len(found), len(links)))
    if sid and any('sid=nr-%d&' % post_id not in link for link in links):
        raise RuntimeError('SID_MISSING_%d' % post_id)


def main(preview):
    for post_id in POSTS:
        row = json.loads(get('%s/wp-json/wp/v2/posts/%d?_fields=link,content' % (SITE, post_id)))
        if preview:
            stub = ("define('ABSPATH','x');function add_filter(){}require 'gear-in-stock-picks-v1.php';"
                    "echo NRY_Gear_In_Stock_Picks_V1::insert(stream_get_contents(STDIN),(int)$argv[1]);")
            text = row['content']['rendered']
            result = subprocess.run(['php', '-r', stub, '--', str(post_id)], input=text, text=True, capture_output=True,
                                    check=True, cwd=Path(__file__).resolve().parents[1]).stdout
            check(post_id, result, False)
            if SECTION.sub('', result) != text:
                raise RuntimeError('ARTICLE_CHANGED_%d' % post_id)
            before = re.sub(r'<[^>]+>', ' ', result[:result.index('<section data-nry-gear')])
            print('PREVIEW', post_id, 'before the panel:', ' '.join(before.split())[:260], flush=True)
            continue
        for attempt in range(3):
            try:
                check(post_id, get(row['link'] + '?nry_picks_check=%d' % time.time()), True)
                break
            except RuntimeError:
                if attempt == 2:
                    raise
                time.sleep(5)
        print('PASS', post_id, flush=True)


if __name__ == '__main__':
    main('--preview' in sys.argv)
