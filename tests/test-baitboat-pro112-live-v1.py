#!/usr/bin/env python3
"""Offline dual-hash proof using the existing native exact V5 renderer."""
import importlib.util
from datetime import date
from pathlib import Path
import subprocess

ROOT=Path(__file__).resolve().parents[1]
spec=importlib.util.spec_from_file_location('proof',ROOT/'scripts/verify-baitboat-pro112-live-v1.py')
P=importlib.util.module_from_spec(spec);spec.loader.exec_module(P)
base=subprocess.check_output(['php','tests/test-baitboat-stock-guard-v1.php','--render'],cwd=ROOT)
assert P.sha(base)==P.SOURCE
candidate=base.replace(P.ANCHOR,P.INSERT+P.ANCHOR)
assert P.sha(candidate)==P.CANDIDATE
h={'content-type':'text/html; charset=UTF-8','cache-control':'no-store',P.BASE_HEADER:P.SOURCE}
active={**h,P.PRO_HEADER:P.CANDIDATE}
class DuplicateHeaders:
    def items(self):return list(active.items())+[(P.PRO_HEADER,P.CANDIDATE)]
fresh=date(2026,11,13)

def denied(f,reason):
    try:f()
    except ValueError as e:assert str(e)==reason,(e,reason)
    else:raise AssertionError(reason)

assert P.verify_delivery(candidate,active,'active',today=fresh)['state']=='PRO112_PUBLIC_EXACT_ACTIVE_VERIFIED'
assert P.verify_delivery(base,h,'rollback',today=fresh)['state']=='PRO112_PUBLIC_EXACT_ROLLBACK_VERIFIED'
denied(lambda:P.verify_delivery(candidate,DuplicateHeaders(),'active',today=fresh),'DUPLICATE_RELEASE_HEADER')
denied(lambda:P.verify_delivery(candidate,h,'active',today=fresh),'CANDIDATE_HEADER_MISSING_OR_WRONG')
denied(lambda:P.verify_delivery(candidate,{**active,P.PRO_HEADER:'0'*64},'active',today=fresh),'CANDIDATE_HEADER_MISSING_OR_WRONG')
denied(lambda:P.verify_delivery(candidate,{**active,P.BASE_HEADER:'0'*64},'active',today=fresh),'BASE_HEADER_MISSING_OR_WRONG')
denied(lambda:P.verify_delivery(candidate+b' ',active,'active',today=fresh),'CANDIDATE_BODY_SHA_MISMATCH')
denied(lambda:P.verify_delivery(candidate,active,'rollback',today=fresh),'ROLLBACK_OVERLAY_STILL_PRESENT')
denied(lambda:P.verify_delivery(base,{**h,P.V6_HEADER:'x'},'rollback',today=fresh),'V6_PRESENT_PRO112_NOT_ELIGIBLE')
denied(lambda:P.verify_delivery(base.replace(b'v5-stock-guard',b'v6-compromise-recovery'),h,'rollback',today=fresh),'V6_PRESENT_PRO112_NOT_ELIGIBLE')
denied(lambda:P.verify_delivery(base+b' ',h,'rollback',today=fresh),'EXACT_BASE_BODY_SHA_MISMATCH')
denied(lambda:P.verify_delivery(candidate,active,'active',today=date(2026,12,23)),'STOCK_SNAPSHOT_TOO_OLD_RECHECK_MERCHANT_AND_REVIEW_EXCLUSIONS')
denied(lambda:P.STOCK.verify(candidate,active,today=fresh),'V5_V6_SHA256_RESPONSE_MISMATCH')
print('PASS: independent PRO112 dual-hash/rollback/V6 proof and unchanged strict stock age/affiliate gate')
