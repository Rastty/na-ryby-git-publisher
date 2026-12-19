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
