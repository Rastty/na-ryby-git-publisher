<?php
/** V5 stock guard regression; no WordPress or outbound merchant access. */
define('ABSPATH', __DIR__);
define('OBJECT', 'OBJECT');
$GLOBALS['nry_hooks']=array();
$GLOBALS['nry_options']=array();
function add_action($name,$handler,$priority=10){$GLOBALS['nry_hooks'][]=array($name,$handler,$priority);}
function get_option($name,$default=false){return $GLOBALS['nry_options'][$name]??$default;}
function home_url($path='/'){return 'https://na-ryby.eu'.$path;}
function get_page_by_path($a,$b,$c){return false;}
function get_post_types($a,$b){return array('post','page');}
function get_post_stati($a,$b){return array('publish');}
function get_posts($args){return array();}
function check($value,$message){if(!$value){fwrite(STDERR,"FAIL: $message\n");exit(1);}}
require dirname(__DIR__).'/baitboat-release-v3.php';
require dirname(__DIR__).'/baitboat-affiliate-release-v1.php';
require dirname(__DIR__).'/baitboat-stock-guard-v1.php';
$v3=NRY_Baitboat_Release_V3::asset_sha();
$GLOBALS['nry_options'][NRY_Baitboat_Release_V3::APPROVAL]=array('image_rights_confirmed'=>true,'sha256'=>$v3);
$source=NRY_Baitboat_Release_V3::approved_asset_bytes($v3);
$v4=NRY_Baitboat_Affiliate_Release_V1::selector_html($source);
check(is_string($v4),'unchanged V4 source is still valid');
check(!NRY_Baitboat_Stock_Guard_V1::inspection()['ready'],'V5 may not bypass the V4 approval');
$v4state=NRY_Baitboat_Affiliate_Release_V1::inspection();
$GLOBALS['nry_options'][NRY_Baitboat_Affiliate_Release_V1::APPROVAL]=array('sha256'=>$v4state['sha256'],'source_sha'=>$v3);
$state=NRY_Baitboat_Stock_Guard_V1::inspection();
check($state['ready']&&!$state['approved']&&!$state['conflict'],'owner must opt in');
$v5=NRY_Baitboat_Stock_Guard_V1::selector_html($v4);
check(is_string($v5)&&hash('sha256',$v5)===$state['sha256'],'V5 exact hash');
check(strpos($v5,'data-nry-baitboat-rc="v5-stock-guard"')!==false,'V5 release marker');
check(strpos($v5,'unavailableProducts=new Set(["vulgps","mini","vulcan"])')!==false,'all three known unavailable models excluded');
check(strpos($v5,'products.filter(p=>!unavailableProducts.has(p.id)&&')!==false,'filters exclude unavailable');
foreach (array('Boatman Vulcan GPS','Boatman Vulcan Mini PRO','Boatman Vulcan PRO') as $name) {
    check(strpos($v5,$name.'</h3><span class="pill honest">U prodejce nedostupné při kontrole')!==false,'unavailable label '.$name);
}
check(strpos($v5,'Zobrazit nabídku u Chyť a pusť ↗')===false,'no unverified buying assertion');
check(strpos($v5,'Ověřit dostupnost u Chyť a pusť ↗')!==false,'availability first CTA');
check(substr_count($v5,'Hledat dostupnou alternativu ↗')===3,'dead product cards show alternatives instead of product CTA');
check(strpos($v5,'click-8287231-15734253')!==false,'own-property affiliate retained');
foreach (array(
  'Boatman-Zavazeci-lodicka-Vulcan-GPS-Cerny',
  'Boatman-Zavazeci-lodicka-Vulcan-Mini-PRO-s-GPS-a-Echolot-Cerna',
  'Boatman-Zavazeci-lodicka-Vulcan-Pro-s-GPS-a-Echolotem-Cerna'
) as $slug) {
  $dead=NRY_Baitboat_Affiliate_Release_V1::cj_link('https://www.chytapust.cz/Zavazeci-lodky-2165/'.$slug);
  check(strpos($v5,$dead)===false,'no outbound link to out-of-stock exact product '.$slug);
}
check(NRY_Baitboat_Stock_Guard_V1::selector_html(str_replace('data-nry-baitboat-rc="v4-cj"','unreviewed',$v4))===false,'source drift fails closed');
check(strpos($v4,'data-nry-baitboat-rc="v4-cj"')!==false,'V4 stays intact');
$GLOBALS['nry_options'][NRY_Baitboat_Stock_Guard_V1::APPROVAL]=array('sha256'=>$state['sha256'],'source_sha'=>$v3);
check(NRY_Baitboat_Stock_Guard_V1::inspection()['approved'],'exact owner approval enables V5');
$GLOBALS['nry_options'][NRY_Baitboat_Stock_Guard_V1::APPROVAL]['sha256']=str_repeat('f',64);
check(NRY_Baitboat_Stock_Guard_V1::inspection()['conflict'],'mismatched SHA blocks V5');
check(in_array(array('template_redirect',array('NRY_Baitboat_Stock_Guard_V1','serve'),-4),$GLOBALS['nry_hooks'],true),'V5 before V4 with rollback');
// PRO-112 overlay: same producer, no competing frontend handler, disarmed by default.
$class='NRY_Baitboat_Video_Link_Review_V1';
check(class_exists($class,false),'PRO112 module included');
check(strlen($v5)===44512&&hash('sha256',$v5)===$class::SOURCE,'current exact reviewed PRO112 V5 fixture');
$candidate=$class::exact_candidate($v5);
check(is_string($candidate)&&strlen($candidate)===44748&&hash('sha256',$candidate)===$class::CANDIDATE,'reviewed exact candidate');
check(str_replace($class::INSERT,'',$candidate)===$v5,'exact reversible insertion');
check(substr_count($candidate,$class::VIDEO_ID)===1,'one video reference');
check($class::exact_candidate($candidate)===false&&$class::exact_candidate($v5."\n")===false,'duplicate and source drift denied');
$GLOBALS['nry_options'][NRY_Baitboat_Stock_Guard_V1::APPROVAL]['sha256']=$state['sha256'];
$v5approved=NRY_Baitboat_Stock_Guard_V1::inspection();
check($class::render($v5,$v5approved)===$v5,'no implicit approval on deploy');
$approval=array('source_sha256'=>$class::SOURCE,'candidate_sha256'=>$class::CANDIDATE,
    'scope'=>'PRO-112-video-link-only','approved_by'=>42);
$GLOBALS['nry_options'][$class::APPROVAL]=$approval;
check($class::render($v5,$v5approved)===$candidate,'exact owner approval enables one presentation link');
foreach(array('source_sha256','candidate_sha256','scope','approved_by') as $key){
    $bad=$approval;$bad[$key]='wrong';$GLOBALS['nry_options'][$class::APPROVAL]=$bad;
    check($class::render($v5,$v5approved)===$v5,'bad approval '.$key.' retains V5');
}
$GLOBALS['nry_options'][$class::APPROVAL]=$approval;
check($class::render($v5,array_replace($v5approved,array('approved'=>false)))===$v5,'cannot bypass V5 approval');
check($class::render($v5."\n",$v5approved)===$v5."\n",'source drift retains original response');
unset($GLOBALS['nry_options'][$class::APPROVAL]);
check($class::render($v5,$v5approved)===$v5,'rollback only overlay');
$body=array('source_sha256'=>$class::SOURCE,'candidate_sha256'=>$class::CANDIDATE,'attestation'=>'APPROVE_PRO112_VIDEO_LINK_V1');
check($class::exact_request($body,'APPROVE_PRO112_VIDEO_LINK_V1'),'approval exact text and hashes');
check(!$class::exact_request(array_replace($body,array('candidate_sha256'=>'wrong')),'APPROVE_PRO112_VIDEO_LINK_V1'),'wrong SHA denied');
check(!$class::exact_request($body,'ROLLBACK_PRO112_VIDEO_LINK_V1'),'approval cannot authorize rollback');
foreach($GLOBALS['nry_hooks'] as $hook){
    check(!($hook[0]==='template_redirect'&&is_array($hook[1])&&$hook[1][0]===$class),'no competing public route');
}

if (($argv[1]??'')==='--render') { echo $v5; exit; }
echo "PASS: V5 stock exclusion, honest CTA, CJ attribution, owner gate, reversible V4 fallback\n";
