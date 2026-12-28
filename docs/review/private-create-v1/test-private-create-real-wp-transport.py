"""Loopback HTTP test, no redirects, no public network, no auth/body output."""
import base64
import http.client
import json
import os
import pathlib
import time
p=pathlib.Path(os.environ["NRY_REVIEW_TRANSPORT_FIXTURE"])
assert os.environ.get("GITHUB_ACTIONS")=="true" and os.environ.get("GITHUB_EVENT_NAME")=="pull_request"
assert p.name=="private-transport.json" and p.stat().st_mode & 0o077==0
d=json.loads(p.read_bytes())
auth="Basic "+base64.b64encode((d["login"]+":"+d["password"]).encode()).decode()
raw=d["raw"].encode()
body=json.dumps({"candidate_b64":base64.b64encode(raw).decode()},separators=(",",":")).encode()
def post(data,authorized):
    c=http.client.HTTPConnection("127.0.0.1",9999,timeout=8)
    try:
        h={"Content-Type":"application/json","Accept":"application/json"}
        if authorized:h["Authorization"]=auth
        c.request("POST","/wp-json/nry-publisher/v1/private-create-v1",body=data,headers=h)
        r=c.getresponse(); out=r.read(10000)
        return r.status,json.loads(out)
    finally:c.close()
for _ in range(30):
    try:
        code,r=post(body,False)
        break
    except (OSError,ConnectionError):time.sleep(.2)
else:raise RuntimeError("loopback server not ready")
assert code in (401,403),("unauthenticated",code)
print("PASS native HTTP unauthenticated denied")
code,r=post(body[:-1]+b',"extra":"not allowed"}',True)
assert code==200 and r.get("status")=="envelope_invalid",("malformed",code,r.get("status"))
print("PASS native HTTP authenticated malformed envelope denied")
code,r=post(body,True)
assert code==200 and r.get("status")=="draft_verified_publish_hold_cas_unproven" and int(r.get("post_id",0))>0,("exact",code,r.get("status"))
assert set(r)=={"status","post_id"}
print("PASS native HTTP app-password exact synthetic draft receipt")
code,r=post(body,True)
assert code==200 and r.get("status")=="one_use_already_consumed",("replay",code,r.get("status"))
print("PASS native HTTP replay denied")
