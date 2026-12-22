#!/usr/bin/env python3
"""GET-only public check of render-time CJ article SIDs. Never opens CJ links."""
import html as htmllib
import json
from html.parser import HTMLParser
from pathlib import Path
import re
import sys
import time
import urllib.request
from urllib.parse import parse_qs, urlsplit

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from scripts.readonly_urlopen_retry import guarded_urlopen

SITE = 'https://na-ryby.eu'
TAGGED = (119746, 119743, 119731)
FROZEN = (38064, 42671)
HOSTS = re.compile(r'(?:www\.)?(?:jdoqocy\.com|tkqlhce\.com|kqzyfj\.com|anrdoezrs\.net|dpbolvw\.net)')
PATH = re.compile(r'/click-8287231-[0-9]{4,20}')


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
    print('PASS offline selftest')


def main():
    for post_id in TAGGED + FROZEN:
        link = json.loads(get('%s/wp-json/wp/v2/posts/%d?_fields=link' % (SITE, post_id)))['link']
        for attempt in range(3):
            try:
                count = check(post_id, get(htmllib.unescape(link) + '?nry_sid_check=%d' % time.time()),
                              post_id in TAGGED)
                break
            except RuntimeError:
                if attempt == 2:
                    raise
                time.sleep(5)
        print('PASS', post_id, 'own CJ links:', count)


if __name__ == '__main__':
    selftest() if '--selftest' in sys.argv else main()
