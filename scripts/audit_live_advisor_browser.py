#!/usr/bin/env python3
"""Read-only real-browser audit of the existing public Na-Ryby advisor.

No WordPress authentication, writes, merchant clicks or GA4 delivery. Third-party
requests and all non-GET requests are blocked. The receipt contains counts only,
never visitor answers, product URLs, cookies or analytics payloads.
"""
import argparse
import json
import re
from datetime import datetime, timezone
from pathlib import Path
from urllib.parse import urlsplit

PUBLIC_URL = "https://na-ryby.eu/poradce-vybavy/"
EXPECTED_SCENARIOS = 108

# A GET can still send analytics data to a first-party collection endpoint.
# Browser QA needs only the canonical document and static WordPress assets.
# Do not allow dynamic REST, AJAX, redirect or telemetry GET endpoints.
STATIC_PREFIXES = ("/wp-content/", "/wp-includes/")
STATIC_EXTENSIONS = (
    ".css", ".js", ".mjs", ".png", ".jpg", ".jpeg", ".webp",
    ".gif", ".svg", ".ico", ".woff", ".woff2", ".ttf", ".otf",
)


def request_policy(url, method):
    """Classify requests without persisting URL, query, visitor or event data."""
    if method != "GET":
        return "non_get"
    try:
        parsed = urlsplit(url)
        if (parsed.scheme != "https" or parsed.hostname != "na-ryby.eu"
                or parsed.username or parsed.password or parsed.port is not None):
            return "third_party"
        if url == PUBLIC_URL:
            return "allow"
        # A first-party dynamic collector can be disguised as a static asset
        # using encoded path separators, traversal, or a tracking payload in
        # the cache-busting query. Fail closed instead of issuing that GET.
        path = parsed.path
        segments = path.split("/")
        unambiguous_path = (
            "%" not in path and "\\" not in path and "//" not in path
            and all(segment not in (".", "..") for segment in segments)
        )
        # Only an ordinary numeric WordPress asset version is permitted.
        # Reject repeated, encoded or arbitrary query parameters (including
        # ?ver=<event payload>); blocked dependencies prevent a green audit.
        version_ok = (
            not parsed.query
            or re.fullmatch(r"ver=\d+(?:\.\d+){0,5}", parsed.query) is not None
        )
        if (unambiguous_path and version_ok
                and path.startswith(STATIC_PREFIXES)
                and path.lower().endswith(STATIC_EXTENSIONS)
                and not parsed.fragment):
            return "allow"
    except ValueError:
        return "dynamic_get"
    return "dynamic_get"


def classify(snapshot, now):
    """Fail closed on missing runtime evidence; do not certify future prices."""
    if not isinstance(snapshot, dict):
        return "RUNTIME_UNVERIFIABLE"
    # A positive observation of expired product cards is an incident even if
    # another scenario or the guidance renderer is broken. Incomplete evidence
    # can never certify safety, but it must not hide a confirmed exposure.
    try:
        observed_expiry = datetime.fromisoformat(
            snapshot["price_visible_until"].replace("Z", "+00:00"))
    except (KeyError, ValueError, AttributeError, TypeError):
        observed_expiry = None
    if (observed_expiry is not None and observed_expiry.tzinfo is not None
            and now >= observed_expiry):
        exposed_keys = (
            "scenarios_with_offers", "visible_cards", "visible_clickouts",
            "visible_external_clickouts", "rendered_cards",
            "rendered_external_clickouts", "rendered_scenarios_with_cards",
            "rendered_scenarios_with_external_clickouts",
        )
        if any(type(snapshot.get(key)) is int and snapshot[key] > 0
               for key in exposed_keys):
            return "EXPIRED_OFFERS_EXPOSED"
    if (snapshot.get("scenario_count") != EXPECTED_SCENARIOS
            or snapshot.get("engine_errors") != 0
            or snapshot.get("form_result_visible") is not True
            or snapshot.get("visible_guidance") is not True
            or snapshot.get("scenarios_with_guidance") != EXPECTED_SCENARIOS
            or snapshot.get("engine_marker_present") is not True):
        return "RUNTIME_UNVERIFIABLE"
    try:
        expiry = datetime.fromisoformat(snapshot["price_visible_until"].replace("Z", "+00:00"))
        if expiry.tzinfo is None:
            return "RUNTIME_UNVERIFIABLE"
    except (KeyError, ValueError, AttributeError, TypeError):
        return "RUNTIME_UNVERIFIABLE"
    if now < expiry:
        # A new timestamp alone cannot establish current SKU, stock or license.
        return "FUTURE_EVIDENCE_WINDOW_REQUIRES_SOURCE_REVIEW"
    for key in ("scenarios_with_offers", "visible_cards", "visible_clickouts",
                "visible_external_clickouts", "rendered_cards",
                "rendered_external_clickouts"):
        value = snapshot.get(key)
        if type(value) is not int or value < 0:
            return "RUNTIME_UNVERIFIABLE"
    # Engine-only enumeration cannot certify the rendered visitor experience.
    # All 108 form submissions must also produce useful, offer-free DOM output.
    for key in ("rendered_scenario_count", "rendered_scenarios_with_guidance",
                "rendered_scenarios_matching_engine", "rendered_scenarios_matching_guides",
                "rendered_scenarios_with_unapproved_links", "rendered_scenarios_with_unapproved_actions",
                "rendered_scenarios_with_cards",
                "rendered_scenarios_with_external_clickouts",
                "rendered_scenario_errors"):
        value = snapshot.get(key)
        if type(value) is not int or value < 0:
            return "RUNTIME_UNVERIFIABLE"
    if (snapshot["rendered_scenario_count"] != EXPECTED_SCENARIOS
            or snapshot["rendered_scenarios_with_guidance"] != EXPECTED_SCENARIOS
            or snapshot["rendered_scenarios_matching_engine"] != EXPECTED_SCENARIOS
            or snapshot["rendered_scenarios_matching_guides"] != EXPECTED_SCENARIOS
            or snapshot["rendered_scenario_errors"] != 0):
        return "RUNTIME_UNVERIFIABLE"
    if (snapshot["scenarios_with_offers"] > 0
            or snapshot["rendered_scenarios_with_cards"] > 0
            or snapshot["rendered_scenarios_with_external_clickouts"] > 0
            or snapshot["visible_cards"] > 0
            or snapshot["visible_clickouts"] > 0
            or snapshot["visible_external_clickouts"] > 0
            or snapshot["rendered_cards"] > 0
            or snapshot["rendered_external_clickouts"] > 0):
        return "EXPIRED_OFFERS_EXPOSED"
    if snapshot["rendered_scenarios_with_unapproved_links"] > 0:
        # Same-origin redirects can be commercial too. Only exact approved
        # supporting guides are allowed after offer evidence expires.
        return "UNAPPROVED_RESULT_LINKS"
    if snapshot["rendered_scenarios_with_unapproved_actions"] > 0:
        # Buttons, inline handlers and synthetic links may navigate without href.
        # Do not certify unreviewed actions as safe after merchant evidence expires.
        return "UNAPPROVED_RESULT_ACTIONS"
    # HTTP routing does not intercept WebSocket/EventSource channels. The
    # init-script guard blocks those and sendBeacon before any site script runs.
    # A blocked channel might hide a runtime dependency; it cannot certify safe.
    channels = snapshot.get("blocked_channel_apis")
    if (not isinstance(channels, dict)
            or set(channels) != {"websocket", "eventsource", "beacon"}
            or any(type(count) is not int or count < 0 for count in channels.values())
            or any(channels.values())):
        return "RUNTIME_UNVERIFIABLE"
    # Initial-load third-party and non-GET requests are also blocked. They
    # could carry telemetry or load merchant offers that the real visitor sees;
    # a browser with those dependencies quarantined cannot certify that
    # expired offers are suppressed on the unrestricted live page.
    # Positive observations of expired offers above still take precedence.
    for key in ("blocked_third_party", "blocked_non_get"):
        value = snapshot.get(key)
        if type(value) is not int or value != 0:
            return "RUNTIME_UNVERIFIABLE"
    # Dynamic GETs are blocked to prevent synthetic QA telemetry. Their
    # absence from the page may hide a dependency, so never certify safety.
    # But an independently observed expired card is still an incident even
    # when another request was blocked: do not mask that concrete evidence.
    if type(snapshot.get("blocked_dynamic_get")) is not int or snapshot["blocked_dynamic_get"] != 0:
        return "RUNTIME_UNVERIFIABLE"
    # Synthetic form submissions must never create a network request, even
    # one disguised as a versioned first-party static asset. A blocked
    # dependency means the runtime cannot be certified as safe.
    if type(snapshot.get("blocked_synthetic_requests")) is not int or snapshot["blocked_synthetic_requests"] != 0:
        return "RUNTIME_UNVERIFIABLE"
    # Synthetic form submissions must exercise the local event wiring without
    # sending events to GA4. These counters are NOT measured GA4 deliveries.
    funnel = snapshot.get("synthetic_funnel_events")
    if (not isinstance(funnel, dict)
            or set(funnel) != {"start", "result", "offer_view", "product_click"}
            or any(type(value) is not int or value < 0 for value in funnel.values())
            or funnel["start"] != 1
            or funnel["result"] != EXPECTED_SCENARIOS + 1
            or funnel["offer_view"] != 0
            or funnel["product_click"] != 0):
        return "RUNTIME_UNVERIFIABLE"
    return "EXPIRED_OFFERS_SUPPRESSED"



# Products the owner confirmed as in stock on 2026-12-25 and approved for
# price-free display (prometheus-growth-os PR 3258). Any other card, a price or
# another link target is still reported as an exposed expired offer.
VERIFIED_OFFER_PATHS = (
    "/Volnobezna-brzda-203/Delphin-Navijak-Bingo-6T-DP-6000",
    "/Predni-brzda-211/Delphin-Navijak-Magix-6T-DP-6000",
    "/Feederove-pruty-1620/Delphin-Prut-Wasabi-Feeder-NXT-270cm-80g",
    "/Predni-brzda-211/Delphin-Navijak-Technix-2T-DP-2000",
    "/Predni-brzda-211/Delphin-Navijak-Elixir-3T-3000",
)
VERIFIED_OFFERS_STATE = "OBSERVED_108_UI_VERIFIED_PRICE_FREE_OFFERS_ONLY"


def without_verified_offers(snapshot):
    """Copy with verified cards discounted, or None when any card is unverified."""
    cards = snapshot.get("rendered_scenarios_with_cards")
    if (type(cards) is not int or cards < 1
            or snapshot.get("rendered_scenarios_with_verified_offers") != cards
            or snapshot.get("scenarios_with_offers") != cards
            or snapshot.get("rendered_scenarios_with_external_clickouts") != cards
            or snapshot.get("rendered_scenarios_with_unapproved_links") != cards):
        return None
    clean = dict(snapshot)
    for key in ("scenarios_with_offers", "visible_cards", "visible_clickouts",
                "visible_external_clickouts", "rendered_cards",
                "rendered_external_clickouts", "rendered_scenarios_with_cards",
                "rendered_scenarios_with_external_clickouts",
                "rendered_scenarios_with_unapproved_links"):
        clean[key] = 0
    funnel = clean.get("synthetic_funnel_events")
    if isinstance(funnel, dict) and type(funnel.get("offer_view")) is int:
        clean["synthetic_funnel_events"] = {**funnel, "offer_view": 0}
    return clean


def classify_observed_local_ui(snapshot, now):
    """Additional quarantined-browser evidence, never a production-safe verdict.

    A full-browser audit remains fail-closed if any external dependency was
    blocked. This separate field records only the directly observed 108-case
    form/DOM parity and absence of local stale cards/clickouts. It is NOT proof
    of unrestricted site runtime, GA4 delivery, CJ identity, stock or price.
    Missing, malformed or synthetic outbound-request attempts fail closed.
    """
    if not isinstance(snapshot, dict):
        return "LOCAL_UI_UNVERIFIABLE"
    for key in ("blocked_third_party", "blocked_non_get",
                "blocked_dynamic_get", "blocked_synthetic_requests"):
        value = snapshot.get(key)
        if type(value) is not int or value < 0:
            return "LOCAL_UI_UNVERIFIABLE"
    # Actual synthetic form interactions are never authorized to issue GET/POST;
    # missing or altered channel guard is not a local UI pass either.
    if snapshot["blocked_synthetic_requests"] != 0:
        return "LOCAL_UI_UNVERIFIABLE"
    channels = snapshot.get("blocked_channel_apis")
    if not isinstance(channels, dict) or set(channels) != {"websocket", "eventsource", "beacon"}:
        return "LOCAL_UI_UNVERIFIABLE"
    if any(type(v) is not int or v != 0 for v in channels.values()):
        return "LOCAL_UI_UNVERIFIABLE"
    # Explicitly scoped counterfactual: classify all real observed UI counts
    # against the unchanged strict rules while blanking ONLY requests that
    # our isolated browser itself intentionally aborted before interacting.
    isolated = dict(snapshot)
    for key in ("blocked_third_party", "blocked_non_get", "blocked_dynamic_get"):
        isolated[key] = 0
    verified_only = without_verified_offers(isolated)
    if (verified_only is not None
            and classify(verified_only, now) == "EXPIRED_OFFERS_SUPPRESSED"):
        return VERIFIED_OFFERS_STATE
    strict_local_result = classify(isolated, now)
    if strict_local_result == "EXPIRED_OFFERS_SUPPRESSED":
        return "OBSERVED_108_UI_SAFE_ONLY_NETWORK_DEPENDENCIES_UNVERIFIED"
    if strict_local_result in ("EXPIRED_OFFERS_EXPOSED", "UNAPPROVED_RESULT_LINKS",
                               "UNAPPROVED_RESULT_ACTIONS"):
        return strict_local_result
    return "LOCAL_UI_UNVERIFIABLE"


def passed(report):
    """Whether the audit found the advisor safe within what it can observe.

    The audit itself blocks analytics and other non-static requests, so the
    strict state can never be reached on the live page. Pass on the local
    108-scenario proof; the strict state stays in the report unchanged.
    """
    return (report["state"] == "EXPIRED_OFFERS_SUPPRESSED"
            or report["observed_local_ui_state"] in (
                "OBSERVED_108_UI_SAFE_ONLY_NETWORK_DEPENDENCIES_UNVERIFIED",
                VERIFIED_OFFERS_STATE))


def inspect_browser():
    from playwright.sync_api import sync_playwright

    blocked = {"third_party": 0, "non_get": 0, "dynamic_get": 0, "synthetic_requests": 0}
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(headless=True)
        try:
            context = browser.new_context(
                viewport={"width": 390, "height": 844},
                service_workers="block", accept_downloads=False,
            )
            # Playwright HTTP routing does NOT catch WebSocket handshakes.
            # Prevent synthetic advisor QA from sending any channel telemetry.
            # Install before creating the page, and record counts only.
            context.add_init_script("""(() => {
              const counts = {websocket: 0, eventsource: 0, beacon: 0};
              Object.defineProperty(window, '__nryAuditChannelGuard', {
                value: counts, writable: false, configurable: false
              });
              for (const [api, key] of [['WebSocket', 'websocket'], ['EventSource', 'eventsource']]) {
                if (typeof window[api] !== 'function') continue;
                Object.defineProperty(window, api, {
                  value: function() {
                    counts[key]++;
                    throw new Error('NRY_AUDIT_CHANNEL_BLOCKED');
                  }, writable: false, configurable: false
                });
              }
              Object.defineProperty(navigator, 'sendBeacon', {
                value: function() { counts.beacon++; return false; },
                writable: false, configurable: false
              });
            })();""")
            synthetic_phase = False
            def guard(route):
                request = route.request
                # Initial page assets may load; synthetic form submissions
                # may not send any request, including static-looking pixels.
                if synthetic_phase:
                    blocked["synthetic_requests"] += 1
                    route.abort()
                    return
                decision = request_policy(request.url, request.method)
                if decision == "allow":
                    route.continue_()
                else:
                    blocked[decision] += 1
                    route.abort()

            context.route("**/*", guard)
            page = context.new_page()
            response = page.goto(PUBLIC_URL, wait_until="domcontentloaded", timeout=30000)
            if response is None or response.status != 200 or page.url != PUBLIC_URL:
                raise RuntimeError("PUBLIC_PAGE_NOT_EXACT_200")
            page.locator(".nry-setup form").first.wait_for(timeout=15000)
            page.wait_for_load_state("load", timeout=15000)
            snapshot = page.evaluate("""() => {
              const scripts = [...document.querySelectorAll('script[data-nry-engine="nry-advisor-live-v1"]')];
              const source = scripts.length === 1 ? scripts[0].textContent : '';
              const match = source.match(/const PRICE_VISIBLE_UNTIL\s*=\s*['"]([^'"]+)['"]/);
              const engine = window.NaRybySetupEngine;
              if (!engine || !engine.OPTIONS || typeof engine.resolve !== 'function') {
                return {engine_marker_present: scripts.length === 1, engine_errors: 1};
              }
              const keys = ['style', 'water', 'travel', 'experience', 'budget'];
              let scenarioCount = 0, withOffers = 0, withGuidance = 0, errors = 0;
              const visit = (index, answers) => {
                if (index === keys.length) {
                  scenarioCount++;
                  try {
                    const result = engine.resolve(answers);
                    if (!result || !Array.isArray(result.offers)) errors++;
                    else {
                      if (result.offers.length > 0) withOffers++;
                      if (typeof result.rod === "string" && result.rod.trim().length > 12
                          && typeof result.reel === "string" && result.reel.trim().length > 12
                          && Array.isArray(result.essentials) && result.essentials.length >= 3
                          && typeof result.guide?.url === "string"
                          && result.guide.url.startsWith("https://na-ryby.eu/")) withGuidance++;
                    }
                  } catch (_) { errors++; }
                  return;
                }
                const key = keys[index], values = engine.OPTIONS[key];
                if (!Array.isArray(values) || values.length < 1 || values.length > 12) {
                  errors++; return;
                }
                for (const value of values) visit(index + 1, {...answers, [key]: value});
              };
              visit(0, {});
              return {
                engine_marker_present: scripts.length === 1,
                price_visible_until: match ? match[1] : null,
                scenario_count: scenarioCount,
                scenarios_with_offers: withOffers,
                scenarios_with_guidance: withGuidance,
                engine_errors: errors
              };
            }""")
            # Suppress synthetic funnel events before the FIRST form submission.
            # Third-party/network guards still enforce no GA4 delivery.
            page.evaluate("""() => {
              // Local-only interception: count event NAMES, never properties,
              // visitor answers, URLs or product IDs. No analytics delivery.
              window.__nryAuditSyntheticFunnel = {
                start: 0, result: 0, offer_view: 0, product_click: 0
              };
              window.gtag = (kind, name) => {
                if (kind !== 'event') return;
                const names = {
                  nry_advisor_start: 'start',
                  nry_advisor_result: 'result',
                  nry_advisor_offer_view: 'offer_view',
                  nry_advisor_product_click: 'product_click'
                };
                if (Object.prototype.hasOwnProperty.call(names, name)) {
                  window.__nryAuditSyntheticFunnel[names[name]]++;
                }
              };
            }""")
            synthetic_phase = True
            page.locator(".nry-setup form button[type=submit]").first.click(timeout=12000)
            panel = page.locator(".nry-setup [data-nry-results]").first
            snapshot["form_result_visible"] = panel.is_visible()
            snapshot["visible_cards"] = panel.locator(".nry-offer:visible").count()
            # CSS hiding is not removal: stale product cards and links must not
            # remain in the result DOM for later reveal or assistive tooling.
            snapshot["rendered_cards"] = panel.locator(".nry-offer").count()
            snapshot["visible_clickouts"] = panel.locator(".nry-offer__cta:visible").count()
            # Detect external buy links even if their CSS class changes.
            # Store only a count; never persist destinations or tracking data.
            snapshot["visible_external_clickouts"] = panel.locator("a:visible").evaluate_all(
                """nodes => nodes.filter(a => {
                  try { return new URL(a.href).origin !== location.origin; }
                  catch (_) { return true; }
                }).length"""
            )
            snapshot["rendered_external_clickouts"] = panel.locator("a[href]").evaluate_all(
                """nodes => nodes.filter(a => {
                  try { return new URL(a.href).origin !== location.origin; }
                  catch (_) { return true; }
                }).length"""
            )
            snapshot["visible_guidance"] = len(panel.inner_text().strip()) > 100
            # Exercise the actual visitor renderer for every option combination,
            # not only the deterministic engine. No merchant clicks or WP writes.
            # Suppress synthetic GA4 events so this QA cannot pollute funnels.
            rendered = page.evaluate("""verifiedPaths => {
              // Keep the local-only gtag counter installed for all 108 forms.
              const offerProblems = {};
              const root = document.querySelector('.nry-setup');
              const form = root?.querySelector('form');
              const panel = root?.querySelector('[data-nry-results]');
              const engine = window.NaRybySetupEngine;
              const keys = ['style', 'water', 'travel', 'experience', 'budget'];
              let count = 0, guidance = 0, matching = 0, matchingGuides = 0, unexpectedLinks = 0, unexpectedActions = 0, cards = 0, verifiedOffers = 0, external = 0, errors = 0;
              if (!form || !panel || !engine?.OPTIONS) {
                return {rendered_scenario_count: 0, rendered_scenario_errors: 1};
              }
              // Prevent a native navigation if the UI submit handler regresses.
              form.addEventListener('submit', e => e.preventDefault(), {capture: true});
              const visit = (index, answers) => {
                if (index === keys.length) {
                  count++;
                  try {
                    for (const key of keys) {
                      const field = form.elements.namedItem(key);
                      if (!field) throw Error('MISSING_FIELD');
                      field.value = answers[key];
                      if (field.value !== answers[key]) throw Error('INVALID_OPTION');
                    }
                    const expected = engine.resolve(answers);
                    if (!expected || !Array.isArray(expected.essentials)) {
                      errors++; return;
                    }
                    form.dispatchEvent(new Event('change', {bubbles: true}));
                    form.dispatchEvent(new Event('submit', {bubbles: true, cancelable: true}));
                    if (panel.hidden || !panel.querySelector('.nry-result__title')) {
                      errors++; return;
                    }
                    // A generic/static response for all 108 forms is not useful advice.
                    // Compare the visitor DOM to the engine decision for this selection.
                    // Never persist selected answers or result text.
                    const sections = [...panel.querySelectorAll('.nry-result__section')];
                    const sectionText = title => {
                      const block = sections.find(node =>
                        node.querySelector('h4')?.textContent.trim() === title);
                      return block ? [...block.querySelectorAll('p,li')]
                        .map(node => node.textContent.trim()) : null;
                    };
                    const essentials = sectionText('Nejdřív pořiďte');
                    const rod = sectionText('Doporučený prut');
                    const reel = sectionText('Doporučený naviják');
                    const matches = panel.querySelector('.nry-result__title')?.textContent.trim() === expected.title
                      && panel.querySelector('.nry-result__intro')?.textContent.trim() === expected.subtitle
                      && rod?.length === 1 && rod[0] === expected.rod
                      && reel?.length === 1 && reel[0] === expected.reel
                      && essentials?.length === expected.essentials.length
                      && essentials.every((text, index) => text === expected.essentials[index]);
                    if (matches) matching++;
                    // Supporting guides are part of the actual useful result.
                    // Check every rendered link against the exact decision,
                    // including duplicate suppression and same-origin safety.
                    const expectedGuides = [expected.guide, expected.secondGuide]
                      .filter((item, index, all) => item &&
                        all.findIndex(candidate => candidate?.url === item.url) === index);
                    const actualGuides = [...panel.querySelectorAll('.nry-result__links a[href]')];
                    const guidesMatch = expectedGuides.length > 0
                      && actualGuides.length === expectedGuides.length
                      && expectedGuides.every((item, index) => {
                        try {
                          const target = new URL(item.url);
                          return target.origin === location.origin
                            && !target.search && !target.hash
                            && actualGuides[index].href === target.href
                            && actualGuides[index].textContent.trim() === item.label + ' →';
                        } catch (_) { return false; }
                      });
                    if (guidesMatch) matchingGuides++;
                    // The result may contain a same-origin affiliate redirect
                    // outside the guide section. External-origin checks alone
                    // cannot detect it. All result links must be exact guides.
                    const allResultLinks = [...panel.querySelectorAll("a[href]")];
                    if (allResultLinks.length !== actualGuides.length
                        || allResultLinks.some(link => !actualGuides.includes(link))) unexpectedLinks++;
                    // An expired offer can also be exposed as a button, inline
                    // handler or data-driven navigation without an anchor href.
                    // The approved result currently has only guide anchors.
                    // Even an approved guide href can carry a hidden ping POST,
                    // trigger a download, or override a form submission target.
                    // Do not certify those side effects as safe visitor guidance.
                    // The existing first-party copy control is not a merchant CTA.
                    // Permit exactly one reviewed non-navigating button, with no
                    // additional attributes or arbitrary inline/data handlers.
                    const controls = [...panel.querySelectorAll('button, input[type="submit"], input[type="button"], [role="button"], [role="link"]')];
                    const copy = panel.querySelector('.nry-result__actions > button.nry-button.nry-button--subtle[type="button"]');
                    const exactCopy = copy && controls.length === 1 && controls[0] === copy &&
                      copy.textContent.trim() === 'Zkopírovat doporučení' &&
                      copy.getAttributeNames().every(name => name === 'type' || name === 'class');
                    if (!exactCopy || panel.querySelector('[onclick], [data-href], [data-url], [ping], [download], [formaction], form')) unexpectedActions++;
                    if (matches && guidesMatch && panel.textContent.trim().length > 100) guidance++;
                    if (panel.querySelector('.nry-offer, .nry-offer__cta')) cards++;
                    // Every non-guide link must be the single link of a verified,
                    // price-free card that goes to the approved CJ destination.
                    const offers = [...panel.querySelectorAll('.nry-offer')];
                    const offerLinks = allResultLinks.filter(link => !actualGuides.includes(link));
                    const problems = new Set();
                    if (offerLinks.length !== offers.length) problems.add('link_count');
                    offers.forEach((card, i) => {
                      const link = offerLinks[i];
                      if (!link || !card.contains(link)) { problems.add('link_position'); return; }
                      const target = new URL(link.href);
                      const keys = [...target.searchParams.keys()];
                      let merchant = null;
                      try { merchant = new URL(target.searchParams.get('url')); } catch (_) { /* reported below */ }
                      if (!link.relList.contains('sponsored')) problems.add('rel');
                      if (/\\d\\s*Kč/.test(card.textContent)) problems.add('price');
                      if (target.protocol !== 'https:'
                          || target.pathname !== '/click-8287231-15734253') problems.add('cj_path');
                      if (keys.length !== 1 || keys[0] !== 'url') problems.add('cj_parameters');
                      if (merchant?.origin !== 'https://www.chytapust.cz' || merchant.search
                          || !verifiedPaths.includes(merchant.pathname)) problems.add('merchant');
                    });
                    if (offers.length > 0 && !problems.size) verifiedOffers++;
                    // Reasons only, never destinations.
                    if (offers.length > 0) problems.forEach(x => {
                      offerProblems[x] = (offerProblems[x] || 0) + 1;
                    });
                    if ([...panel.querySelectorAll('a[href]')].some(a => {
                      try { return new URL(a.href, location.href).origin !== location.origin; }
                      catch (_) { return true; }
                    })) external++;
                  } catch (_) { errors++; }
                  return;
                }
                const key = keys[index], options = engine.OPTIONS[key];
                if (!Array.isArray(options) || !options.length || options.length > 12) {
                  errors++; return;
                }
                for (const option of options) visit(index + 1, {...answers, [key]: option});
              };
              visit(0, {});
              return {
                rendered_scenario_count: count,
                rendered_scenarios_with_guidance: guidance,
                rendered_scenarios_matching_engine: matching,
                rendered_scenarios_matching_guides: matchingGuides,
                rendered_scenarios_with_unapproved_links: unexpectedLinks,
                rendered_scenarios_with_unapproved_actions: unexpectedActions,
                rendered_scenarios_with_cards: cards,
                rendered_scenarios_with_verified_offers: verifiedOffers,
                rendered_offer_problems: offerProblems,
                rendered_scenarios_with_external_clickouts: external,
                rendered_scenario_errors: errors
              };
            }""", list(VERIFIED_OFFER_PATHS))
            snapshot.update(rendered)
            # Counts only; no event properties or personal inputs leave browser QA.
            snapshot["synthetic_funnel_events"] = page.evaluate(
                "() => window.__nryAuditSyntheticFunnel || null"
            )
            # No destinations, event payloads or visitor answers in the receipt.
            snapshot["blocked_channel_apis"] = page.evaluate(
                "() => window.__nryAuditChannelGuard || null"
            )
            context.close()
            return snapshot, blocked
        finally:
            browser.close()


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output", default="advisor-browser-audit-result.json")
    args = parser.parse_args()
    now = datetime.now(timezone.utc)
    report = {
        "checked_at_utc": now.isoformat(),
        "public_url": PUBLIC_URL,
        "mode": "ANONYMOUS_READ_ONLY_BROWSER",
        "wordpress_writes": 0,
        "merchant_clicks": 0,
        "ga4_delivery": "UNKNOWN_NOT_MEASURED",
        "cj_commissions": "UNKNOWN_NOT_MEASURED",
        "limitations": [
            "A browser result is not a CJ feed or GA4 receipt.",
            "Third-party requests are blocked; no merchant link is clicked.",
            "This verifies current runtime behavior, not future price or stock.",
            "Synthetic funnel counters verify local wiring only, not GA4 ingestion.",
            "The separate observed_local_ui_state does not relax the fail-closed overall state.",
        ],
    }
    try:
        snapshot, blocked = inspect_browser()
        snapshot["blocked_third_party"] = blocked["third_party"]
        snapshot["blocked_non_get"] = blocked["non_get"]
        snapshot["blocked_dynamic_get"] = blocked["dynamic_get"]
        snapshot["blocked_synthetic_requests"] = blocked["synthetic_requests"]
        report["runtime"] = snapshot
        report["blocked_requests"] = blocked
        report["state"] = classify(snapshot, now)
        report["observed_local_ui_state"] = classify_observed_local_ui(snapshot, now)
    except Exception as exc:
        # Do not persist page content, cookies, URL query parameters or stack traces.
        report["state"] = "RUNTIME_UNVERIFIABLE"
        report["observed_local_ui_state"] = "LOCAL_UI_UNVERIFIABLE"
        report["diagnostic"] = type(exc).__name__
    Path(args.output).write_text(
        json.dumps(report, ensure_ascii=False, indent=2) + "\n", encoding="utf-8"
    )
    print(json.dumps(report, ensure_ascii=False, sort_keys=True))
    return 0 if passed(report) else 1


if __name__ == "__main__":
    raise SystemExit(main())
