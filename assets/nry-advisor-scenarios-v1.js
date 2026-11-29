/* Optional advisor shortcuts. Uses the existing engine and consent-aware analytics.
 * No direct merchant link, affiliate rewriting, new endpoint or synthetic traffic.
 */
(() => {
  'use strict';
  if (location.origin !== 'https://na-ryby.eu' ||
      location.pathname !== '/poradce-vybavy/') return;
  if (window.__nryAdvisorScenariosV1 === true) return;

  const SCENARIOS = Object.freeze([
    {id:'carp_first',label:'Kapr: první výprava',detail:'Menší voda · pěšky · začátečník · 3 000 Kč',values:{
      style:'kapr',water:'mala',travel:'pesky',experience:'zacatecnik',budget:'3000'}},
    {id:'feeder_river',label:'Feeder: chytání na řece',detail:'Řeka · pěšky · začátečník · 5 000 Kč',values:{
      style:'feeder',water:'reka',travel:'pesky',experience:'zacatecnik',budget:'5000'}},
    {id:'spinning_light',label:'Přívlač: lehká sestava',detail:'Menší voda · pěšky · začátečník · 5 000 Kč',values:{
      style:'privlac',water:'mala',travel:'pesky',experience:'zacatecnik',budget:'5000'}},
    {id:'carp_large',label:'Kapr: větší voda a delší výpravy',detail:'Velká voda · auto · zkušený · 10 000 Kč',values:{
      style:'kapr',water:'velka',travel:'auto',experience:'zkuseny',budget:'10000'}},
    {id:'feeder_stillwater',label:'Feeder: klidná voda',detail:'Menší voda · auto · zkušený · 5 000 Kč',values:{
      style:'feeder',water:'mala',travel:'auto',experience:'zkuseny',budget:'5000'}},
    {id:'spinning_river_mobile',label:'Přívlač: aktivní lov na řece',detail:'Řeka · pěšky · zkušený · 5 000 Kč',values:{
      style:'privlac',water:'reka',travel:'pesky',experience:'zkuseny',budget:'5000'}}
  ]);
  const EXPECTED = Object.freeze({
    style:['kapr','feeder','privlac'], water:['mala','reka','velka'],
    travel:['pesky','auto'], experience:['zacatecnik','zkuseny'],
    budget:['3000','5000','10000']
  });

  function fieldsMatch(form) {
    return Object.keys(EXPECTED).every(name => {
      const select = form.elements?.[name];
      if (!select || select.tagName !== 'SELECT' || !select.options) return false;
      const actual = Array.from(select.options, option => option.value);
      return actual.length === EXPECTED[name].length &&
        EXPECTED[name].every((value, i) => actual[i] === value);
    });
  }

  function start() {
    const root = document.querySelector('.nry-setup');
    const form = root?.querySelector('form.nry-setup__form');
    const fields = form?.querySelector('.nry-fields');
    const panel = root?.querySelector('[data-nry-results]');
    if (!form || !fields || !panel || !fieldsMatch(form) ||
        root.querySelector('[data-nry-advisor-scenarios="v1"]')) return;

    const section = document.createElement('section');
    section.className = 'nry-advisor-scenarios';
    section.setAttribute('data-nry-advisor-scenarios', 'v1');
    section.setAttribute('aria-label', 'Rychlé scénáře výběru rybářské sestavy');
    const heading = document.createElement('h4');
    heading.textContent = 'Vyberte typickou výpravu';
    const subtitle = document.createElement('p');
    subtitle.textContent = 'Jedním kliknutím nastavíte všech pět odpovědí a získáte doporučení prutu a navijáku. Rozpočet je vaše zadání, nikoli nabídka ceny. Konkrétní modely jen při dostatečně čerstvém ověření. Hodnoty lze potom upravit.';
    const choices = document.createElement('div');
    choices.className = 'nry-advisor-scenarios__choices';

    const advanced = document.createElement('details');
    advanced.className = 'nry-advisor-scenarios__advanced';
    const summary = document.createElement('summary');
    summary.textContent = 'Další tři scénáře pro zkušenější rybáře';
    const advancedChoices = document.createElement('div');
    advancedChoices.className = 'nry-advisor-scenarios__choices';
    advanced.append(summary, advancedChoices);

    SCENARIOS.forEach((scenario,index) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'nry-advisor-scenarios__choice';
      const label = document.createElement('strong');
      label.textContent = scenario.label;
      const detail = document.createElement('span');
      detail.className = 'nry-advisor-scenarios__detail';
      detail.textContent = scenario.detail;
      button.append(label, detail);
      button.addEventListener('click', event => {
        if (event.isTrusted !== true || !fieldsMatch(form)) return;
        Object.entries(scenario.values).forEach(([name, value]) => {
          form.elements[name].value = value;
        });
        // Never leave a previous recommendation visible after changing inputs.
        panel.hidden = true;
        panel.replaceChildren();
        const hint = root.querySelector('[data-nry-refresh]');
        if (hint) hint.hidden = true;
        try {
          if (typeof window.gtag === 'function') {
            window.gtag('event', 'nry_advisor_scenario_select', {
              scenario_type: scenario.id, transport_type: 'beacon'
            });
          }
        } catch { /* Analytics must never block a recommendation. */ }
        // Use the actual existing form handler; do not duplicate its product
        // or affiliate-selection logic. requestSubmit does not navigate away.
        if (typeof form.requestSubmit === 'function') form.requestSubmit();
        else form.querySelector('button[type="submit"]')?.focus();
      });
      (index < 3 ? choices : advancedChoices).append(button);
    });
    section.append(heading, subtitle, choices, advanced);
    fields.before(section);
    window.__nryAdvisorScenariosV1 = true;
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
