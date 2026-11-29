/* Source-scoped, local spool capacity estimate. No storage, network or tracking. */
(() => {
 'use strict';
 const ORIGIN='https://na-ryby.eu', PATH='/vlascova-bible-kompletni-pruvodce-vyberem-vlasce-a-snury/';
 if(location.origin!==ORIGIN||location.pathname!==PATH)return;
 const panels=document.querySelectorAll('[data-nry-line-spool="v1"]');
 if(panels.length!==1)return;
 const panel=panels[0],forms=panel.querySelectorAll('form[data-nry-line-spool-form]');
 if(forms.length!==1)return;
 const form=forms[0],result=form.querySelector('[data-nry-line-result]'),example=form.querySelector('[data-nry-line-example]');
 const names=['capacity','rated_diameter','main_diameter','main_length','backing_diameter'];
 const fields=names.map(n=>form.elements.namedItem(n));
 if(!result||!example||fields.some(f=>!f))return;
 const initial='Zadejte údaje a spusťte výpočet.';
 const parse=(raw,min,max)=>{
  const s=String(raw).trim();
  if(!/^\d{1,5}(?:[.,]\d{1,4})?$/.test(s))return null;
  const n=Number(s.replace(',','.'));
  return Number.isFinite(n)&&n>=min&&n<=max?n:null;
 };
 const fmt=n=>Math.round(n).toLocaleString('cs-CZ');
 function calculate(){
  const [cap,rd,md,ml,bd]=fields.map((f,i)=>parse(f.value,i===0||i===3?1:0.03,i===0||i===3?10000:2));
  if(cap===null||rd===null||md===null){result.textContent='Zadejte kapacitu 1–10 000 m a průměry 0,03–2 mm. Použijte čísla v mm a metrech.';return;}
  const volume=cap*rd*rd,full=volume/(md*md);
  if(!Number.isFinite(full)||full<1||full>100000){result.textContent='Zadané rozměry dávají neobvyklý výsledek. Zkontrolujte jednotky a údaj na cívce.';return;}
  let message='Teoretická kapacita s novým průměrem: přibližně '+fmt(full)+' m.';
  const optional=fields[3].value.trim()!==''||fields[4].value.trim()!=='';
  if(optional){
   if(ml===null||bd===null){result.textContent=message+' Pro podmotávku zadejte obě volitelná pole ve stejných jednotkách.';return;}
   const remaining=volume-ml*md*md;
   if(remaining< -1e-8){result.textContent=message+' Zadaná délka hlavního návinu překračuje teoretickou kapacitu. Podmotávka se nevejde; zkontrolujte délku nebo cívku.';return;}
   const backing=Math.max(0,remaining/(bd*bd));
   if(backing>100000){result.textContent=message+' Výsledek podmotávky je neobvyklý; zkontrolujte průměr a jednotky.';return;}
   message+=' Podmotávka: přibližně '+fmt(backing)+' m při zadaném hlavním návinu.';
  }
  result.textContent=message+' Jde o geometrický odhad, ne ověřenou kapacitu. Před nákupem porovnejte návin a návod výrobce.';
 }
 form.addEventListener('submit',e=>{e.preventDefault();calculate();});
 form.addEventListener('input',()=>{result.textContent='Údaje se změnily. Spusťte výpočet znovu.';});
 form.addEventListener('reset',()=>{result.textContent=initial;});
 example.addEventListener('click',()=>{['200','0,30','0,25','150','0,30'].forEach((value,i)=>fields[i].value=value);calculate();});
 form.hidden=false;
})();
