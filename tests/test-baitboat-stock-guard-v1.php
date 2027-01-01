<?php
/** V5 stock guard regression; no WordPress or outbound merchant access. */
define('ABSPATH', __DIR__);
define('OBJECT', 'OBJECT');
$GLOBALS['nry_hooks']=array();
$GLOBALS['nry_options']=array();
function add_action($name,$handler,$priority=10){$GLOBALS['nry_hooks'][]=array($name,$handler,$priority);}
function get_option($name,$default=false){return array_key_exists($name,$GLOBALS['nry_options'])?$GLOBALS['nry_options'][$name]:$default;}
function fire_option($hook,$name){foreach($GLOBALS['nry_hooks'] as $x){if($x[0]===$hook){call_user_func($x[1],$name);}}}
function add_option($name,$value,$deprecated='',$autoload=false){if(array_key_exists($name,$GLOBALS['nry_options']))return false;$GLOBALS['nry_options'][$name]=$value;fire_option('added_option',$name);return true;}
function update_option($name,$value,$autoload=false){if(!empty($GLOBALS['nry_fail_arm'])&&$name==='nry_baitboat_video_pro112_v1_approval'&&($value['status']??'')==='armed')return false;$present=array_key_exists($name,$GLOBALS['nry_options']);$GLOBALS['nry_options'][$name]=$value;fire_option($present?'updated_option':'added_option',$name);return true;}
function delete_option($name){if(!array_key_exists($name,$GLOBALS['nry_options']))return false;unset($GLOBALS['nry_options'][$name]);fire_option('deleted_option',$name);return true;}
function wp_generate_uuid4(){static $n=0;return sprintf('00000000-0000-4000-8000-%012x',++$n);}
$GLOBALS['nry_actor']=true;
$GLOBALS['nry_nonce']='';
function is_user_logged_in(){return $GLOBALS['nry_actor'];}
function current_user_can($permission){return $GLOBALS['nry_actor']&&$permission==='manage_options';}
function get_current_user_id(){return 42;}
$GLOBALS['nry_now']=strtotime('2026-11-13T12:00:00Z');
function current_time($type,$gmt=false){return $GLOBALS['nry_now'];}
function wp_die($msg){throw new RuntimeException($msg);}
function check_admin_referer($action){if($GLOBALS['nry_nonce']!==$action)wp_die('bad nonce');return 1;}
function denied($call,$message){try{$call();}catch(RuntimeException $e){return;}check(false,$message);}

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
require dirname(__DIR__).'/baitboat-compromise-recovery-v1.php';
check($class::V6_APPROVAL===NRY_Baitboat_Compromise_Recovery_V1::APPROVAL,'actual native V6 approval bound');
check($class::V6_RECEIPT===NRY_Baitboat_Compromise_Recovery_V1::RECEIPT,'actual native V6 receipt bound');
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
function body($operation,$generation) {return array(
    'source_sha256'=>NRY_Baitboat_Video_Link_Review_V1::SOURCE,
    'candidate_sha256'=>NRY_Baitboat_Video_Link_Review_V1::CANDIDATE,
    'attestation'=>$operation==='apply'?'APPROVE_PRO112_VIDEO_LINK_V1':'ROLLBACK_PRO112_VIDEO_LINK_V1',
    'generation'=>$generation);}
function nonce($operation,$generation){$GLOBALS['nry_nonce']='nry_baitboat_video_pro112_'.$operation.'_'.NRY_Baitboat_Video_Link_Review_V1::SOURCE.'_'.NRY_Baitboat_Video_Link_Review_V1::CANDIDATE.'_'.$generation;}
$apply=body('apply','initial'); $disable=body('disable','initial');
$_SERVER['REQUEST_METHOD']='GET'; nonce('apply','initial');
denied(fn()=>$class::transition('apply',$apply),'GET blocked');
$_SERVER['REQUEST_METHOD']='POST'; $GLOBALS['nry_actor']=false;
denied(fn()=>$class::transition('apply',$apply),'missing admin blocked');
$GLOBALS['nry_actor']=true;$GLOBALS['nry_nonce']='wrong';
denied(fn()=>$class::transition('apply',$apply),'wrong nonce blocked');
nonce('apply','initial');
denied(fn()=>$class::transition('apply',array_replace($apply,array('candidate_sha256'=>'wrong'))),'wrong candidate denied');
check(get_option($class::APPROVAL,false)===false,'rejected gates leave no state');
$lock=array('token'=>'another-writer','expires'=>time()-1);
add_option($class::LOCK,$lock);
check($class::transition('apply',$apply)==='writer_lock_busy','even expired existing lock blocks');
check(get_option($class::LOCK)===$lock&&get_option($class::APPROVAL,false)===false,'lock not stolen, no claim');
delete_option($class::LOCK);
$GLOBALS['nry_now']=strtotime('2026-12-23T12:00:00Z');
check(!$class::stock_fresh()&&$class::transition('apply',$apply)==='blocked_preflight','actual stale snapshot blocks activation');
check(get_option($class::APPROVAL,false)===false,'stock-age failure before claim');
$GLOBALS['nry_now']=strtotime('2026-11-13T12:00:00Z');
add_option($class::V6_APPROVAL,array('bad'=>'conflict'));
check($class::transition('apply',$apply)==='blocked_preflight','actual malformed V6 approval blocks');
check(get_option($class::APPROVAL,false)===false,'V6 blocks before claim');
delete_option($class::V6_APPROVAL);
add_option($class::V6_APPROVAL,false);
check($class::transition('apply',$apply)==='blocked_preflight','present false V6 option still blocks');
delete_option($class::V6_APPROVAL);
check($class::transition('apply',$apply)==='approved_pending_public_readback','authorized exact POST arms once');
check(get_option($class::LOCK,false)===false,'lock released');
check($class::render($v5,$v5approved)===$candidate,'exact armed state renders candidate');
$GLOBALS['nry_now']=strtotime('2026-11-21T00:00:00Z');
check($class::render($v5,$v5approved)===$v5,'stale stock hides overlay without changing V5');
$GLOBALS['nry_now']=strtotime('2026-11-13T12:00:00Z');
check($class::render($v5,array_replace($v5approved,array('approved'=>false)))===$v5,'V5 approval required');
check($class::render($v5."\n",$v5approved)===$v5."\n",'source drift retains native bytes');
check($class::transition('apply',$apply)==='generation_already_consumed','same valid nonce replay blocked');
$approval=get_option($class::APPROVAL);
foreach(array('source_sha256','candidate_sha256','scope','approved_by','v6_snapshot') as $key){
    $bad=$approval;$bad[$key]='wrong';$GLOBALS['nry_options'][$class::APPROVAL]=$bad;
    check($class::render($v5,$v5approved)===$v5,'bad approval '.$key.' retains V5');
}
$GLOBALS['nry_options'][$class::APPROVAL]=$approval;
add_option(NRY_Baitboat_Compromise_Recovery_V1::APPROVAL,array('sha256'=>'some-v6','source_sha'=>'some-source'));
check($class::render($v5,$v5approved)===$v5,'V6 presence blocks existing PRO112 overlay');
delete_option(NRY_Baitboat_Compromise_Recovery_V1::APPROVAL);
check($class::render($v5,$v5approved)===$v5,'V6 enable/rollback epoch permanently invalidates old overlay');
nonce('disable','initial');
add_option($class::LOCK,$lock);
check($class::transition('disable',$disable)==='writer_lock_busy','rollback lock busy');
check(get_option($class::LOCK)===$lock&&$class::state()['status']==='armed','busy rollback cannot mutate state or steal lock');
delete_option($class::LOCK);
check($class::transition('disable',$disable)==='disabled_pending_public_readback','admin rollback persists new disarmed generation');
check($class::state()['status']==='disarmed'&&$class::state()['generation']!=='initial','old nonce generation consumed');
check($class::render($v5,$v5approved)===$v5,'rollback only overlay');
nonce('apply','initial');
check($class::transition('apply',$apply)==='stale_or_invalid_generation','old apply POST cannot rearm after rollback');
$g=$class::state()['generation'];$fresh=body('apply',$g);nonce('apply',$g);
check($class::transition('apply',$fresh)==='approved_pending_public_readback','fresh generation and nonce permits reapproval');
check($class::render($v5,$v5approved)===$candidate,'fresh approval renders');
update_option($class::V6_RECEIPT,array('status'=>'disabled_verified','at_utc'=>'2026-12-23T00:00:00Z'));
check($class::render($v5,$v5approved)===$v5,'V6 receipt drift independently invalidates overlay');
nonce('disable',$g);
check($class::transition('disable',body('disable',$g))==='disabled_pending_public_readback','final rollback leaves disarmed state');
check($class::transition('disable',body('disable',$g))==='stale_or_invalid_generation','old rollback nonce cannot consume future generation');
$g2=$class::state()['generation'];nonce('apply',$g2);
$GLOBALS['nry_fail_arm']=true;
check($class::transition('apply',body('apply',$g2))==='approval_uncertain_manual_review','interrupted arm retains claim');
unset($GLOBALS['nry_fail_arm']);
check($class::state()['status']==='claimed'&&$class::render($v5,$v5approved)===$v5,'uncertain claim not rendered');
check($class::transition('apply',body('apply',$g2))==='generation_already_consumed','replay cannot complete ambiguous claim');
nonce('disable',$g2);
check($class::transition('disable',body('disable',$g2))==='disabled_pending_public_readback','separate rollback clears claimed generation');
foreach($GLOBALS['nry_hooks'] as $hook){
    check(!($hook[0]==='template_redirect'&&is_array($hook[1])&&$hook[1][0]===$class),'no competing public route');
}
if (($argv[1]??'')==='--render') { echo $v5; exit; }
echo "PASS: V5 stock exclusion, honest CTA, CJ attribution, owner gate, reversible V4 fallback\n";
