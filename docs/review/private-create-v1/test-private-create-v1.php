<?php
/** Synthetic WordPress API double, no network, no database, no article data. */
define('ABSPATH', '/synthetic/');
define('WPSEO_VERSION','synthetic');
final class WP_Error {}
$GLOBALS['NRY_MOCK']=array();
function reset_mock($overrides=array()) {
    $GLOBALS['NRY_MOCK']=array_replace(array('opts'=>array('permalink_structure'=>'/%postname%/','nry_gp_auto_enabled_v1'=>'yes'),
        'site'=>'https://na-ryby.eu','actor'=>17,'logged'=>true,'denied_cap'=>'','author'=>23,'category'=>42,
        'collision'=>false,'db_error'=>false,'bad_kses'=>false,'insert_error'=>false,'draft_drift'=>false,
        'publish_error'=>false,'publish_drift'=>false,'permalink_bad'=>false,'snapshot_error'=>false,
        'snapshot_readback_error'=>false,'receipt_error'=>false,'lock_race'=>false,'collision_under_lock'=>false,
        'exception_on_insert'=>false,'post'=>null,'insert_count'=>0,'publish_count'=>0,'rollback_count'=>0,'event_log'=>array()),$overrides);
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
function wp_generate_uuid4(){return 'fixture-lock';}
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
    public $last_error='';
    public function esc_like($s){return addcslashes($s,'_%\\');}
    public function prepare($fmt,...$args){return $fmt;}
    public function get_var($q){$this->last_error=g()['db_error']?'synthetic error':'';return g()['collision']?321:null;}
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
function check($name,$mock,$manifest_changes,$payload_changes,$raw_change,$expected,$writes,$publish,$rollback){
    reset_mock($mock);[$m,$raw]=fixture($payload_changes);$m=array_replace($m,$manifest_changes);
    if($raw_change)$raw.=' ';
    $out=NRY_Private_Create_Reviewed_V1::apply_reviewed($m,$raw);
    must($out['status']===$expected,$name.' got '.$out['status']);
    must(g()['insert_count']===$writes&&g()['publish_count']===$publish&&g()['rollback_count']===$rollback,$name.' write counts');
    if(empty($mock['opts']['nry_gp_auto_lock_v1']))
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
$r=NRY_Private_Create_Reviewed_V1::apply_reviewed($m,$raw);must($r['status']==='candidate_mismatch_or_unsafe'&&g()['insert_count']===0,'duplicate JSON field');echo "PASS: duplicate JSON field\n";
check('wrong live origin',['site'=>'https://example.invalid'],[],[],false,'preflight_blocked',0,0,0);
check('missing category',['category'=>44],[],[],false,'preflight_blocked',0,0,0);
check('collision all statuses',['collision'=>true],[],[],false,'preflight_blocked',0,0,0);
check('database error fail closed',['db_error'=>true],[],[],false,'preflight_blocked',0,0,0);
check('other writer lock',['opts'=>['permalink_structure'=>'/%postname%/','nry_gp_auto_lock_v1'=>['token'=>'different','expires'=>time()-1]]],[],[],false,'preflight_blocked',0,0,0);
check('lock race',['lock_race'=>true],[],[],false,'writer_lock_busy',0,0,0);
check('collision changes under lock',['collision_under_lock'=>true],[],[],false,'preflight_blocked_under_lock',0,0,0);
check('backup add fails',['snapshot_error'=>true],[],[],false,'snapshot_persistence_failed',0,0,0);
check('backup readback fails',['snapshot_readback_error'=>true],[],[],false,'snapshot_persistence_failed',0,0,0);
check('draft write error',['insert_error'=>true],[],[],false,'draft_creation_failed_manual_review',1,0,0);
check('draft receipt failure',['receipt_error'=>true],[],[],false,'receipt_persistence_failed_manual_review',1,0,0);
check('draft readback drift',['draft_drift'=>true],[],[],false,'draft_readback_or_authority_failed_hold',1,0,0);
check('wp publish error',['publish_error'=>true],[],[],false,'publication_ambiguous_manual_review',1,1,0);
check('concurrent content change',['publish_drift'=>true],[],[],false,'publication_ambiguous_manual_review',1,1,0);
check('conditional exact rollback',['permalink_bad'=>true],[],[],false,'rolled_back_to_draft_manual_review',1,1,1);
check('exception',['exception_on_insert'=>true],[],[],false,'exception_manual_review',1,0,0);
check('happy with auto writer enabled',[],[],[],false,'published_pending_public_readback',1,1,0);
[$m,$raw]=fixture();$r=NRY_Private_Create_Reviewed_V1::apply_reviewed($m,$raw);
must($r['status']==='one_use_already_consumed'&&g()['insert_count']===1,'replay never writes');
echo "PASS: replay never writes, exact digest/actor/expiry/rollback/lock, zero network; mock only\n";
