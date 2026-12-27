#!/usr/bin/env python3
"""GET-only check of the shop category links. Opens the shop categories themselves only in preview, never a CJ link."""
from concurrent.futures import ThreadPoolExecutor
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
ROOT = Path(__file__).resolve().parents[1]
SECTION = re.compile(r'<section data-nry-gear-categories="v1".*?</section>', re.S)
STUB = "define('ABSPATH','x');function add_action(){}require 'gear-category-links-v1.php';$c='NRY_Gear_Category_Links_V1';"


def php(code, *args, text=''):
    return subprocess.run(['php', '-r', STUB + code, '--', *args], input=text, text=True, capture_output=True, check=True, cwd=ROOT).stdout


def get(url):
    request = urllib.request.Request(url, headers={'Cache-Control': 'no-cache', 'User-Agent': 'NaRybyCategoryReadback/1.0'})
    with guarded_urlopen(request, timeout=30) as response:
        return response.read(3_000_000).decode('utf-8', 'replace')


def check(slug, page, links, post_id=None):
    """post_id is given for a public page, where every link must carry the SID."""
    found = SECTION.findall(page)
    own = re.findall(r'href="https://www\.tkqlhce\.com/click-8287231-12923227\?([^"]+)"', ''.join(found))
    if len(found) != 1 or len(own) != links:
        raise RuntimeError('CATEGORIES_%s sections=%d links=%d' % (slug, len(found), len(own)))
    if post_id and any('sid=nr-%d&' % post_id not in x for x in own):
        raise RuntimeError('SID_MISSING_%s' % slug)


def shop(path):
    page = get('https://www.parys.cz/%s/' % path)
    title = re.search(r'<h1\b[^>]*>(.*?)</h1>', page, re.S)
    if not title:
        raise RuntimeError('SHOP_PAGE_%s' % path)
    return 'SHOP %s %s' % (path, re.sub(r'<[^>]+>', '', title.group(1)).strip())


def article(slug, links, preview):
    rows = json.loads(get('%s/wp-json/wp/v2/posts?slug=%s&_fields=id,link,content' % (SITE, slug)))
    if len(rows) != 1:
        raise RuntimeError('POST_%s rows=%d' % (slug, len(rows)))
    row = rows[0]
    if preview:
        text = row['content']['rendered']
        result = php('echo $c::insert(stream_get_contents(STDIN),$argv[1]);', slug, text=text)
        check(slug, result, links)
        if SECTION.sub('', result) != text:
            raise RuntimeError('ARTICLE_CHANGED_%s' % slug)
        before = ' '.join(re.sub(r'<[^>]+>', ' ', result[:result.index('<section data-nry-gear-c')]).split())
        after = ' '.join(re.sub(r'<[^>]+>', ' ', SECTION.split(result)[1]).split())
        return 'PREVIEW %d %s | %d %% | %s [PANEL] %s' % (row['id'], slug, 100 * len(before) // (len(before) + len(after) + 1), before[-110:], after[:90])
    for attempt in range(3):
        try:
            check(slug, get(row['link'] + '?nry_categories_check=%d' % time.time()), links, row['id'])
            return 'PASS %d %s' % (row['id'], slug)
        except RuntimeError:
            if attempt == 2:
                raise
            time.sleep(5)


def main(preview):
    sets = json.loads(php('echo json_encode($c::sets());'))
    with ThreadPoolExecutor(3) as pool:
        jobs = [pool.submit(article, slug, len(row[2]), preview) for slug, row in sets.items()]
        if preview:
            jobs += [pool.submit(shop, path) for path in sorted({path for row in sets.values() for path in row[2]})]
        for job in jobs:
            print(job.result(), flush=True)


if __name__ == '__main__':
    main('--preview' in sys.argv)
