/**
 * Na-Ryby Advisor V4: genuine internal-guide handoff measurement.
 *
 * This is a strictly read-only enhancement: no WordPress writes, redirects,
 * affiliate link changes, cookies, new collection endpoints or synthetic
 * clicks. No user answer values, raw URLs, query strings or identifying data
 * are collected. Existing gtag/GTM consent handling owns actual delivery.
 */
(() => {
  'use strict';
  const ORIGIN = 'https://na-ryby.eu';
  const ADVISOR = '/poradce-vybavy/';
  const EVENT = 'nry_advisor_guide_click';
  const STALE_EVENT = 'nry_advisor_stale_result_view';
  const OLD_OFFER_NOTICE = 'Odkazy vedou přímo na produktové stránky e-shopu. Nepotvrzujeme affiliate měření.';
  const STALE_OFFER_PREFIX = 'Konkrétní modely nyní nezobrazujeme: poslední ověření nabídek z ';
  const GUIDE_ROLES = Object.freeze({
    '/vse-o-kaprovych-prutech-jak-vybrat-delku-akci-a-libraz/':'carp_rod',
    '/jak-vybrat-rybarsky-navijak-velikost-prevod-brzda-a-typy-navijaku/':'reel',
    '/nejlepsi-privlacove-navijaky-jak-vybrat/':'spinning_reel',
    '/nejlepsi-feederove-navijaky-srovnani/':'feeder_reel',
    '/nejlepsi-feederove-pruty-do-2-000-kc-pro-zacatecnika/':'feeder_rod_beginner',
    '/nejlepsi-privlacove-pruty-do-3-000-kc/':'spinning_rod',
    '/nejlepsi-kaprove-pruty-do-3-000-kc-srovnani-a-vyber/':'carp_rod_budget'
  });

  if (location.origin !== ORIGIN || location.pathname !== ADVISOR ||
      location.search || location.hash) return;
  if (window.__nryAdvisorGuideClickV1 === true) return;

  function repairExpiredGuideHandoff(panel) {
    // The original V4 inline engine owns price/stock safety and the link list.
    // Repair only its demonstrably expired state: no merchant offers, one exact
    // obsolete claim, and one/two explicitly reviewed first-party guides.
    if (typeof panel.querySelectorAll !== 'function') return false;
    const paragraphs = Array.from(panel.querySelectorAll('p'));
    const expiry = paragraphs.filter(p =>
      typeof p.textContent === 'string' && p.textContent.startsWith(STALE_OFFER_PREFIX));
    const notices = paragraphs.filter(p => p.textContent === OLD_OFFER_NOTICE);
    const groups = panel.querySelectorAll('.nry-result__links');
    if (expiry.length !== 1 || notices.length !== 1 || groups.length !== 1) return false;
    const links = Array.from(groups[0].querySelectorAll('a[href]'));
    if (!links.length || links.length > 2 ||
        panel.querySelectorAll('a[href]').length !== links.length || !links.every(link => {
      const raw = link.getAttribute('href');
      try {
        const url = new URL(raw, ORIGIN);
        return typeof raw === 'string' && raw.length < 200 && url.origin === ORIGIN
          && !url.username && !url.password && !url.search && !url.hash
          && Object.prototype.hasOwnProperty.call(GUIDE_ROLES, url.pathname);
      } catch { return false; }
    })) return false;
    notices[0].textContent = 'Odkazy výše vedou na naše návody k výběru, nikoli na aktuálně ověřené produkty e-shopu. Affiliate měření nepotvrzujeme.';
    const guidance = document.createElement('p');
    guidance.className = 'nry-advisor-expired-guides';
    guidance.textContent = 'Jak pokračovat: otevřete návod pro svůj styl rybaření a před nákupem si ověřte konkrétní model, cenu i dostupnost.';
    groups[0].before(guidance);
    return true;
  }

  function measureStaleHandoff() {
    const props = {advisor_version: 4, offer_state: 'expired', destination_kind: 'internal_buying_guide'};
    try {
      if (typeof window.gtag === 'function') window.gtag('event', STALE_EVENT, props);
      else if (Array.isArray(window.dataLayer)) window.dataLayer.push({event: STALE_EVENT, ...props});
    } catch { /* Analytics must never interrupt the advisor or navigation. */ }
  }

  function start() {
    const root = document.querySelector('.nry-setup');
    if (!root || !root.querySelector('[data-nry-results]')) return;
    if (window.__nryAdvisorGuideClickV1 === true) return;
    window.__nryAdvisorGuideClickV1 = true;

    // Exact feeder result: prefer the more relevant existing comparison,
    // retain the generic guide as a secondary link, never touch products.
    // Submit bubbles from the form only AFTER its existing inline renderer.
    // An editor-changed result/anchor must win: fail closed.
    // Invalidate previous advice as soon as a decision input changes.
    // Some live WordPress versions leave the result visible despite form
    // changes. Never show an answer for the wrong fishing style or budget.
    // The existing inline engine is still responsible for recalculation.
    root.addEventListener('change', event => {
      const form = root.querySelector('form');
      const panel = root.querySelector('[data-nry-results]');
      const control = event?.target;
      if (!form || !panel || panel.hidden === true ||
          !control || control.form !== form || control.tagName !== 'SELECT' ||
          !['style','water','travel','experience','budget'].includes(control.name)) return;
      panel.hidden = true;
      panel.replaceChildren();
      const hint = root.querySelector('[data-nry-refresh]');
      if (hint) hint.hidden = false;
    });

    root.addEventListener('submit', event => {
      if (event?.isTrusted !== true) return;
      const form = root.querySelector('form');
      const panel = root.querySelector('[data-nry-results]');
      if (!form || event.target !== form || !panel || panel.hidden !== false) return;
      const expiredHandoff = repairExpiredGuideHandoff(panel);
      if (expiredHandoff) measureStaleHandoff();
      // The extra comparison guide helps next to verified offers as well.
      const extraGuide = expiredHandoff || !!panel.querySelector('.nry-offer');
      if (form.elements?.style?.value === 'kapr') {
        if (!extraGuide) return;
        const title = panel.querySelector('.nry-result__title');
        const group = panel.querySelector('.nry-result__links');
        const links = group?.querySelectorAll('a[href]');
        if (!title || !/^Kaprařina\s*[–-]\s*sestava pro /u.test(title.textContent || '') ||
            links?.length !== 2 ||
            links[0].getAttribute('href') !== ORIGIN + '/vse-o-kaprovych-prutech-jak-vybrat-delku-akci-a-libraz/' ||
            links[0].textContent !== 'Jak vybrat délku a akci kaprového prutu →' ||
            links[1].getAttribute('href') !== ORIGIN + '/jak-vybrat-rybarsky-navijak-velikost-prevod-brzda-a-typy-navijaku/' ||
            links[1].textContent !== 'Jak vybrat rybářský naviják →') return;
        const rod = document.createElement('a');
        rod.href = ORIGIN + '/nejlepsi-kaprove-pruty-do-3-000-kc-srovnani-a-vyber/';
        rod.textContent = 'Kaprové pruty do 3 000 Kč: porovnat možnosti →';
        group.append(rod);
        return;
      }
      if (form.elements?.style?.value === 'privlac') {
        if (!extraGuide) return;
        const title = panel.querySelector('.nry-result__title');
        const group = panel.querySelector('.nry-result__links');
        const links = group?.querySelectorAll('a[href]');
        if (!title || !/^Přívlač\s*[–-]\s*sestava pro /u.test(title.textContent || '') ||
            links?.length !== 2 ||
            links[0].getAttribute('href') !== ORIGIN + '/nejlepsi-privlacove-navijaky-jak-vybrat/' ||
            links[0].textContent !== 'Jak vybrat přívlačový naviják →' ||
            links[1].getAttribute('href') !== ORIGIN + '/jak-vybrat-rybarsky-navijak-velikost-prevod-brzda-a-typy-navijaku/' ||
            links[1].textContent !== 'Jak vybrat rybářský naviják →') return;
        const rod = document.createElement('a');
        rod.href = ORIGIN + '/nejlepsi-privlacove-pruty-do-3-000-kc/';
        rod.textContent = 'Přívlačové pruty: porovnat možnosti →';
        group.append(rod);
        return;
      }
      if (form.elements?.style?.value !== 'feeder') return;
      const headline = panel.querySelector('.nry-result__title');
      const links = panel.querySelector('.nry-result__links');
      if (!headline || !/^Feeder\s*[–-]\s*sestava pro /u.test(headline.textContent || '') ||
          !links) return;
      const anchors = links.querySelectorAll('a[href]');
      if (anchors.length !== 1) return;
      const old = anchors[0];
      const original = ORIGIN + '/jak-vybrat-rybarsky-navijak-velikost-prevod-brzda-a-typy-navijaku/';
      if (old.getAttribute('href') !== original ||
          old.textContent !== 'Průvodce výběrem rybářského navijáku →') return;
      const supplemental = document.createElement('a');
      supplemental.href = original;
      supplemental.textContent = 'Obecný průvodce výběrem navijáku →';
      old.href = ORIGIN + '/nejlepsi-feederove-navijaky-srovnani/';
      old.textContent = 'Feederové navijáky: praktické srovnání →';
      // Never present an unverified product or replace an existing
      // merchant/guide destination.
      if (extraGuide) {
        const rod = document.createElement('a');
        rod.href = ORIGIN + '/nejlepsi-feederove-pruty-do-2-000-kc-pro-zacatecnika/';
        rod.textContent = 'Začínáte s feederem? Průvodce výběrem prutu →';
        links.append(rod);
      }
      links.append(supplemental);
    });

    root.addEventListener('click', event => {
      if (event?.isTrusted !== true ||
          typeof event?.target?.closest !== 'function') return;
      const anchor = event.target.closest('[data-nry-results] .nry-result__links a[href]');
      if (!anchor || typeof anchor.getAttribute !== 'function') return;
      const panel = anchor.closest('[data-nry-results]');
      if (!panel || panel.hidden !== false) return;
      let guideType;
      try {
        const raw = anchor.getAttribute('href');
        if (typeof raw !== 'string' || raw.length > 200 || !raw) return;
        const url = new URL(raw, ORIGIN);
        if (url.origin !== ORIGIN || url.username || url.password ||
            url.search || url.hash) return;
        guideType = GUIDE_ROLES[url.pathname];
      } catch {
        return;
      }
      if (!guideType) return;
      const props = {
        advisor_version: 4,
        guide_type: guideType,
        destination_kind: 'internal_buying_guide'
      };
      try {
        if (typeof window.gtag === 'function') {
          window.gtag('event', EVENT, props);
        } else if (Array.isArray(window.dataLayer)) {
          window.dataLayer.push({event: EVENT, ...props});
        }
      } catch {
        // Measurement never interrupts navigation or the advisor.
      }
    });
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
