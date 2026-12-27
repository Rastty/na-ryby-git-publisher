#!/usr/bin/env python3
"""Independent, GET-only source-to-public proof for sonar #118455 outbound telemetry.

Do NOT visit merchant/affiliate destinations, click links, send analytics,
interpret CTA as sale, or use visitor identifiers. JS bytes must equal the
reviewed repository file, not merely have a matching version query.
"""
import hashlib
import json
import re
import sys
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import parse_qs, parse_qsl, urlsplit
from urllib.request import Request

sys.path.insert(0, str(Path(__file__).resolve().parent))
from readonly_urlopen_retry import guarded_urlopen

ORIGIN = "https://na-ryby.eu"
PAGE = "/nejlepsi-echoloty-do-15-000-kc-co-realne-uvidite-za-rozumny-peniz/"
PILLAR = "/jak-vybrat-echolot-pro-rybareni-kompletni-pruvodce/"
PRACTICAL = "/jak-efektivne-pouzivat-echolot-a-sonar-na-lod-nebo-clun/"
BOAT = "/jak-vybrat-nejlepsi-rybarsky-echolot-na-lod-vybirame-sonar-pro-rybare/"
HISTORIC = "/porovnani-nejlepsich-echolotu-na-trhu-v-roce-2023/"
ADVISOR = "/poradce-vybavy/"
ASSET = "/wp-content/plugins/na-ryby-git-publisher/assets/nry-buyer-clicks-v1.js"
VERSION = "ver=1.11.7"
# The site already serves v1.11.7, so the version before a release is the same.
# All public page/asset checks require the exact same version and file SHA.
BASELINE_VERSION = "ver=1.11.7"
OWN_CJ_HOST = re.compile(r"www\.(?:jdoqocy\.com|tkqlhce\.com|kqzyfj\.com|anrdoezrs\.net|dpbolvw\.net)")
OWN_CJ_PATH = re.compile(r"/click-8287231-[0-9]{4,20}")
# Parys replaced OKfish (Dognet) in the budget guide on 2026-12-27.
PARYS_AD = "/click-8287231-12923227"
ROOT = Path(__file__).resolve().parents[1]


class Page(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.tags = []
        self.canonicals = []
        self.practical_links = 0
        self.parys_links = 0
        self.merchant_links = 0
        self.merchant_bare_links = 0
        self.merchant_affiliate_parameter_hints = 0
        self.merchant_campaign_only_links = 0
        self.merchant_unclassified_query_links = 0
        self._merchant_distinct_targets = set()
        self.internal_guide_paths = []

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "link" and attrs.get("rel") == "canonical":
            self.canonicals.append(attrs.get("href"))
        if tag == "script":
            url = attrs.get("src")
            if isinstance(url, str):
                parsed = urlsplit(url)
                if parsed.scheme == "https" and parsed.netloc == "na-ryby.eu" or (
                    not parsed.scheme and not parsed.netloc and url.startswith("/")):
                    if parsed.path == ASSET and not parsed.fragment:
                        self.tags.append(parsed.query)
        if tag == "a":
            url = attrs.get("href")
            if not isinstance(url, str):
                return
            parsed = urlsplit(url)
            if url == ORIGIN + PRACTICAL:
                self.practical_links += 1
            if (parsed.scheme == "https" and parsed.netloc == "na-ryby.eu"
                    and not parsed.query and not parsed.fragment):
                self.internal_guide_paths.append(parsed.path)
            if parsed.scheme != "https" or parsed.username or parsed.password or parsed.port:
                return
            if OWN_CJ_HOST.fullmatch(parsed.hostname or "") and OWN_CJ_PATH.fullmatch(parsed.path):
                # cj-article-sid-v1.php turns bare shop links into our own CJ links.
                goal = urlsplit((parse_qs(parsed.query).get("url") or [""])[0])
                if (goal.scheme == "https" and goal.netloc == "www.parys.cz" and len(goal.path) > 1
                        and parsed.path == PARYS_AD):
                    self.parys_links += 1
                if goal.scheme == "https" and goal.netloc == "www.chytapust.cz" and len(goal.path) > 1:
                    self.merchant_links += 1
                    self.merchant_affiliate_parameter_hints += 1
                    self._merchant_distinct_targets.add(url)
            if parsed.hostname == "www.chytapust.cz" and len(parsed.path) > 1:
                self.merchant_links += 1
                # Do not emit paths, query values, affiliate codes, SKUs or
                # target hashes. A parameter hint is NOT proof that a partner
                # program credited an order or even recognized the tag.
                self._merchant_distinct_targets.add(url)
                try:
                    keys = {name.lower() for name, _ in parse_qsl(
                        parsed.query, keep_blank_values=True, max_num_fields=32)}
                except ValueError:
                    self.merchant_unclassified_query_links += 1
                    return
                if not keys:
                    self.merchant_bare_links += 1
                elif keys.intersection({
                    "a_box", "affiliate", "affiliate_id", "aff", "affid",
                    "ref", "refid", "partner", "partner_id", "subid"
                }):
                    self.merchant_affiliate_parameter_hints += 1
                elif any(key.startswith("utm_") for key in keys):
                    self.merchant_campaign_only_links += 1
                else:
                    self.merchant_unclassified_query_links += 1


def verify(html: bytes, installed_js: bytes, reviewed_js: bytes):
    page = Page()
    page.feed(html.decode("utf-8", "replace"))
    assert page.canonicals == [ORIGIN + PAGE], "CANONICAL_MISMATCH"
    assert page.tags == [VERSION], "BUYER_JS_TAG_MISSING_OR_VERSION_DRIFT"
    assert page.parys_links > 0, "PARYS_CTA_NOT_OBSERVABLE"
    assert page.merchant_links > 0, "DIRECT_MERCHANT_CTA_NOT_OBSERVABLE"
    assert (page.merchant_bare_links + page.merchant_affiliate_parameter_hints
            + page.merchant_campaign_only_links
            + page.merchant_unclassified_query_links == page.merchant_links), (
        "MERCHANT_LINK_CLASSIFICATION_CARDINALITY_DRIFT")
    assert hashlib.sha256(installed_js).digest() == hashlib.sha256(reviewed_js).digest(), (
        "INSTALLED_JS_BYTES_DIFFER_FROM_REVIEWED_SOURCE")
    return {"status": "PUBLIC_ASSET_VERIFIED", "buyer_page": "echolot_budget",
            "parys_cta_count": page.parys_links,
            "merchant_cta_count": page.merchant_links,
            "merchant_distinct_destination_count": len(page._merchant_distinct_targets),
            "merchant_bare_url_count": page.merchant_bare_links,
            "merchant_affiliate_parameter_hint_count":
                page.merchant_affiliate_parameter_hints,
            "merchant_campaign_only_url_count": page.merchant_campaign_only_links,
            "merchant_other_query_url_count": page.merchant_unclassified_query_links,
            "attribution_qualification": "URL_HINTS_ONLY_NOT_VERIFIED_AFFILIATE_CREDIT",
            "asset_byte_identical": True,
            "wordPressWrites": 0, "merchantRequests": 0,
            "syntheticClicks": 0, "ga4DeliveryProven": False,
            "paidCommissionsProven": False}


def verify_pillar(html: bytes, installed_js: bytes, reviewed_js: bytes,
                  after: bool):
    """One source-verified pillar: visitor merchant and existing practical route."""
    page = Page()
    page.feed(html.decode("utf-8", "replace"))
    assert page.canonicals == [ORIGIN + PILLAR], "PILLAR_CANONICAL_DRIFT"
    assert page.practical_links >= 1, "PILLAR_PRACTICAL_GUIDE_MISSING"
    assert page.merchant_links >= 1, "PILLAR_MERCHANT_CTA_MISSING"
    if after:
        assert page.tags == [VERSION], "PILLAR_BUYER_JS_NOT_ENQUEUED_ONCE"
        assert hashlib.sha256(installed_js).digest() == hashlib.sha256(
            reviewed_js).digest(), "PILLAR_REVIEWED_JS_BYTE_DRIFT"
    else:
        assert page.tags == [BASELINE_VERSION], (
            "PILLAR_DEPLOYED_BASELINE_VERSION_DRIFT")
    return {"status": "PUBLIC_PILLAR_MEASUREMENT_VERIFIED" if after
            else "PUBLIC_PILLAR_PREFLIGHT_VERIFIED",
            "buyer_page": "sonar_pillar", "existing_merchant_cta_count": page.merchant_links,
            "existing_practical_handoff_count": page.practical_links,
            "installed_js_byte_identical": after,
            "wordPressWrites": 0, "merchantRequests": 0, "syntheticClicks": 0,
            "ga4DeliveryProven": False, "paidCommissionsProven": False}


def verify_guide_paths(role: str, html: bytes, installed_js: bytes, reviewed_js: bytes):
    """Public source evidence for pre-existing guide handoffs; no merchant GET."""
    expected = {
        'echolot_budget': (PAGE, (PILLAR, BOAT, ADVISOR)),
        'sonar_boat': (BOAT, (PILLAR, PAGE, ADVISOR)),
        'sonar_historic': (HISTORIC, (PILLAR, BOAT, PAGE, ADVISOR)),
    }
    if role not in expected:
        raise AssertionError('GUIDE_ROLE_OUTSIDE_REVIEWED_SCOPE')
    canonical_path, required = expected[role]
    page = Page()
    page.feed(html.decode('utf-8', 'replace'))
    assert page.canonicals == [ORIGIN + canonical_path], 'GUIDE_CANONICAL_DRIFT'
    assert page.tags == [VERSION], 'GUIDE_JS_VERSION_DRIFT'
    assert all(path in page.internal_guide_paths for path in required), (
        'REVIEWED_BUYER_HANDOFF_NOT_PUBLIC')
    assert hashlib.sha256(installed_js).digest() == hashlib.sha256(reviewed_js).digest(), (
        'GUIDE_JS_NOT_EXACT_REVIEWED_BYTES')
    return {'state':'PUBLIC_SONAR_GUIDE_JOURNEYS_VERIFIED',
            'buyer_page':role,'required_internal_routes_observed':len(required),
            'merchantRequests':0,'wordpressWrites':0,'syntheticClicks':0,
            'ga4DeliveryProven':False,'commissionAttributionProven':False}


def get(url: str, max_bytes: int):
    if url not in (ORIGIN + PAGE, ORIGIN + PILLAR, ORIGIN + BOAT,
                   ORIGIN + HISTORIC, ORIGIN + ASSET + "?" + VERSION):
        raise ValueError("READONLY_FIXED_URL_REQUIRED")
    req = Request(url, headers={"User-Agent": "NaRyby-SonarOutboundPublicReadback/1.0",
                                "Cache-Control": "no-cache,no-store"})
    with guarded_urlopen(req, timeout=25) as response:
        if response.status != 200:
            raise ValueError("PUBLIC_HTTP_NON_200")
        data = response.read(max_bytes + 1)
    if len(data) > max_bytes:
        raise ValueError("PUBLIC_MAX_BYTES_EXCEEDED")
    return data


if __name__ == "__main__":
    mode = sys.argv[1] if len(sys.argv)>1 else "--verify"
    assert mode in ("--verify", "--preflight")
    if mode == "--preflight":
        result = verify_pillar(get(ORIGIN + PILLAR, 1800000), b"", b"", False)
        print(json.dumps(result, ensure_ascii=False))
    else:
        installed = get(ORIGIN + ASSET + "?" + VERSION, 40000)
        reviewed = (ROOT / "assets/nry-buyer-clicks-v1.js").read_bytes()
        print(json.dumps(verify(
            get(ORIGIN + PAGE, 1800000), installed, reviewed
        ), ensure_ascii=False))
        print(json.dumps(verify_pillar(
            get(ORIGIN + PILLAR, 1800000), installed, reviewed, True
        ), ensure_ascii=False))
        for role, path in (('echolot_budget', PAGE),('sonar_boat', BOAT),
                           ('sonar_historic', HISTORIC)):
            print(json.dumps(verify_guide_paths(role, get(ORIGIN + path, 1800000),
                                                installed, reviewed), ensure_ascii=False))
