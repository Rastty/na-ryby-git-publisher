#!/usr/bin/env python3
"""GET-only check of the shop category links. Never opens a shop or CJ link."""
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


def main(preview):
    want = {post: len(row[2]) for row in json.loads(php('echo json_encode($c::sets());')) for post in row[3]}
    ids, rows = list(want), []
    for start in range(0, len(ids), 20):
        rows += json.loads(get('%s/wp-json/wp/v2/posts?per_page=20&include=%s&_fields=id,slug,link%s' % (
            SITE, ','.join(map(str, ids[start:start + 20])), ',content' if preview else '')))
    if sorted(row['id'] for row in rows) != sorted(ids):
        raise RuntimeError('POSTS_MISSING %s' % sorted(set(ids) - {row['id'] for row in rows}))
    if preview:
        texts = {row['id']: row['content']['rendered'] for row in rows}
        results = json.loads(php('$out=array();foreach(json_decode(stream_get_contents(STDIN),true) as $id=>$t){$out[$id]=$c::insert($t,$c::pick((int)$id));}'
                                 'echo json_encode($out);', text=json.dumps(texts)))
        for row in rows:
            result, text = results[str(row['id'])], texts[row['id']]
            check(row['slug'], result, want[row['id']])
            if SECTION.sub('', result) != text:
                raise RuntimeError('ARTICLE_CHANGED_%s' % row['slug'])
            hosts = {u for u in re.findall(r'href="(https?://[^"]+)', text) if not re.match(r'https?://(www\.)?na-ryby\.eu', u)}
            if hosts:
                print('PREVIEW_OUT %d %s' % (row['id'], ' '.join(sorted(hosts))[:380]))
            before = result[:result.index('<section data-nry-gear-c')]
            print('PREVIEW %d %s | %d %% | %s' % (row['id'], row['slug'], 100 * len(before) // len(text), ' '.join(before[-90:].split())))
        return

    def live(row):
        for attempt in range(3):
            try:
                check(row['slug'], get(row['link'] + '?nry_categories_check=%d' % time.time()), want[row['id']], row['id'])
                return 'PASS %d %s' % (row['id'], row['slug'])
            except RuntimeError:
                if attempt == 2:
                    raise
                time.sleep(5)

    with ThreadPoolExecutor(3) as pool:
        for line in pool.map(live, rows):
            print(line, flush=True)


if __name__ == '__main__':
    main('--preview' in sys.argv)
