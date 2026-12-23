# PRO-112: add the existing Boatman video to the buyer guide

**Review-only exact proposal. No runtime, automated trigger, auth, affiliation, or WordPress content change.**

## Read-only production proof (19 Dec 2026)

- [Active selector](https://na-ryby.eu/jak-vybrat-zavazeci-lodku/): anonymous HTTP 200, self-canonical, zero occurrences of this video ID. The one FAQ-section anchor follows “Tři chyby, které mohou stát tisíce”.
- [YouTube video](https://www.youtube.com/watch?v=oQrz-h_8-g8): the anonymous primary watch response returned playability OK, exact video ID and owning channel @NaRybyEU, private=false, unlisted=false. Public oEmbed corroborated exact author and title. No upload or tracked visits.
- Actual served HTML raw bytes hash matches the selector's native active stock-guard header: 44512 bytes, `9ed0210c6bdf25e2b1ce658952dfacaae0fdcdd8be61cb1d75b4856cb13ab3cf`. The [V5 stock renderer](../../baitboat-stock-guard-v1.php) returns static transformed HTML directly; editing WordPress post content does not change it. Changing [V3 base asset](../../assets/baitboat-picker-v3.html) would invalidate the source SHA and dependent V4 commercial/V5 stock and optional V6 safeguards.

## Exact content and scope

Before the single exact byte anchor `<section class="section shell faq" aria-labelledby="faq-title">`, insert this section plus one LF:

```html
<section class="section shell" aria-label="Video srovnání Boatman Actor"><p>Chcete vidět Boatman Actor v praxi? Podívejte se na <a href="https://www.youtube.com/watch?v=oQrz-h_8-g8">video srovnání Boatman Actor</a>.</p></section>
```

Candidate: 44748 UTF-8 bytes, SHA-256 `28f30761613c343c0a0a47f0a953d601b622640cafd597cee847f0ef1dd687fb`. Reversing the single insertion reproduced every original byte. No changed selector, JS/CSS, stock, price, product photos, affiliate URIs/signatures, disclosure, canonical, tracking, security headers, or WordPress post metadata. One external link only; not an embed (existing publication CSP stays intact).

## Safe next step

No active native surface currently admits arbitrary content on this route. Keep this packet outside runtime. If work continues, implement an opt-in presentation wrapper on the exact approved V5 response under the existing selector's protections; require a fresh exact source hash, a single anchor, exact approved candidate hash, one signature-bound admin release and an immediate revert to unchanged V5. Do not edit the V3 asset, mutate shared approvals, shadow a different current V6, call WordPress post update, or switch off the legacy guard. Freshly recheck the active rendering version, source/video visibility, partner links by static inspection, mobile table/chooser behavior, and final one-link body plus unchanged HTML around the insertion. Keep code deployment and editorial activation distinct; no production result until anonymous exact proof.

## 23 Dec 2026 — disarmed native implementation review

The public source was freshly rechecked at 18:34 CET: HTTP 200, exact canonical, V5 marker, 44,512 bytes and source SHA above; video ID absent, FAQ anchor unique. No source drift. Original facts and proposed candidate bytes unchanged. The earlier "review-only / no runtime" section describes the first commit; this successor remains DRAFT with runtime code disarmed. Do not merge or deploy before independent review, protected CI and deployment authorization.

Implementation is inside the existing V5 producer **after** its complete request, V3/V4/V5 inspection, approval and exact original SHA guards. It does not register any competing template_redirect callback, change its -4 priority, alter V3/4 assets or their prior approval options, change any stock/affiliate rule, or shadow an optional earlier V6 handler. A failed/missing PRO-112 module, unapproved or drifted source, missing/invalid owner option, duplicate or wrong hash returns unchanged native response. Existing CSP, cache/no-store, referrer and stock guard headers unaltered. Only if the exact approved overlay is active, additional `X-NRY-Baitboat-PRO112-SHA256` states delivered body SHA. Existing stock header identifies the verified base V5; an independent active public verification must prove removing exactly the inserted section reproduces that base SHA. Existing V5-only validators must continue to fail closed on unexpected body drift; do not weaken or blindly accept a changed stock hash.

Code deployment never creates approval. Separate WordPress administrator (manage_options) opens Tools → Na-Ryby PRO-112 video link, observes fresh V5 ready/current exact source, and verifies the public video ID/channel and absence of conflicting active V6. Apply only after exact owner authorization: typed APPROVE_PRO112_VIDEO_LINK_V1 + source/candidate fields + nonce action bound to *both exact hashes*. The one new nonautoload approval option stores only those digests, scope and approving user ID; action uses existing native nry_gp_auto_lock_v1, never steals/retries lock. No generic REST, no new credentials, no WordPress post/media writes. Admin page reports only approval pending public readback. Protected eligibility/proof must be recorded before activation, not inferred from source hash. Admin route is intentionally unavailable for arbitrary content.

Independent public proof following authorized activation: anonymous exact canonical/HTTP200, V5/base header unchanged, new PRO-112 header equals candidate SHA, exact delivered SHA, only one new YouTube link before FAQ, reversing insertion returns exact base, no modified existing merchant links/JS/CSS/canonical/stock, owner video publicly playable, Chromium 320/390/1280 UX and keyboard verification. Do not mark published from CI/approval alone. Rollback: separately authorized admin types ROLLBACK_PRO112_VIDEO_LINK_V1 under the separate exact nonce and removes only overlay approval. Verify anonymous exact original 44512 bytes, source SHA, no new header or video link and V5 intact; if V6 is presently live verify current native renderer instead, never force V5. No blind retries.

Regression through existing V5 PHP + Node contracts (both PR-offline and verify) now checks disarmed byte identity, candidate SHA/reversibility, exact own approval, missing upstream approval, wrong digest/scope/user, duplicate and drift failure, distinct rollback attestation, no competing frontend hook, unchanged old V5 model/ranking/affiliate contract. Existing runtime FTPS stages root PHP files; docs remain excluded from deployment. Local cloud does not have PHP CLI, so full PHP regression and PHP lint require hosted CI. No GitHub main, deployment, approval, activation or production mutation performed by this review.
