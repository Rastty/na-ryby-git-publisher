/* Catalogue-only rod fit; no telemetry, requests or hidden product cards. */
(function(){
'use strict';
function classify(min,max,transport,lure,space){
  if(lure!==null&&(lure<min||lure>max)||space!==null&&space<transport)return 'outside';
  if(lure!==null&&(lure===min||lure>=max*0.9)||space!==null&&space===transport)return 'edge';
  return 'match';
}
if(typeof module!=='undefined'&&module.exports)module.exports=classify;
if(typeof document==='undefined')return;
const panel=document.querySelector('[data-nry-spinning-rod-pairing="v1"]');
if(!panel)return;
const tool=panel.querySelector('[data-nry-rod-fit-tool]'),form=panel.querySelector('[data-nry-rod-fit-form]'),lure=panel.querySelector('[data-nry-rod-lure]'),space=panel.querySelector('[data-nry-rod-case]'),summary=panel.querySelector('[data-nry-rod-summary]');
const cards=Array.from(panel.querySelectorAll('[data-nry-spinning-rod-card]')),specs=[['zuul',5,25,126],['skynet',5,35,119]];
if(!tool||!form||!lure||!space||!summary||cards.length!==2||cards.some((c,i)=>c.dataset.nrySpinningRodCard!==specs[i][0]||Number(c.dataset.minCast)!==specs[i][1]||Number(c.dataset.maxCast)!==specs[i][2]||Number(c.dataset.transport)!==specs[i][3]||!c.querySelector('[data-nry-rod-result]')))return;
const initial='Vyberte příklad nebo zadejte vlastní hodnoty. Oba modely zůstávají viditelné.';
const fmt=new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:1});
function clear(message){cards.forEach(c=>{const p=c.querySelector('[data-nry-rod-result]');p.hidden=true;p.style.display='none';p.textContent='';});summary.textContent=message;}
function val(el){return el.value===''?null:el.valueAsNumber;}
function evaluate(){
 const l=val(lure),s=val(space);
 if(!form.checkValidity()||[l,s].some(x=>x!==null&&(!Number.isFinite(x)||x<=0))){clear('Zkontrolujte zadané hodnoty.');return;}
 if(l===null&&s===null){clear(initial);return;}
 const counts={match:0,edge:0,outside:0};
 cards.forEach((card,i)=>{
  const [,min,max,t]=specs[i],state=classify(min,max,t,l,s),parts=[];
  if(l!==null)parts.push(l<min?'Nástraha je o '+fmt.format(min-l)+' g pod rozsahem':l>max?'Překračuje horní hranici o '+fmt.format(l-max)+' g':l===min||l>=max*0.9?'Nástraha je u hranice katalogového rozsahu':'Nástraha je v katalogovém rozsahu');
  if(s!==null)parts.push(s<t?'Obalu chybí '+fmt.format(t-s)+' cm':s===t?'Nominálně bez délkové rezervy':'Nominální délková rezerva '+fmt.format(s-t)+' cm; ověřte polstrování a šířku');
  const p=card.querySelector('[data-nry-rod-result]');
  p.textContent=({match:'Odpovídá zadaným katalogovým limitům',edge:'Hraniční hodnota – ověřte rezervu',outside:'Mimo zadané limity'})[state]+': '+parts.join('. ')+'.';
  p.style.background=({match:'#e7f4eb',edge:'#fff4dc',outside:'#f3f4f4'})[state];p.hidden=false;p.style.display='block';counts[state]++;
 });
 summary.textContent='V limitech: '+counts.match+' · hraniční: '+counts.edge+' · mimo: '+counts.outside+'. Výsledky jsou u obou karet.';
}
form.addEventListener('submit',e=>{e.preventDefault();evaluate();});
form.addEventListener('reset',()=>clear(initial));
form.addEventListener('input',()=>clear('Hodnoty změněny. Znovu porovnejte pruty.'));
form.addEventListener('invalid',()=>clear('Zkontrolujte rozsahy a formát hodnot.'),true);
const allowed=new Set(['12:130','23:125','31:']);
form.querySelectorAll('[data-nry-rod-preset]').forEach(button=>{const preset=button.dataset.nryRodPreset;if(allowed.has(preset))button.addEventListener('click',()=>{[lure.value,space.value]=preset.split(':');evaluate();});});
tool.hidden=false;tool.style.removeProperty('display');
}());
