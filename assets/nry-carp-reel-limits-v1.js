/* Local comparison of manufacturer-listed reel variants. No tracking. */
(function () {
  'use strict';
  function classify(capacity, weight, min, max, key, kind='carp') {
    const capFail = min !== null && capacity < min;
    const weightFail = max !== null && weight > max;
    if (weightFail) return 'outside';
    if (capFail && kind === 'carp' && key === 'mivardi' && min <= 1010) return 'optional';
    if (capFail && kind === 'feeder' && key === 'okuma') return 'optional';
    return capFail ? 'outside' : 'match';
  }
  if (typeof module !== 'undefined' && module.exports) module.exports = classify;
  if (typeof document === 'undefined') return;
  const carp = document.querySelector('[data-nry-carp-reel-comparison="v1"]');
  const feeder = document.querySelector('[data-nry-feeder-reel-comparison="v1"]');
  const spinning = document.querySelector('[data-nry-spinning-reel-comparison="v1"]');
  if ([carp,feeder,spinning].filter(Boolean).length!==1) return;
  const panel = carp || feeder || spinning;
  const kind = carp ? 'carp' : feeder ? 'feeder' : 'spinning';
  if (!panel) return;
  const tool = panel.querySelector('[data-nry-reel-limit-tool]');
  const form = panel.querySelector('[data-nry-reel-limit-form]');
  const capInput = panel.querySelector(kind==='spinning'?'[data-nry-reel-retrieve]':'[data-nry-reel-capacity]');
  const weightInput = panel.querySelector('[data-nry-reel-weight]');
  const summary = panel.querySelector('[data-nry-reel-limit-summary]');
  const cardAttrs={carp:'data-nry-carp-reel-card',feeder:'data-nry-feeder-card',spinning:'data-nry-spinning-card'};
  const cards = Array.from(panel.querySelectorAll('['+cardAttrs[kind]+']'));
  const specs = kind==='carp' ? [['shimano',550,535],['okuma',550,743],['mivardi',250,637]] : kind==='feeder' ? [['shimano',180,245],['okuma',125,291],['mivardi',140,413]] : [['legalis',64,175],['sahara',73,240],['nasci',75,280]];
  if (!tool || !form || !capInput || !weightInput || !summary || cards.length !== 3 ||
      cards.some((card,i) => card.getAttribute(cardAttrs[kind]) !== specs[i][0] ||
        Number(kind==='spinning'?card.dataset.retrieve:card.dataset.capacity)!==specs[i][1] || Number(card.dataset.weight)!==specs[i][2] ||
        !card.querySelector('[data-nry-reel-limit-result]'))) return;
  const initial='Zadejte alespoň jeden limit. Všechny tři modely zůstanou viditelné.';
  const format=new Intl.NumberFormat('cs-CZ');
  function clear(message) {
    cards.forEach(card => {
      const result=card.querySelector('[data-nry-reel-limit-result]');
      result.hidden=true; result.style.display='none'; result.textContent='';
    });
    summary.textContent=message;
  }
  function value(input) { return input.value === '' ? null : input.valueAsNumber; }
  form.addEventListener('input',()=>clear('Hodnoty změněny. Znovu porovnejte navijáky.'));
  form.addEventListener('reset',()=>clear(initial));
  form.addEventListener('invalid',()=>clear('Zkontrolujte rozsahy u polí a použijte celá kladná čísla.'),true);
  function evaluate() {
    const min=value(capInput),max=value(weightInput);
    if (!form.checkValidity() || [min,max].some(n=>n!==null&&(!Number.isInteger(n)||n<1||n>2000))) {
      clear('Zkontrolujte zadané hodnoty.');return;
    }
    if (min===null&&max===null) {clear(initial);return;}
    const counts={match:0,optional:0,outside:0};
    cards.forEach((card,i)=>{
      const [key,cap,w]=specs[i],status=classify(cap,w,min,max,key,kind);
      const result=card.querySelector('[data-nry-reel-limit-result]');
      const reasons=[];
      if(min!==null) reasons.push(kind==='spinning' ? (cap>=min?'Návin '+format.format(cap)+' cm/otočku vyhovuje':'Návin je o '+format.format(min-cap)+' cm/otočku nižší než limit') : (cap>=min?'Kapacita '+format.format(cap)+' m vyhovuje':'Základní cívce chybí '+format.format(min-cap)+' m'));
      if(max!==null) reasons.push(w<=max?'Hmotnost '+format.format(w)+' g vyhovuje':'Hmotnost překračuje limit o '+format.format(w-max)+' g');
      if(status==='optional'&&kind==='carp') reasons.push('Možná samostatná cívka '+(min<=705?'14000 (705 m)':'16000 (1 010 m)')+'; ověřte hmotnost sestavy, kompatibilitu a cenu.');
      if(status==='optional'&&kind==='feeder') reasons.push('Výrobce uvádí druhou cívku; její kapacita a hmotnost nejsou doloženy. Ověřte je, nejde o potvrzenou shodu.');
      if(status==='outside'&&kind==='carp'&&key==='mivardi'&&min!==null&&min>250&&min<=1010) reasons.push('Jiná cívka má neověřenou hmotnost.');
      result.textContent=({match:'Odpovídá zadaným limitům',optional:'Ověřit jinou cívku',outside:'Základní varianta mimo limit'})[status]+': '+reasons.join('. ')+'.';
      result.style.background=({match:'#e7f4eb',optional:'#fff4dc',outside:'#f3f4f4'})[status];
      result.hidden=false;result.style.display='block';counts[status]++;
    });
    summary.textContent='Shoda: '+counts.match+(kind==='spinning'?'':' · ověřit jinou cívku: '+counts.optional)+' · mimo limit: '+counts.outside+'. Výsledky jsou u všech tří karet níže.'+(counts.match===0?' Žádná základní varianta neodpovídá všem zadaným limitům.':'');
  }
  form.addEventListener('submit',event=>{event.preventDefault();evaluate();});
  const allowed=new Set(kind==='spinning'?['64:200','73:250','75:300']:['120:300','150:','120:450']);
  if(kind!=='carp') form.querySelectorAll('[data-nry-reel-preset]').forEach(button=>{
    const preset=button.dataset.nryReelPreset;
    if(!allowed.has(preset)) return;
    button.addEventListener('click',()=>{const [m,g]=preset.split(':');capInput.value=m;weightInput.value=g;evaluate();});
  });
  tool.hidden=false;tool.style.removeProperty('display');
}());
