#!/usr/bin/env python3
"""Independent GET-only proof of four source-pinned product-copy corrections."""
import argparse
import json
from pathlib import Path
from html.parser import HTMLParser
from urllib.request import Request
from urllib.parse import urlsplit

from readonly_urlopen_retry import guarded_urlopen

PAGES = {
    'trakker-prepravni-vozik-x-trail-t1-barrow-recenze': {
        'old': ['přívěsný vozík.'],
        'new': ['přepravní rybářský vozík.', '9,4 kg'],
        'merchant': 'Trakker-Prepravni-vozik-X-Trail-T1-Barrow',
    },
    'mivardi-prepravni-vozik-executive-recenze': {
        'old': ['Maximální nosnost vozíku dosahuje až 150 kg'],
        'new': ['nosnost 120 kg', '13,5 kg'],
        'merchant': 'Mivardi-Prepravni-vozik-Executive',
    },
    'mivardi-transportni-vozik-premium-recenze': {
        'old': ['Nošenost Mivardi Transportního vozíku Premium je až 100 kg',
                'Díky své nosnosti až 100 kg'],
        'new': ['nosnost 120 kg', '11,5 kg'],
        'merchant': 'Mivardi-Transportni-vozik-Premium',
    },
    'delphin-vozik-moove-recenze': {
        'old': ['prostředek pro pohodlné přepravování dětí',
                'Maximální nosnost vozíku Moove je 150 kg',
                'www.uswebsite.com/relevantpost', 'odnímatelným sedadlem pro děti'],
        'new': ['nosnost 25 kg', 'nikoli osob nebo dětí'],
        'merchant': 'Delphin-Vozik-Moove',
    },
}


class Probe(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.canonicals = []
        self.style = False
        self.styles = []
        self.models = []
        self.current = []
        self.comparison = 0
        self.load=0
        self.notes=0
        self.limits=[]
        self.scripts=[]
        self.markers = 0
        self.panel_links = []
        self.panel = False
        self.merchant_hrefs = []

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'link' and 'canonical' in (attrs.get('rel') or '').split():
            self.canonicals.append(attrs.get('href'))
        if tag == 'link' and attrs.get('rel') == 'stylesheet':
            self.style |= 'nry-barrow-buyer-v1.css' in attrs.get('href', '')
            if 'nry-barrow-buyer-v1.css' in attrs.get('href',''): self.styles.append(attrs['href'])
        if attrs.get('data-nry-barrow-comparison')=='v1': self.comparison+=1
        if attrs.get('data-nry-barrow-load')=='v1' and 'hidden' in attrs: self.load+=1
        if 'data-nry-barrow-match' in attrs and 'hidden' in attrs: self.notes+=1
        if tag=='script' and 'nry-barrow-load-v1.js' in (attrs.get('src') or ''): self.scripts.append(attrs['src'])
        if tag=='li' and 'data-nry-barrow-model' in attrs:
            self.models.append(attrs['data-nry-barrow-model'])
            self.limits.append(attrs.get('data-nry-barrow-limit'))
            if 'nry-barrow-buyer__current' in attrs.get('class','').split(): self.current.append(attrs['data-nry-barrow-model'])
        if tag == 'aside' and attrs.get('data-nry-barrow-buyer') == 'v1':
            self.markers += 1
            self.panel = True
        if tag == 'a':
            href = attrs.get('href') or ''
            if self.panel:
                self.panel_links.append(href)
            if ('www.tkqlhce.com/click-' in href or 'www.dpbolvw.net/click-' in href):
                self.merchant_hrefs.append(href)

    def handle_endtag(self, tag):
        if tag == 'aside':
            self.panel = False


def verify(slug, source, strict=False):
    url = f'https://na-ryby.eu/produkt/{slug}/'
    p = Probe()
    p.feed(source)
    if p.canonicals != [url]:
        raise RuntimeError(f'BLOCKED_CANONICAL_DRIFT {slug} {p.canonicals}')
    if p.markers != 1 or not p.style:
        raise RuntimeError(f'NOT_DEPLOYED_PANEL_OR_STYLES {slug}')
    expected = [f'https://na-ryby.eu/produkt/{other}/' for other in PAGES if other != slug]
    if strict:
        valid=p.panel_links==expected
    else:
        # Legacy panel is subject to WordPress glossary autolinks. Only
        # exact internal comparison links and untracked dictionary entries.
        extra=[href for href in p.panel_links if href not in expected]
        def glossary(href):
            u=urlsplit(href)
            return (u.scheme=='https' and u.netloc=='cs.wiktionary.org' and
                    u.path.startswith('/wiki/') and not u.query and not u.fragment)
        valid=([href for href in p.panel_links if href in expected]==expected and
               len(extra)<=5 and all(glossary(href) for href in extra))
    if not valid:
        raise RuntimeError(f'BLOCKED_CROSS_LINK_DRIFT {slug}: {p.panel_links}')
    if not any(PAGES[slug]['merchant'] in href for href in p.merchant_hrefs):
        raise RuntimeError(f'BLOCKED_ORIGINAL_MERCHANT_LINK_MISSING {slug}')
    for removed in PAGES[slug]['old']:
        if removed in source:
            raise RuntimeError(f'STALE_FALSE_CLAIM {slug}: {removed}')
    for added in PAGES[slug]['new']:
        if added not in source:
            raise RuntimeError(f'CORRECTION_NOT_VISIBLE {slug}: {added}')
    for concept in ('šířku nejužšího průchodu', 'počet kol', 'redakce vozík netestovala'):
        if concept not in source:
            raise RuntimeError(f'BUYER_GUIDANCE_NOT_VISIBLE {slug}: {concept}')
    if strict:
        models=['115565','114330','107077','97537']
        if p.comparison!=1 or p.models!=models or p.current!=[models[list(PAGES).index(slug)]] or p.styles!=['https://na-ryby.eu/wp-content/plugins/na-ryby-git-publisher/assets/nry-barrow-buyer-v1.css?ver=1.2.0'] or 'Jak zjistit potřebnou nosnost a rozměry' not in source or p.load!=1 or p.notes!=4 or p.limits!=['','120','120','25'] or p.scripts!=['https://na-ryby.eu/wp-content/plugins/na-ryby-git-publisher/assets/nry-barrow-load-v1.js?ver=1.0.0']:
            raise RuntimeError('BARROW_COMPARISON_DRIFT '+slug)
    return dict(url=url, result='PUBLIC_BARROW_COMPARISON_VERIFIED' if strict else 'PUBLIC_BARROW_BUYER_TRUST_VERIFIED', models=len(p.models),
                panel_count=p.markers, linked_comparisons=len(p.panel_links),
                tracked_merchant_links=len(p.merchant_hrefs), stored_wp_writes=0)


def fetch(slug):
    url=f'https://na-ryby.eu/produkt/{slug}/'
    request=Request(url,
                    headers={'User-Agent': 'NaRybyPublicBarrowAudit/1.0',
                             'Cache-Control': 'no-cache'})
    with guarded_urlopen(request, timeout=25) as response:
        if response.status != 200 or response.geturl().split('?')[0] != url:
            raise RuntimeError('BLOCKED_RESPONSE_OR_REDIRECT '+slug)
        body=response.read(1_000_001)
    if len(body)>1_000_000:
        raise RuntimeError('BLOCKED_OVERSIZE_HTML '+slug)
    return body.decode('utf-8')


if __name__ == '__main__':
    parser=argparse.ArgumentParser();parser.add_argument('--comparison',action='store_true');args=parser.parse_args()
    for slug in PAGES:
        print(json.dumps(verify(slug,fetch(slug),args.comparison),ensure_ascii=False))
    if args.comparison:
        url='https://na-ryby.eu/wp-content/plugins/na-ryby-git-publisher/assets/nry-barrow-buyer-v1.css?ver=1.2.0'
        with guarded_urlopen(Request(url,headers={'User-Agent':'NaRybyPublicBarrowAudit/1.0'}),timeout=25) as response:
            if response.status!=200 or response.geturl()!=url: raise RuntimeError('CSS_RESPONSE_DRIFT')
            data=response.read(50001)
        if data!=(Path(__file__).resolve().parents[1]/'assets/nry-barrow-buyer-v1.css').read_bytes(): raise RuntimeError('CSS_BYTES_DRIFT')
        url='https://na-ryby.eu/wp-content/plugins/na-ryby-git-publisher/assets/nry-barrow-load-v1.js?ver=1.0.0'
        with guarded_urlopen(Request(url,headers={'User-Agent':'NaRybyPublicBarrowAudit/1.0'}),timeout=25) as response:
            if response.status!=200 or response.geturl()!=url: raise RuntimeError('JS_RESPONSE_DRIFT')
            data=response.read(50001)
        if data!=(Path(__file__).resolve().parents[1]/'assets/nry-barrow-load-v1.js').read_bytes(): raise RuntimeError('JS_BYTES_DRIFT')
        print('BARROW_FOUR_PAGES_SIXTEEN_CARDS_LOCAL_LOAD_CHECK_EXACT_ASSETS_PUBLIC_VERIFIED')
