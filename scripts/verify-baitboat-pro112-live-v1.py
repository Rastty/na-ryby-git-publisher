#!/usr/bin/env python3
"""Independent exact PRO-112 public proof; no writes, merchant or YouTube calls."""
import hashlib
import importlib.util
import json
import sys
from pathlib import Path
from urllib.request import Request, urlopen

SPEC = importlib.util.spec_from_file_location('stock_v5_strict', Path(__file__).with_name('verify-baitboat-stock-live-v5.py'))
STOCK = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(STOCK)
URL = STOCK.URL
SOURCE = '9ed0210c6bdf25e2b1ce658952dfacaae0fdcdd8be61cb1d75b4856cb13ab3cf'
CANDIDATE = '28f30761613c343c0a0a47f0a953d601b622640cafd597cee847f0ef1dd687fb'
BASE_HEADER = STOCK.HEADER.lower()
V6_HEADER = STOCK.V6_HEADER.lower()
PRO_HEADER = 'x-nry-baitboat-pro112-sha256'
ANCHOR = b'<section class="section shell faq" aria-labelledby="faq-title">'
INSERT = ('<section class="section shell" aria-label="Video srovnání Boatman Actor"><p>Chcete vidět Boatman Actor v praxi? Podívejte se na <a href="https://www.youtube.com/watch?v=oQrz-h_8-g8">video srovnání Boatman Actor</a>.</p></section>\n').encode()
VIDEO = b'oQrz-h_8-g8'


def sha(body):
    return hashlib.sha256(body).hexdigest()


def require(value, reason):
    if not value:
        raise ValueError(reason)


def verify_delivery(body, headers, mode, status=200, actual_url=URL, today=None):
    """today is only an offline test seam; CLI never accepts a date override."""
    require(mode in ('active', 'rollback'), 'EXACT_MODE_REQUIRED')
    entries = [(str(k).lower(), v) for k, v in headers.items()]
    for critical in (BASE_HEADER, V6_HEADER, PRO_HEADER):
        require(sum(k == critical for k, _ in entries) <= 1, 'DUPLICATE_RELEASE_HEADER')
    h = dict(entries)
    require(status == 200 and actual_url == URL, 'HTTP_200_EXACT_URL_REQUIRED')
    require(V6_HEADER not in h and b'data-nry-baitboat-rc="v6-compromise-recovery"' not in body,
            'V6_PRESENT_PRO112_NOT_ELIGIBLE')
    require(body.count(b'data-nry-baitboat-rc="v5-stock-guard"') == 1, 'EXACT_V5_MARKER_REQUIRED')
    require(h.get(BASE_HEADER) == SOURCE, 'BASE_HEADER_MISSING_OR_WRONG')
    if mode == 'active':
        require(h.get(PRO_HEADER) == CANDIDATE, 'CANDIDATE_HEADER_MISSING_OR_WRONG')
        require(len(body) == 44748 and sha(body) == CANDIDATE, 'CANDIDATE_BODY_SHA_MISMATCH')
        require(body.count(INSERT) == 1 and body.count(VIDEO) == 1
                and body.count(ANCHOR) == 1 and body.count(INSERT + ANCHOR) == 1, 'EXACT_INSERTION_REQUIRED')
        base = body.replace(INSERT, b'', 1)
    else:
        require(PRO_HEADER not in h and INSERT not in body and VIDEO not in body,
                'ROLLBACK_OVERLAY_STILL_PRESENT')
        base = body
    require(len(base) == 44512 and sha(base) == SOURCE and base.count(ANCHOR) == 1,
            'EXACT_BASE_BODY_SHA_MISMATCH')
    # Preserve the existing strict verifier unmodified: original header/body,
    # canonical, dated exclusion and age window, affiliate destinations, CSP-
    # relevant transport conditions. This is not a new stock authorization.
    strict = STOCK.verify(base, h, status, actual_url, today=today)
    return {'state': 'PRO112_PUBLIC_EXACT_' + mode.upper() + '_VERIFIED',
            'base_sha256': SOURCE, 'body_sha256': sha(body), 'mode': mode,
            'strict_stock_proof': strict, 'wordpress_writes': 0, 'merchant_http_requests': 0}


def main():
    if len(sys.argv) != 2 or sys.argv[1] not in ('active', 'rollback'):
        print('Usage: verify-baitboat-pro112-live-v1.py active|rollback', file=sys.stderr)
        return 2
    try:
        req = Request(URL, method='GET', headers={'User-Agent':'NaRyby-PRO112-Independent-Readback/1.0',
                      'Cache-Control':'no-cache, no-store', 'Accept':'text/html'})
        with urlopen(req, timeout=25) as r:
            body = r.read(150001)
            require(len(body) <= 150000, 'PUBLIC_HTML_EXCEEDS_SAFETY_LIMIT')
            result = verify_delivery(body, r.headers, sys.argv[1], r.status, r.geturl())
        print(json.dumps(result, ensure_ascii=False, sort_keys=True))
        return 0
    except (OSError, ValueError, UnicodeError) as e:
        print(json.dumps({'state':'PRO112_PUBLIC_UNVERIFIED','reason':str(e),
                          'wordpress_writes':0,'merchant_http_requests':0}, ensure_ascii=False))
        return 1


if __name__ == '__main__':
    sys.exit(main())
