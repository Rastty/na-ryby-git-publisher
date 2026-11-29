/* Personal numeric check for seven already sourced bedchairs. No telemetry or network. */
(function () {
  'use strict';
  function classify(row, load, carry) {
    const over = (load !== null && row.load !== null && row.load < load) ||
      (carry !== null && row.carry !== null && row.carry > carry);
    if (over) return 'outside';
    if ((load !== null && row.load === null) || (carry !== null && row.carry === null) ||
        row.source !== 'manufacturer') return 'verify';
    return 'match';
  }
  if (typeof module !== 'undefined' && module.exports) module.exports = classify;
  if (typeof document === 'undefined') return;
  const panel = document.querySelector('[data-nry-bedchair-budget-guide="v1"]');
  if (!panel) return;
  const tool = panel.querySelector('[data-nry-bedchair-limits]');
  const form = panel.querySelector('[data-nry-bedchair-limits-form]');
  const loadInput = panel.querySelector('[data-nry-bedchair-load]');
  const carryInput = panel.querySelector('[data-nry-bedchair-carry]');
  const summary = panel.querySelector('[data-nry-bedchair-summary]');
  const rows = Array.from(panel.querySelectorAll('[data-nry-bedchair-row]'));
  const keys = ['xl6','avenger','xl8','gaube','hex8','flat8','eightlux'];
  if (!tool || !form || !loadInput || !carryInput || !summary || rows.length !== keys.length ||
      rows.some((r,i) => r.dataset.nryBedchairRow !== keys[i] || !r.querySelector('[data-nry-bedchair-result]'))) return;
  const initial = 'Zadejte vlastní limity; všech sedm modelů zůstává v tabulce.';
  const labels = {match:'Shoda se zadanými limity',outside:'Mimo zadaný limit',verify:'Parametry je nutné ověřit'};
  function clear(message) {
    rows.forEach(row => {
      const result = row.querySelector('[data-nry-bedchair-result]');
      result.hidden = true;
      result.style.display = 'none';
      result.textContent = '';
    });
    summary.textContent = message;
  }
  function value(input) {
    return input.value === '' ? null : input.valueAsNumber;
  }
  function number(raw) {
    return raw !== '' && Number.isFinite(Number(raw)) ? Number(raw) : null;
  }
  form.addEventListener('input', () => clear('Hodnoty změněny. Znovu porovnejte modely.'));
  form.addEventListener('reset', () => clear(initial));
  form.addEventListener('submit', event => {
    event.preventDefault();
    const load = value(loadInput), carry = value(carryInput);
    if (!form.checkValidity() || (load !== null && !Number.isFinite(load)) ||
        (carry !== null && !Number.isFinite(carry))) {
      clear('Zkontrolujte zadané hodnoty.');
      return;
    }
    if (load === null && carry === null) { clear(initial); return; }
    const counts = {match:0,outside:0,verify:0};
    rows.forEach(row => {
      const result = row.querySelector('[data-nry-bedchair-result]');
      const outcome = classify({load:number(row.dataset.load),carry:number(row.dataset.carry),source:row.dataset.source},load,carry);
      counts[outcome]++;
      result.textContent = labels[outcome];
      result.hidden = false;
      result.style.display = 'block';
    });
    summary.textContent = 'Shoda: '+counts.match+' • mimo limit: '+counts.outside+' • ověřit: '+counts.verify+'. Všechny modely zůstávají zobrazené.';
  });
  tool.hidden = false;
  tool.style.removeProperty('display');
}());
