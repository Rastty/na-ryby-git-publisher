#!/usr/bin/env python3
"""GET-only source guard and post-deploy readback for the boat load buyer tool.

Does not click affiliate links, write WordPress content, or emit analytics.
"""
import argparse
import hashlib
import json
import subprocess
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urlparse
from urllib.request import Request

from readonly_urlopen_retry import guarded_urlopen

SITE = 'https://na-ryby.eu'
URL = SITE + '/nejlepsi-nafukovaci-cluny-pro-rybare/'
REST = SITE + '/wp-json/wp/v2/posts/119598?_fields=id,slug,status,modified_gmt,link,content'
ANCHOR = '<h2 style="font-size: 30px; line-height: 1.3; margin: 36px 0 16px 0; color: #0f172a;">Nosnost: proč nestačí počítat jen lidi</h2>'
MARKER = 'data-nry-boat-load="v1"'
CJ = 'click-8287231-12347575'
SCRIPT_PATH = '/wp-content/plugins/na-ryby-git-publisher/assets/nry-boat-load-v1.js'
ASSET = Path(__file__).resolve().parents[1] / 'assets' / 'nry-boat-load-v1.js'


class Links(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.hrefs = []
        self.canonical = []
        self.scripts = []
        self.kayak_paths = []

    def handle_starttag(self, tag, attrs):
        data = dict(attrs)
        if tag == 'a':
            self.hrefs.append(data.get('href'))
            if data.get('data-nry-kayak-path'): self.kayak_paths.append((data['data-nry-kayak-path'],data.get('href')))
        if tag == 'link' and 'canonical' in (data.get('rel') or '').split():
            self.canonical.append(data.get('href'))
        if tag == 'script' and SCRIPT_PATH in (data.get('src') or ''):
            self.scripts.append(data.get('src'))


def fetch(url, size_limit):
    req = Request(url, headers={'User-Agent': 'NaRybyBoatLoadReadonly/1.0',
                                'Cache-Control': 'no-cache, no-store'})
    with guarded_urlopen(req, timeout=25) as response:
        if response.status != 200 or response.geturl() != url:
            raise RuntimeError('PUBLIC_RESPONSE_ORIGIN_OR_REDIRECT_DRIFT')
        data = response.read(size_limit + 1)
    if len(data) > size_limit:
        raise RuntimeError('PUBLIC_RESPONSE_TOO_LARGE')
    return data


def source():
    post = json.loads(fetch(REST, 900000).decode('utf-8'))
    if (post.get('id') != 119598 or post.get('slug') != 'nejlepsi-nafukovaci-cluny-pro-rybare'
            or post.get('status') != 'publish' or post.get('modified_gmt') != '2026-12-06T18:26:03'
            or post.get('link') != URL):
        raise RuntimeError('REST_SOURCE_IDENTITY_OR_DATE_DRIFT')
    html = post.get('content', {}).get('rendered')
    if (not isinstance(html, str) or len(html) < 18000 or html.count(ANCHOR) != 1
            or html.count(CJ) != 13 or 'Rychlý orientační výpočet zátěže' not in html
            or MARKER in html):
        raise RuntimeError('REST_SOURCE_OR_AFFILIATE_DRIFT')
    parsed = Links()
    parsed.feed(html)
    if len([href for href in parsed.hrefs if href and CJ in href]) != 13:
        raise RuntimeError('REST_CJ_HREF_COUNT_DRIFT')
    return parsed.hrefs


def public(rest_hrefs, deployed):
    page = fetch(URL, 2000000).decode('utf-8')
    parsed = Links()
    parsed.feed(page)
    # Non-buyer shared layout links can differ. Only compare original CJ hrefs.
    cj_rest = [href for href in rest_hrefs if href and CJ in href]
    cj_public = [href for href in parsed.hrefs if href and CJ in href]
    if parsed.canonical != [URL] or cj_public != cj_rest:
        raise RuntimeError('CANONICAL_OR_EXISTING_CJ_LINK_DRIFT')
    if deployed:
        if page.count(MARKER) != 1 or len(parsed.scripts) != 1 or page.find(MARKER) <= page.find(ANCHOR):
            raise RuntimeError('BOAT_TOOL_MISSING_OR_WRONG_POSITION')
        asset_url = parsed.scripts[0]
        target = urlparse(asset_url)
        if (target.scheme != 'https' or target.netloc != 'na-ryby.eu'
                or target.path != SCRIPT_PATH or target.query != 'ver=1.1.0'):
            raise RuntimeError('JS_URL_OR_VERSION_DRIFT')
        if hashlib.sha256(fetch(asset_url, 50000)).digest() != hashlib.sha256(ASSET.read_bytes()).digest():
            raise RuntimeError('JS_SERVING_DIFFERENT_BYTES')
    elif page.count(MARKER) > 1 or len(parsed.scripts) > 1:
        raise RuntimeError('DUPLICATE_TOOL_FOUND')
    return {'state': 'BOAT_LOAD_TOOL_PUBLIC_VERIFIED' if deployed else 'BOAT_LOAD_SOURCE_PREFLIGHT_READY',
            'post_id': 119598, 'existing_CJ_hrefs_untouched': len(cj_rest),
            'tool_live': deployed, 'wordpress_writes': 0, 'merchant_requests': 0,
            'synthetic_clicks': 0}


def kayak_source(page):
    """Before release: prove the reviewed panel applies to today's article.

    Returns the marker count the public page may have now, 0 or 1. An old pin
    switches the panel off, so requiring it live would block its own repair.
    """
    marker='data-nry-kayak-buyer-trust="119602-v1"'
    if page.count(marker)==1:
        return 1
    post=json.loads(fetch(SITE+'/wp-json/wp/v2/posts/119602?_fields=content',900000).decode('utf-8'))
    code=('define("ABSPATH",__DIR__);require "kayak-buyer-trust-119602-v1.php";'
          'echo NRY_Kayak_Buyer_Trust_119602_V1::candidate(stream_get_contents(STDIN));')
    result=subprocess.run(['php','-r',code],input=post['content']['rendered'].encode('utf-8'),
                          stdout=subprocess.PIPE,check=True,cwd=ASSET.parents[1]).stdout.decode('utf-8')
    if result.count(marker)!=1:
        raise RuntimeError('KAYAK_PANEL_DOES_NOT_APPLY')
    return 0


def kayak(deployed):
    url=SITE+'/rybarsky-kajak-pro-koho-dava-smysl-a-jak-vybrat/'
    page=fetch(url,2000000).decode('utf-8')
    parsed=Links();parsed.feed(page)
    if parsed.canonical!=[url] or page.count('data-nry-kayak-buyer-trust="119602-v1"')!=(1 if deployed else kayak_source(page)):
        raise RuntimeError('KAYAK_SOURCE_PANEL_DRIFT')
    if parsed.hrefs.count(SITE+'/echolot-na-kajak-a-belly-boat-jak-vybrat-kompaktni-sonar/')!=1:
        raise RuntimeError('KAYAK_ORIGINAL_GUIDE_DRIFT')
    if deployed:
        expected=SITE+SCRIPT_PATH+'?ver=1.1.0'
        if page.count('data-nry-kayak-load="v1"')!=1 or page.count('data-nry-boat-load-form="v1" hidden')!=1 or page.count('data-nry-boat-load-result="v1"')!=1 or parsed.scripts!=[expected]:
            raise RuntimeError('KAYAK_SHARED_PAYLOAD_MISSING')
        routes=[('sonar',SITE+'/echolot-na-kajak-a-belly-boat-jak-vybrat-kompaktni-sonar/'),('boat',SITE+'/nejlepsi-nafukovaci-cluny-pro-rybare/'),('motor',SITE+'/nejlepsi-lodni-elektromotory-pro-rybare/'),('energy',SITE+'/powerbanka-nebo-solarni-panel-na-ryby/')]
        if parsed.kayak_paths!=routes or page.count('data-nry-kayak-choices="v1"')!=1:
            raise RuntimeError('KAYAK_PURCHASE_ROUTES_DRIFT')
        if fetch(expected,50000)!=ASSET.read_bytes():raise RuntimeError('KAYAK_ASSET_DRIFT')
        for field in ('capacity','people','motor','battery','gear','other'):
            if page.count('<input name="'+field+'"')!=1:raise RuntimeError('KAYAK_FIELD_DRIFT '+field)
    return {'state':'KAYAK_SHARED_PAYLOAD_PUBLIC_VERIFIED' if deployed else 'KAYAK_SOURCE_PREFLIGHT_READY','post_id':119602,'tool_live':deployed,'reviewed_purchase_routes':len(parsed.kayak_paths),'wordpress_writes':0,'merchant_requests':0,'synthetic_clicks':0}


if __name__ == '__main__':
    args = argparse.ArgumentParser()
    args.add_argument('--public', action='store_true', help='Require installed public PHP and exact JS bytes')
    parsed = args.parse_args()
    print(json.dumps(public(source(), parsed.public), sort_keys=True))
    print(json.dumps(kayak(parsed.public),sort_keys=True))
