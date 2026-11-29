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
  const shortlist = panel.querySelector('[data-nry-bedchair-shortlist]');
  const rows = Array.from(panel.querySelectorAll('[data-nry-bedchair-row]'));
  const keys = ['xl6','avenger','xl8','gaube','hex8','flat8','eightlux'];
  if (!tool || !form || !loadInput || !carryInput || !summary || !shortlist || rows.length !== keys.length ||
      rows.some((r,i) => r.dataset.nryBedchairRow !== keys[i] || !r.querySelector('[data-nry-bedchair-result]') ||
        !r.querySelector('a[data-nry-bedchair-detail="'+keys[i]+'"][href="#nry-budget-'+keys[i]+'"]'))) return;
  const initial = 'Zadejte vlastní limity; všech sedm modelů zůstává v tabulce.';
  const labels = {match:'Shoda se zadanými limity',outside:'Mimo zadaný limit',verify:'Parametry je nutné ověřit'};
  function clear(message) {
    rows.forEach(row => {
      const result = row.querySelector('[data-nry-bedchair-result]');
      result.hidden = true;
      result.style.display = 'none';
      result.textContent = '';
    });
    shortlist.replaceChildren();
    shortlist.hidden = true;
    shortlist.style.display = 'none';
    summary.textContent = message;
  }
  function value(input) {
    return input.value === '' ? null : input.valueAsNumber;
  }
  function number(raw) {
    return raw !== '' && Number.isFinite(Number(raw)) ? Number(raw) : null;
  }
  const format = new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:2});
  const kg = n => format.format(n)+' kg';
  function reason(model, load, carry) {
    const parts=[];
    if (load !== null) parts.push(model.load === null ? 'Nosnost neověřena' :
      model.load < load ? 'Nosnost '+kg(model.load)+' (chybí '+kg(load-model.load)+')' :
      'Nosnost '+kg(model.load));
    if (carry !== null) parts.push(model.carry === null ? 'Hmotnost neověřena' :
      model.carry > carry ? 'Hmotnost '+kg(model.carry)+' (o '+kg(model.carry-carry)+' více)' :
      'Hmotnost '+kg(model.carry));
    if (model.source !== 'manufacturer') parts.push('Podklad prodejce – potvrďte u výrobce');
    return parts.join(' · ');
  }
  function showShortlist(groups) {
    shortlist.replaceChildren();
    const names={match:'Odpovídá zadaným limitům',verify:'Nejdřív ověřte parametry',outside:'Mimo zadané limity'};
    ['match','verify','outside'].forEach(kind => {
      if (!groups[kind].length) return;
      const group=document.createElement(kind==='outside'?'details':'div');
      group.style.marginTop='14px';
      const heading=document.createElement(kind==='outside'?'summary':'h4');
      heading.textContent=names[kind]+' ('+groups[kind].length+')';
      heading.style.fontWeight='700';
      heading.style.margin='0 0 8px';
      if (kind==='outside') {heading.style.cursor='pointer';heading.style.minHeight='44px';}
      group.append(heading);
      const list=document.createElement('div');
      list.style.display='grid';
      list.style.gap='8px';
      groups[kind].forEach(item => {
        const card=document.createElement('a');
        card.className='nry-gear-archive-entry__choice';
        card.style.minHeight='64px';
        card.style.padding='12px';
        card.setAttribute('href',item.href);
        const title=document.createElement('strong');
        title.textContent=item.name;
        const desc=document.createElement('span');
        desc.textContent=item.reason;
        const action=document.createElement('span');
        action.textContent='Přejít na detail modelu →';
        action.style.fontWeight='700';
        card.append(title,desc,action);
        list.append(card);
      });
      group.append(list);
      shortlist.append(group);
    });
    shortlist.hidden=false;
    shortlist.style.removeProperty('display');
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
    const groups = {match:[],outside:[],verify:[]};
    rows.forEach(row => {
      const result = row.querySelector('[data-nry-bedchair-result]');
      const model={load:number(row.dataset.load),carry:number(row.dataset.carry),source:row.dataset.source};
      const outcome=classify(model,load,carry);
      const detail=row.querySelector('a[data-nry-bedchair-detail]');
      groups[outcome].push({name:detail.textContent.trim(),href:detail.getAttribute('href'),reason:reason(model,load,carry)});
      counts[outcome]++;
      result.textContent = labels[outcome];
      result.hidden = false;
      result.style.display = 'block';
    });
    summary.textContent = 'Shoda: '+counts.match+' • mimo limit: '+counts.outside+' • ověřit: '+counts.verify+'. Všechny modely zůstávají v tabulce.'+(counts.match===0?' Žádný model nemá potvrzenou shodu se zadanými limity.':'');
    showShortlist(groups);
  });
  tool.hidden = false;
  tool.style.removeProperty('display');
}());
