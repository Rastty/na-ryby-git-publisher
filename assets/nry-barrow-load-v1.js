/* Local payload arithmetic; never infers undocumented model limits. */
(()=>{
 'use strict';
 const ORIGIN='https://na-ryby.eu';
 const paths=['trakker-prepravni-vozik-x-trail-t1-barrow-recenze','mivardi-prepravni-vozik-executive-recenze','mivardi-transportni-vozik-premium-recenze','delphin-vozik-moove-recenze'];
 if(location.origin!==ORIGIN||!paths.some(s=>location.pathname==='/produkt/'+s+'/'))return;
 const panels=document.querySelectorAll('aside[data-nry-barrow-buyer="v1"]');
 if(panels.length!==1)return;
 const root=panels[0],controls=root.querySelector('[data-nry-barrow-load="v1"]');
 if(!controls)return;
 const form=controls.querySelector('form[data-nry-barrow-form]'),result=controls.querySelector('[data-nry-barrow-result]');
 const cards=Array.from(root.querySelectorAll('li[data-nry-barrow-model]'));
 const expected=[['115565',''],['114330','120'],['107077','120'],['97537','25']];
 if(!form||!result||cards.length!==4||!cards.every((card,i)=>card.getAttribute('data-nry-barrow-model')===expected[i][0]&&card.getAttribute('data-nry-barrow-limit')===expected[i][1]))return;
 const notes=cards.map(card=>card.querySelector('[data-nry-barrow-match]'));
 const cargo=form.elements.namedItem('cargo'),reserve=form.elements.namedItem('reserve');
 if(!cargo||!reserve||notes.some(n=>!n))return;
 const parse=s=>{s=String(s).trim();return /^\d{1,4}(?:[.,]\d{1,2})?$/.test(s)?Number(s.replace(',','.')):NaN;};
 const fmt=n=>n.toLocaleString('cs-CZ',{maximumFractionDigits:2});
 const clear=()=>notes.forEach(n=>{n.hidden=true;n.removeAttribute('data-match');n.textContent='';});
 const initial='Zadejte hmotnost veškeré přepravované výbavy.';
 function calculate(){
  clear();
  const weight=parse(cargo.value),margin=reserve.value.trim()===''?0:parse(reserve.value);
  if(!Number.isFinite(weight)||weight<=0||weight>1000||!Number.isFinite(margin)||margin<0||margin>1000){result.textContent='Zadejte kladnou hmotnost do 1 000 kg a nezápornou rezervu do 1 000 kg.';return;}
  const required=Math.round((weight+margin)*100)/100;
  let within=0,over=0,unknown=0;
  notes.forEach((note,i)=>{
   const limit=expected[i][1];
   if(limit===''){unknown++;note.setAttribute('data-match','unknown');note.textContent='Nosnost není doložena: ověřte ji u výrobce.';}
   else if(required<=Number(limit)){
    within++;note.setAttribute('data-match','within');
    note.textContent='Deklarovaná nosnost odpovídá zadané hmotnosti a rezervě. Rozdíl '+fmt(Number(limit)-required)+' kg. Nejde o potvrzení bezpečného použití.';
   }else{
    over++;note.setAttribute('data-match','over');
    note.textContent='Požadavek je o '+fmt(required-Number(limit))+' kg vyšší než deklarovaná nosnost. Snižte náklad nebo zvolte jiný vozík.';
   }
   note.hidden=false;
  });
  result.textContent='Požadovaná nosnost včetně rezervy: '+fmt(required)+' kg. Vyhovuje samotným údajem o nosnosti: '+within+'; nedostačující údaj: '+over+'; nutné ověřit: '+unknown+'. Všechny modely zůstávají zobrazené.';
 }
 form.addEventListener('submit',e=>{e.preventDefault();calculate();});
 form.addEventListener('input',()=>{clear();result.textContent='Údaje se změnily. Spusťte výpočet znovu.';});
 form.addEventListener('reset',()=>{clear();result.textContent=initial;});
 controls.hidden=false;
})();
