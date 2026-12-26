<?php
/** Synthetic integration only: real pinned WP core and Yoast, NOT live environment parity. */
function must($condition,$name) {
    if (!$condition) throw new RuntimeException('FAIL '.$name);
    echo 'PASS '.$name."\n";
}
if (PHP_SAPI!=='cli' || getenv('GITHUB_ACTIONS')!=='true' || getenv('GITHUB_EVENT_NAME')!=='pull_request') exit(90);
$root=realpath(getenv('NRY_REVIEW_WP_ROOT')?:'/nonexistent');
$tmp=realpath(getenv('RUNNER_TEMP')?:'/nonexistent');
if (!$root || !$tmp || !str_starts_with($root,$tmp.'/nry-private-create-synthetic.') || basename($root)!=='wordpress') exit(91);
$mode=$argv[1]??'';
if ($mode==='install') {
    define('WP_INSTALLING',true);
    require $root.'/wp-load.php';
    require_once ABSPATH.'wp-admin/includes/upgrade.php';
    require_once ABSPATH.'wp-admin/includes/plugin.php';
    must(DB_NAME==='nry_private_create_review' && DB_HOST==='127.0.0.1','synthetic DB identity');
    $r=wp_install('Synthetic CREATE integration','nry_fixture_admin','integration@example.invalid',false,'',wp_generate_password(24,true,true),'en_US');
    must(is_array($r)&&!empty($r['user_id']),'real WP database installation');
    update_option('permalink_structure','/%postname%/');
    // Load plugin on next isolated boot; no application activation/network or live theme.
    update_option('active_plugins',array('wordpress-seo/wp-seo.php'));
    exit;
}
if (!in_array($mode,array('test','myisam'),true)) exit(92);
define('REST_REQUEST',true);
require $root.'/wp-load.php';
require __DIR__.'/private-create-v1.php';
must(DB_NAME==='nry_private_create_review' && DB_HOST==='127.0.0.1','synthetic DB only');
must(get_bloginfo('version')==='6.8.13','exact WP core');
must(defined('WPSEO_VERSION')&&WPSEO_VERSION==='26.3','exact Yoast plugin loaded');
must(home_url('/')==='https://na-ryby.eu/','exact synthetic canonical identity without public HTTP');
$actor=get_user_by('login','nry_fixture_admin');
must($actor && user_can($actor,'manage_options')&&user_can($actor,'publish_posts'),'native actor');
if ($mode==='myisam') {
    // This is the disposable fixture database alone, after all other experiments.
    // The production website, its database and its storage are never touched.
    global $wpdb;
    must(DB_USER==='nry_review'&&WP_ENVIRONMENT_TYPE==='local'&&DISABLE_WP_CRON&&WP_HTTP_BLOCK_EXTERNAL&&$wpdb->prefix==='nry_review_','MyISAM synthetic scope only');
    foreach (array('nry_review_posts','nry_review_postmeta','nry_review_term_relationships','nry_review_term_taxonomy','nry_review_options') as $table) {
        must($wpdb->query("ALTER TABLE `$table` ENGINE=MyISAM")!==false,'convert one disposable fixture table');
        $engine=$wpdb->get_var($wpdb->prepare("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=%s AND TABLE_NAME=%s",DB_NAME,$table));
        must($engine==='MyISAM','actual synthetic MyISAM table');
    }
    $a=get_user_by('login','nry_fixture_author');
    $term=get_term_by('slug','synthetic-only','category');
    must($a && $term,'reuse only synthetic author/category');
    $author=(int)$a->ID;
    $cat=(int)$term->term_id;
} else {
    $author_result=wp_insert_user(array('user_login'=>'nry_fixture_author','user_pass'=>wp_generate_password(24),'user_email'=>'author@example.invalid','role'=>'author'));
    must(!is_wp_error($author_result)&&is_int($author_result)&&$author_result>0,'synthetic author');
    $author=$author_result;
    $term=wp_insert_term('Synthetic only','category',array('slug'=>'synthetic-only'));
    must(!is_wp_error($term),'synthetic category');
    $cat=(int)$term['term_id'];
}
wp_set_current_user($actor->ID);
update_option('nry_gp_auto_enabled_v1','yes',false);
$dispatch=new ReflectionMethod(NRY_Private_Create_Reviewed_V1::class,'dispatch'); // fixture only, NOT an exposed route
function fixture($tag,$actor,$author,$cat,$override=array()) {
    $slug='nry-fixture-'.$tag;
    $c=array_replace(array('site'=>'https://na-ryby.eu','release_id'=>'synthetic-nry-release-'.$tag,'slug'=>$slug,'author_id'=>$author,'category_id'=>$cat,
        'title'=>"Synthetic {$tag} – český příklad",'content_html'=>"<p>Český příklad: apostrof ' a číslo 42.</p>",
        'seo_title'=>"Synthetic {$tag}",'seo_description'=>'Fiktivní integrační příklad, žádný článek.'),$override);
    $raw=json_encode($c,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $m=array('enabled'=>true,'schema'=>1,'operation'=>'CREATE','site'=>'https://na-ryby.eu','release_id'=>$c['release_id'],
        'candidate_sha256'=>hash('sha256',$raw),'candidate_bytes'=>strlen($raw),'slug'=>$c['slug'],'author_id'=>$c['author_id'],'category_id'=>$c['category_id'],
        'actor_id'=>$actor,'not_before'=>time()-60,'expires_at'=>time()+1800);
    $req=new WP_REST_Request('POST',NRY_Private_Create_Reviewed_V1::ROUTE);
    $req->set_header('Content-Type','application/json');
    $req->set_body(json_encode(array('candidate_b64'=>base64_encode($raw)),JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
    $_SERVER['REQUEST_METHOD']='POST';
    $_SERVER['REQUEST_URI']='/wp-json'.NRY_Private_Create_Reviewed_V1::ROUTE;
    return array($m,$req,$c);
}
function run_case($tag,$actor,$author,$cat,$status,$dispatch,$modify=null) {
    [$m,$req,$c]=fixture($tag,$actor,$author,$cat);
    if ($modify!==null) $modify($m,$req,$c);
    $r=$dispatch->invoke(null,$m,$req);
    must(($r['status']??'')===$status,$tag.' expected '.$status.' got '.($r['status']??'none'));
    return array($m,$req,$c,$r);
}
function row_option($m,$suffix) {
    return get_option('nry_reviewed_create_v1_'.$suffix.'_'.hash('sha256',$m['release_id']),false);
}
if ($mode==='myisam') {
    [$m,$req,$c,$r]=run_case('myisam-exact',$actor->ID,$author,$cat,'draft_verified_publish_hold_cas_unproven',$dispatch);
    $id=$r['post_id']; $p=get_post($id);
    must($id>0&&$p&&$p->post_status==='draft'&&$p->post_name===$c['slug']&&$p->post_content===$c['content_html']&&$p->post_title===$c['title'],'MyISAM exact draft/raw Unicode/quotes');
    must((int)$p->post_author===$author&&wp_get_post_categories($id)===array($cat),'MyISAM exact author/category');
    must(get_post_meta($id,'_yoast_wpseo_title',true)===$c['seo_title']&&get_post_meta($id,'_yoast_wpseo_metadesc',true)===$c['seo_description'],'MyISAM exact Yoast metadata raw');
    must(row_option($m,'snapshot')['prior']==='absent'&&row_option($m,'receipt')['post_id']===$id,'MyISAM immutable absence and receipt');
    must($dispatch->invoke(null,$m,$req)['status']==='one_use_already_consumed','MyISAM replay rejected');
    must(NRY_Shared_Claim_V1::absent(NRY_Private_Create_Reviewed_V1::LOCK),'MyISAM own lock released');
    must((int)$GLOBALS['wpdb']->get_var("SELECT COUNT(*) FROM {$GLOBALS['wpdb']->posts} WHERE post_name LIKE 'nry-fixture-%' AND post_status='publish'")===0,'no fixture publicly promoted after MyISAM draft');
    echo "PASS synthetic MariaDB/MyISAM actual WordPress draft only. No live or public promotion proof.\n";
    exit;
}
[$m,$req,$c]=fixture('disabled',$actor->ID,$author,$cat);
must(NRY_Private_Create_Reviewed_V1::rest_permission($req)===false,'public handler remains disarmed');
must(NRY_Private_Create_Reviewed_V1::handle_request($req)['status']==='manifest_disarmed_or_invalid','public handler has no enabled manifest');
must(row_option($m,'snapshot')===false,'disarmed no snapshot');
run_case('stop',$actor->ID,$author,$cat,'publisher_disabled',$dispatch,static function() {update_option('nry_gp_auto_enabled_v1','no',false);});
update_option('nry_gp_auto_enabled_v1','yes',false);
run_case('malformed',$actor->ID,$author,$cat,'envelope_invalid',$dispatch,static function(&$m,$r){$b=$r->get_body();$r->set_body(substr($b,0,-1).',"url":"https://example.invalid/"}');});
wp_set_current_user($author);
run_case('wrong-actor',$actor->ID,$author,$cat,'permission_denied',$dispatch);
wp_set_current_user($actor->ID);
$collision=wp_insert_post(array('post_type'=>'post','post_status'=>'draft','post_title'=>'other','post_name'=>'nry-fixture-collision'),true);
must(!is_wp_error($collision)&&$collision>0,'native existing collision fixture');
run_case('collision',$actor->ID,$author,$cat,'preflight_blocked',$dispatch);
add_option(NRY_Private_Create_Reviewed_V1::LOCK,array('token'=>'synthetic-other','expires'=>time()-100),'','no');
run_case('locked',$actor->ID,$author,$cat,'preflight_blocked',$dispatch);
must(get_option(NRY_Private_Create_Reviewed_V1::LOCK)['token']==='synthetic-other','stale lock retained');
delete_option(NRY_Private_Create_Reviewed_V1::LOCK);
[$m,$req,$c,$r]=run_case('exact',$actor->ID,$author,$cat,'draft_verified_publish_hold_cas_unproven',$dispatch);
$id=$r['post_id']; $p=get_post($id);
must($id>0&&$p&&$p->post_status==='draft'&&$p->post_name===$c['slug']&&$p->post_content===$c['content_html']&&$p->post_title===$c['title'],'real exact draft/raw Unicode/quotes');
must((int)$p->post_author===$author&&wp_get_post_categories($id)===array($cat),'real author/category');
must(get_post_meta($id,'_yoast_wpseo_title',true)===$c['seo_title']&&get_post_meta($id,'_yoast_wpseo_metadesc',true)===$c['seo_description'],'real Yoast metadata raw');
must(row_option($m,'snapshot')['prior']==='absent'&&row_option($m,'receipt')['post_id']===$id,'real immutable absence and receipt');
must($dispatch->invoke(null,$m,$req)['status']==='one_use_already_consumed','replay rejected');
must(get_option(NRY_Private_Create_Reviewed_V1::LOCK,false)===false,'own lock released');
$filter=static function($data) {if($data['post_name']==='nry-fixture-drift')$data['post_content'].=' hook drift';return $data;};
add_filter('wp_insert_post_data',$filter,PHP_INT_MAX,1);
[$m,$req,$c,$r]=run_case('drift',$actor->ID,$author,$cat,'draft_readback_or_authority_failed_hold',$dispatch);
remove_filter('wp_insert_post_data',$filter,PHP_INT_MAX);
must(get_post_status($r['post_id'])==='draft'&&str_contains(get_post($r['post_id'])->post_content,'hook drift'),'hook drift held without rollback/overwriting');
must($dispatch->invoke(null,$m,$req)['status']==='one_use_already_consumed','ambiguous state not retried');
must((int)$GLOBALS['wpdb']->get_var("SELECT COUNT(*) FROM {$GLOBALS['wpdb']->posts} WHERE post_name LIKE 'nry-fixture-%' AND post_status='publish'")===0,'no fixture publicly promoted');
echo "PASS synthetic actual WP core/Yoast DB draft tests. No production, route registration, promotion, HTTP or theme parity.\n";
