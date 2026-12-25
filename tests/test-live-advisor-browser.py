#!/usr/bin/env python3
"""Offline fail-closed tests; never access the live site."""
import sys
import unittest
from datetime import datetime, timezone
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "scripts"))
from audit_live_advisor_browser import (
    classify, classify_observed_local_ui, passed, request_policy,
)

NOW = datetime(2026, 10, 31, 5, 0, tzinfo=timezone.utc)


def safe():
    return {
        "engine_marker_present": True,
        "blocked_third_party": 0,
        "blocked_non_get": 0,
        "blocked_dynamic_get": 0,
        "blocked_synthetic_requests": 0,
        "blocked_channel_apis": {"websocket": 0, "eventsource": 0, "beacon": 0},
        "synthetic_funnel_events": {
            "start": 1, "result": 109, "offer_view": 0, "product_click": 0,
        },
        "price_visible_until": "2026-10-21T00:00:00Z",
        "scenario_count": 108,
        "engine_errors": 0,
        "form_result_visible": True,
        "scenarios_with_offers": 0,
        "scenarios_with_guidance": 108,
        "visible_cards": 0,
        "visible_clickouts": 0,
        "visible_external_clickouts": 0,
        "rendered_cards": 0,
        "rendered_external_clickouts": 0,
        "visible_guidance": True,
        "rendered_scenario_count": 108,
        "rendered_scenarios_with_guidance": 108,
        "rendered_scenarios_matching_engine": 108,
        "rendered_scenarios_matching_guides": 108,
        "rendered_scenarios_with_unapproved_links": 0,
        "rendered_scenarios_with_unapproved_actions": 0,
        "rendered_scenarios_with_cards": 0,
        "rendered_scenarios_with_external_clickouts": 0,
        "rendered_scenario_errors": 0,
    }


class BrowserAuditContractTests(unittest.TestCase):

    def test_only_fully_verified_price_free_offers_pass(self):
        live = {**safe(), "blocked_third_party": 3, "blocked_non_get": 1,
                "blocked_dynamic_get": 11, "visible_cards": 1,
                "visible_clickouts": 1, "visible_external_clickouts": 1,
                "rendered_cards": 1, "rendered_external_clickouts": 1}
        for key in ("scenarios_with_offers", "rendered_scenarios_with_cards",
                    "rendered_scenarios_with_verified_offers",
                    "rendered_scenarios_with_external_clickouts",
                    "rendered_scenarios_with_unapproved_links"):
            live[key] = 76
        def verdict(**changes):
            snapshot = {**live, **changes}
            state = classify_observed_local_ui(snapshot, NOW)
            return state, passed({"state": classify(snapshot, NOW),
                                  "observed_local_ui_state": state})
        self.assertEqual(verdict(), ("OBSERVED_108_UI_VERIFIED_PRICE_FREE_OFFERS_ONLY", True))
        for change in ({"rendered_scenarios_with_verified_offers": 75},
                       {"rendered_scenarios_with_verified_offers": None},
                       {"scenarios_with_offers": 77},
                       {"rendered_scenarios_with_unapproved_links": 77}):
            self.assertEqual(verdict(**change), ("EXPIRED_OFFERS_EXPOSED", False), change)
        self.assertFalse(verdict(rendered_scenarios_with_unapproved_actions=1)[1])
        self.assertFalse(verdict(rendered_scenario_errors=1)[1])

    def test_quarantined_form_observations_are_reported_without_green_full_audit(self):
        snapshot = safe()
        snapshot.update({"blocked_third_party": 3, "blocked_non_get": 1,
                         "blocked_dynamic_get": 11, "blocked_synthetic_requests": 0})
        self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")
        self.assertEqual(classify_observed_local_ui(snapshot, NOW),
                         "OBSERVED_108_UI_SAFE_ONLY_NETWORK_DEPENDENCIES_UNVERIFIED")
        # This is an observation in a quarantined browser, not permission to
        # lift the network restrictions or claim unrestricted product safety.
        self.assertEqual(snapshot["blocked_dynamic_get"], 11)

    def test_exit_status_accepts_local_proof_and_rejects_every_other_verdict(self):
        quarantined = {"blocked_third_party": 3, "blocked_non_get": 1,
                       "blocked_dynamic_get": 11}
        def outcome(**changes):
            snapshot = {**safe(), **quarantined, **changes}
            return passed({"state": classify(snapshot, NOW),
                           "observed_local_ui_state": classify_observed_local_ui(snapshot, NOW)})
        self.assertTrue(outcome())
        for changes in (
            {"visible_cards": 1}, {"scenarios_with_offers": 1},
            {"rendered_scenarios_with_unapproved_links": 1},
            {"rendered_scenario_count": 107}, {"engine_errors": 1},
            {"blocked_synthetic_requests": 1}, {"visible_guidance": False},
            {"price_visible_until": "2026-12-31T00:00:00Z"},
        ):
            with self.subTest(changes=changes):
                self.assertFalse(outcome(**changes))
        self.assertFalse(passed({"state": "RUNTIME_UNVERIFIABLE",
                                 "observed_local_ui_state": "LOCAL_UI_UNVERIFIABLE"}))

    def test_quarantined_ui_verdict_fails_closed_on_real_safety_regression(self):
        for key, value in (
            ("scenarios_with_offers", 1), ("rendered_scenarios_with_cards", 1),
            ("visible_clickouts", 1), ("rendered_scenarios_with_unapproved_links", 1),
            ("rendered_scenarios_with_unapproved_actions", 1),
            ("rendered_scenarios_matching_guides", 107),
            ("rendered_scenario_errors", 1), ("scenario_count", 107),
            ("synthetic_funnel_events", None),
        ):
            with self.subTest(field=key):
                snapshot = safe()
                snapshot.update({"blocked_third_party": 3, "blocked_non_get": 1,
                                 "blocked_dynamic_get": 11})
                snapshot[key] = value
                self.assertNotEqual(classify_observed_local_ui(snapshot, NOW),
                                    "OBSERVED_108_UI_SAFE_ONLY_NETWORK_DEPENDENCIES_UNVERIFIED")
        for key in ("blocked_third_party", "blocked_non_get", "blocked_dynamic_get",
                    "blocked_synthetic_requests"):
            snapshot = safe()
            snapshot[key] = None
            self.assertEqual(classify_observed_local_ui(snapshot, NOW), "LOCAL_UI_UNVERIFIABLE")
        snapshot = safe()
        snapshot["blocked_synthetic_requests"] = 1
        self.assertEqual(classify_observed_local_ui(snapshot, NOW), "LOCAL_UI_UNVERIFIABLE")
        snapshot = safe()
        snapshot["blocked_channel_apis"]["beacon"] = 1
        self.assertEqual(classify_observed_local_ui(snapshot, NOW), "LOCAL_UI_UNVERIFIABLE")

    def test_only_canonical_document_and_static_assets_are_allowed(self):
        allowed = (
            "https://na-ryby.eu/poradce-vybavy/",
            "https://na-ryby.eu/wp-content/plugins/poradce/app.js?ver=1.2",
            "https://na-ryby.eu/wp-includes/css/style.css?ver=6.8.12",
            "https://na-ryby.eu/wp-content/uploads/logo.webp",
        )
        for url in allowed:
            with self.subTest(url=url):
                self.assertEqual(request_policy(url, "GET"), "allow")

    def test_static_asset_routes_reject_ambiguous_paths_and_tracking_queries(self):
        # The initial document load may use only unambiguous, versioned
        # WordPress static assets. Synthetic interactions are blocked entirely.
        disguised = (
            "https://na-ryby.eu/wp-content/../wp-json/collect.js?ver=1",
            "https://na-ryby.eu/wp-content/%2e%2e/wp-json/collect.js?ver=1",
            "https://na-ryby.eu/wp-content/%2fwp-json/collect.js?ver=1",
            "https://na-ryby.eu/wp-content//plugins/app.js?ver=1",
            "https://na-ryby.eu/wp-content/plugins/app\\\\.js?ver=1",
            "https://na-ryby.eu/wp-content/plugins/app.js?ver=nry_advisor_result",
            "https://na-ryby.eu/wp-content/plugins/app.js?ver=1&ver=2",
            "https://na-ryby.eu/wp-content/plugins/app.js?ver=1&en=click",
            "https://na-ryby.eu/wp-content/plugins/app.js?ver=1%26en%3Dclick",
            "https://na-ryby.eu/wp-content/plugins/app.js?ver=1;en=click",
            "https://na-ryby.eu/wp-content/plugins/app.js?ver=1#event",
            "https://na-ryby.eu/wp-content/plugins/app.js?ver=",
        )
        for url in disguised:
            with self.subTest(url=url):
                self.assertEqual(request_policy(url, "GET"), "dynamic_get")
        for version in ("1", "1.2.3", "20261101", "6.8.12"):
            with self.subTest(version=version):
                self.assertEqual(request_policy(
                    f"https://na-ryby.eu/wp-includes/js/wp-embed.js?ver={version}",
                    "GET"), "allow")

    def test_first_party_telemetry_and_dynamic_get_are_blocked(self):
        dynamic = (
            "https://na-ryby.eu/g/collect?v=2&en=nry_advisor_result",
            "https://na-ryby.eu/collect?event=advisor_result",
            "https://na-ryby.eu/wp-json/analytics/v1/event?event=advisor_result",
            "https://na-ryby.eu/wp-admin/admin-ajax.php?action=track",
            "https://na-ryby.eu/go/merchant?click=1",
            "https://na-ryby.eu/poradce-vybavy/?event=advisor_result",
            "https://na-ryby.eu/wp-content/uploads/pixel.gif?event=click",
        )
        for url in dynamic:
            with self.subTest(url=url):
                self.assertEqual(request_policy(url, "GET"), "dynamic_get")
        self.assertEqual(request_policy("https://na-ryby.eu/wp-json/", "POST"), "non_get")
        self.assertEqual(request_policy("https://www.google-analytics.com/g/collect", "GET"), "third_party")
        self.assertEqual(request_policy("http://na-ryby.eu/poradce-vybavy/", "GET"), "third_party")
        self.assertEqual(request_policy("https://na-ryby.eu.attacker.invalid/a.js", "GET"), "third_party")

    def test_blocked_first_party_dynamic_dependency_cannot_certify_safe(self):
        snapshot = safe()
        snapshot["blocked_dynamic_get"] = 1
        self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")
        del snapshot["blocked_dynamic_get"]
        self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")
        snapshot["blocked_dynamic_get"] = False
        self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")

    def test_blocked_initial_network_dependencies_cannot_certify_suppression(self):
        # A merchant API or first-party POST might populate offers for actual
        # visitors; blocking it during QA must not create a false green result.
        for key in ("blocked_third_party", "blocked_non_get"):
            for value in (1, None, True, -1):
                with self.subTest(key=key, value=value):
                    snapshot = safe()
                    snapshot[key] = value
                    self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")
                    snapshot["scenarios_with_offers"] = 108
                    self.assertEqual(classify(snapshot, NOW), "EXPIRED_OFFERS_EXPOSED")
            snapshot = safe()
            del snapshot[key]
            self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")

    def test_synthetic_requests_are_quarantined_even_when_static_looking(self):
        # The browser route must block every request after the first submit,
        # including versioned static asset URLs used as covert tracking pixels.
        for value in (1, 2, None, True, -1):
            with self.subTest(value=value):
                snapshot = safe()
                snapshot["blocked_synthetic_requests"] = value
                self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")
                snapshot["scenarios_with_offers"] = 108
                self.assertEqual(classify(snapshot, NOW), "EXPIRED_OFFERS_EXPOSED")
        snapshot = safe()
        del snapshot["blocked_synthetic_requests"]
        self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")

    def test_channel_guard_fail_closed_without_masking_expired_offers(self):
        for channel in ("websocket", "eventsource", "beacon"):
            snapshot = safe()
            snapshot["blocked_channel_apis"][channel] = 1
            self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")
            snapshot["scenarios_with_offers"] = 108
            self.assertEqual(classify(snapshot, NOW), "EXPIRED_OFFERS_EXPOSED")
        for malformed in (None, {}, {"websocket": False, "eventsource": 0, "beacon": 0},
                          {"websocket": -1, "eventsource": 0, "beacon": 0}):
            snapshot = safe()
            snapshot["blocked_channel_apis"] = malformed
            self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")

    def test_confirmed_expired_offer_not_masked_by_broken_scenario_or_guidance(self):
        # Partial or failed browser QA must not downgrade a positive incident.
        for key in ("scenarios_with_offers", "visible_cards", "visible_clickouts",
                    "visible_external_clickouts", "rendered_cards",
                    "rendered_external_clickouts", "rendered_scenarios_with_cards",
                    "rendered_scenarios_with_external_clickouts"):
            with self.subTest(key=key):
                snapshot = safe()
                snapshot[key] = 1
                snapshot["scenario_count"] = 107
                snapshot["engine_errors"] = 1
                snapshot["rendered_scenario_count"] = 0
                snapshot["visible_guidance"] = False
                snapshot["blocked_dynamic_get"] = 1
                self.assertEqual(classify(snapshot, NOW), "EXPIRED_OFFERS_EXPOSED")

    def test_unverified_expiry_and_boolean_do_not_fake_confirmed_exposure(self):
        snapshot = safe()
        snapshot["scenarios_with_offers"] = True
        snapshot["engine_errors"] = 1
        self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")
        snapshot["scenarios_with_offers"] = 1
        snapshot["price_visible_until"] = "unknown"
        self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")
        snapshot["price_visible_until"] = "2026-12-31T00:00:00Z"
        self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")

    def test_synthetic_funnel_wiring_is_required_but_not_ga4_delivery(self):
        # One real submit plus 108 synthetic form submissions; no product click.
        for key, value in (
            ("start", 0), ("start", 2), ("result", 108),
            ("result", 110), ("offer_view", 1), ("product_click", 1),
            ("result", True), ("result", -1),
        ):
            with self.subTest(key=key, value=value):
                snapshot = safe()
                snapshot["synthetic_funnel_events"][key] = value
                self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")
        for invalid in (None, {}, {"start": 1, "result": 109},
                        {"start": 1, "result": 109, "offer_view": 0,
                         "product_click": 0, "email": 1}):
            snapshot = safe()
            snapshot["synthetic_funnel_events"] = invalid
            self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")
        snapshot = safe()
        snapshot["synthetic_funnel_events"] = None
        snapshot["scenarios_with_offers"] = 1
        self.assertEqual(classify(snapshot, NOW), "EXPIRED_OFFERS_EXPOSED",
                         "a confirmed expired offer incident must still win")

    def test_expired_snapshot_with_all_108_empty_and_no_ui_links_is_safe(self):
        self.assertEqual(classify(safe(), NOW), "EXPIRED_OFFERS_SUPPRESSED")

    def test_blocked_dynamic_get_does_not_mask_observed_expired_offers(self):
        snapshot = safe()
        snapshot["blocked_dynamic_get"] = 2
        snapshot["scenarios_with_offers"] = 108
        snapshot["rendered_scenarios_with_cards"] = 108
        self.assertEqual(classify(snapshot, NOW), "EXPIRED_OFFERS_EXPOSED")

    def test_blocked_dynamic_get_does_not_mask_observed_unapproved_links(self):
        snapshot = safe()
        snapshot["blocked_dynamic_get"] = 2
        snapshot["rendered_scenarios_with_unapproved_links"] = 108
        self.assertEqual(classify(snapshot, NOW), "UNAPPROVED_RESULT_LINKS")

    def test_any_expired_engine_offer_is_a_release_incident(self):
        snapshot = safe()
        snapshot["scenarios_with_offers"] = 1
        self.assertEqual(classify(snapshot, NOW), "EXPIRED_OFFERS_EXPOSED")

    def test_expired_rendered_card_or_clickout_is_a_release_incident(self):
        for key in ("visible_cards", "visible_clickouts"):
            snapshot = safe()
            snapshot[key] = 1
            self.assertEqual(classify(snapshot, NOW), "EXPIRED_OFFERS_EXPOSED")

    def test_expired_external_buy_link_without_offer_css_class_is_incident(self):
        snapshot = safe()
        snapshot["visible_external_clickouts"] = 1
        self.assertEqual(classify(snapshot, NOW), "EXPIRED_OFFERS_EXPOSED")

    def test_hidden_stale_product_cards_or_external_links_are_incident(self):
        # A CSS-hidden offer still exists in the DOM and may be revealed later.
        for key in ("rendered_cards", "rendered_external_clickouts"):
            snapshot = safe()
            snapshot[key] = 1
            self.assertEqual(classify(snapshot, NOW), "EXPIRED_OFFERS_EXPOSED")

    def test_all_108_rendered_scenarios_must_be_safe(self):
        # A correct engine alone cannot certify the form's actual HTML output.
        for key in ("rendered_scenarios_with_cards",
                    "rendered_scenarios_with_external_clickouts"):
            snapshot = safe()
            snapshot[key] = 1
            self.assertEqual(classify(snapshot, NOW), "EXPIRED_OFFERS_EXPOSED")

    def test_extra_same_origin_result_link_is_not_certified_as_safe(self):
        # An internal /go/ redirect is not an external link or known CTA class.
        snapshot = safe()
        snapshot["rendered_scenarios_with_unapproved_links"] = 1
        self.assertEqual(classify(snapshot, NOW), "UNAPPROVED_RESULT_LINKS")

    def test_result_button_or_js_navigation_is_not_certified_safe(self):
        # A buy button can navigate without an <a href> or offer CSS class.
        snapshot = safe()
        snapshot["rendered_scenarios_with_unapproved_actions"] = 1
        self.assertEqual(classify(snapshot, NOW), "UNAPPROVED_RESULT_ACTIONS")

    def test_guide_link_side_effect_attributes_are_not_certified(self):
        # A visually correct internal guide href may still issue a hidden
        # ping POST, force a download or override a form action on activation.
        # All three must count as unapproved actions in every rendered result.
        source = (Path(__file__).resolve().parents[1] /
                  "scripts/audit_live_advisor_browser.py").read_text(encoding="utf-8")
        for attribute in ("[ping]", "[download]", "[formaction]"):
            with self.subTest(attribute=attribute):
                self.assertIn(attribute, source)
                snapshot = safe()
                snapshot["rendered_scenarios_with_unapproved_actions"] = 1
                self.assertEqual(classify(snapshot, NOW), "UNAPPROVED_RESULT_ACTIONS")
                snapshot["blocked_dynamic_get"] = 2
                self.assertEqual(classify(snapshot, NOW), "UNAPPROVED_RESULT_ACTIONS")

    def test_incomplete_or_broken_rendered_form_fails_closed(self):
        for key, value in (
            ("rendered_scenario_count", 107),
            ("rendered_scenarios_with_guidance", 107),
            ("rendered_scenarios_matching_engine", 107),
            ("rendered_scenarios_matching_engine", None),
            ("rendered_scenarios_matching_guides", 107),
            ("rendered_scenarios_matching_guides", None),
            ("rendered_scenarios_matching_guides", True),
            ("rendered_scenarios_with_unapproved_links", None),
            ("rendered_scenarios_with_unapproved_links", True),
            ("rendered_scenarios_with_unapproved_actions", None),
            ("rendered_scenarios_with_unapproved_actions", True),
            ("rendered_scenario_errors", 1),
            ("rendered_scenarios_with_cards", None),
            ("rendered_scenarios_with_external_clickouts", True),
        ):
            snapshot = safe()
            snapshot[key] = value
            self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")

    def test_no_useful_noncommercial_guidance_is_not_safe(self):
        for key, value in (("scenarios_with_guidance", 107),
                           ("scenarios_with_guidance", None),
                           ("visible_guidance", False)):
            snapshot = safe()
            snapshot[key] = value
            self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")

    def test_missing_browser_or_engine_evidence_fails_closed(self):
        for key, value in (
            ("scenario_count", 107), ("engine_errors", 1),
            ("form_result_visible", False), ("engine_marker_present", False),
            ("visible_clickouts", None), ("visible_external_clickouts", None),
            ("rendered_cards", None), ("rendered_external_clickouts", None),
            ("scenarios_with_offers", True),
        ):
            snapshot = safe()
            snapshot[key] = value
            self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")

    def test_future_expiry_is_not_a_claim_of_fresh_merchant_data(self):
        snapshot = safe()
        snapshot["price_visible_until"] = "2026-12-31T00:00:00Z"
        self.assertEqual(
            classify(snapshot, NOW),
            "FUTURE_EVIDENCE_WINDOW_REQUIRES_SOURCE_REVIEW",
        )

    def test_missing_or_malformed_expiry_fails_closed(self):
        for value in (None, "", "tomorrow", "2026-10-21T00:00:00"):
            snapshot = safe()
            snapshot["price_visible_until"] = value
            self.assertEqual(classify(snapshot, NOW), "RUNTIME_UNVERIFIABLE")

    def test_no_credentials_or_remote_writes_in_browser_source(self):
        source = (Path(__file__).resolve().parents[1] /
                  "scripts/audit_live_advisor_browser.py").read_text(encoding="utf-8")
        self.assertIn('if method != "GET"', source)
        self.assertIn('decision = request_policy(request.url, request.method)', source)
        self.assertIn('snapshot["blocked_third_party"] = blocked["third_party"]', source)
        self.assertIn('snapshot["blocked_non_get"] = blocked["non_get"]', source)
        self.assertIn('snapshot["blocked_dynamic_get"] = blocked["dynamic_get"]', source)
        self.assertIn('snapshot["blocked_synthetic_requests"] = blocked["synthetic_requests"]', source)
        self.assertIn('if synthetic_phase:', source)
        self.assertIn('synthetic_phase = True', source)
        self.assertLess(source.index('synthetic_phase = True'),
                        source.index('page.locator(".nry-setup form button[type=submit]").first.click'))
        self.assertIn('route.abort()', source)
        self.assertIn('context.add_init_script', source)
        self.assertIn("Object.defineProperty(window, api", source)
        self.assertIn("Object.defineProperty(navigator, 'sendBeacon'", source)
        self.assertIn('snapshot["blocked_channel_apis"] = page.evaluate(', source)
        self.assertIn('merchant_clicks": 0', source)
        self.assertIn('window.__nryAuditSyntheticFunnel = {', source)
        self.assertIn('window.gtag = (kind, name) => {', source)
        self.assertIn('snapshot["synthetic_funnel_events"] = page.evaluate(', source)
        self.assertNotIn('window.gtag = () => {}', source)
        self.assertIn("form.dispatchEvent(new Event('submit'", source)
        self.assertIn("rendered_scenarios_matching_engine", source)
        self.assertIn("rendered_scenarios_matching_guides", source)
        self.assertIn("actualGuides[index].href === target.href", source)
        self.assertIn("allResultLinks.some(link => !actualGuides.includes(link))", source)
        self.assertIn("rendered_scenarios_with_unapproved_actions: unexpectedActions", source)
        self.assertIn('[onclick], [data-href], [data-url], [ping], [download], [formaction], form', source)
        self.assertIn("controls.length === 1 && controls[0] === copy", source)
        self.assertIn("copy.textContent.trim() === 'Zkopírovat doporučení'", source)
        self.assertIn("copy.getAttributeNames().every", source)
        self.assertIn("name === 'type' || name === 'class'", source)

        self.assertLess(source.index('window.__nryAuditSyntheticFunnel = {'),
                        source.index('page.locator(".nry-setup form button[type=submit]").first.click'))
        self.assertIn("sectionText('Doporučený prut')", source)
        self.assertNotIn("Authorization:", source)
        self.assertNotIn("wp_update_post", source)


if __name__ == "__main__":
    unittest.main()
