/* Local-only dimensions calculator; no storage, network or telemetry. */
(() => {
  'use strict';
  const p=document.querySelectorAll('section[data-nry-bivak-bedchair-fit="v1"]');
  if(location.origin!=='https://na-ryby.eu'||p.length!==1)return;
  const panel=p[0],result=panel.querySelector('[data-nry-fit-result]');
  const fields=['shelterLength','shelterWidth','bedLength','bedWidth','count','aisle','endGap','wallGap'].map(k=>panel.querySelector('[data-nry-fit-input="'+k+'"]'));
  if(!result||fields.some(x=>!x))return;
  const visual=panel.querySelector('[data-nry-fit-visual]');
  const axis=(key,available,required)=>{
    const row=visual.querySelector('[data-nry-fit-axis="'+key+'"]');
    const scale=Math.max(available,required);
    row.querySelector('[data-nry-fit-axis-label]').textContent='Dostupné '+available+' cm · potřebné '+required+' cm';
    row.querySelector('[data-nry-fit-available]').style.width=(available/scale*100)+'%';
    row.querySelector('[data-nry-fit-required]').style.width=(required/scale*100)+'%';
    row.dataset.fitAxisState=required>available?'short':'fit';
  };
  const hide=()=>{if(visual){visual.hidden=true;visual.style.display='none';}};
  const update=()=>{
    if(fields.some(f=>f.value===''||!f.checkValidity()||!Number.isInteger(Number(f.value)))){result.textContent='Doplňte platné celé rozměry v povoleném rozsahu.';result.dataset.fitState='invalid';hide();return;}
    const [sl,sw,bl,bw,n,a,e,w]=fields.map(f=>Number(f.value));
    if(n!==1&&n!==2){hide();return;}
    const rl=bl+2*e,rw=n*bw+a+2*w,dl=sl-rl,dw=sw-rw;
    const fmt=v=>v<0?'−'+Math.abs(v):'+'+v;
    const state=dl<0||dw<0?'short':dl===0||dw===0?'exact':'fit';
    const headline=state==='short'?'Podle zadaných rozměrů se sestava nevejde.':state==='exact'?'Rozměry vycházejí přesně v jedné nebo obou osách.':'Zadaný obdélník rozměrově vychází.';
    if(visual){
      axis('length',sl,rl);axis('width',sw,rw);
      visual.hidden=false;visual.style.removeProperty('display');
    }
    result.dataset.fitState=state;
    result.textContent=headline+' Potřebujete '+rl+' × '+rw+' cm. Rozdíl v délce '+fmt(dl)+' cm, v šířce '+fmt(dw)+' cm. Ověřte tvar stěn a volný východ.';
  };
  fields.forEach(f=>{f.addEventListener('input',update);f.addEventListener('change',update);});
  update();
})();
