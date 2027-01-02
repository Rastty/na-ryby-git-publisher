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


def size_check(preview):
    post = 118329
    row = json.loads(get('%s/wp-json/wp/v2/posts/%d?_fields=id,slug,link,content,modified_gmt' % (SITE, post)))
    if row['id'] != post or row['slug'] != 'velikost-navijaku-4000-6000-10000-co-to-znamena':
        raise RuntimeError('SIZE_IDENTITY')
    if row.get('modified_gmt') != '2026-10-14T15:09:49':
        if preview:
            raise RuntimeError('SIZE_SOURCE_DRIFT')
        print('SKIP size note: stored source changed', post, flush=True)
        return
    if preview:
        text = row['content']['rendered']
        result = php('echo $c::size_note(stream_get_contents(STDIN),$c::SIZE_SOURCE_SHA);', text=text)
        if re.sub(r'<div data-nry-reel-size-path="v1"[^>]*>.*?</div>', '', result, count=1, flags=re.S) != text:
            raise RuntimeError('SIZE_SOURCE_CONTENT_CHANGED')
        result = php('echo $c::insert(stream_get_contents(STDIN),$c::pick(118329));', text=result)
        check(row['slug'], result, 3)
    else:
        result = get(row['link'])
        check(row['slug'], result, 3, post)
    fragment = re.search(r'<div data-nry-reel-size-path="v1"[^>]*>.*?</div>', result, re.S)
    if result.count('data-nry-reel-size-path="v1"') != 1 or not fragment:
        raise RuntimeError('SIZE_NOTE_MISSING')
    note = fragment.group(0)
    if note.count('<a href="https://na-ryby.eu/') != 2 or note.count('<a ') != 2:
        raise RuntimeError('SIZE_INTERNAL_PATHS')
    for expect in ('390 g', '620 g', 'https://na-ryby.eu/jak-vybrat-rybarsky-navijak-velikost-prevod-brzda-a-typy-navijaku/', 'https://na-ryby.eu/shimano-ultegra-vs-daiwa-emblem-ktery-kaprovy-navijak-vyhraje-souboj-roku-2026/'):
        if expect not in note:
            raise RuntimeError('SIZE_NOTE_CONTENT')
    print('PASS size note', post, flush=True)

 
def maint_check(preview):
    post = 118336
    row = json.loads(get('%s/wp-json/wp/v2/posts/%d?_fields=id,slug,link,content,modified_gmt' % (SITE, post)))
    if row['id'] != post or row['slug'] != 'pece-o-navijak-po-sezone-jak-ho-neznicit-spatnym-mazanim':
        raise RuntimeError('MAINT_IDENTITY')
    if row.get('modified_gmt') != '2026-10-22T06:33:31':
        if preview:
            raise RuntimeError('MAINT_SOURCE_DRIFT')
        print('SKIP maintenance note: stored source changed', post, flush=True)
        return
    if preview:
        text = row['content']['rendered']
        result = php('echo $c::maint_note(stream_get_contents(STDIN),$c::MAINT_SOURCE_SHA);', text=text)
        if re.sub(r'<div data-nry-reel-maintenance="v1"[^>]*>.*?</div>', '', result, count=1, flags=re.S) != text:
            raise RuntimeError('MAINT_SOURCE_CONTENT_CHANGED')
        result = php('echo $c::insert(stream_get_contents(STDIN),$c::pick(118336));', text=result)
        check(row['slug'], result, 1)
    else:
        result = get(row['link'])
        check(row['slug'], result, 1, post)
    fragment = re.search(r'<div data-nry-reel-maintenance="v1"[^>]*>.*?</div>', result, re.S)
    if result.count('data-nry-reel-maintenance="v1"') != 1 or not fragment:
        raise RuntimeError('MAINT_NOTE_MISSING')
    note = fragment.group(0)
    if note.count('<a ') != 3 or result.find('Partnerské odkazy:', fragment.start()) >= result.find('<section data-nry-gear-categories="v1"', fragment.start()):
        raise RuntimeError('MAINT_DISCLOSURE_OR_LINK_COUNT')
    for expect in ('https://fish.shimano.com/en-GB/service/c/Reel-Maintenance.html', 'https://www.daiwa.com/scandinavia/service/faq/', 'https://na-ryby.eu/jak-vybrat-rybarsky-navijak-velikost-prevod-brzda-a-typy-navijaku/', 'Magsealed'):
        if expect not in note:
            raise RuntimeError('MAINT_NOTE_CONTENT')
    print('PASS maintenance note', post, flush=True)


def drag_check(preview):
    post=52057
    row=json.loads(get('%s/wp-json/wp/v2/posts/%d?_fields=id,slug,link,content,modified_gmt' % (SITE,post)))
    if row['id']!=post or row['slug']!='navod-na-spravne-nastaveni-brzdy-na-navijaku-na-ryby':
        raise RuntimeError('DRAG_IDENTITY')
    if row.get('modified_gmt')!='2026-10-16T11:38:11':
        if preview:
            raise RuntimeError('DRAG_SOURCE_DRIFT')
        print('SKIP drag source changed',post,flush=True)
        return
    pairs=json.loads(php('echo json_encode($c::drag_pairs());'))
    if preview:
        original=row['content']['rendered']
        result=php('echo $c::drag_fix(stream_get_contents(STDIN),$c::DRAG_SHA);',text=original)
        restored=result
        for before,after in reversed(pairs):
            if restored.count(after)!=1:
                raise RuntimeError('DRAG_REPLACEMENT_MISSING')
            restored=restored.replace(after,before,1)
        if restored!=original:
            raise RuntimeError('DRAG_SOURCE_RESTORE')
        result=php('echo $c::insert(stream_get_contents(STDIN),$c::pick(52057));',text=result)
        check(row['slug'],result,3)
    else:
        result=get(row['link'])
        check(row['slug'],result,3,post)
    if result.count('data-nry-drag-setting="v1"')!=1:
        raise RuntimeError('DRAG_MARKER')
    for before,after in pairs:
        if before in result:
            raise RuntimeError('DRAG_LEGACY_TEXT')
    for expect in ('1,5 až 2 kg', 'https://fish.shimano.com/en-AU/content/c/Articles/how-to/playing-fish.html', 'https://na-ryby.eu/pece-o-navijak-po-sezone-jak-ho-neznicit-spatnym-mazanim/', 'https://na-ryby.eu/jak-vybrat-rybarsky-navijak-velikost-prevod-brzda-a-typy-navijaku/'):
        if expect not in result:
            raise RuntimeError('DRAG_CONTENT')
    print('PASS drag corrections',post,flush=True)


def sonar_check(preview):
    post = 89500
    row = json.loads(get('%s/wp-json/wp/v2/posts/%d?_fields=id,slug,link,content,modified_gmt' % (SITE,post)))
    if row['id'] != post or row['slug'] != 'jak-funguje-echolot-a-sonar-zakladni-rozdily-a-prakticke-vyuziti':
        raise RuntimeError('SONAR_IDENTITY')
    if row.get('modified_gmt') != '2026-10-16T12:22:08':
        if preview:
            raise RuntimeError('SONAR_SOURCE_DRIFT')
        print('SKIP sonar source changed',post,flush=True)
        return
    pairs = json.loads(php('echo json_encode($c::sonar_pairs());'))
    if preview:
        original = row['content']['rendered']
        result = php('echo $c::sonar_fix(stream_get_contents(STDIN),$c::SONAR_SHA);', text=original)
        restored = result
        for before, after in reversed(pairs):
            if restored.count(after) != 1:
                raise RuntimeError('SONAR_REPLACEMENT_MISSING')
            restored = restored.replace(after,before,1)
        if restored != original:
            raise RuntimeError('SONAR_SOURCE_RESTORE')
    else:
        result = get(row['link'])
    if result.count('data-nry-sonar-basics="v1"') != 1 or result.count('data-nry-editorial-edit="sonar-echolot-pojmy-89500-v3"') != 1:
        raise RuntimeError('SONAR_MARKER')
    for before, after in pairs:
        if before in result:
            raise RuntimeError('SONAR_LEGACY_TEXT')
    note = re.search(r'<section data-nry-sonar-basics="v1"[^>]*>.*?</section>',result,re.S)
    if not note:
        raise RuntimeError('SONAR_NOTE')
    for expect in ('7,5 m', '1,76 m', 'https://oceanservice.noaa.gov/facts/sonar.html', 'https://deepersonar.com/cs-cz/pages/how-sonars-work', 'https://na-ryby.eu/deeper-pro-vs-pro-2-vs-chirp-2-ktery-se-vyplati/', 'https://na-ryby.eu/nejlepsi-echoloty-pro-lov-z-lodi-lowrance-vs-garmin-vs-humminbird/', 'partnerské nabídky'):
        if expect not in note.group(0):
            raise RuntimeError('SONAR_CONTENT')
    print('PASS sonar basics',post,flush=True)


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
        size_check(True)
        maint_check(True)
        drag_check(True)
        sonar_check(True)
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
    size_check(False)
    maint_check(False)
    drag_check(False)
    sonar_check(False)


if __name__ == '__main__':
    main('--preview' in sys.argv)
