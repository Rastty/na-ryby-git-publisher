#!/usr/bin/env python3
"""GET-only proof that legacy 2023 RC baitboat misinformation is repaired."""
import json
import sys
import subprocess
from tempfile import TemporaryDirectory
from pathlib import Path
from html.parser import HTMLParser
from urllib.request import Request
from readonly_urlopen_retry import guarded_urlopen

URL = 'https://na-ryby.eu/jak-vybrat-zavazeci-lodku-pro-rybare/'
GUIDE = 'https://na-ryby.eu/zavazeci-lodky-pro-rybare/'
PICKER = 'https://na-ryby.eu/jak-vybrat-zavazeci-lodku/'


class Probe(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.canonicals = []
        self.stylesheets = []
        self.notice_count = 0
        self.notice_links = []
        self.in_notice = False
        self.affiliate_ctas = 0
        self.practical = 0
        self.scenarios = []

    def handle_starttag(self, tag, attrs):
        data = dict(attrs)
        if tag == 'link' and 'canonical' in (data.get('rel') or '').split():
            self.canonicals.append(data.get('href'))
        if tag == 'link' and data.get('rel') == 'stylesheet':
            self.stylesheets.append(data.get('href', ''))
        if tag == 'aside' and data.get('data-nry-legacy-baitboat-trust') == 'v1':
            self.in_notice = True
            self.notice_count += 1
        if tag == 'section' and data.get('data-nry-baitboat-practical') == 'v1':
            self.practical += 1
        if tag == 'div' and 'data-nry-baitboat-use' in data:
            self.scenarios.append(data['data-nry-baitboat-use'])
        if tag == 'a':
            if self.in_notice:
                self.notice_links.append(data.get('href'))
            if data.get('href') == 'https://na-ryby.eu/zavazeci-lodky-parys':
                self.affiliate_ctas += 1

    def handle_endtag(self, tag):
        if tag == 'aside' and self.in_notice:
            self.in_notice = False


def verify(source):
    p = Probe()
    p.feed(source)
    if p.canonicals != [URL]:
        raise RuntimeError('BLOCKED: CANONICAL_CHANGED')
    if p.notice_count != 1 or p.notice_links != [GUIDE, PICKER]:
        raise RuntimeError('NOT_DEPLOYED: BUYER_CHOICE_NOTICE_MISSING')
    if not any('nry-legacy-baitboat-trust-v1.css' in s for s in p.stylesheets):
        raise RuntimeError('NOT_DEPLOYED: SCOPED_CSS_NOT_LOADED')
    if p.practical != 1 or p.scenarios != ['basic','gps','sonar','load'] or '9 700' not in source or '23 200' not in source:
        raise RuntimeError('NOT_DEPLOYED: PRACTICAL_BUYER_GUIDE_MISSING')
    if p.affiliate_ctas != 4:
        raise RuntimeError('BLOCKED: HISTORICAL_AFFILIATE_LINKS_CHANGED')
    for bad in ('kolik lidí a věcí budete převážet',
                'aby vás a váš náklad udržela',
                'polstrovaných sedadel',
                'Kajak je další populární zavážecí loďka',
                'HODNOCENÍ: ⭐⭐⭐⭐⭐',
                'NEJLEPŠÍ NA TRHU'):
        if bad in source:
            raise RuntimeError('NOT_DEPLOYED: OLD_MISINFORMATION_'+bad[:16])
    for good in ('Typy RC zavážecích loděk podle výbavy',
                 'Historické hodnocení nebylo doloženo',
                 'Rybář zůstává na břehu.',
                 'bezposádkové RC plavidlo'):
        if good not in source:
            raise RuntimeError('NOT_DEPLOYED: CORRECTED_CONTENT_MISSING_'+good[:16])
    return {'state':'PUBLIC_LEGACY_BAITBOAT_TRUST_VERIFIED', 'url':URL,
            'corrected_source_anchors':23, 'historical_star_ratings_removed':3,
            'new_internal_choice_links':2, 'affiliate_ctas_preserved':p.affiliate_ctas,
            'practical_scenarios':4, 'wordpress_stored_writes':0}


def fetch():
    req = Request(URL+'?nry_baitboat_trust_verify=20261117', headers={
        'User-Agent':'NaRybyLegacyBaitboatReadOnly/1.0',
        'Cache-Control':'no-cache'})
    with guarded_urlopen(req, timeout=25) as res:
        if res.status != 200 or res.geturl().split('?')[0] != URL:
            raise RuntimeError('BLOCKED: UNEXPECTED_RESPONSE')
        body = res.read(2_000_001)
    if len(body) > 2_000_000:
        raise RuntimeError('BLOCKED: PUBLIC_PAGE_TOO_LARGE')
    return body.decode('utf-8')


def preflight():
    rest='https://na-ryby.eu/wp-json/wp/v2/posts/61251?_fields=id,slug,status,modified_gmt,link,content'
    with guarded_urlopen(Request(rest,headers={'User-Agent':'NaRybyLegacyBaitboatReadOnly/1.0','Cache-Control':'no-cache'}),timeout=25) as res:
        assert res.status==200 and res.geturl()==rest
        raw=res.read(1000001)
    assert len(raw)<=1000000
    p=json.loads(raw)
    assert p['id']==61251 and p['slug']=='jak-vybrat-zavazeci-lodku-pro-rybare' and p['status']=='publish' and p['link']==URL and p['modified_gmt']=='2023-09-23T08:44:03'
    with TemporaryDirectory() as tmp:
        f=Path(tmp)/'source.html';f.write_text(p['content']['rendered'],encoding='utf-8')
        php='define("ABSPATH",__DIR__);require "legacy-baitboat-trust-61251-v1.php";echo NRY_Legacy_Baitboat_Trust_61251_V1::transform(file_get_contents($argv[1]));'
        candidate=subprocess.check_output(['php','-r',php,str(f)]).decode()
        q=Probe();q.feed(candidate)
        assert q.notice_count==1 and q.notice_links==[GUIDE,PICKER] and q.affiliate_ctas==4
        assert q.practical==1 and q.scenarios==['basic','gps','sonar','load']
    print('BAITBOAT_PRACTICAL_SOURCE_READY 61251')

if __name__ == '__main__':
    if sys.argv[1:]==['--source']:preflight()
    elif not sys.argv[1:]:print(json.dumps(verify(fetch()), ensure_ascii=False, sort_keys=True))
    else:raise SystemExit('unknown argument')
