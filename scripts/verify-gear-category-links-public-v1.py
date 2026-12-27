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


def article(slug, links, preview):
    rows = json.loads(get('%s/wp-json/wp/v2/posts?slug=%s&_fields=id,link,content' % (SITE, slug)))
    if len(rows) != 1:
        raise RuntimeError('POST_%s rows=%d' % (slug, len(rows)))
    row = rows[0]
    if preview:
        text = row['content']['rendered']
        result = php('echo $c::insert(stream_get_contents(STDIN),$c::sets()[$argv[1]]);', slug, text=text)
        check(slug, result, links)
        if SECTION.sub('', result) != text:
            raise RuntimeError('ARTICLE_CHANGED_%s' % slug)
        before = ' '.join(re.sub(r'<[^>]+>', ' ', result[:result.index('<section data-nry-gear-c')]).split())
        after = ' '.join(re.sub(r'<[^>]+>', ' ', SECTION.split(result)[1]).split())
        return 'PREVIEW %d %s | %d %% | %s [PANEL] %s' % (row['id'], slug, 100 * len(before) // (len(before) + len(after) + 1), ' '.join(result[:result.index('<section data-nry-gear-c')][-170:].split()), after[:60])
    for attempt in range(3):
        try:
            check(slug, get(row['link'] + '?nry_categories_check=%d' % time.time()), links, row['id'])
            return 'PASS %d %s' % (row['id'], slug)
        except RuntimeError:
            if attempt == 2:
                raise
            time.sleep(5)


def topic_posts():
    """Posts of the gear topics that may get the box, as {id: (slug, links)}. Without their texts, so it stays quick."""
    topics = json.loads(php('echo json_encode($c::topics());'))
    ids = {row['slug']: row['id'] for row in json.loads(get('%s/wp-json/wp/v2/categories?_fields=id,slug&per_page=100&slug=%s' % (SITE, ','.join([*topics, 'rybi-recepty']))))}
    print('CATEGORIES', ids, 'after %d s' % time.monotonic(), flush=True)
    named = json.loads(php('echo json_encode(array_keys($c::sets()));'))
    found, page = {}, 1
    while True:
        rows = json.loads(get('%s/wp-json/wp/v2/posts?per_page=100&page=%d&categories=%s&_fields=id,slug,categories' % (SITE, page, ','.join(str(ids[t]) for t in topics if t in ids))))
        picks = json.loads(php('$out=array();foreach(json_decode(stream_get_contents(STDIN)) as $x){$s=$c::pick($x[0],$x[1],function($t)use($x){return in_array($t,$x[2],true);});'
                               '$out[]=$s?count($s[2]):0;}echo json_encode($out);',
                               text=json.dumps([[row['id'], row['slug'], [t for t, number in ids.items() if number in row['categories']]] for row in rows])))
        print('READ page=%d rows=%d after %d s' % (page, len(rows), time.monotonic()), flush=True)
        for row, links in zip(rows, picks):
            if links and row['slug'] not in named:
                found[row['id']] = (row['slug'], links)
        if len(rows) < 100:
            return found, sorted(set(topics) - set(ids))
        page += 1


def preview_topics():
    found, missing = topic_posts()
    modules = ''.join(p.read_text('utf-8') for p in ROOT.glob('*.php') if p.name != 'gear-category-links-v1.php')
    print('TOPICS posts=%d missing=%s' % (len(found), missing))
    for post_id, (slug, links) in sorted(found.items()):
        print('TOPIC_POST', post_id, links, 'OTHER_MODULE' if re.search(r'(?<!\d)%d(?!\d)' % post_id, modules) or slug in modules else '', slug)


def main(preview):
    if preview:
        preview_topics()
    sets = json.loads(php('echo json_encode($c::sets());'))
    with ThreadPoolExecutor(3) as pool:
        jobs = [pool.submit(article, slug, len(row[2]), preview) for slug, row in sets.items()]
        for job in jobs:
            print(job.result(), flush=True)


if __name__ == '__main__':
    main('--preview' in sys.argv)
