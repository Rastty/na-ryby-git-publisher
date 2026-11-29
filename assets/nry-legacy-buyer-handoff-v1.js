/* Exact first-party purchase handoffs; reuse existing consent-aware GA4 event. */
(() => {
 'use strict';
 const origin='https://na-ryby.eu';
 const solar='/holdcarp-solarni-panel-foldable-solar-system-';
 const energy='/powerbanka-nebo-solarni-panel-na-ryby/';
 const pillar='/jak-vybrat-echolot-pro-rybareni-kompletni-pruvodce/';
 const routes=Object.freeze({
  '/recenze-a-zkusenosti-lowrance-echolot-hds-live-7-se-sondou-active-imaging-3v1-baterie-nabijecka-zdarma/':
    ['legacy_hds_live_7','aside[data-nry-legacy-sonar-bridge="v1"][data-nry-legacy-sonar-kind="hds_live_7"]',[[pillar,'sonar_pillar']]],
  '/lowrance-echolot-hook-4-chirp-gps/':
    ['legacy_hook_4','aside[data-nry-legacy-sonar-bridge="v1"][data-nry-legacy-sonar-kind="hook_4"]',[[pillar,'sonar_pillar']]],
  [solar+'20w-recenze/']:
    ['holdcarp_solar_20w','aside[data-nry-holdcarp-energy-bridge="v1"][data-nry-holdcarp-model="20W"]',[[solar+'40w-recenze/','compare_solar_40w','data-nry-holdcarp-compare','v1'],[energy,'energy_wh_guide']]],
  [solar+'40w-recenze/']:
    ['holdcarp_solar_40w','aside[data-nry-holdcarp-energy-bridge="v1"][data-nry-holdcarp-model="40W"]',[[solar+'20w-recenze/','compare_solar_20w','data-nry-holdcarp-compare','v1'],[energy,'energy_wh_guide']]],
  '/rybarsky-kajak-pro-koho-dava-smysl-a-jak-vybrat/':
    ['kayak_119602','section[data-nry-kayak-buyer-trust="119602-v1"]',[
      ['/echolot-na-kajak-a-belly-boat-jak-vybrat-kompaktni-sonar/','kayak_sonar','data-nry-kayak-path','sonar'],
      ['/nejlepsi-nafukovaci-cluny-pro-rybare/','kayak_boat','data-nry-kayak-path','boat'],
      ['/nejlepsi-lodni-elektromotory-pro-rybare/','kayak_motor','data-nry-kayak-path','motor'],
      [energy,'kayak_energy','data-nry-kayak-path','energy']]]
 });
 if(location.origin!==origin||location.search||!Object.prototype.hasOwnProperty.call(routes,location.pathname)||window.__nryLegacyBuyerHandoffV1===true)return;
 const [buyerPage,selector,expected]=routes[location.pathname];
 window.__nryLegacyBuyerHandoffV1=true;
 document.addEventListener('click',event=>{
  if(event.isTrusted!==true||typeof window.gtag!=='function'||typeof event.target?.closest!=='function')return;
  const link=event.target.closest('a[href]');
  if(!link||typeof link.closest!=='function'||typeof link.getAttribute!=='function')return;
  const panel=link.closest(selector);
  if(!panel||typeof panel.querySelectorAll!=='function')return;
  const panels=document.querySelectorAll(selector);
  // Kayak renderer may be followed by editorial glossary filters. Match only
  // its four explicitly marked CTAs; no unrelated autolink is ever measured.
  const anchors=Array.from(panel.querySelectorAll(buyerPage==='kayak_119602'?'a[data-nry-kayak-path][href]':'a[href]'));
  if(panels.length!==1||panels[0]!==panel||anchors.length!==expected.length||!anchors.includes(link))return;
  for(let i=0;i<expected.length;i++){
   const [path,role,attr,value]=expected[i],a=anchors[i];
   if(a.getAttribute('href')!==origin+path||(attr&&a.getAttribute(attr)!==value))return;
  }
  const [path,guideType]=expected[anchors.indexOf(link)];
  let destination;try{destination=new URL(link.href,origin);}catch{return;}
  if(destination.href!==origin+path)return;
  try{window.gtag('event','nry_buyer_guide_click',{buyer_page:buyerPage,guide_type:guideType,transport_type:'beacon'});}catch{}
 },{capture:true,passive:true});
})();
