/* Real first-party equipment-hub guide clicks; existing consent-aware gtag only. */
(() => {
 'use strict';
 const ORIGIN='https://na-ryby.eu',PATH='/category/vybaveni-pro-rybare/';
 const ROUTES=[
  ['carp_rods','/jak-vybrat-kaprovy-prut-kompletni-pruvodce-od-zacatecnika-po-profika/'],
  ['reels','/jak-vybrat-rybarsky-navijak-velikost-prevod-brzda-a-typy-navijaku/'],
  ['alarms','/nejlepsi-signalizatory-zaberu-jak-vybrat-spravny-hlasic-nebo-sadu/'],
  ['sonar','/jak-vybrat-echolot-pro-rybareni-kompletni-pruvodce/'],
  ['baitboat','/zavazeci-lodky-pro-rybare/'],
  ['bivvy','/jak-vybrat-rybarsky-bivak-pruvodce-materialy-konstrukci-a-velikosti/'],
  ['bedchair','/rybarska-lehatka-kompletni-pruvodce-vyberem-pro-rybare/'],
  ['boat','/nejlepsi-nafukovaci-cluny-pro-rybare/'],
  ['motor','/nejlepsi-lodni-elektromotory-pro-rybare/'],
  ['kayak','/rybarsky-kajak-pro-koho-dava-smysl-a-jak-vybrat/']
 ];
 const ADVISORS=[['setup_advisor','/poradce-vybavy/'],['baitboat_selector','/jak-vybrat-zavazeci-lodku/']];
 if(location.origin!==ORIGIN||location.pathname!==PATH||
    window.__nryEquipmentHubClickV1===true)return;
 window.__nryEquipmentHubClickV1=true;
 // Progressive enhancement: if markup is missing or changed, leave every guide visible.
 const sections=document.querySelectorAll('section[data-nry-equipment-hub="v1"]');
 if(sections.length===1){
  const root=sections[0], filters=root.querySelectorAll('[data-nry-equipment-filter="v1"]');
  const groups=Array.from(root.querySelectorAll('[data-nry-equipment-group]'));
  const expected=['0','3','5','7'],counts=[3,2,2,3];
  if(filters.length===1 && groups.length===4 && groups.every((g,i)=>g.getAttribute('data-nry-equipment-group')===expected[i]&&g.querySelectorAll('a[data-nry-equipment-choice][href]').length===counts[i])){
   const filter=filters[0],select=filter.querySelector('[data-nry-equipment-topic]'),status=filter.querySelector('[data-nry-equipment-count]');
   if(select&&status&&Array.from(select.options).map(o=>o.value).join(',')==='all,0,3,5,7'){
    const apply=()=>{
     const choice=expected.includes(select.value)?select.value:'all';
     let count=0;
     groups.forEach((g,i)=>{const visible=choice==='all'||choice===expected[i];g.hidden=!visible;g.style.display=visible?'':'none';if(visible)count+=counts[i];});
     status.textContent=count===10?'10 průvodců':count===3?'3 průvodci':'2 průvodci';
    };
    select.value='all';select.addEventListener('change',apply);apply();filter.hidden=false;
   }
  }
 }
 // UX remains available with query/hash; tracking retains its original exact-path gate.
 if(location.search||location.hash)return;
 document.addEventListener('click',event=>{
  if(event?.isTrusted!==true||typeof window.gtag!=='function'||
     typeof event.target?.closest!=='function')return;
  const advisor=event.target.closest('a[data-nry-equipment-advisor="v1"][href]');
  const a=advisor||event.target.closest('a[data-nry-equipment-choice][href]');
  if(!a||typeof a.closest!=='function')return;
  const root=a.closest('section[data-nry-equipment-hub="v1"]');
  const sections=document.querySelectorAll('section[data-nry-equipment-hub="v1"]');
  if(!root||sections.length!==1||sections[0]!==root)return;
  const roleAttr=advisor?'data-nry-advisor-role':'data-nry-equipment-choice';
  const expected=advisor?ADVISORS:ROUTES;
  const links=Array.from(root.querySelectorAll(advisor?'a[data-nry-equipment-advisor="v1"][href]':'a[data-nry-equipment-choice][href]'));
  if(links.length!==expected.length||!links.includes(a))return;
  for(let i=0;i<expected.length;i++){
   const [role,path]=expected[i],el=links[i];
   if(el.getAttribute(roleAttr)!==role||
      el.getAttribute('href')!==ORIGIN+path||
      !el.matches('a.nry-gear-archive-entry__choice'))return;
  }
  let u;try{u=new URL(a.href);}catch{return;}
  if(u.origin!==ORIGIN||u.username||u.password||u.port||u.search||u.hash||
     u.href!==a.getAttribute('href'))return;
  try{window.gtag('event','nry_buyer_guide_click',{
   buyer_page:'equipment_hub',
   guide_type:a.getAttribute(roleAttr),
   transport_type:'beacon'
  });}catch{/* navigation unaffected */}
 },{capture:true,passive:true});
})();
