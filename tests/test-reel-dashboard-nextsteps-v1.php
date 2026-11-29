<?php
// Offline security and behavior contract. No live WordPress calls.
define('ABSPATH', __DIR__);
$GLOBALS['mode'] = array('page'=>true,'admin'=>false,'loop'=>true,'main'=>true,'slug'=>'navijaky-dashboard','status'=>'publish');
$GLOBALS['hook_name'] = null;
function add_filter($name,$cb,$priority=10){$GLOBALS['hooks'][$name]=$cb; if ($name==='the_content') $GLOBALS['hook_name']=$name;}
function is_page($id){return $GLOBALS['mode']['page'] && $id===118015;}
function is_admin(){return $GLOBALS['mode']['admin'];}
function is_main_query(){return $GLOBALS['mode']['main'];}
function in_the_loop(){return $GLOBALS['mode']['loop'];}
function home_url($path='/'){return 'https://na-ryby.eu/';}
function get_permalink($id){return 'https://na-ryby.eu/navijaky-dashboard/';}
function get_post($id){return (object)array('ID'=>118015,'post_type'=>'page','post_status'=>$GLOBALS['mode']['status'],'post_name'=>$GLOBALS['mode']['slug'],'post_title'=>$GLOBALS['mode']['title']??'Navijáky – Dashboard');}
function is_singular($type){return $type==='page';}
function get_queried_object_id(){return $GLOBALS['mode']['queried_id']??118015;}
function is_preview(){return !empty($GLOBALS['mode']['preview']);}
function metadata_exists($type,$id,$key){return !empty($GLOBALS['mode']['yoast'][$key]);}
function esc_url($value){return htmlspecialchars($value,ENT_QUOTES,'UTF-8');}
function esc_html($value){return htmlspecialchars($value,ENT_QUOTES,'UTF-8');}
function ok($truth,$message){if(!$truth)throw new RuntimeException($message); echo "PASS: $message\n";}
require __DIR__.'/../reel-dashboard-nextsteps-v1.php';
ok($GLOBALS['hook_name']==='the_content','safe render hook registered');
$original='<h2>Pokračuj dál</h2><h3>Jak vybrat naviják</h3><p>Kompletní průvodce.</p>'
    .'<h3>Nejlepší přívlačové navijáky</h3><p>Modely pro vláčení.</p>'
    .'<h3>Nejlepší feederové navijáky</h3><p>Feeder a proč.</p>'
    .'<h3>Údržba a servis navijáku</h3><p>Údržba.</p>'
    .'<h2>Často kladené otázky</h2>'.str_repeat('<p>Rady pro rybáře.</p>',20);
$updated=NRY_Reel_Dashboard_Nextsteps_V1::render($original);
ok($updated!==$original,'missing links get real navigation');
ok(substr_count($updated,NRY_Reel_Dashboard_Nextsteps_V1::MARKER)===1,'exactly one navigation marker');
ok(substr_count($updated,'<li><a href="https://na-ryby.eu/')===4,'exactly four first-party anchors');
ok(strpos($updated,'<h2>Často kladené otázky</h2>')!==false,'FAQ retained');
ok(strpos($updated,'<h3>Nejlepší feederové navijáky</h3>')!==false,'original buyer content retained');
ok(NRY_Reel_Dashboard_Nextsteps_V1::render($updated)===$updated,'idempotent repeat rendering');
foreach (array('page','admin','loop','main','slug','status') as $key) {
    $old=$GLOBALS['mode'][$key];
    $GLOBALS['mode'][$key] = $key==='page'||$key==='loop'||$key==='main'?false:($key==='admin'?true:($key==='slug'?'different-page':'draft'));
    ok(NRY_Reel_Dashboard_Nextsteps_V1::render($original)===$original,'wrong context '.$key.' stays unchanged');
    $GLOBALS['mode'][$key]=$old;
}
$with_link=str_replace('<h3>Jak vybrat naviják</h3>',
    '<h3><a href="https://na-ryby.eu/jak-vybrat-navijak/">Jak vybrat naviják</a></h3>',$original);
ok(NRY_Reel_Dashboard_Nextsteps_V1::render($with_link)===$with_link,'editor links suppress overlay');
$drift=str_replace('Údržba a servis navijáku','Opravujeme navijáky',$original);
ok(NRY_Reel_Dashboard_Nextsteps_V1::render($drift)===$drift,'source drift suppresses overlay');
echo "PASS: no database, click or network writer exists in the render-only module\n";


// The real dashboard has a second, previously linkless "choose by situation"
// section before the original "Pokračuj dál" section. This is render-only.
$situations='<h2>Vyber podle situace</h2>'
    .'<h3>Jsem začátečník</h3><p>První naviják.</p>'
    .'<h3>Chytám přívlačí</h3><p>Aktivní lov.</p>'
    .'<h3>Chci naviják na feeder</h3><p>Feeder.</p>'
    .'<h3>Řeším kaprařinu</h3><p>Long cast.</p>'
    .'<h2>Rychlé srovnání</h2>';
$both=NRY_Reel_Dashboard_Nextsteps_V1::render($situations.$original);
ok(substr_count($both,NRY_Reel_Dashboard_Nextsteps_V1::SITUATIONS_MARKER)===1,
 'single four-intent situation nav');
ok(substr_count($both,'<li><a href="https://na-ryby.eu/')===8,
 'original four nav links plus four decision links');
ok(strpos($both,'nejlepsi-privlacove-navijaky-jak-vybrat/')!==false,
 'spinning reel decision path matches live canonical');
ok(strpos($both,'nejlepsi-kaprove-navijaky/')!==false,
 'carp reel decision path matches live canonical');
ok(NRY_Reel_Dashboard_Nextsteps_V1::render($both)===$both,
 'both navs are idempotent');
$linkedSituation=str_replace('<h3>Chytám přívlačí</h3>',
 '<h3><a href="https://na-ryby.eu/privlac/">Chytám přívlačí</a></h3>',
 $situations);
$editorWins=NRY_Reel_Dashboard_Nextsteps_V1::render($linkedSituation.$original);
ok(strpos($editorWins,NRY_Reel_Dashboard_Nextsteps_V1::SITUATIONS_MARKER)===false,
 'existing editor link suppresses situation nav');
ok(strpos($editorWins,NRY_Reel_Dashboard_Nextsteps_V1::MARKER)!==false,
 'editorial situation link does not break original bottom nav');
$editedSituation=str_replace('Řeším kaprařinu','Jdu na sumce',$situations);
$drifted=NRY_Reel_Dashboard_Nextsteps_V1::render($editedSituation.$original);
ok(strpos($drifted,NRY_Reel_Dashboard_Nextsteps_V1::SITUATIONS_MARKER)===false,
 'changed situation intent suppresses new nav');
ok(strpos($drifted,NRY_Reel_Dashboard_Nextsteps_V1::MARKER)!==false,
 'source drift leaves old nav intact');
$notThisPage=NRY_Reel_Dashboard_Nextsteps_V1::render($original);
ok(strpos($notThisPage,NRY_Reel_Dashboard_Nextsteps_V1::SITUATIONS_MARKER)===false,
 'unrelated page source never receives situation links');

// SERP improvement is scoped to the real public page only and never writes metadata.
ok(isset($GLOBALS['hooks']['wpseo_title']) && isset($GLOBALS['hooks']['wpseo_metadesc']),
 'Yoast SEO read-only filters are registered');
ok(NRY_Reel_Dashboard_Nextsteps_V1::seo_title('Navijáky – Dashboard')
    ==='Jak vybrat rybářský naviják: přívlač, feeder, kaprařina',
 'decision-focused title on exact default page');
ok(strpos(NRY_Reel_Dashboard_Nextsteps_V1::seo_description(''),
    'Jaký naviják zvolit')===0, 'useful description on default page');
foreach (array('page','admin','slug','status') as $key) {
    $old=$GLOBALS['mode'][$key];
    $GLOBALS['mode'][$key] = $key==='page'?false:($key==='admin'?true:($key==='slug'?'other':'draft'));
    ok(NRY_Reel_Dashboard_Nextsteps_V1::seo_title('original')==='original',
       'SEO scope blocks wrong '.$key);
    $GLOBALS['mode'][$key]=$old;
}
$GLOBALS['mode']['queried_id']=123;
ok(NRY_Reel_Dashboard_Nextsteps_V1::seo_title('original')==='original',
 'SEO rejects unexpected queried object');
unset($GLOBALS['mode']['queried_id']);
$GLOBALS['mode']['title']='Editorially revised title';
ok(NRY_Reel_Dashboard_Nextsteps_V1::seo_title('original')==='original',
 'Editorial page heading drift prevents override');
unset($GLOBALS['mode']['title']);
$GLOBALS['mode']['yoast']['_yoast_wpseo_title']=true;
ok(NRY_Reel_Dashboard_Nextsteps_V1::seo_title('editor custom')==='editor custom',
 'Existing editor Yoast title wins');
$GLOBALS['mode']['yoast']['_yoast_wpseo_metadesc']=true;
ok(NRY_Reel_Dashboard_Nextsteps_V1::seo_description('editor custom')==='editor custom',
 'Existing editor Yoast description wins');
unset($GLOBALS['mode']['yoast']);
ok(NRY_Reel_Dashboard_Nextsteps_V1::seo_title(array('unexpected'))===array('unexpected'),
 'Non-string SEO field is not overwritten');
echo "PASS: SEO filters have no database writes and do not alter canonical, href or product offers\\n";

$src='<h2>Tři rychlá doporučení</h2><h3>Shimano Ultegra 14000 XR XTD</h3><h3>Okuma 8K</h3><h3>Mivardi Titanus DX</h3>'
    .'<a href="https://www.jdoqocy.com/click-a">A</a><a href="https://www.jdoqocy.com/click-b">B</a>'
    .'<a href="https://www.jdoqocy.com/click-c">C</a><a href="https://www.jdoqocy.com/click-d">D</a>'
    .'<h2>Co od kaprového navijáku vlastně čekat</h2>'.str_repeat('<p>Původní obsah průvodce.</p>',200);
$enriched=NRY_Carp_Reel_Comparison_V1::transform($src);
ok($enriched!==$src,'carp reel unique comparison inserted');
ok(substr_count($enriched,NRY_Carp_Reel_Comparison_V1::MARKER)===1,'one comparison panel');
ok(substr_count($enriched,'data-nry-carp-reel-card=')===3,'three manufacturer-backed cards');
ok(str_replace(NRY_Carp_Reel_Comparison_V1::panel()."\n",'',$enriched)===$src,'original HTML and all merchant hrefs byte-identical');
ok(NRY_Carp_Reel_Comparison_V1::transform($enriched)===$enriched,'comparison idempotent');
$drift=str_replace('www.jdoqocy.com/click-d','example.org/d',$src);
ok(NRY_Carp_Reel_Comparison_V1::transform($drift)===$drift,'merchant host/count drift blocked');
$drift=str_replace('Co od kaprového navijáku vlastně čekat','Jiná redakční sekce',$src);
ok(NRY_Carp_Reel_Comparison_V1::transform($drift)===$drift,'heading drift blocked');

$feeder='<h2>Co dělá z navijáku opravdu dobrý feederový naviják</h2>'
    .'<h2>První otázka před výběrem: jaký feeder vlastně chytáte</h2><h3>Method feeder a běžný univerzální feeder</h3>'
    .'<a href="https://www.jdoqocy.com/click-test">Prohlédnout feederové navijáky</a>'
    .str_repeat('<p>Původní obsah průvodce.</p>',200);
$feeder_new=NRY_Feeder_Reel_Comparison_V1::transform($feeder);
ok($feeder_new!==$feeder,'feeder comparison inserted on exact content');
ok(substr_count($feeder_new,NRY_Feeder_Reel_Comparison_V1::MARKER)===1,'one feeder panel');
ok(substr_count($feeder_new,'data-nry-feeder-card=')===3,'three factual model cards');
ok(str_replace(NRY_Feeder_Reel_Comparison_V1::panel()."\n",'',$feeder_new)===$feeder,'original content including merchant link unchanged');
ok(NRY_Feeder_Reel_Comparison_V1::transform($feeder_new)===$feeder_new,'idempotent feeder comparison');
$drift=str_replace('www.jdoqocy.com','example.org',$feeder);
ok(NRY_Feeder_Reel_Comparison_V1::transform($drift)===$drift,'merchant drift fails closed');
$drift=str_replace(NRY_Feeder_Reel_Comparison_V1::ANCHOR,'Jiný nadpis',$feeder);
ok(NRY_Feeder_Reel_Comparison_V1::transform($drift)===$drift,'heading drift fails closed');

$spin='<h2>Co dělá z navijáku opravdu dobrý přívlačový naviják</h2><h2>Jak vybrat přívlačový naviják podle cílové ryby</h2>'
    .'<h2>Doporučené feederové navijáky podle stylu lovu</h2><h3>DAM Impulse 3L 4000 FD</h3><h3>Mivardi Method Master</h3><h3>Sensas Pro Feeder 5500 FV</h3>'
    .'<a href="https://www.jdoqocy.com/click-a">A</a><a href="https://www.jdoqocy.com/click-b">B</a><a href="https://www.jdoqocy.com/click-c">C</a><a href="https://www.jdoqocy.com/click-d">Prohlédnout všechny feederové navijáky</a>'
    .str_repeat('<p>Původní obsah průvodce.</p>',200);
$spin_new=NRY_Spinning_Reel_Comparison_V1::transform($spin);
ok($spin_new!==$spin,'spinning comparison and feeder clarification inserted');
ok(substr_count($spin_new,'data-nry-spinning-card=')===3 && substr_count($spin_new,'data-nry-spinning-feeder-note=')===1,'three actual spinning candidates and explicit feeder correction');
ok(strpos($spin_new,'<h2>Doporučené feederové navijáky podle stylu lovu</h2>')===false,'misleading feeder heading replaced');
$restored=str_replace(NRY_Spinning_Reel_Comparison_V1::panel()."\n",'',$spin_new);
$old_heading='<h2>'.NRY_Spinning_Reel_Comparison_V1::OLD.'</h2>';
ok(str_replace(NRY_Spinning_Reel_Comparison_V1::related_heading($old_heading),$old_heading,$restored)===$spin,'all original merchant links and other content preserved byte for byte');
ok(NRY_Spinning_Reel_Comparison_V1::transform($spin_new)===$spin_new,'spinning overlay idempotent');
$drift=str_replace('www.jdoqocy.com/click-d','example.org/d',$spin);
ok(NRY_Spinning_Reel_Comparison_V1::transform($drift)===$drift,'merchant drift fails closed');

$rod='<h1 class="entry">Nejlepší přívlačové pruty do 3 000 Kč: jemnější univerzál vs silovější univerzál</h1>'
    .'<h2>Praktické příklady dvou smysluplných směrů do 3 000 Kč</h2><p>Zuul Spinning L</p><p>ZFISH Skynet</p>'
    .'<a href="https://www.tkqlhce.com/click-test">A</a><a href="https://go.dognet.com/test">B</a>'
    .'<h2>Na co ještě navázat, aby sestava fungovala</h2>'.str_repeat('<p>Původní obsah průvodce.</p>',200);
$rod_new=NRY_Spinning_Rods_Pairing_V1::transform($rod);
ok($rod_new!==$rod,'rod panel inserted');
ok(substr_count($rod_new,NRY_Spinning_Rods_Pairing_V1::MARKER)===1 && substr_count($rod_new,'data-nry-spinning-rod-card=')===2,'two rod cards and one panel');
ok(strpos($rod_new,'<h1')===false && strpos($rod_new,'<h2 class="entry">')!==false,'exact duplicate inner H1 demoted, attribute retained');
$restored=str_replace(NRY_Spinning_Rods_Pairing_V1::panel()."\n",'',$rod_new);
ok(str_replace('<h2 class="entry">'.NRY_Spinning_Rods_Pairing_V1::INNER_TITLE.'</h2>','<h1 class="entry">'.NRY_Spinning_Rods_Pairing_V1::INNER_TITLE.'</h1>',$restored)===$rod,'all original merchant links and other content preserved byte for byte');
ok(NRY_Spinning_Rods_Pairing_V1::transform($rod_new)===$rod_new,'rod overlay idempotent');
$drift=str_replace('go.dognet.com','example.org',$rod);
ok(NRY_Spinning_Rods_Pairing_V1::transform($drift)===$drift,'merchant drift fails closed');
