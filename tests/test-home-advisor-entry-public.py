#!/usr/bin/env python3
from pathlib import Path
import runpy

x=runpy.run_path(str(Path(__file__).parents[1] /
    "scripts/verify-home-advisor-entry-public.py"))
html=('<html><head><link rel="canonical" href="'+x["HOME"]+
    '"></head><body><div '+x["OLD_MARKER"]+'></div>'+
    '<p>'+x["HERO"]+'</p><p '+x["MARKER"]+'><a href="'+x["ADVISOR"]+'">'+
    x["COPY"]+'</a>. '+x["CAUTION"]+'</p>'+
    '<p '+x["GIFT_MARKER"]+'><a href="'+x["GIFT_URL"]+'">'+x["GIFT_COPY"]+'</a></p>'+
    '<nav '+x["ROUTES_MARKER"]+'><p>Co právě potřebujete vyřešit?</p><ul>'+
    ''.join('<li><a href="'+url+'">'+copy+'</a></li>'
      for url,copy in zip(x["ROUTES"].values(),x["ROUTE_COPY"]))+
    '</ul></nav><h2>'+x["CATEGORY"]+'</h2></body></html>')
assert x["verify"](html)["state"]=="PUBLIC_VERIFIED"
assert x["verify"](html)["problem_shortcuts_count"]==8
def target_fixture(url):
    return (200,url,'<html><head><link rel="canonical" href="'+url+'"></head></html>')
assert x["verify_targets"](target_fixture)==8
# A retry after one slow page loads only the pages that have not passed yet.
calls=[];seen=set();slow=list(x["ROUTES"].values())[3]
def one_timeout(url):
    calls.append(url)
    if url==slow and calls.count(slow)==1: raise TimeoutError("slow page")
    return target_fixture(url)
try: x["verify_targets"](one_timeout,seen)
except TimeoutError: pass
else: raise AssertionError("TIMEOUT_MUST_NOT_PASS")
assert slow not in seen and len(seen)==3
assert x["verify_targets"](one_timeout,seen)==8 and len(seen)==8
assert len(calls)==9 and calls.count(slow)==2
for faulty in [
    lambda url:(404,url,'<html></html>'),
    lambda url:(200,url+'?redirected=1','<html></html>'),
    lambda url:(200,url,'<html><head><link rel="canonical" href="https://na-ryby.eu/other/"></head></html>'),
]:
    try: x["verify_targets"](faulty)
    except AssertionError: pass
    else: raise AssertionError("TARGETS_MUST_FAIL_CLOSED")
for broken in [
 html.replace(x["GIFT_MARKER"],""),
 html.replace(x["GIFT_MARKER"],x["GIFT_MARKER"]*2),
 html.replace(x["GIFT_URL"],"https://merchant.example.invalid/"),
 html.replace(x["MARKER"],""),
 html.replace(x["MARKER"],x["MARKER"]*2),
 html.replace(x["ROUTES_MARKER"],""),
 html.replace(x["ROUTES_MARKER"],x["ROUTES_MARKER"]*2),
 html.replace(x["ROUTES"]["sonar_owner"],"https://merchant.example.invalid/"),
 html.replace(x["ROUTES"]["baitboat_buyer"],"https://merchant.example.invalid/"),
 html.replace(x["ROUTES"]["bivak_buyer"],"https://merchant.example.invalid/"),
 html.replace(x["ROUTE_COPY"][0],"An unreviewed navigation label"),
 html.replace(x["HOME"],"https://na-ryby.eu/missing/"),
 html.replace(x["ADVISOR"],"https://merchant.example.invalid/"),
 html.replace(x["CAUTION"],"MISSING"),
 html.replace(x["CATEGORY"],"MISSING"),
 html.replace(x["HERO"],"MISSING"),
]:
    try: x["verify"](broken)
    except AssertionError: pass
    else: raise AssertionError("MUST_FAIL_CLOSED")
assert x["verify_gift_target"](lambda url:(200,url,'<link rel="canonical" href="'+url+'"><section data-nry-gift-guide="45602-v1">Interaktivní dárkový poradce</section>'))
try: x["verify_gift_target"](target_fixture)
except AssertionError: pass
else: raise AssertionError("MISSING_GIFT_GUIDE_MUST_FAIL")
print("PASS homepage advisor and gift readback fixture")
