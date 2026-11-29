/* Local-only battery trip arithmetic; no cookies, storage, network or analytics. */
(function (root) {
  'use strict';
  function plan(current,hours,usable,reserve,current2=null,hours2=null,candidate=null) {
    if (![current,hours,usable,reserve].every(Number.isFinite) || current<1 || current>150 ||
        hours<0.5 || hours>12 || usable<10 || usable>100 || reserve<0 || reserve>100) return null;
    if ((current2===null)!==(hours2===null)) return null;
    if (current2!==null && (![current2,hours2].every(Number.isFinite)||current2<1||current2>150||hours2<0.1||hours2>12)) return null;
    if (candidate!==null && (!Number.isFinite(candidate)||candidate<1||candidate>2000)) return null;
    const consumption=current*hours+(current2===null?0:current2*hours2);
    const required=consumption*(1+reserve/100)/(usable/100);
    const budget=candidate===null?null:candidate*(usable/100)/(1+reserve/100);
    const remaining=budget===null?null:budget-consumption;
    return {consumption,required,rounded:Math.ceil(required/5)*5,budget,remaining,
      runtime:budget===null?null:budget/current};
  }
  function estimate(current,hours,usablePercent,reservePercent) {
    const p=plan(current,hours,usablePercent,reservePercent);
    return p?p.rounded:null;
  }
  if (typeof module==='object'&&module.exports){module.exports=estimate;module.exports.plan=plan;}
  if (!root.document) return;
  const format=new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:2});
  const f=n=>format.format(n);
  root.document.querySelectorAll('[data-nry-motor-battery="v1"]').forEach(section=>{
    const form=section.querySelector('[data-nry-motor-battery-form="v1"]');
    const output=section.querySelector('[data-nry-motor-battery-result="v1"]');
    const panel=section.querySelector('[data-nry-motor-battery-plan]');
    const detail=section.querySelector('[data-nry-motor-battery-detail]');
    const runtime=section.querySelector('[data-nry-motor-battery-runtime]');
    if(!form||!output||!panel||!detail||!runtime)return;
    const names=['current','hours','usable','reserve','current2','hours2','candidate'];
    const fields=names.map(n=>form.elements.namedItem(n));
    if(fields.some(x=>!x))return;
    const clear=message=>{panel.hidden=true;panel.style.display='none';detail.textContent='';runtime.textContent='';output.textContent=message;};
    form.addEventListener('input',()=>clear('Hodnoty změněny. Přepočítejte sestavu.'));
    form.addEventListener('reset',()=>clear('Zadejte odběr motoru a dobu chodu.'));
    form.addEventListener('submit',event=>{
      event.preventDefault();
      const p=plan(...fields.map((field,i)=>field.value.trim()===''?(i>=4?null:NaN):Number(field.value)));
      if(!p||!form.checkValidity()){clear('Zkontrolujte hodnoty; u druhého režimu vyplňte oba údaje.');return;}
      output.textContent='Plánovaná spotřeba '+f(p.consumption)+' Ah. Orientačně potřebujete '+f(p.required)+' Ah jmenovité kapacity (zaokrouhleně alespoň '+f(p.rounded)+' Ah).';
      if(p.budget===null){panel.hidden=true;panel.style.display='none';return;}
      const remaining=Math.abs(p.remaining)<1e-8?0:p.remaining;
      detail.textContent=(remaining>=0?'Zadaná kapacita aritmeticky pokrývá plán. Zbývá ':'Zadaná kapacita aritmeticky nepokrývá plán. Chybí ')+f(Math.abs(remaining))+' Ah z plánovacího rozpočtu spotřeby.';
      runtime.textContent='Při konstantním odběru 1. režimu vychází odhad '+f(p.runtime)+' h celkem, nikoli doba navíc po výpravě. Ověřte napětí, proudový limit, skutečné podmínky a návrat.';
      panel.hidden=false;panel.style.removeProperty('display');
    });
    form.hidden=false;form.style.display='grid';
  });
})(typeof window!=='undefined'?window:{});
