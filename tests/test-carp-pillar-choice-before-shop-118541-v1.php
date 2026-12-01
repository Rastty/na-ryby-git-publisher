<?php
/* Offline, no-network contract for source-bound carp buying advice. */
define('ABSPATH', '/');
$GLOBALS['ctx'] = array('id'=>118541, 'single'=>true, 'main'=>true,
    'loop'=>true, 'admin'=>false, 'preview'=>false, 'post_type'=>'post',
    'status'=>'publish',
    'slug'=>'jak-vybrat-kaprovy-prut-kompletni-pruvodce-od-zacatecnika-po-profika');
$GLOBALS['filters'] = array();
function add_filter($name, $cb, $priority=10) {$GLOBALS['filters'][]=array($name,$cb,$priority);}
function is_single($id){return $GLOBALS['ctx']['single'] && $id===$GLOBALS['ctx']['id'];}
function is_singular($type){return $type==='post' && $GLOBALS['ctx']['post_type']==='post';}
function get_queried_object_id(){return $GLOBALS['ctx']['id'];}
function is_main_query(){return $GLOBALS['ctx']['main'];}
function in_the_loop(){return $GLOBALS['ctx']['loop'];}
function is_admin(){return $GLOBALS['ctx']['admin'];}
function is_preview(){return $GLOBALS['ctx']['preview'];}
function home_url($path='/'){return 'https://na-ryby.eu/';}
function get_permalink($id){return $id===118541 ? NRY_Carp_Pillar_Choice_118541_V1::URL : '';}
function get_post($id){return (object)array('ID'=>$id,
 'post_type'=>$GLOBALS['ctx']['post_type'],
 'post_status'=>$GLOBALS['ctx']['status'],
 'post_name'=>$GLOBALS['ctx']['slug']);}
function check($ok,$name){if(!$ok){fwrite(STDERR,"FAILED: $name\n");exit(1);}}
require dirname(__DIR__).'/carp-pillar-choice-before-shop-118541-v1.php';
$c='NRY_Carp_Pillar_Choice_118541_V1';
check(count($GLOBALS['filters'])===4,'four independent scoped filters');
check($GLOBALS['filters'][0][2]===52,'late scoped filter');
$merchant='<a href="https://www.chytapust.cz/kaprove-pruty/?campaign=KEEP&amp;sku=KEEP">Prověřit nabídku</a>';
$anchor='<h2>Výběr</h2><span '. $c::SOURCE_MARKER .'></span>';
$before='<p class="buyer-intro">'.$c::OLD.'</p>';
$source=$anchor.$before.$merchant.str_repeat('<p>Informace pro výběr prutu.</p>',36);
check(strlen($source)>1000,'realistic source size');
$after=$c::render($source);
check($after!==$source,'exact buyer trust correction applied');
check(strpos($after,$c::NEW_MARKER)!==false,'single proof marker');
check(substr_count($after,$c::NEW_MARKER)===1,'proof marker unique');
check(strpos($after,$c::OLD)===false,'unsupported shop comparison removed');
check(strpos($after,$merchant)!==false,'merchant href byte preserved');
check(strpos($after,'<p class="buyer-intro">')!==false,'original paragraph wrapper kept');
check($c::render($after)===$after,'idempotence');
check($c::render(str_replace($c::SOURCE_MARKER,'source-changed',$source))===
    str_replace($c::SOURCE_MARKER,'source-changed',$source),'source marker guard');
check($c::render(str_replace($c::OLD,'Editor updated this paragraph.',$source))===
    str_replace($c::OLD,'Editor updated this paragraph.',$source),'editor precedence');
$withLink=str_replace($c::OLD,$c::OLD.' <a href="https://example.org/">editor link</a>',$source);
check($c::render($withLink)===$withLink,'inline editor link blocks change');
$withStrong=str_replace($c::OLD,str_replace('aktuálně','<strong>aktuálně</strong>',$c::OLD),$source);
check($c::render($withStrong)===$withStrong,'inline markup fails closed');
$dupe=$source.$before;
check($c::render($dupe)===$dupe,'two candidate paragraphs fail closed');
foreach (array('id'=>118542,'admin'=>true,'preview'=>true,'loop'=>false,
    'main'=>false,'status'=>'draft','slug'=>'another-slug') as $key=>$value) {
    $old=$GLOBALS['ctx'][$key];$GLOBALS['ctx'][$key]=$value;
    check($c::render($source)===$source,'wrong context protected: '.$key);
    $GLOBALS['ctx'][$key]=$old;
}
echo "PASS carp-pillar-choice-before-shop: exact public context, immutable merchant link, fail closed\n";

$d='NRY_Carp_Budget_Pair_V1';
$budget='<h2>'.$d::ANCHOR.'</h2><p>DAM Iconic Carp Shimano TX-2A Prologic C-Series Mivardi Alcon Carp MK2</p><h2>Porovnávací tabulka: kaprové pruty do 3 000 Kč z Chyť a pusť</h2>';
for($i=0;$i<5;$i++)$budget.='<a href="https://www.tkqlhce.com/click-test-'.$i.'">Nabídka</a>';
$budget.=str_repeat('<p>Informace pro výběr prutu.</p>',120);
$enhanced=$d::transform($budget);
check($enhanced!==$budget,'budget panel inserted');
check(substr_count($enhanced,'data-nry-carp-budget-card=')===3,'three budget decisions');
check(str_replace($d::panel()."\n",'',$enhanced)===$budget,'all original HTML and merchant hrefs unchanged');
check($d::transform($enhanced)===$enhanced,'budget overlay idempotent');
$drift=str_replace('click-test-4','click-test-3',$budget);
check($d::transform($drift)===$drift,'unique merchant count drift fails closed');
echo "PASS carp-budget-pair: practical comparison, original HTML preserved\n";


$e='NRY_Carp_5000_Variant_V1';
$premium='<h2>'.$e::ANCHOR.'</h2><p>Delphin ETNA E3 Mivardi G50 MK2 Okuma 8K</p><h2>Srovnávací tabulka parametrů</h2><h2>Časté chyby při výběru prutu do 5 000 Kč</h2>'.str_repeat('<a href="https://www.jdoqocy.com/click-test">Nabídka</a>',4).str_repeat('<p>Informace pro výběr prutu.</p>',60);
$result=$e::transform($premium);
check($result!==$premium,'premium variant panel inserted');
check(substr_count($result,'data-nry-carp-5000-card=')===3,'three premium cards');
check(str_replace($e::panel()."\n",'',$result)===$premium,'original source and four merchant occurrences unchanged');
check($e::transform($result)===$result,'premium idempotence');
check($e::transform($premium.'<a href="https://www.jdoqocy.com/click-other">other</a>')===$premium.'<a href="https://www.jdoqocy.com/click-other">other</a>','merchant drift blocked');
check($e::transform(str_replace($e::ANCHOR,'Editor changed anchor',$premium))===str_replace($e::ANCHOR,'Editor changed anchor',$premium),'source drift blocked');
echo "PASS carp-5000 variant: three evidence cards and unchanged original source\n";


$ff='NRY_Feeder_Budget_Model_119714_V1';
$heading='<h1 id="beginner">'.$ff::INNER_H1.'</h1>';
$source=$heading.'<h2>'.$ff::ANCHOR.'</h2><h3>DAM Base-X Feeder 3,3 m 90 g</h3><h2>Co si pohlídat ještě před koupí</h2><h2>Přímé srovnání: lehčí univerzál vs silovější začátečnický feeder</h2><a href="https://www.tkqlhce.com/click-test">Nabídka</a>'.str_repeat('<p>Informace pro výběr prutu.</p>',120);
$result=$ff::transform($source);
check(substr_count($result,'data-nry-feeder-budget-card=')===3,'three feeder model cards');
check(str_replace(array($ff::panel()."\n",'<h2 id="beginner">'.$ff::INNER_H1.'</h2>'),array('',$heading),$result)===$source,'only panel and exact H1 level changed');
check($ff::transform($result)===$result,'feeder panel idempotent');
check($ff::transform($source.'<a href="https://www.tkqlhce.com/click-other">other</a>')===$source.'<a href="https://www.tkqlhce.com/click-other">other</a>','merchant count drift blocked');
echo "PASS feeder budget: original merchant href and source preserved, exact H1 demoted\n";


// Decision-first successor: preserve the old placement on heading drift and
// correct only unique literal text, never an attribute or split markup.
$early='<h2 id="contents">Obsah článku</h2>';
$earlySource=str_replace($heading,$heading.$early,$source);
$earlyResult=$ff::transform($earlySource);
check(strpos($earlyResult,$ff::MARKER)<strpos($earlyResult,$early),'models before contents');
check(substr_count($earlyResult,$ff::MARKER)===1,'only one decision panel');
check(strpos($earlyResult,'data-nry-feeder-decision-first="20261201"')!==false,'successor marker');
check(str_replace(array($ff::panel()."\n",'<h2 id="beginner">'.$ff::INNER_H1.'</h2>'),array('',$heading),$earlyResult)===$earlySource,'earlier placement preserves other bytes');
foreach($ff::corrections() as $old=>$new){
    $with=$earlySource.'<p>'.$old.'</p>';
    $fixed=$ff::transform($with);
    check(strpos($fixed,$old)===false&&strpos($fixed,$new)!==false,'literal correction applied');
    $attr=$earlySource.'<p title="'.$old.'">Unchanged</p>';
    check(strpos($ff::transform($attr),'<p title="'.$old.'">Unchanged</p>')!==false,'attribute preserved');
    $dupe=$earlySource.'<p>'.$old.'</p><p>'.$old.'</p>';
    check(substr_count($ff::transform($dupe),$old)===2,'ambiguous text preserved');
}
echo "PASS feeder decision-first: earlier cards and bounded text corrections\n";
