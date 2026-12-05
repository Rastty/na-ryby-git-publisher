#!/usr/bin/env python3
"""GET-only evidence for two archived gift articles and eight first-party paths.

No WordPress writes, merchant requests, synthetic clicks or GA4 events.
"""
import argparse
import hashlib
import html
import json
import os
import re
from collections import Counter
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urlsplit
from urllib.request import Request

from readonly_urlopen_retry import guarded_urlopen

ORIGIN = 'https://na-ryby.eu'
PAGES = {
    46852: ('nejlepsi-darky-pro-rybare-tipy-na-nadcasove-a-prakticke-prezentace',
            '2023-05-13T16:02:20', 'Nejlepší dárky pro rybáře'),
    35630: ('novinky-pro-rybare-nejzajimavejsi-vanocni-darky-na-trhu',
            '2023-04-06T00:40:35', 'Nejzajímavější vánoční dárky'),
}
ROUTES = {
    'advisor': '/vanocni-darky-pro-rybare-mate-nejake-napady/',
    'night': '/celovky-pro-rybare-porovnani-cen-a-vykonu/',
    'spinning': '/nejlepsi-privlacove-pruty-do-3-000-kc/',
    'feeder': '/nejlepsi-method-feeder-pruty-do-3-500-kc/',
    'camp': '/nejlepsi-rybarske-bivaky-do-10-000-kc/',
    'carp': '/nejlepsi-kaprove-pruty-do-3-000-kc-srovnani-a-vyber/',
    'bedchair': '/rybarska-lehatka-kompletni-pruvodce-vyberem-pro-rybare/',
    'sonar': '/jak-vybrat-echolot-pro-rybareni-kompletni-pruvodce/',
}
ASSETS = {
    'js': ('/wp-content/plugins/na-ryby-git-publisher/assets/nry-gift-buyer-v1.js',
           Path(__file__).resolve().parents[1] / 'assets/nry-gift-buyer-v1.js'),
    'css': ('/wp-content/plugins/na-ryby-git-publisher/assets/nry-gift-buyer-v1.css',
            Path(__file__).resolve().parents[1] / 'assets/nry-gift-buyer-v1.css'),
}


def fetch(url, maximum=1000000):
    request = Request(url, headers={'User-Agent': 'NaRybyGiftBuyerProof/1.0',
                                    'Cache-Control': 'no-cache, no-store'})
    with guarded_urlopen(request, timeout=25) as response:
        if response.status != 200 or response.geturl() != url:
            raise RuntimeError('UNEXPECTED_REDIRECT_OR_STATUS')
        data = response.read(maximum+1)
    if len(data)>maximum:
        raise RuntimeError('RESPONSE_TOO_LARGE')
    return data


class Document(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.canonical=[];self.links=[];self.panel=False;self.panel_count=0
        self.panel_links=[];self.styles=[];self.scripts=[];self.source=''

    def handle_starttag(self, tag, attrs):
        a=dict(attrs)
        if tag=='link' and 'canonical' in (a.get('rel') or '').split():
            self.canonical.append(a.get('href'))
        if tag=='link' and a.get('rel')=='stylesheet' and ASSETS['css'][0] in (a.get('href') or ''):
            self.styles.append(a['href'])
        if tag=='script' and ASSETS['js'][0] in (a.get('src') or ''):
            self.scripts.append(a['src'])
        if tag=='nav' and a.get('data-nry-gift-buyer')=='v1':
            self.panel_count+=1;self.panel=True
        if tag=='a' and a.get('href'):
            self.links.append(a['href'])
            if self.panel:self.panel_links.append((a.get('data-nry-gift-path'),a['href']))

    def handle_endtag(self,tag):
        if tag=='nav' and self.panel:self.panel=False


def parse(raw):
    p=Document();p.feed(raw.decode('utf-8'));return p


def canonical_asset(links,path):
    expected=ORIGIN+path+'?ver=1.2.0'
    if links != [expected]:
        raise RuntimeError('WRONG_ASSET_VERSION_OR_DUPLICATED_'+path)


def article_anchor_fragment(content, anchor):
    """Find original article copy, not identical SEO title/meta or related cards.

    WordPress repeats the article title in its <head>, header and breadcrumbs;
    locating the bare phrase in the full HTML creates a false ordering failure.
    The preserved source supplies an exact paragraph/heading to compare instead.
    """
    pattern = re.compile(r'<(?P<tag>p|h[2-6])\b[^>]*>[^<]{0,500}</(?P=tag)>', re.I)
    for match in pattern.finditer(content):
        if anchor in html.unescape(match.group(0)):
            return match.group(0).encode('utf-8')
    raise RuntimeError('SOURCE_ARTICLE_ANCHOR_ELEMENT_NOT_FOUND')


def check(public, fresh_readback=False, predecessor=False):
    results={}
    fresh_only=[]
    predecessor_extras={}
    for id,(slug,modified,anchor) in PAGES.items():
        url=ORIGIN+'/'+slug+'/'
        rest=ORIGIN+f'/wp-json/wp/v2/posts/{id}?_fields=id,slug,status,modified_gmt,link,content'
        data=json.loads(fetch(rest,650000))
        if (data.get('id')!=id or data.get('slug')!=slug or data.get('status')!='publish'
                or data.get('modified_gmt')!=modified or data.get('link')!=url):
            raise RuntimeError('GIFT_POST_IDENTITY_DRIFT_'+str(id))
        content=data.get('content',{}).get('rendered','')
        if not isinstance(content,str) or len(content)<5000 or anchor not in content:
            raise RuntimeError('GIFT_POST_SOURCE_DRIFT_'+str(id))
        source=parse(content.encode())
        live_bytes=fetch(url,1700000)
        live=parse(live_bytes)
        expected=[(key,ORIGIN+path) for key,path in ROUTES.items()]
        def exact_or_predecessor(doc):
            tagged=[(key,href) for key,href in doc.panel_links if key is not None]
            extra=[href for key,href in doc.panel_links if key is None]
            if tagged!=expected:
                return False
            if not extra:
                return True
            if not predecessor or len(extra)>20:
                return False
            # Recovery only: exact tagged CTAs were confirmed on the deployed
            # predecessor; allow only the observed non-commercial autolink types.
            # Final release proof still rejects every untagged link.
            for href in extra:
                u=urlsplit(href)
                if u.scheme!='https' or u.query or u.fragment or u.username or u.password or u.port:
                    return False
                owned=u.netloc=='na-ryby.eu' and u.path in (
                    '/nejlepsi-rybarske-lehatko-jak-vybrat-nejlepsi-lehatko-pro-rybare/',
                    '/jak-vybrat-nejlepsi-rybarsky-echolot-na-lod-vybirame-sonar-pro-rybare/')
                dictionary=u.netloc in ('cs.wiktionary.org','en.wikipedia.org') and u.path.startswith('/wiki/') and len(u.path)>6
                if not (owned or dictionary):
                    return False
            return True
        if public and (live.panel_count!=1 or not exact_or_predecessor(live) or live.styles!=[ORIGIN+ASSETS['css'][0]+'?ver=1.2.0'] or live.scripts!=[ORIGIN+ASSETS['js'][0]+'?ver=1.2.0']):
            def diagnostic(doc, label):
                print(json.dumps({'post':id,'readback':label,'panel_count':doc.panel_count,'observed_roles':[key if key in ROUTES else 'unknown' for key,_ in doc.panel_links], 'exact_routes':doc.panel_links==expected,'style_version':[urlsplit(x).query for x in doc.styles],'script_version':[urlsplit(x).query for x in doc.scripts]},ensure_ascii=False),flush=True)
            diagnostic(live,'canonical')
            # Sanitize the public mismatch: never emit query values or credentials.
            details=[]
            for key,href in live.panel_links:
                u=urlsplit(href)
                details.append({'role':key if key in ROUTES else 'untagged',
                    'host':u.hostname,'path':u.path if u.hostname=='na-ryby.eu' else None,
                    'query_present':bool(u.query),'fragment_present':bool(u.fragment),
                    'exact_expected':key in ROUTES and href==ORIGIN+ROUTES[key]})
            print(json.dumps({'post':id,'canonical_link_details':details},ensure_ascii=False),flush=True)
            if fresh_readback and not predecessor:
                nonce=os.environ.get('GITHUB_RUN_ID','')+'-'+os.environ.get('GITHUB_RUN_ATTEMPT','')
                if not re.fullmatch(r'[0-9]+-[0-9]+',nonce):
                    raise RuntimeError('FRESH_READBACK_REQUIRES_CI_NONCE')
                live_bytes=fetch(url+'?nry_gift_release_proof='+nonce,1700000)
                live=parse(live_bytes)
                diagnostic(live,'fresh')
                fresh_only.append(id)
        if live.canonical!=[url]:
            raise RuntimeError('GIFT_CANONICAL_DRIFT_'+str(id))
        if not (Counter(source.links) <= Counter(live.links)):
            raise RuntimeError('HISTORIC_GIFT_HREF_MISSING_'+str(id))
        if public:
            if live.panel_count!=1:
                raise RuntimeError('GIFT_NAV_NOT_PUBLIC_'+str(id))
            expected=[(key,ORIGIN+path) for key,path in ROUTES.items()]
            if not exact_or_predecessor(live):
                raise RuntimeError('GIFT_ROUTE_DRIFT_'+str(id))
            extra=[urlsplit(href).path for key,href in live.panel_links if key is None]
            if extra:
                predecessor_extras[str(id)]=extra
                print(json.dumps({'post':id,'exact_tagged_routes':len(ROUTES),'additional_reviewed_noncommercial_links':extra},ensure_ascii=False),flush=True)
            if live_bytes.count(b'class="nry-gift-buyer__budget"')!=1 or 'Než dárek objednáte'.encode() not in live_bytes:
                raise RuntimeError('GIFT_DECISION_CONTENT_MISSING_'+str(id))
            canonical_asset(live.styles,ASSETS['css'][0])
            canonical_asset(live.scripts,ASSETS['js'][0])
            marker=live_bytes.find(b'data-nry-gift-buyer="v1"')
            original=live_bytes.find(article_anchor_fragment(content,anchor))
            if marker<0 or original<0 or marker>original:
                raise RuntimeError('GIFT_PANEL_NOT_BEFORE_ARCHIVED_TEXT_'+str(id))
        elif live.panel_count>1:
            raise RuntimeError('GIFT_PANEL_ALREADY_DUPLICATED_'+str(id))
        results[str(id)]={'source_hrefs':len(source.links),'gift_paths':len(ROUTES) if public else None}
    if public:
        for path,file in ASSETS.values():
            served=fetch(ORIGIN+path+'?ver=1.2.0',50000)
            if hashlib.sha256(served).digest()!=hashlib.sha256(file.read_bytes()).digest():
                raise RuntimeError('GIFT_ASSET_BYTES_DRIFT_'+path)
    # Read only the eight first-party destinations once. These are no prices or stock evidence.
    route_ok=[]
    for route in ROUTES.values():
        url=ORIGIN+route
        raw=fetch(url,1600000)
        doc=parse(raw)
        if route==ROUTES['advisor'] and (raw.count(b'data-nry-gift-guide="45602-v1"')!=1 or 'Interaktivní dárkový poradce'.encode() not in raw):
            raise RuntimeError('GIFT_ADVISOR_NOT_LIVE')
        if doc.canonical != [url]:
            raise RuntimeError('GIFT_DESTINATION_CANONICAL_DRIFT_'+route)
        route_ok.append(route)
    return {'state':('GIFT_BUYER_ROUTES_FRESH_PUBLIC_VERIFIED_CANONICAL_STALE' if fresh_only else 'GIFT_BUYER_TAGGED_ROUTES_PUBLIC_VERIFIED_EXTRA_NONCOMMERCIAL_LINKS' if predecessor_extras else 'GIFT_BUYER_ROUTES_PUBLIC_VERIFIED') if public else 'GIFT_BUYER_SOURCE_READY',
            'canonical_pages_confirmed':len(PAGES)-len(fresh_only) if public else None,'fresh_only_post_ids':fresh_only,'predecessor_extra_noncommercial_paths':predecessor_extras,
            'posts':results,'routes_http200_canonical':len(route_ok),'wordpress_writes':0,
            'merchant_requests':0,'synthetic_clicks':0,'real_ga4_clicks_observed':None,
            'commission_proven':False}


if __name__=='__main__':
    parser=argparse.ArgumentParser()
    parser.add_argument('--public',action='store_true')
    parser.add_argument('--fresh-readback',action='store_true',help='If exact canonical response differs, also verify a unique anonymous public GET; report canonical drift separately.')
    parser.add_argument('--predecessor-allow-internal-autolinks',action='store_true',help='Only for exact already deployed predecessor; verify all eight tagged links and allow only the observed noncommercial autolink types, separately reported. Never use for final release proof.')
    args=parser.parse_args()
    if args.predecessor_allow_internal_autolinks and not args.public: parser.error('predecessor flag requires --public')
    print(json.dumps(check(args.public,args.fresh_readback,args.predecessor_allow_internal_autolinks),ensure_ascii=False,sort_keys=True))
