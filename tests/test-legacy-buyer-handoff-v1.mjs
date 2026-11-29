import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
const js=fs.readFileSync(new URL('../assets/nry-legacy-buyer-handoff-v1.js',import.meta.url),'utf8');
const origin='https://na-ryby.eu',solar='/holdcarp-solarni-panel-foldable-solar-system-',energy='/powerbanka-nebo-solarni-panel-na-ryby/',pillar='/jak-vybrat-echolot-pro-rybareni-kompletni-pruvodce/';
const cases=[
 ['/recenze-a-zkusenosti-lowrance-echolot-hds-live-7-se-sondou-active-imaging-3v1-baterie-nabijecka-zdarma/','legacy_hds_live_7','aside[data-nry-legacy-sonar-bridge="v1"][data-nry-legacy-sonar-kind="hds_live_7"]',[[pillar,'sonar_pillar']]],
 ['/lowrance-echolot-hook-4-chirp-gps/','legacy_hook_4','aside[data-nry-legacy-sonar-bridge="v1"][data-nry-legacy-sonar-kind="hook_4"]',[[pillar,'sonar_pillar']]],
 [solar+'20w-recenze/','holdcarp_solar_20w','aside[data-nry-holdcarp-energy-bridge="v1"][data-nry-holdcarp-model="20W"]',[[solar+'40w-recenze/','compare_solar_40w','data-nry-holdcarp-compare','v1'],[energy,'energy_wh_guide']]],
 [solar+'40w-recenze/','holdcarp_solar_40w','aside[data-nry-holdcarp-energy-bridge="v1"][data-nry-holdcarp-model="40W"]',[[solar+'20w-recenze/','compare_solar_20w','data-nry-holdcarp-compare','v1'],[energy,'energy_wh_guide']]],
 ['/rybarsky-kajak-pro-koho-dava-smysl-a-jak-vybrat/','kayak_119602','section[data-nry-kayak-buyer-trust="119602-v1"]',[
 ['/echolot-na-kajak-a-belly-boat-jak-vybrat-kompaktni-sonar/','kayak_sonar','data-nry-kayak-path','sonar'],
 ['/nejlepsi-nafukovaci-cluny-pro-rybare/','kayak_boat','data-nry-kayak-path','boat'],
 ['/nejlepsi-lodni-elektromotory-pro-rybare/','kayak_motor','data-nry-kayak-path','motor'],
 [energy,'kayak_energy','data-nry-kayak-path','energy']]]
];
function fixture(row,opts={}){
 const [pathname,role,selector,expected]=row;
 const events=[],handlers=[];
 const links=expected.map(([path,guide,attr,value],i)=>({href:origin+path,getAttribute(k){return k==='href'?(i===0&&opts.drift?origin+'/wrong/':origin+path):k===attr?value:null},closest:s=>s===selector&&!opts.outside?panel:null}));
 const panel={querySelectorAll:s=>opts.extraAnchor?[...links,{}]:links};
 const location={origin:opts.origin??origin,pathname:opts.path??pathname,search:opts.search??''};
 const document={querySelectorAll:s=>s===selector?(opts.extraPanel?[panel,{}]:[panel]):[],addEventListener:(name,fn,config)=>{assert.equal(name,'click');assert.equal(config.capture,true);assert.equal(config.passive,true);handlers.push(fn);}};
 const window=opts.noGtag?{}:{gtag:(...args)=>{if(opts.throwGtag)throw Error('offline');events.push(JSON.parse(JSON.stringify(args)));}};
 const context=vm.createContext({document,window,location,URL});vm.runInContext(js,context);vm.runInContext(js,context);
 const click=(i=0,trusted=true)=>{for(const fn of handlers)fn({isTrusted:trusted,target:{closest:s=>s==='a[href]'?links[i]:null}});};
 return {events,handlers,click,expected:expected.map(([,guide])=>['event','nry_buyer_guide_click',{buyer_page:role,guide_type:guide,transport_type:'beacon'}])};
}
for(const row of cases){
 const good=fixture(row);assert.equal(good.handlers.length,1);good.click(0,false);assert.equal(good.events.length,0);
 row[3].forEach((_,i)=>good.click(i));assert.deepEqual(good.events,good.expected);
 for(const opts of [{outside:true},{extraPanel:true},{extraAnchor:true},{drift:true},{origin:'https://other.example'},{path:'/unrelated/'},{search:'?x=1'},{noGtag:true},{throwGtag:true}]){
 const bad=fixture(row,opts);bad.click();assert.equal(bad.events.length,0,JSON.stringify(opts));
 }
}
assert(!/fetch\s*\(|sendBeacon\s*\(|XMLHttpRequest|document\.cookie|localStorage|sessionStorage|preventDefault\s*\(/.test(js));
console.log('LEGACY_BUYER_HANDOFF_JS_PASS five pages, ten exact routes, mocked analytics only');
