<?php
/** Synthetic WordPress API double, no network, no database, no article data. */
define('ABSPATH', '/synthetic/');
define('ARRAY_A','ARRAY_A');
define('WPSEO_VERSION','synthetic');
define('REST_REQUEST',true);
$_SERVER['REQUEST_METHOD']='POST';
$_SERVER['REQUEST_URI']='/wp-json/nry-publisher/v1/private-create-v1';
final class WP_REST_Request {
    private $body,$args;
    public function __construct($body,$args=array()) {
        $this->body=$body;
        $this->args=array_replace(array('method'=>'POST','route'=>'/nry-publisher/v1/private-create-v1',
            'headers'=>array('content-type'=>'application/json'),'query'=>array(),'url'=>array(),
            'form'=>array(),'files'=>array()),$args);
    }
    public function get_method(){return $this->args['method'];}
    public function get_route(){return $this->args['route'];}
    public function get_query_params(){return $this->args['query'];}
    public function get_url_params(){return $this->args['url'];}
    public function get_body_params(){return $this->args['form'];}
    public function get_file_params(){return $this->args['files'];}
    public function get_header($key){return $this->args['headers'][$key]??null;}
    public function get_body(){g()['body_reads']++;return $this->body;}
}
final class WP_Error {}
$GLOBALS['NRY_MOCK']=array();
function reset_mock($overrides=array()) {
    $GLOBALS['NRY_MOCK']=array_replace(array('opts'=>array('permalink_structure'=>'/%postname%/','nry_gp_auto_enabled_v1'=>'yes'),
        'site'=>'https://na-ryby.eu','actor'=>17,'logged'=>true,'denied_cap'=>'','author'=>23,'category'=>42,
        'collision'=>false,'db_error'=>false,'bad_kses'=>false,'insert_error'=>false,'insert_error_after_write'=>false,'publish_on_insert'=>false,'draft_drift'=>false,
        'publish_error'=>false,'publish_drift'=>false,'permalink_bad'=>false,'snapshot_error'=>false,
        'snapshot_readback_error'=>false,'receipt_error'=>false,'lock_race'=>false,'collision_under_lock'=>false,
        'disable_under_lock'=>false,'disable_after_snapshot'=>false,'disable_after_insert'=>false,
        'actor_changes_after_snapshot'=>false,'lock_changes_after_snapshot'=>false,
        'collision_after_snapshot'=>false,'collision_after_insert'=>false,'body_reads'=>0,
        'exception_on_insert'=>false,'post'=>null,'insert_count'=>0,'publish_count'=>0,'rollback_count'=>0,'event_log'=>array()),$overrides);
    $_SERVER['REQUEST_METHOD']='POST';
    $_SERVER['REQUEST_URI']='/wp-json/nry-publisher/v1/private-create-v1';
    $GLOBALS['wpdb']=new MockDB();
}
function &g() { return $GLOBALS['NRY_MOCK']; }
function is_user_logged_in(){return g()['logged'];}
function get_current_user_id(){return g()['actor'];}
function current_user_can($cap){return g()['denied_cap']!==$cap;}
function home_url($p){return g()['site'].$p;}
function get_userdata($id){return $id===g()['author']?(object)array('ID'=>$id):false;}
function term_exists($id,$tax){return $tax==='category'&&$id===g()['category']?array('term_id'=>(string)$id):null;}
function sanitize_text_field($s){return trim(strip_tags($s));}
function sanitize_title($s){return strtolower(preg_replace('/[^a-z0-9-]/i','',$s));}
function wp_kses_post($s){return g()['bad_kses']?strip_tags($s):preg_replace('/<script\b[^>]*>.*?<\/script>/is','',$s);}
function wp_slash($x){return $x;}
function wp_generate_uuid4(){return '11111111-1111-4111-8111-111111111111';}
function wp_cache_delete($key,$group){return true;}
function is_wp_error($o){return $o instanceof WP_Error;}
function get_option($k,$d=false){
    $g=&g();
    if ($g['snapshot_readback_error']&&str_contains($k,'_snapshot_')&&isset($g['opts'][$k])) return false;
    return $g['opts'][$k]??$d;
}
function add_option($k,$v,$ignored='',$autoload='no'){
    $g=&g(); $g['event_log'][]='add:'.$k;
    if (isset($g['opts'][$k])||($g['snapshot_error']&&str_contains($k,'_snapshot_'))
        ||($g['lock_race']&&$k==='nry_gp_auto_lock_v1')) return false;
    $g['opts'][$k]=$v;
    if ($k==='nry_gp_auto_lock_v1'&&$g['collision_under_lock']) $g['collision']=true;
    if ($k==='nry_gp_auto_lock_v1'&&$g['disable_under_lock']) $g['opts']['nry_gp_auto_enabled_v1']='no';
    if (str_contains($k,'_snapshot_')) {
        if ($g['disable_after_snapshot']) $g['opts']['nry_gp_auto_enabled_v1']='no';
        if ($g['actor_changes_after_snapshot']) $g['actor']=99;
        if ($g['lock_changes_after_snapshot']) $g['opts']['nry_gp_auto_lock_v1']=array('token'=>'other','expires'=>time()+600);
        if ($g['collision_after_snapshot']) $g['collision']=true;
    }
    return true;
}
function update_option($k,$v,$autoload=false){
    $g=&g();
    if ($g['receipt_error']&&str_contains($k,'_receipt_')) return false;
    $g['opts'][$k]=$v; $g['event_log'][]='update:'.$k; return true;
}
function delete_option($k){$g=&g();unset($g['opts'][$k]);return true;}
final class MockDB {
    public $posts='wp_posts';
    public $options='wp_options';
    public $last_error='';
    private $args=array();
    public function esc_like($s){return addcslashes($s,'_%\\');}
    public function prepare($fmt,...$args){
        // Recheck after draft insert must exclude ONLY the owned post.
        if (str_starts_with($fmt,'SELECT ID') && g()['post'] && $args[0]!==8001)
            throw new RuntimeException('owned id not excluded from collision query');
        $this->args=$args;
        return $fmt;
    }
    public function get_var($q){$this->last_error=g()['db_error']?'synthetic error':'';return g()['collision']?321:null;}
    public function get_results($q,$type){
        $this->last_error='';
        if (str_starts_with($q,'SHOW INDEX'))
            return array(array('Key_name'=>'option_name','Non_unique'=>'0','Seq_in_index'=>'1','Column_name'=>'option_name','Sub_part'=>null));
        if (!str_starts_with($q,'SELECT option_name, option_value')) throw new RuntimeException('unexpected query');
        $key=$this->args[0];
        if (g()['snapshot_readback_error']&&str_contains($key,'_snapshot_')&&isset(g()['opts'][$key])) {
            $this->last_error='synthetic readback error';return null;
        }
        if (!array_key_exists($key,g()['opts'])) return array();
        $value=g()['opts'][$key];
        return array(array('option_name'=>$key,'option_value'=>is_array($value)?serialize($value):$value));
    }
    public function suppress_errors($value){return false;}
    public function query($q){
        $this->last_error='';
        if (str_starts_with($q,'INSERT INTO')) {
            if (add_option($this->args[0],unserialize($this->args[1],array('allowed_classes'=>false)),'','no')) return 1;
            $this->last_error='synthetic duplicate or blocked';return false;
        }
        if (str_starts_with($q,'DELETE FROM')) {
            $key=$this->args[0];
            if($key===$this->args[1] && isset(g()['opts'][$key]) && serialize(g()['opts'][$key])===$this->args[2]){
                delete_option($key); return 1;
            }
            return 0;
        }
        throw new RuntimeException('unexpected mutation');
    }
}

function wp_insert_post($a,$err=true){
    $g=&g();$g['insert_count']++;$g['event_log'][]='insert_draft';
    $snapshot=false;
    foreach($g['opts'] as $k=>$v) if(str_contains($k,'_snapshot_')&&$v['prior']==='absent')$snapshot=true;
    if (!$snapshot||!isset($g['opts']['nry_gp_auto_lock_v1'])) throw new RuntimeException('missing snapshot or lock');
    if($g['exception_on_insert'])throw new RuntimeException('synthetic exception');
    if($g['insert_error']) return new WP_Error();
    $g['post']=(object)array_merge($a,array('ID'=>8001));
    if($g['draft_drift'])$g['post']->post_content.=' altered';
    if($g['disable_after_insert'])$g['opts']['nry_gp_auto_enabled_v1']='no';
    if($g['collision_after_insert'])$g['collision']=true;
    if($g['publish_on_insert'])$g['post']->post_status='publish';
    if($g['insert_error_after_write'])return new WP_Error();
    return 8001;
}
function get_post($id){return $id===8001?g()['post']:null;}
function wp_get_post_categories($id){return g()['post']->post_category??array();}
function get_post_meta($id,$key,$single){return g()['post']->meta_input[$key]??'';}
function wp_update_post($a,$err=true){
    $g=&g();$status=$a['post_status'];$g['event_log'][]=$status;
    if($status==='publish'){
        $g['publish_count']++;
        if($g['publish_error'])return new WP_Error();
        $g['post']->post_status='publish';
        if($g['publish_drift'])$g['post']->post_content.=' concurrent';
    } else { $g['rollback_count']++; $g['post']->post_status='draft'; }
    return 8001;
}
function get_permalink($id){
    return g()['permalink_bad']?'https://na-ryby.eu/incorrect/':'https://na-ryby.eu/'.g()['post']->post_name.'/';
}
require __DIR__.'/private-create-v1.php';
function fixture($overrides=array()){
    $p=array_replace(array('site'=>'https://na-ryby.eu','release_id'=>'synthetic-reviewed-create-01','slug'=>'synthetic-not-an-article',
        'author_id'=>23,'category_id'=>42,'title'=>'Synthetic review fixture','content_html'=>'<p>Fictional test only.</p>',
        'seo_title'=>'Synthetic test','seo_description'=>'No real article.'),$overrides);
    $raw=json_encode($p,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
    $now=time();
    $m=array('enabled'=>true,'schema'=>1,'operation'=>'CREATE','site'=>'https://na-ryby.eu',
        'release_id'=>'synthetic-reviewed-create-01','candidate_sha256'=>hash('sha256',$raw),
        'candidate_bytes'=>strlen($raw),'slug'=>'synthetic-not-an-article','author_id'=>23,'category_id'=>42,
        'actor_id'=>17,'not_before'=>$now-60,'expires_at'=>$now+3600);
    return array($m,$raw);
}
function must($condition,$name){if(!$condition)throw new RuntimeException('FAIL '.$name);}
function envelope($raw){return json_encode(array('candidate_b64'=>base64_encode($raw)),JSON_UNESCAPED_SLASHES);}
function reviewed_dispatch($m,$raw,$args=array(),$body_override=null){
    // This is a CLI-local synthetic seam ONLY; never part of the production adapter.
    $reflection=new ReflectionMethod(NRY_Private_Create_Reviewed_V1::class,'dispatch');
    must($reflection->isPrivate(),'dispatch must remain private');
    $reflection->setAccessible(true);
    return $reflection->invoke(null,$m,new WP_REST_Request($body_override??envelope($raw),$args));
}
function expect_zero($name,$m,$raw,$args,$body,$expected,$reads){
    $out=reviewed_dispatch($m,$raw,$args,$body);
    must($out['status']===$expected,$name.' got '.$out['status']);
    must(g()['insert_count']===0&&g()['publish_count']===0&&g()['rollback_count']===0,$name.' zero post writes');
    must(g()['body_reads']===$reads,$name.' read count');
    must(count($out)===2&&!array_key_exists('content_html',$out),$name.' sanitized receipt');
    echo "PASS: $name\n";
}

function check($name,$mock,$manifest_changes,$payload_changes,$raw_change,$expected,$writes,$publish,$rollback){
    reset_mock($mock);[$m,$raw]=fixture($payload_changes);$m=array_replace($m,$manifest_changes);
    if($raw_change)$raw=str_replace('Fictional','fictional',$raw);
    $out=reviewed_dispatch($m,$raw);
    must($out['status']===$expected,$name.' got '.$out['status']);
    must(g()['insert_count']===$writes&&g()['publish_count']===$publish&&g()['rollback_count']===$rollback,$name.' write counts');
    if(empty($mock['opts']['nry_gp_auto_lock_v1'])&&empty($mock['lock_changes_after_snapshot']))
        must(get_option('nry_gp_auto_lock_v1',false)===false,$name.' lock released');
    must(!array_key_exists('content_html',$out),$name.' sanitized receipt');
    echo "PASS: $name\n";
}
check('disarmed',[],['enabled'=>false],[],false,'manifest_disarmed_or_invalid',0,0,0);
check('invalid site',[],['site'=>'https://example.invalid'],[],false,'manifest_disarmed_or_invalid',0,0,0);
check('wrong operation',[],['operation'=>'UPDATE'],[],false,'manifest_disarmed_or_invalid',0,0,0);
check('oversize manifest',[],['candidate_bytes'=>100001],[],false,'manifest_disarmed_or_invalid',0,0,0);
check('expired',[],['expires_at'=>time()-1],[],false,'manifest_disarmed_or_invalid',0,0,0);
check('future activation',[],['not_before'=>time()+60],[],false,'manifest_disarmed_or_invalid',0,0,0);
check('unknown manifest field',[],['caller_url'=>'https://example.invalid'],[],false,'manifest_disarmed_or_invalid',0,0,0);
check('anonymous',['logged'=>false],[],[],false,'permission_denied',0,0,0);
check('wrong actor',['actor'=>99],[],[],false,'permission_denied',0,0,0);
check('missing permission',['denied_cap'=>'manage_options'],[],[],false,'permission_denied',0,0,0);
check('other author denied',['denied_cap'=>'edit_others_posts'],[],[],false,'permission_denied',0,0,0);
check('altered bytes',[],[],[],true,'candidate_mismatch_or_unsafe',0,0,0);
check('payload wrong site',[],[],['site'=>'https://example.invalid'],false,'candidate_mismatch_or_unsafe',0,0,0);
check('payload wrong category',[],[],['category_id'=>43],false,'candidate_mismatch_or_unsafe',0,0,0);
check('payload unknown property',[],[],['extra'=>'do not trust'],false,'candidate_mismatch_or_unsafe',0,0,0);
check('unsafe HTML',[],[],['content_html'=>'<script>bad()</script>'],false,'candidate_mismatch_or_unsafe',0,0,0);
check('dynamic shortcode',[],[],['content_html'=>'<p>[dynamic x=1]</p>'],false,'candidate_mismatch_or_unsafe',0,0,0);
check('dynamic WP block',[],[],['content_html'=>'<!-- wp:foo --><p>Fixture</p><!-- /wp:foo -->'],false,'candidate_mismatch_or_unsafe',0,0,0);
reset_mock();[$m,$raw]=fixture();$raw=preg_replace('/^\{/','{"slug":"alternate",',$raw);$m['candidate_sha256']=hash('sha256',$raw);$m['candidate_bytes']=strlen($raw);
$r=reviewed_dispatch($m,$raw);must($r['status']==='candidate_mismatch_or_unsafe'&&g()['insert_count']===0,'duplicate JSON field');echo "PASS: duplicate JSON field\n";
check('wrong live origin',['site'=>'https://example.invalid'],[],[],false,'preflight_blocked',0,0,0);
check('missing category',['category'=>44],[],[],false,'preflight_blocked',0,0,0);
check('collision all statuses',['collision'=>true],[],[],false,'preflight_blocked',0,0,0);
check('database error fail closed',['db_error'=>true],[],[],false,'preflight_blocked',0,0,0);
check('other writer lock',['opts'=>['permalink_structure'=>'/%postname%/','nry_gp_auto_enabled_v1'=>'yes','nry_gp_auto_lock_v1'=>['token'=>'different','expires'=>time()-1]]],[],[],false,'preflight_blocked',0,0,0);
check('lock race',['lock_race'=>true],[],[],false,'writer_lock_busy',0,0,0);
check('collision changes under lock',['collision_under_lock'=>true],[],[],false,'preflight_blocked_under_lock',0,0,0);
check('backup add fails',['snapshot_error'=>true],[],[],false,'snapshot_persistence_failed',0,0,0);
check('backup readback fails',['snapshot_readback_error'=>true],[],[],false,'snapshot_persistence_failed',0,0,0);
check('draft write error',['insert_error'=>true],[],[],false,'draft_creation_ambiguous_manual_review',1,0,0);
check('WP error after insertion',['insert_error_after_write'=>true],[],[],false,'draft_creation_ambiguous_manual_review',1,0,0);
[$m,$raw]=fixture();$r=reviewed_dispatch($m,$raw);
must($r['status']==='one_use_already_consumed'&&g()['insert_count']===1,'ambiguous insertion still consumed');
check('WP hook unexpectedly alters status',['publish_on_insert'=>true],[],[],false,'draft_readback_or_authority_failed_hold',1,0,0);
must(g()['post']->post_status==='publish','do not claim draft or auto-rollback unexpected hook status');
check('draft receipt failure',['receipt_error'=>true],[],[],false,'receipt_persistence_failed_manual_review',1,0,0);
check('draft readback drift',['draft_drift'=>true],[],[],false,'draft_readback_or_authority_failed_hold',1,0,0);
check('would-be WP publish error never invoked',['publish_error'=>true],[],[],false,'draft_verified_publish_hold_cas_unproven',1,0,0);
check('would-be concurrent promotion never invoked',['publish_drift'=>true],[],[],false,'draft_verified_publish_hold_cas_unproven',1,0,0);
check('no automatic rollback when public canonical uncertain',['permalink_bad'=>true],[],[],false,'draft_verified_publish_hold_cas_unproven',1,0,0);
check('exception',['exception_on_insert'=>true],[],[],false,'exception_manual_review',1,0,0);
check('emergency stop missing',['opts'=>['permalink_structure'=>'/%postname%/']],[],[],false,'publisher_disabled',0,0,0);
check('emergency stop active',['opts'=>['permalink_structure'=>'/%postname%/','nry_gp_auto_enabled_v1'=>'no']],[],[],false,'publisher_disabled',0,0,0);
check('emergency stop under lock',['disable_under_lock'=>true],[],[],false,'preflight_blocked_under_lock',0,0,0);
check('emergency stop after snapshot',['disable_after_snapshot'=>true],[],[],false,'snapshot_then_preflight_blocked_hold',0,0,0);
check('actor changes after snapshot',['actor_changes_after_snapshot'=>true],[],[],false,'snapshot_then_preflight_blocked_hold',0,0,0);
check('other lock acquired after snapshot',['lock_changes_after_snapshot'=>true],[],[],false,'snapshot_then_preflight_blocked_hold',0,0,0);
must(get_option('nry_gp_auto_lock_v1',false)['token']==='other','do not release another writer lock');
check('collision after snapshot',['collision_after_snapshot'=>true],[],[],false,'snapshot_then_preflight_blocked_hold',0,0,0);
check('ordinary editor creates concurrent duplicate',['collision_after_insert'=>true],[],[],false,'draft_readback_or_authority_failed_hold',1,0,0);
check('emergency stop after insertion',['disable_after_insert'=>true],[],[],false,'draft_readback_or_authority_failed_hold',1,0,0);
check('happy creates only exact draft',[],[],[],false,'draft_verified_publish_hold_cas_unproven',1,0,0);
must(g()['post']->post_status==='draft','draft only, no promotion');
[$m,$raw]=fixture();$r=reviewed_dispatch($m,$raw);
must($r['status']==='one_use_already_consumed'&&g()['insert_count']===1,'replay never writes');
echo "PASS: replay never writes, exact digest/actor/expiry/lock + draft-only CAS hold, zero network; mock only\n";

reset_mock();[$m,$raw]=fixture();$rq=new WP_REST_Request(envelope($raw));
must(NRY_Private_Create_Reviewed_V1::rest_permission($rq)===false,'disarmed permission callback');
$out=NRY_Private_Create_Reviewed_V1::handle_request($rq,$m);
must($out['status']==='manifest_disarmed_or_invalid'&&g()['insert_count']===0&&g()['body_reads']===0,'public disarmed ignores supplied extra manifest');
must((new ReflectionMethod(NRY_Private_Create_Reviewed_V1::class,'handle_request'))->getNumberOfParameters()===1,'public handler takes request only');
must((new ReflectionMethod(NRY_Private_Create_Reviewed_V1::class,'apply_reviewed'))->isPrivate(),'internal apply cannot be public callback');
echo "PASS: public adapter disarmed; no caller manifest\n";
reset_mock();[$m,$raw]=fixture();$b64=base64_encode($raw);
expect_zero('duplicate envelope key',$m,$raw,array(),'{"candidate_b64":"'.$b64.'","candidate_b64":"'.$b64.'"}','envelope_invalid',1);
reset_mock();expect_zero('extra envelope URL',$m,$raw,array(),'{"candidate_b64":"'.$b64.'","url":"https://example.invalid"}','envelope_invalid',1);
reset_mock();expect_zero('caller release selector',$m,$raw,array(),'{"release_id":"synthetic-reviewed-create-01","candidate_b64":"'.$b64.'"}','envelope_invalid',1);
reset_mock();expect_zero('caller supplies manifest object',$m,$raw,array(),'{"manifest":{},"candidate_b64":"'.$b64.'"}','envelope_invalid',1);
reset_mock();expect_zero('invalid base64',$m,$raw,array(),'{"candidate_b64":"***!"}','envelope_invalid',1);
reset_mock();expect_zero('noncanonical padding',$m,$raw,array(),'{"candidate_b64":"'.$b64.'="}','envelope_invalid',1);
reset_mock();expect_zero('oversize wrapper',$m,$raw,array(),str_repeat(' ',NRY_Private_Create_Reviewed_V1::MAX_ENVELOPE_BYTES+1),'envelope_invalid',1);
reset_mock();expect_zero('escaped key',$m,$raw,array(),'{"candidate_\u006264":"'.$b64.'"}','envelope_invalid',1);
reset_mock();expect_zero('escaped content',$m,$raw,array(),'{"candidate_b64":"\u0041'.$b64.'"}','envelope_invalid',1);
reset_mock();expect_zero('array not object',$m,$raw,array(),'["'.$b64.'"]','envelope_invalid',1);
reset_mock();expect_zero('request GET',$m,$raw,array('method'=>'GET'),null,'request_mismatch',0);
reset_mock();expect_zero('request PUT',$m,$raw,array('method'=>'PUT'),null,'request_mismatch',0);
reset_mock();expect_zero('request wrong route',$m,$raw,array('route'=>'/wp/v2/posts'),null,'request_mismatch',0);
reset_mock();expect_zero('caller query selector',$m,$raw,array('query'=>array('release_id'=>'other')),null,'request_mismatch',0);
reset_mock();expect_zero('caller url param',$m,$raw,array('url'=>array('id'=>1)),null,'request_mismatch',0);
reset_mock();expect_zero('caller form field',$m,$raw,array('form'=>array('candidate_b64'=>$b64)),null,'request_mismatch',0);
reset_mock();expect_zero('caller file',$m,$raw,array('files'=>array('f'=>'x')),null,'request_mismatch',0);
reset_mock();expect_zero('wrong content type',$m,$raw,array('headers'=>array('content-type'=>'text/plain')),null,'request_mismatch',0);
reset_mock();expect_zero('method override header',$m,$raw,array('headers'=>array('content-type'=>'application/json','x-http-method-override'=>'POST')),null,'request_mismatch',0);
reset_mock();$_SERVER['REQUEST_METHOD']='GET';expect_zero('actual HTTP GET',$m,$raw,array(),null,'request_mismatch',0);
reset_mock();$_SERVER['REQUEST_URI']='/wp-json/batch/v1';expect_zero('batch route rejected',$m,$raw,array(),null,'request_mismatch',0);
reset_mock();$_SERVER['REQUEST_URI'].='?release_id=other';expect_zero('raw query rejected',$m,$raw,array(),null,'request_mismatch',0);
reset_mock(array('logged'=>false));expect_zero('unauthenticated body not read',$m,$raw,array(),null,'permission_denied',0);
reset_mock(array('actor'=>99));expect_zero('wrong actor body not read',$m,$raw,array(),null,'permission_denied',0);
reset_mock(array('denied_cap'=>'publish_posts'));expect_zero('missing publish capability body not read',$m,$raw,array(),null,'permission_denied',0);
reset_mock(array('opts'=>array('permalink_structure'=>'/%postname%/','nry_gp_auto_enabled_v1'=>'no')));expect_zero('disabled publisher body not read',$m,$raw,array(),null,'publisher_disabled',0);
reset_mock();$pretty=" { \n  \"candidate_b64\" : \"".$b64."\" \n } ";
$out=reviewed_dispatch($m,$raw,array('headers'=>array('content-type'=>'application/json; charset=utf-8')),$pretty);
must($out['status']==='draft_verified_publish_hold_cas_unproven'&&g()['insert_count']===1&&g()['publish_count']===0,'whitespace and UTF-8 header transport exact draft');
echo "PASS: whitespace serialized envelope still binds exact candidate; no publish\n";
