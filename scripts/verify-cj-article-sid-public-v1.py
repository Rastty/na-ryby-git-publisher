#!/usr/bin/env python3
"""GET-only public check of render-time CJ article SIDs. Never opens CJ links."""
import html as htmllib
import json
from html.parser import HTMLParser
from pathlib import Path
import re
import subprocess
import sys
import time
import urllib.request
from urllib.parse import parse_qs, urlsplit

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from scripts.readonly_urlopen_retry import guarded_urlopen

SITE = 'https://na-ryby.eu'
TAGGED = (119746, 119743, 119731)
FROZEN = (38064, 42671)
# Their stored text still links straight to the shop; the page must not.
CONVERTED = (118481, 118475, 118553, 118435, 118467)
BARE = re.compile(r'<a\s[^>]*href=["\']https?://(?:www\.)?chytapust\.cz', re.I)
HOSTS = re.compile(r'(?:www\.)?(?:jdoqocy\.com|tkqlhce\.com|kqzyfj\.com|anrdoezrs\.net|dpbolvw\.net)')
PATH = re.compile(r'/click-8287231-[0-9]{4,20}')

WRONG_AD = re.compile(r'/click-(?:8287231-12923227|7745769-12347575(?:-\d+)?)\?(?:sid=[^&"]*&(?:amp;|#0?38;)?)?'
                      r'url=https?(?:://|%3A%2F%2F)(?:www\.)?chytapust\.cz', re.I)


class Links(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.hrefs = []

    def handle_starttag(self, tag, attrs):
        href = dict(attrs).get('href') if tag == 'a' else None
        if href:
            url = urlsplit(href)
            if HOSTS.fullmatch(url.hostname or '') and PATH.fullmatch(url.path):
                self.hrefs.append(href)


def sids(source):
    page = Links()
    page.feed(source)
    return [parse_qs(urlsplit(href).query).get('sid', []) for href in page.hrefs]


def check(post_id, source, tagged):
    found = sids(source)
    own = ['nr-%d' % post_id]
    if tagged:
        if not found or any(len(values) != 1 for values in found) or own not in found:
            raise RuntimeError('SID_MISSING_%d' % post_id)
    elif own in found:
        raise RuntimeError('FROZEN_POST_CHANGED_%d' % post_id)
    return len(found)


def check_product(post_id, source):
    count = check(post_id, source, True)
    if WRONG_AD.search(source):
        raise RuntimeError('WRONG_AD_ON_PRODUCT_%d' % post_id)
    return count


def check_converted(post_id, source):
    # The theme prints one own CJ link outside the article; the module does not name that one.
    count = sids(source).count(['nr-%d' % post_id])
    if not count:
        raise RuntimeError('SID_MISSING_%d' % post_id)
    if BARE.search(source):
        raise RuntimeError('BARE_SHOP_LINK_%d' % post_id)
    return count


def get(url):
    request = urllib.request.Request(url, headers={
        'Cache-Control': 'no-cache', 'User-Agent': 'NaRybyCjSidReadback/1.0'})
    with guarded_urlopen(request, timeout=30) as response:
        return response.read(3_000_000).decode('utf-8', 'replace')


def selftest():
    link = '<a href="https://www.tkqlhce.com/click-8287231-1234?%surl=https%%3A%%2F%%2Fx.cz">x</a>'
    good, bare = link % 'sid=nr-7&amp;', link % ''
    assert check(7, good, True) == 1 and check(7, bare, False) == 1
    assert check(7, good + link % 'sid=other&amp;', True) == 2
    for source, tagged in ((bare, True), ('', True), (good + bare, True), (good, False)):
        try:
            check(7, source, tagged)
        except RuntimeError:
            continue
        raise AssertionError('UNSAFE_PAGE_ACCEPTED')
    shop = '<a href="https://www.dpbolvw.net/click-%s?url=https://www.chytapust.cz/a">x</a>'
    assert check_product(7, good) == 1
    for pair in ('8287231-12923227', '7745769-12347575', '7745769-12347575-1442911256000'):
        try:
            check_product(7, good + shop % pair)
        except RuntimeError:
            continue
        raise AssertionError('WRONG_AD_ACCEPTED')
    assert check_converted(7, good) == 1 and check_converted(7, good + bare) == 1
    try:
        check_converted(7, good + '<a class="b" href="https://www.chytapust.cz/a">x</a>')
    except RuntimeError:
        pass
    else:
        raise AssertionError('BARE_LINK_ACCEPTED')
    print('PASS offline selftest')


def read_until_ready(link, passes):
    for attempt in range(3):
        try:
            return passes(get(htmllib.unescape(link) + '?nry_sid_check=%d' % time.time()))
        except RuntimeError:
            if attempt == 2:
                raise
            time.sleep(5)


def product_samples():
    """Stored product text is unchanged, so REST still shows which ones need repair."""
    wanted = {'Parys link': re.compile(r'click-8287231-12923227\?url=https?://(?:www\.)?parys\.cz'),
              'wrong ad': re.compile(r'click-8287231-12923227\?url=https?://(?:www\.)?chytapust\.cz'),
              'other property': re.compile(r'click-7745769-12347575(?:-\d+)?\?url=https?(?:://|%3A%2F%2F)(?:www\.)?chytapust\.cz')}
    found = {}
    for offset in range(0, 27500, 1100):
        rows = json.loads(get('%s/wp-json/wp/v2/product?per_page=5&offset=%d&_fields=id,link,content' % (SITE, offset)))
        for row in rows:
            for name, pattern in wanted.items():
                if name not in found and pattern.search(row['content']['rendered']):
                    found[name] = (row['id'], row['link'])
        if len(found) == len(wanted):
            return found
        time.sleep(1)
    raise RuntimeError('PRODUCT_SAMPLES_MISSING_%s' % sorted(set(wanted) - set(found)))


def preview():
    """Before a release: run the module on the live pages locally. GET only, nothing is written."""
    stub = ("define('ABSPATH','x');function add_action(){}require 'cj-article-sid-v1.php';"
            "$h=stream_get_contents(STDIN);$i=(int)$argv[1];"
            "echo NRY_CJ_Article_SID_V1::tag(NRY_CJ_Article_SID_V1::track($h,$i),$i);")
    for post_id in CONVERTED:
        link = json.loads(get('%s/wp-json/wp/v2/posts/%d?_fields=link' % (SITE, post_id)))['link']
        source = get(link + '?nry_sid_check=%d' % time.time())
        result = subprocess.run(['php', '-r', stub, '--', str(post_id)], input=source, text=True,
                                capture_output=True, check=True, cwd=Path(__file__).resolve().parents[1]).stdout
        own = check_converted(post_id, result)
        if source.count('<a ') != result.count('<a '):
            raise RuntimeError('LINK_COUNT_CHANGED_%d' % post_id)
        print('PREVIEW', post_id, 'bare links before:', len(BARE.findall(source)), 'own CJ links after:', own, flush=True)


def main():
    for post_id in TAGGED + FROZEN:
        link = json.loads(get('%s/wp-json/wp/v2/posts/%d?_fields=link' % (SITE, post_id)))['link']
        count = read_until_ready(link, lambda source: check(post_id, source, post_id in TAGGED))
        print('PASS', post_id, 'own CJ links:', count)
    for post_id in CONVERTED:
        link = json.loads(get('%s/wp-json/wp/v2/posts/%d?_fields=link' % (SITE, post_id)))['link']
        print('PASS converted', post_id, 'own CJ links:', read_until_ready(link, lambda source: check_converted(post_id, source)))
    for name, (post_id, link) in product_samples().items():
        print('PRODUCT', name, post_id, flush=True)
        count = read_until_ready(link, lambda source: check_product(post_id, source))
        print('PASS product', post_id, 'own CJ links:', count)


if __name__ == '__main__':
    selftest() if '--selftest' in sys.argv else preview() if '--preview' in sys.argv else main()
