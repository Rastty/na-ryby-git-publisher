#!/usr/bin/env python3
"""Independent public homepage proof of source-bound advisor entry.

No WordPress writes, visits to merchant URLs or browser analytics events.
"""
from html.parser import HTMLParser
from urllib.request import Request, HTTPRedirectHandler, build_opener
from urllib.parse import urlsplit
import sys
import time

HOME="https://na-ryby.eu/"
ADVISOR="https://na-ryby.eu/poradce-vybavy/"
OLD_MARKER='data-nry-home-trust="source-bound-118641-20261109-v1"'
MARKER='data-nry-home-advisor-entry="v1"'
COPY="Spustit průvodce výběrem výbavy"
CAUTION="Konkrétní produktové nabídky zobrazujeme jen po ověření jejich aktuálnosti."
GIFT_URL="https://na-ryby.eu/vanocni-darky-pro-rybare-mate-nejake-napady/"
GIFT_MARKER='data-nry-home-gift-entry="v1"'
GIFT_COPY="Prohlédnout 21 tipů a dárkového poradce"
HERO="Průvodci výběrem vybavení"
CATEGORY="Vybavení podle hlavních kategorií"
ROUTES_MARKER='data-nry-home-problem-shortcuts="v5"'
ROUTES={
    "carp":"https://na-ryby.eu/jak-vybrat-kaprovy-prut-kompletni-pruvodce-od-zacatecnika-po-profika/",
    "sonar_budget":"https://na-ryby.eu/nejlepsi-echoloty-do-15-000-kc-co-realne-uvidite-za-rozumny-peniz/",
    "sonar_owner":"https://na-ryby.eu/jak-efektivne-pouzivat-echolot-a-sonar-na-lod-nebo-clun/",
    "baitboat_buyer":"https://na-ryby.eu/jak-vybrat-zavazeci-lodku/",
    "chair_buyer":"https://na-ryby.eu/nejlepsi-rybarske-kreslo-vybirame-zidlicku-na-ryby/",
    "bivak_buyer":"https://na-ryby.eu/jak-vybrat-rybarsky-bivak-pruvodce-materialy-konstrukci-a-velikosti/",
    "fishing_stays":"https://na-ryby.eu/rybarske-pobyty-v-prirode-nejlepe-hodnocene-ubytovani-pro-rybare/",
    "private_waters":"https://na-ryby.eu/category/soukrome-rybarske-reviry/",
}
ROUTE_COPY=(
    "Vybírám kaprový prut podle vody a stylu lovu",
    "Hledám echolot do 15 000 Kč",
    "Echolot už mám: jak ho správně nastavit",
    "Zavážecí loďka: vybírám podle dosahu, GPS a sonaru",
    "Vybírám rybářské křeslo podle pohodlí a nosnosti",
    "Vybírám bivak podle délky výpravy a prostoru",
    "Plánuji rybářský pobyt u vody",
    "Hledám soukromý rybářský revír",
)

class Tags(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.canonicals=[]
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if tag=='link' and 'canonical' in (a.get('rel') or ''):
            self.canonicals.append(a.get('href'))

class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self,request,fp,code,msg,headers,newurl):
        return None

opener=build_opener(NoRedirect)

def verify(html):
    assert html.count(OLD_MARKER)==1, "SOURCE_TRUST_MISSING_OR_DUPLICATE"
    assert html.count(MARKER)==1, "BUYER_ENTRY_MISSING_OR_DUPLICATE"
    h=Tags();h.feed(html)
    assert h.canonicals==[HOME], "CANONICAL_DRIFT"
    m=html.find(MARKER)
    assert html.find(HERO)>=0 and html.find(HERO)<m, "MISSING_HERO_ORDER"
    assert html.find(CATEGORY)>m, "BUYER_ENTRY_NOT_BEFORE_CATEGORIES"
    local=html[max(0,m-80):m+900]
    assert 'href="'+ADVISOR+'"' in local, "ORIGINAL_ADVISOR_ROUTE_NOT_VISIBLE"
    assert COPY in local and CAUTION in local, "ADVICE_COPY_MISSING"
    assert html.count(ROUTES_MARKER)==1, "PROBLEM_SHORTCUTS_NOT_UNIQUE"
    start=html.find('<nav '+ROUTES_MARKER)
    end=html.find('</nav>',start)
    assert start>m and end>start and end-start<2500, "PROBLEM_ROUTES_NOT_BOUNDED"
    assert end<html.find(CATEGORY), "PROBLEM_ROUTES_AFTER_CATEGORY_GRID"
    gift=html.find('<p '+GIFT_MARKER)
    gift_end=html.find("</p>",gift)
    assert html.count(GIFT_MARKER)==1 and m<gift<gift_end<start, "GIFT_ENTRY_ORDER_OR_COUNT"
    gift_block=html[gift:gift_end]
    assert gift_block.count('href="'+GIFT_URL+'"')==1 and gift_block.count("href=")==1 and GIFT_COPY in gift_block, "GIFT_ROUTE_DRIFT"
    block=html[start:end]
    import re
    hrefs=re.findall(r'href="([^"]+)"',block)
    assert hrefs==list(ROUTES.values()), "PROBLEM_SHORTCUT_DESTINATIONS_DRIFT"
    assert all(copy in block for copy in ROUTE_COPY), "PROBLEM_SHORTCUT_COPY_DRIFT"
    return {"state":"PUBLIC_VERIFIED","homepage_entry_count":1,
            "problem_shortcuts_count":8,"gift_entry_count":1,
            "merchant_requests":0,"wordpress_writes":0,"analytics_events":0}

def verify_targets(fetch,verified=None):
    """Only the exact internal routes; no merchant or tracking clicks.

    `verified` remembers routes that already passed every assertion, so a retry
    after one slow page does not reload the pages that were fine.
    """
    verified=set() if verified is None else verified
    for target in ROUTES.values():
        if target in verified:
            continue
        status,final_url,body=fetch(target)
        assert status==200 and final_url==target, "TARGET_NOT_200_CANONICAL_URL: "+target
        h=Tags();h.feed(body)
        assert h.canonicals==[target], "TARGET_CANONICAL_DRIFT: "+target
        verified.add(target)
    return len(ROUTES)

def verify_gift_target(fetch):
    status,final_url,body=fetch(GIFT_URL)
    assert status==200 and final_url==GIFT_URL, "GIFT_TARGET_NOT_200"
    h=Tags();h.feed(body)
    assert h.canonicals==[GIFT_URL], "GIFT_TARGET_CANONICAL_DRIFT"
    assert body.count('data-nry-gift-guide="45602-v1"')==1 and "Interaktivní dárkový poradce" in body, "GIFT_TARGET_GUIDE_NOT_LIVE"
    return True

def fetch_public(url):
    parts=urlsplit(url)
    assert parts.scheme=='https' and parts.netloc=='na-ryby.eu' and not parts.query and not parts.fragment, "FIRST_PARTY_URL_ONLY"
    req=Request(url,headers={"User-Agent":"NaRybyHomeAdvisorEntryReadOnly/1.1",
                             "Cache-Control":"no-cache, no-store"})
    started=time.monotonic()
    outcome="FAILED"
    try:
        with opener.open(req,timeout=24) as response:
            assert response.status==200 and response.geturl()==url, "WRONG_LIVE_URL"
            body=response.read(1300000).decode('utf-8','replace')
            outcome="OK"
            return response.status,response.geturl(),body
    finally:
        print("PAGE",outcome,"%.1fs"%(time.monotonic()-started),parts.path,flush=True)

if __name__=="__main__":
    verified=set()
    for attempt in range(3):
        try:
            if GIFT_URL not in verified:
                verify_gift_target(fetch_public)
                verified.add(GIFT_URL)
            if '--targets-only' in sys.argv:
                print({"state":"TARGETS_PREFLIGHT_VERIFIED","routes":verify_targets(fetch_public,verified),
                       "merchant_requests":0,"wordpress_writes":0})
            else:
                status,final,html=fetch_public(HOME)
                receipt=verify(html)
                receipt["target_http_200_canonical"]=verify_targets(fetch_public,verified)
                print(receipt)
            break
        except Exception as error:
            print("PUBLIC_RETRY",attempt+1,type(error).__name__,str(error)[:200],flush=True)
            if attempt==2:
                raise SystemExit("BLOCKED: homepage advisor entry not independently verified")
            time.sleep(5)
