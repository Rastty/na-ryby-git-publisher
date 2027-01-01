# Na-Ryby Git Publisher

## 1 January 2027 — rewritten carp depth article, post 105991 (candidate)

`carp-depth-article-105991-v1.php` replaces a self-contradicting text with a shorter one that
cites its sources, approved by the owner on 1 January. Render only: the stored post,
address, both shop buttons and both pictures stay. It stops acting once an editor
changes the text. Rollback: remove its `require_once`.

## 1 January 2027 — notes on products nobody can buy now (candidate)

`unavailable-product-notes-v1.php` adds a short dated note after links to 178
products Chyť a pusť did not sell on 1 January, with a link to similar goods.
Render only. The Monday run of `scripts/report-unavailable-products.py` lists
products that are back (remove them from `GONE`) and new ones without a note.
Goods the shop sells under a new address get a corrected link instead (`SAME`).
Rollback: remove its `require_once`.

## 1 January 2027 — first rods in stock in post 116286 (candidate)

`first-rod-in-stock-116286-v1.php` replaces two rods the shop no longer sells in
the guide to a first rod, links the third one directly and drops the year 2026
from the titles of posts 116286 and 118340. Render only: stored posts and
addresses stay. It stops acting once an editor changes the text.
Rollback: remove its `require_once`.

## 27 December 2026 — correct fish weights in post 56398 (candidate)

`fish-weight-table-56398-v1.php` replaces a table whose weights were wrong by
multiples with weights computed from the FishBase length-weight relations, and
gives the article a search title and description. Render only: the stored post,
address and links stay. It stops acting once an editor corrects the table.
Rollback: remove its `require_once`.

## 27 December 2026 — shop categories in gear articles (candidate)

`gear-category-links-v1.php` adds a short box with own CJ links to matching
Parys.cz categories in front of the second heading of 64 gear articles that
people saw in Google and that had no commission link (first release: eleven).
Recipes and articles of other modules are left out. An article that already has
a partner link stays as it is. No prices. Stored posts do not change.
Rollback: remove its `require_once`.

## 27 December 2026 — goods in stock in four gear articles (candidate)

`gear-in-stock-picks-v1.php` adds three goods with own CJ links after the first
paragraph of posts 48584, 42419, 47222 and 36350, which had no shop link.
Parameters come from the shops' feeds, read that day. No prices. Stored posts do
not change. Rollback: remove its `require_once`.

## 27 December 2026 — bare shop links in posts (candidate)

In posts, `cj-article-sid-v1.php` now turns links straight to chytapust.cz into
own CJ links to the same page, with the article's SID and `rel="sponsored
nofollow"`. 69 such links in 14 posts were found; CJ never saw their clicks.
Stored posts do not change. The bedchair fit calculator is pinned again to the
four posts whose links were replaced the same day.

## 26 December 2026 — CJ links on shop products (candidate)

`cj-article-sid-v1.php` now also covers shop products and buy buttons. At render
time it gives them `sid=nr-<product id>` and, for links to chytapust.cz only,
replaces the Parys.cz ad (`8287231-12923227`) and the owner's other CJ property
(`7745769-12347575`) with `8287231-12347575`. Stored products do not change.

## 22 December 2026 — CJ article SID (candidate)

`cj-article-sid-v1.php` adds `sid=nr-<post id>` at render time to links of this
site's own CJ property `8287231` that have no SID, so the weekly ledger can name
the article behind a commission. Stored content, destinations and
existing SIDs stay unchanged. Excluded posts are listed in the file. Rollback:
remove its `require_once` and redeploy. It measures commissions, it does not
raise them by itself.

## 17 November 2026 — archived gift guides: four problem-first paths (candidate)

Two unmodified older WordPress posts (`46852`, `35630`) contain outdated gift
examples and in some cases non-affiliate external product links. A strictly
source-pinned, **render-only** preface gives visitors a practical decision by
recipient's fishing style: an unknown setup/headlamp, spinning, feeder or an
overnight bivak. Each route goes to an independently verified same-site buyer
guide, not an unverified merchant, price or available product. Older article
text and every historical href are byte-preserved in the rendered content;
no owner content, SEO fields or affiliate IDs change in WordPress.

The bounded CSS is mobile-first, with visible one-tap guide links. The local JS
reuses existing consent-controlled `gtag` to emit **real user clicks only** as
`nry_buyer_guide_click` with `buyer_page=gift_evergreen|gift_christmas` and
`guide_type=gift_night|gift_spinning|gift_feeder|gift_camp`. No URL, price,
recipient data or visitor ID is sent; no cookies/storage, merchant requests,
synthetic production clicks or competing analytics initialization. This is an
information-value test, **not evidence of actual gift purchases or commissions**.

Source-identity and source-marker guards fail closed. For preflight run
`python3 scripts/verify-gift-buyer-paths-public.py`, which checks both public
article identities, original links and all four destination canonicals. After
guarded main deploy, `--public` also verifies exactly one ordered navigation
per post, the original archived links, early placement and byte-identical
first-party JS/CSS. Rollback removes one plugin require and redeploys; no
stored content migration is involved. Future economic validation requires
genuine GA4 events followed by separately attributed approved/paid commissions.

## 17 November 2026 — boat and electric-motor outbound click cohort (candidate)

Two source-pinned buyer guides (`119594`, `119598`) get a separate, passive,
privacy-bounded click observer for their **existing** historical CJ links.
The reviewer verified 13 links on each public post: all use the old CJ property
`100927011`, `www.tkqlhce.com/click-100927011-12347575`, and one of three
exact `www.chytapust.cz` *category* paths (boats, electric motors, batteries).
The existing Na-Ryby property is `8287231`, so events explicitly report
`cj_other_identity_unverified`: a genuine click **does not** prove a credited
purchase or publisher entitlement. No affiliate hrefs, tracking IDs,
destinations, text, CSS or WordPress post content are changed.

`boat-motor-click-observation-v1.php` attaches only to these exact two
published posts, matching title context/modified GMT/source link count and
permalink. The site-local `assets/nry-boat-motor-click-v1.js` observes only
trusted browser clicks with a strict HTTPS CJ+decoded destination allowlist;
it delegates GA4 emission to the already available `gtag`, respecting the
site's consent. GA4 event `nry_buyer_offer_click` carries only `buyer_page`
(`motor_electric` or `boat_inflatable`), `buyer_cta_type` (the unverified
legacy CJ identity) and `transport_type=beacon`. No URL, query, product,
calculator answer, visitor identifier, cookies, storage, new tracker or
network request is sent by this module.

Pre-deploy: `python3 scripts/verify-boat-motor-click-public-v1.py` (two live
source verifications, 13 historical exact hrefs per page). After the guarded
Git Deployer succeeds, `--public` additionally verifies one installed script
on both guides and byte-identical served first-party JS. Both are distinct
from evidence of an actual GA4 event, clicks in a time interval or paid
commissions. Rollback removes one `require_once` and redeploys. Never test
real production clicks synthetically, and do not overwrite the old CJ IDs
without separately verified merchant/site authorization.

## 17 November 2026 — inflatable-boat payload self-check (candidate)

Buyer guide `119598` gains a small, render-only load calculator immediately
under its existing payload heading. The visitor enters the manufacturer's
**maximum recommended combined payload** (not the boat's own weight or a
passenger-only number), total weight of passengers, motor/mount, battery,
fishing gear, and other cargo. The browser computes simple payload and remaining
kilograms; if it exceeds the manufacturer figure, it explicitly warns against
departing with that load. No guessed brand/model capacities, sales claims,
live prices, product matching or hidden click tracking. Passing the numeric
test **does not certify the boat safe**: maximum passenger count, approved
motor, weather, distribution, life jackets and water rules are independent
requirements (see U.S. Coast Guard *Boater's Guide*, Safe Loading section,
for general safety principles; local rules and the actual manufacturer prevail).

Files: `boat-load-check-119598-v1.php` and `assets/nry-boat-load-v1.js`.
The release is pinned to the current published post identity, modified GMT,
exact article heading and existing **13** legacy CJ links. No merchant hrefs
or `post_content` are rewritten. The site-local JS uses no cookies, analytics,
requests or visitor storage. Preflight: `python3
scripts/verify-boat-load-check-public.py`; after authorized Deployer push:
`python3 scripts/verify-boat-load-check-public.py --public` must verify the
frontend marker, exact served JS bytes, source identity and preserved CJ hrefs.
Git merge/CI ≠ verified deployment. Rollback removes the one `require_once`
line and redeploys. SEO, visitor engagement and earnings impact are **unknown**.

## 17 November 2026 — calculator for motor-battery sizing (candidate)

The existing high-intent electric-trolling-motor article `119594` gains a
render-only, private-by-design Ah estimator next to its existing battery
capacity discussion. The visitor supplies the **actual operating current in
amperes**, planned hours, manufacturer-appropriate usable capacity percentage,
and an explicit reserve. The result is rounded **up** to 5 Ah. No trolling-motor
thrust in lb is falsely converted into a power or current rating. The 70% usable
fraction and 30% reserve defaults are **illustrative**, not manufacturer data;
the output emphasizes chemistry, discharge limits, voltage match, cable/fuse
and BMS checks. The output cannot predict runtime in wind, cold, high draw or
aging and does not recommend a specific product, price or stock status.

Plugin files: `motor-battery-capacity-119594-v1.php` and
`assets/nry-motor-battery-v1.js`. Exact live post identity/modified date,
content anchor and the **13 historical CJ hrefs** are all source guards.
Those hrefs stay byte-for-byte untouched; no analytics events, cookies,
outbound requests or database writes are introduced.

Preflight: `python3 scripts/verify-motor-battery-capacity-public.py`; after
authorized plugin deployment, run the same command with `--public` to verify
the independent frontend marker, exact versioned JavaScript and affiliate
link preservation. Green GitHub CI / PR merge is **not** a public deployment.
Rollback removes the single `require_once` line and redeploys the plugin.
Measurement: functionality and useability are verified immediately; incremental
qualified buyer clicks and economic effects remain unmeasured, not presumed.

## 17 November 2026 — six problem-first homepage routes + buyer-guide click measurement

Homepage buyer shortcuts are now six responsive, keyboard-accessible CTA cards
instead of a low-contrast bullet list over the dark hero. The exact-homepage
enqueue adds one local, versioned stylesheet (`assets/nry-home-buyer-entry-v1.css`)
and fixes the advisor paragraph text contrast without affecting the editorial
content, page layout outside this section, existing destinations or click
events. Automated readback requires both exact JS and CSS bytes after deploy.

`home-buyer-entry-measurement-v1.php` enqueues one passive, consent-aware
`assets/nry-home-buyer-entry-v1.js` on the exact published homepage only.
It counts genuine clicks from the existing six problem-first shortcuts and
the existing advisor callout using the established `nry_buyer_guide_click`
event with `buyer_page=homepage` and one of seven fixed `guide_type` labels.
The sixth route takes bivak shoppers directly to the existing first-party
buyer guide. The tracking script is versioned `1.1.0` for cache-safe delivery.
No copy, outbound destinations, affiliate URLs, site consent, cookies, visitor
IDs or stored WordPress content are altered. An unavailable `gtag` means zero
events, not evidence of zero traffic. Automated tests never emit GA4 events.

Release: merge and update the existing WordPress plugin through the authorized
Deployer Git path. `python3 scripts/verify-home-buyer-entry-public-v1.py`
independently verifies all six current first-party buyer routes, the advisor,
the exact script
identity and publicly served JavaScript bytes after deployment. `--preflight`
accepts the previously deployed five-route baseline and the new six-route
candidate before merging. Passing readback verifies installation,
**not** GA4 ingestion or affiliate conversions. After consenting live sessions
arrive, compare `nry_buyer_guide_click` by `buyer_page` and `guide_type` with
the separately observed guide outbound events; counts are not session-level
attribution. Register the two event parameters as GA4 custom dimensions if
they are not already registered; do not claim that registration is complete.

## 17 November 2026 — homepage baitboat buyer route

The existing source-bound, render-only homepage problem navigation now includes
a fifth **first-party** route for baitboat range/GPS/sonar decisions:
`/jak-vybrat-zavazeci-lodku/`. It does not change the picker, individual
products, affiliate destinations, WordPress stored content, or stock claims.
The old v1/v2 navigation markers are guarded against double injection.
Deployment verification uses `scripts/verify-home-advisor-entry-public.py`
and requires six exact HTTP-200/canonical internal destinations; a Git merge
alone is not proof that the live homepage updated.

## 17 November 2026 — exact homepage and advisor SEO snippets

Homepage and `/poradce-vybavy/` search snippets are guarded by
`home-advisor-seo-snippets-v1.php` (render-only, no WordPress field writes).
Exact post identity, URL, public baseline title, and absence of editor-owned
Yoast meta fields are all required. The independent two-URL readback is
`scripts/verify-home-advisor-seo-public.py`; `--preflight` checks live identity
before deployment without assuming the new snippets are already public.

## 17 November 2026 — bivak buyer-click cohort (read-only)

The existing passive, consent-aware buyer-click instrument also covers two
public bivak guides, posts `118388` and `119575`. It separates an existing
legacy Dognet/OKfish click from an alternate **unverified-for-this-site** CJ
identity and a normal internal bivak-hub handoff. No merchant hrefs or stored
WordPress content are changed. Release and evidence boundaries are documented
in [`docs/BIVAK-BUYER-CLICK-READINESS-20261117.md`](docs/BIVAK-BUYER-CLICK-READINESS-20261117.md).

## V6 baitboat — one-click, explicitly accepted capacity compromise (candidate)

`baitboat-compromise-recovery-v1.php` is an independently gated addition to
the **already public V5**, not a rewrite of its source, affiliate links, or
dated stock exclusions. When an unavailable 2/2.5 kg model is the sole match,
and a non-excluded model satisfies the same range, GPS, sonar, and budget at
lower capacity, the visitor sees the precise tradeoff and a button to
recalculate. Nothing silently downgrades the requirements. The product link
appears only after the visitor chooses that new capacity. If the remaining
conditions cannot be met, the existing neutral category fallback remains.

Release: install the reviewed plugin through the existing Git deployment path;
then a WordPress administrator with `manage_options` must explicitly approve
the exact candidate SHA at `Tools → Na-Ryby kompromisy`
(`/wp-admin/tools.php?page=nry-baitboat-compromise`). GitHub merge, deploy,
and CI **are not publication**. Independent public verification must find
`data-nry-baitboat-rc="v6-compromise-recovery"`,
`X-NRY-Baitboat-Compromise-SHA256`, both the 2/2.5 kg opt-in flows and the
unchanged CJ property. Rollback disables V6 and restores V5 immediately.
This does not verify live stock, GA4 conversions, or CJ commissions.


## CJ affiliate routing pilot — 13 November 2026

Module `baitboat-affiliate-release-v1.php` implements an **opt-in, reversible**
Chyť a pusť affiliate layer for the verified Na-ryby.eu CJ property 8287231
and approved creative 15734253. Its supported selectors are the existing
V3 boat picker (six exact products, two exact accessories, one category) and
canonical direct HTTPS product links to `www.chytapust.cz` in rendered WordPress
article/page content. Other merchants, preexisting tracked URLs and WordPress
stored post contents remain untouched. Uncertain product URLs (query strings,
fragments, alternate hostnames, extra path segments) fail closed. Converted
article links receive `rel=sponsored nofollow noopener noreferrer` and a
visible affiliate notice. No false claims of tracked sales are made.

Git deployment alone does **not** enable routing. The previous approved V3
remains intact, byte-for-byte. An administrator checks Tools → Na-Ryby CJ
Affiliate (`/wp-admin/tools.php?page=nry-cj-affiliate-release`) and clicks
**Apply CJ affiliate routing** after reviewing the exact transformed asset
SHA. Approval is bound to the current verified V3 asset hash; any source or
transformation drift stops the layer. **Rollback CJ affiliate routing** restores
the existing V3 and original article merchant links without database rewrites.
After Apply, independently confirm the public `data-nry-baitboat-rc="v4-cj"`,
`X-NRY-Baitboat-Affiliate-SHA256` and 21 tracked link occurrences, plus one
published article containing a direct eligible merchant product link. This
is link-routing readiness, **not** evidence of approved/paid CJ commissions.

Source: curated release from the private Prometheus growth repository.
This public repository contains only PHP plugin code and a bounded editorial manifest.
No WordPress passwords, API tokens, publisher IDs, affiliate credentials or private project files.

Install/update this repository as a WordPress plugin using Deployer for Git.
Branch: main; plugin folder: na-ryby-git-publisher.

Deploying plugin code is NOT equivalent to editing the WordPress database.
The plugin deliberately requires an admin to review the rows at
Tools > Na-Ryby Git Publisher and click Apply once after a new manifest.
No article mutation on activation, Git pull, webhook or plugin update.
Legacy schema v1 is immutable (posts 52975 and 118517 already applied).
Schema v2 supports 1-25 reviewed source-SHA-bound internal guidance inserts.
Schema v3 adds bounded context-specific decisions and plain-text factual corrections.
Schema v4 adds source-and-candidate-SHA-bound structural cleanup in batches of up to 25 posts.
Protected measurement IDs 38064 and 42671 are always excluded.

Future content batches must have exact reviewed IDs, slugs and safe anchors.
No public write endpoints or unattended editorial mutations are enabled.

## V5 — dva nákupní průvodce bez WPVibe

Manifest `buyer-rescue-two-50011-53630-20261025-v1` je uzamčen pouze na články
`50011` (starší kaprové pruty z roku 2020) a `53630` (výběr růžového prutu).

Git Publisher v0.5 získává původní obsah přímo přes `get_post()` **na serveru WordPressu**,
bez WPVibe nebo vnějších REST zápisů. Kontroluje stav publikace, slug, identitu,
datum poslední změny a přesnou bytovou délku původního textu. Jakýkoli nesoulad
blokuje **celou dvoučlánkovou dávku**, nic se nepublikuje. Před zápisem uloží
neměnnou zálohu obou původních HTML textů do neveřejné WP option
`nry_gp_backup_<md5(batch_id)>` (autoload vypnuto). Každý zápis přepočítá SHA
aktuálního serverového zdroje; po `wp_update_post()` ověří SHA výsledku.
V případě neúspěchu se pokusí obnovit původní obsah.

Obsah je jen předřazen na začátek existujícího článku; původní text, affiliate
odkazy, obrázky a shortcodes zůstávají doslova beze změny. Nové odkazy smějí
směřovat pouze na články v `https://na-ryby.eu/`. Žádné skripty, formuláře,
externí cíle, nepovolené HTML, změna URL ani automatický cron publishing.

**Nasazení není publikace.** Po aktualizaci repozitáře WordPress pluginu
z GitHub `main` otevřete ve správě WordPressu
`Nástroje > Na-Ryby Git Publisher`
(`/wp-admin/tools.php?page=nry-git-publisher`).
U obou položek musí být `ready`, až poté klikněte
`Zapsat ověřené změny do WordPressu`.
Po úspěšném zápisu je stav `applied_and_verified`, při dalším zobrazení
obě položky `already_applied`. Při `blocked` nezkoušejte vynucený zápis;
nejdřív zkontrolujte změnu původního článku a schválený manifest.

Zveřejnění v této verzi je úmyslně podmíněno jediným kliknutím administrátora.

## V6 — čtyři odlišné nákupní otázky k rybářským křeslům

Manifest `chair-decision-four-20261025-v1` je pevně omezen na články:
`34882` feederové křeslo, `34905` ověřená nosnost 200 kg, `34921`
podnožka proti samostatnému lehátku a `35026` bezpečné elektrické vyhřívání.
Žádné již publikované články z předchozích dávek ani ochranné kohorty nejsou součástí.

Získání původního `post_content` a zápis probíhají pouze uvnitř WordPressu.
Veřejný REST poskytuje jen renderovaný obsah, ne věrohodný přesný počet bytů
původního HTML. Proto v6 místo uhodnutého `source_bytes` používá
identitu + přesné `post_modified_gmt` z veřejného WordPress API +
předem určený bezpečný interval 6000–25000 bytů; samotný původní obsah
a jeho SHA se uloží při serverovém preflightu a znovu ověří bezprostředně
před každým zápisem. Záloha do neveřejné WordPress option je povinná
a musí se ověřit před prvním zápisem. Všechny čtyři články se
odmítnou jako celek, pokud jediný nesplní preflight.

Nový obsah se jen předřazuje na začátek, původní odkazy, obrázky,
shortcodes i obchodní tracking zůstávají beze změny. Editor smí vkládat
pouze bezpečné HTML s interními odkazy. Publikaci nadále spouští
správce na `Nástroje > Na-Ryby Git Publisher`; samotný merge/deploy
ani GitHub test **nepíší do databáze WordPressu**.

V4/V5 jsou zachovány pro zpětnou kompatibilitu. Unit testy regresí
v5 a test nové v6 dávky se spouštějí v GitHub Actions.

## V7 — čtyři další konkrétní nákupní situace (bez WPVibe)

Pevně omezené post ID: 34913 (nosnost 120 kg), 34977 (nosnost 160 kg),
35003 (vysoké opěradlo a příliš silné sliby o bolesti zad),
35011 (Mivardi — přesná modelová řada a kompatibilita).
Všechny čtyři byly zjištěny veřejným WordPress REST jako publikované,
bez předchozího redakčního markeru, se změnou z roku 2023; historicky
`UPDATE_EXPAND_REVIEW` podle ověřené route-specific evidence 9/2026.

Schéma 7 používá stejné přísné on-server preflight, ochranu původního
`post_content`, zpětnou obnovu a soukromou zálohu jako v6.
Přesně kontroluje identitu, datum poslední změny a bezpečný interval
velikosti zdroje. Jestli jediný článek neprojde, nepublikuje žádný.
Interní prolinkování cílí na ověřené praktické průvodce místo
historicky chráněného obchodního hubu, kde byly zjištěny neověřené
výrobní/prodejní sliby. Žádná původní komerční URL není přepsána.

**GitHub merge není publikování článků.** Po aktualizaci pluginu přes
Deployer for Git otevřete `/wp-admin/tools.php?page=nry-git-publisher`,
ověřte čtyři stavy `ready`, potom pouze jednou stiskněte Apply.
Dřívější v5/v6 dávky zůstávají nezměněné. Přesnou publikaci
dokládá nový nezávislý public marker audit.

## V0.8 — jeden měřitelný SEO snippet experiment bez WPVibe

Nová samostatná obrazovka **Nástroje > Na-Ryby SEO CTR pilot**
(`/wp-admin/tools.php?page=nry-seo-ctr-pilot`) je pevně svázána s post ID
`42401` a slugem
`jednoduchy-navod-jak-vyuzivat-pipaky-na-ryby-vetsinou-ucinne`.

Podklad z aktuálního GSC (24. 7.–21. 10. 2026):
799 page-level impressions / 1 click, průměrná pozice 8,22.
Dominantní GSC query+page: „pípáky na ryby“ 383/0, „pipaky na ryby“
103/0, „pípák na ryby“ 59/0; podrobnosti v issue
`Rastty/prometheus-growth-os#997`. GSC query report neobsahuje
anonymizované dotazy a nelze jeho počty zaměňovat za celkové.

**Změna pouze Yoast SEO polí:**
`_yoast_wpseo_title` na
`Pípáky na ryby: jak vybrat, nastavit a používat` a
`_yoast_wpseo_metadesc` na stručný věcný popis nastavení,
citlivosti a sady s příposlechem. Žádná změna WordPress
`post_title`, URL, `post_content`, canonical, obrázků ani href.

Před zápisem přímou serverovou WP funkcí `get_post()` ověřit přesné
post ID, slug, stav published, předchozí datum změny
`2026-10-23 06:34:54`, původní Yoast meta hodnoty, typ a SHA
obsahu. Před zápisem se uloží nezaměnitelná, neveřejná záloha původního
obsahu (SHA) a metadat jako WP option s vypnutým autoloadem.
Při neočekávaném stavu blokace nebo rollback.
Opravdu nic se nepublikuje automaticky při GitHub merge ani deploy.

Samostatný administrační formulář s capability `manage_options`
a nonce spouští jednorázový Apply, potom zobrazuje
`applied_and_verified` nebo přesný blokující stav.
Opakované kliknutí je idempotentní. Dřívější HTML vydání v0.7
zůstává beze změny. **Nezaměňujte GitHub CI/merge za skutečný
SEO snippet na webu**: po Apply je nutno ověřit veřejné Yoast
`yoast_head_json.title` / `description` a samotné renderované meta.
Google může ve výsledcích zobrazit upravený vlastní snippet.

## V0.9 — samostatný checklist (nová URL, explicitní admin Apply)

**Release candidate, not live until verified.** Product source: private
`Rastty/prometheus-growth-os` merged PR #1085; technical handoff #1086.
The self-contained HTML is pinned by SHA-256 **at the time of admin approval**.
The page is served at `https://na-ryby.eu/co-sbalit-na-ryby/` only after the
administrator approves its exact installed bytes.

The publisher v0.9 adds `checklist-release-v1.php` and
`assets/checklist-standalone.html`. There is **no WordPress post write**,
theme change, affiliate change, homepage replacement, automatic activation
or REST write. Existing editorial manifest and admin Apply remain unchanged.
No new route is exposed on Git pull until explicit approval.

Release checklist (technical owner only, not permission to skip gates):

1. Review and merge only with all required CI green. Install/update plugin
   through the existing **authorized** Deployer for Git path, not via
   ad-hoc REST retries. Check plugin v0.9 is actually active.
2. Confirm that neither WP pages nor posts own the slug
   `co-sbalit-na-ryby`, and the installed origin is exactly
   `https://na-ryby.eu`. The server-side preflight blocks a collision.
3. In WordPress, open **Tools → Na-Ryby Checklist Release**
   (`/wp-admin/tools.php?page=nry-checklist-release`). Review the displayed
   SHA-256, absence of collision, and exact target. Administrator
   `manage_options` + nonce must click **Apply**. No scheduled job,
   webhook, Git merge or remote REST call may impersonate this step.
4. The admin receipt after Apply is **approved_pending_public_readback**,
   *not* deployed/verified. Independently request the public URL and
   compare the `X-NRY-Checklist-Asset-SHA256` header to the approved SHA,
   HTML marker, canonical, script integrity, and a real browser at
   360/390/768/1280. Test storage, print, share query, keyboard and
   accessibility. Only then issue a dated production receipt.
5. If public verification fails, use **Rollback: vypnout checklist URL**
   on the same admin screen; check the route is no longer served and record
   the receipt. The rollback does not touch existing posts or affiliate links.

An update to the HTML changes its SHA and **automatically fails closed**
until rollback and a new admin Apply. Route interception is exact-path only,
including optional share query parameters; existing URLs remain untouched.
The response disallows network requests and external scripts via CSP and
does not collect email or transmit fishing location. This release is separate
from editorial batches and does not clear intermittent REST 401 issue #865.


## V0.11 — existing `/poradce-vybavy/` update gate (NOT staged or live)

The existing advisor is WordPress page **119865**, not an empty slug.
The historical new-page publisher cannot update it. This plugin adds a
**separate admin-only** release/rollback path at
`Tools → Na-Ryby Advisor Release`. No candidate HTML or approval manifest
is included with this code-only PR. On a clean install the screen must report
`reviewed_manifest_or_candidate_not_staged`, with **no Apply button and no
WordPress writes**.

Before a later, separately reviewed release, stage both files:
`advisor-existing-page-v1.json` and
`assets/advisor-existing-page-v1.html`. The latter must contain the **exact
complete WordPress post_content**, not a standalone HTML document. The
manifest must include schema 1, exact page ID/slug, fresh authenticated source
SHA-256 and `post_modified_gmt`, candidate SHA-256, explicit
`admin_apply_required`, and an exact-candidate-bound 108-scenario browser
receipt (0 expired offer clickouts, timestamp within 72 hours, reviewed
GitHub Actions run URL). A URL in the manifest is a review pointer, not proof
of live publication or GA4 delivery. All explicit external destinations,
including existing CJ tracking, must remain byte-identical and in order.

At Apply, the plugin rechecks the exact current page, source SHA and modified
time on-server; serializes the writer; persists an immutable private original
snapshot before any write; and verifies local candidate SHA after the one
`wp_update_post`. Only an authenticated WordPress administrator with
`manage_options` and a valid nonce can invoke the UI action. No cron, REST
retry, webhook or Git merge performs the update. If the source drifts, the
release blocks. A post-write local receipt is
`applied_pending_independent_public_readback`, **never LIVE**.

After authorized admin Apply, independently verify authenticated WordPress
readback, canonical public HTML, the real browser's full 108-case stale-offer
behavior, all 14 preserved CJ routes, GA4 wiring and rollback availability.
Use the same admin screen for exact-SHA rollback if public verification fails.
Rollback refuses to overwrite a concurrent editor's changed content. The
private original snapshot remains immutable after rollback; a subsequent
release needs a separately reviewed versioned plan.

The old HTTP-401 blocker and merchant feed/GA4 unknowns remain; this is an
on-server guarded path, not an authorization to publish or a claim that the
expired-offer problem has been fixed in production.

## V0.11 — read-only exact source capture (no WordPress write)

The existing-advisor admin page at `Tools → Na-Ryby Advisor Release`
(`tools.php?page=nry-advisor-existing-release`) now shows a **read-only**
source SHA-256, `post_modified_gmt`, byte length and CJ route occurrence count
even when no reviewed replacement candidate/manifest is staged. An administrator
with `manage_options`, `edit_post(119865)` and `unfiltered_html` can
download the **exact raw `post_content` bytes** via a nonce-protected
`admin-post.php` action. It is not a public REST endpoint, has no automatic
writer, sends no secrets to GitHub and does not persist a backup or receipt.
The download is private source material: do not paste it into a public PR,
issue, Actions log or third-party service without separate review.

The source SHA, modified timestamp and bytes are a **capture**, not a
publication authorization. Build a separately reviewed exact full-content
candidate and a candidate-bound 108-scenario zero-expired-clickout receipt;
preserve all CJ routes and external destinations. At explicit admin Apply the
plugin checks the live source SHA and modified timestamp again and blocks on
drift. No new release is considered live until independent authenticated REST,
public HTML, browser and rollback verification. The historical REST HTTP 401
root cause is not resolved by this export path.
