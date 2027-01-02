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
NET_VIDEO = 'https://www.youtube.com/watch?v=vbhYh_CXpa8'
NET_VIDEO_MARKER = 'data-nry-gear-video="v1"'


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
    panel = found[0]
    expected_video = 1 if post_id == 47222 else 0
    if panel.count(NET_VIDEO_MARKER) != expected_video or panel.count('href="' + NET_VIDEO + '"') != expected_video:
        raise RuntimeError('VIDEO_LINK_%d' % post_id)
    if post_id == 47222 and 'celková délka 190 cm (nejde o délku samotné rukojeti)' not in panel:
        raise RuntimeError('NET_MEASUREMENT_LABEL')



def budget_check(preview):
    post = 118507
    row = json.loads(get('%s/wp-json/wp/v2/posts/%d?_fields=id,slug,link,content,modified_gmt' % (SITE, post)))
    if row['id'] != post or row['slug'] != 'nejlepsi-kaprove-pruty-do-3-000-kc-srovnani-a-vyber':
        raise RuntimeError('BUDGET_IDENTITY')
    if row.get('modified_gmt') != '2026-12-29T08:58:47':
        if preview:
            raise RuntimeError('BUDGET_SOURCE_DRIFT')
        print('SKIP budget note: stored source modified; exact hash guard preserves editor', post, flush=True)
        return
    marker = 'data-nry-rod-budget="v1"'
    if preview:
        text = row['content']['rendered']
        stub = ("define('ABSPATH','x');function add_action(){}require 'gear-in-stock-picks-v1.php';"
                "$c='NRY_Gear_In_Stock_Picks_V1';echo $c::budget_note(stream_get_contents(STDIN),$c::BUDGET_SOURCE_SHA);")
        result = subprocess.run(['php', '-r', stub], input=text, text=True, capture_output=True,
                                check=True, cwd=Path(__file__).resolve().parents[1]).stdout
        if re.sub(r'<p data-nry-rod-budget="v1">.*?</p>', '', result, count=1, flags=re.S) != text:
            raise RuntimeError('BUDGET_SOURCE_CONTENT_CHANGED')
    else:
        result = get(row['link'])
    if result.count(marker) != 1 or '1 999 Kč' not in result or '3 208 Kč' not in result:
        raise RuntimeError('BUDGET_NOTE_NOT_VISIBLE')
    for product in ('dam-prut-iconic2-carp-rod-3-6-m-3-lb-2-dil-1-1-p265838', 'delphin-prut-etna-legend4ry-3-6-m-3-lb-3-dily-p211673'):
        if product not in result:
            raise RuntimeError('BUDGET_EXISTING_PRODUCT_LINK_MISSING')
    print('PASS budget note', post, flush=True)


def reel_checks(preview):
    items = [
        (118340, 'shimano-ultegra-vs-daiwa-emblem-ktery-kaprovy-navijak-vyhraje-souboj-roku-2026',
         '2026-10-25T12:11:48', 'reel_note', 'REEL_SOURCE_SHA', 'data-nry-reel-offer="v1"', 'div',
         ('4 184 Kč', 'daiwa-navijak-23-emblem-45-scw-qd-p190028', 'sid=nr-118340')),
        (118554, 'jak-vybrat-rybarsky-navijak-velikost-prevod-brzda-a-typy-navijaku',
         '2026-12-29T08:58:43', 'capacity_note', 'CAPACITY_SOURCE_SHA', 'data-nry-reel-capacity="v1"', 'p',
         ('160 m při 0,28 mm', '944 Kč', 'mikado-navijak-bixlite-feeder-5006-fd-p231602')),
        (118329, 'velikost-navijaku-4000-6000-10000-co-to-znamena',
         '2026-10-14T15:09:49', 'size_note', 'SIZE_SOURCE_SHA', 'data-nry-reel-size-path="v1"', 'div',
         ('390 g', '620 g', 'https://na-ryby.eu/jak-vybrat-rybarsky-navijak-velikost-prevod-brzda-a-typy-navijaku/', 'https://na-ryby.eu/shimano-ultegra-vs-daiwa-emblem-ktery-kaprovy-navijak-vyhraje-souboj-roku-2026/')),
    ]
    for post, slug, modified, fn, hashname, marker, tag, expect in items:
        row = json.loads(get('%s/wp-json/wp/v2/posts/%d?_fields=id,slug,link,content,modified_gmt' % (SITE, post)))
        if row['id'] != post or row['slug'] != slug:
            raise RuntimeError('REEL_IDENTITY_%d' % post)
        if row.get('modified_gmt') != modified:
            if preview:
                raise RuntimeError('REEL_SOURCE_DRIFT_%d' % post)
            print('SKIP reel note: stored source changed', post, flush=True)
            continue
        if preview:
            text = row['content']['rendered']
            stub = ("define('ABSPATH','x');function add_action(){}require 'gear-in-stock-picks-v1.php';"
                    "$c='NRY_Gear_In_Stock_Picks_V1';echo $c::%s(stream_get_contents(STDIN),$c::%s);" % (fn, hashname))
            result = subprocess.run(['php', '-r', stub], input=text, text=True, capture_output=True,
                                    check=True, cwd=Path(__file__).resolve().parents[1]).stdout
            if re.sub(r'<%s %s[^>]*>.*?</%s>' % (tag, re.escape(marker), tag), '', result, count=1, flags=re.S) != text:
                raise RuntimeError('REEL_SOURCE_CONTENT_CHANGED_%d' % post)
        else:
            result = get(row['link'])
        if result.count(marker) != 1 or any(x not in result for x in expect):
            raise RuntimeError('REEL_NOTE_NOT_VISIBLE_%d' % post)
        if post == 118340:
            if result.count('sid=nr-118340&amp;url=https%3A%2F%2Fwww.parys.cz%2Fdaiwa-navijak-23-emblem-45-scw-qd-p190028%2F') != 1:
                raise RuntimeError('REEL_EXACT_CTA')
        if post == 118329:
            fragment = re.search(r'<div data-nry-reel-size-path="v1"[^>]*>.*?</div>', result, re.S)
            if not fragment or fragment.group(0).count('<a href="https://na-ryby.eu/') != 2 or fragment.group(0).count('<a ') != 2:
                raise RuntimeError('SIZE_INTERNAL_PATHS')
        print('PASS reel note', post, flush=True)


def main(preview):
    for post_id in POSTS:
        row = json.loads(get('%s/wp-json/wp/v2/posts/%d?_fields=link,content' % (SITE, post_id)))
        if preview:
            stub = ("define('ABSPATH','x');function add_action(){}require 'gear-in-stock-picks-v1.php';"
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
    budget_check(preview)
    reel_checks(preview)


if __name__ == '__main__':
    main('--preview' in sys.argv)
