<?php
/** Ephemeral PR fixture preparation/readback, never production authority. */
function must_transport($condition,$name) {
    if (!$condition) throw new RuntimeException('FAIL '.$name);
    echo 'PASS '.$name."\n";
}
if (PHP_SAPI!=='cli'||getenv('GITHUB_ACTIONS')!=='true'||getenv('GITHUB_EVENT_NAME')!=='pull_request') exit(90);
$root=realpath(getenv('NRY_REVIEW_WP_ROOT')?:'/nonexistent');
$tmp=realpath(getenv('RUNNER_TEMP')?:'/nonexistent');
$fixture=getenv('NRY_REVIEW_TRANSPORT_FIXTURE');
if (!$root||!$tmp||!str_starts_with($root,$tmp.'/nry-private-create-synthetic.')||basename($root)!=='wordpress'||$fixture!==dirname($root).'/private-transport.json') exit(91);
require $root.'/wp-load.php';
must_transport(DB_NAME==='nry_private_create_review'&&DB_HOST==='127.0.0.1','transport DB synthetic only');
$actor=get_user_by('login','nry_fixture_admin');$author=get_user_by('login','nry_fixture_author');$cat=get_term_by('slug','synthetic-only','category');
must_transport($actor&&$author&&$cat,'transport synthetic users/category');
if (($argv[1]??'')==='prepare') {
    must_transport(wp_is_application_passwords_available(),'native application password available in local fixture');
    wp_set_current_user($actor->ID);
    $pass=WP_Application_Passwords::create_new_application_password($actor->ID,array('name'=>'Synthetic transport fixture only'));
    must_transport(is_array($pass)&&is_string($pass[0]),'ephemeral native application password created');
    $c=array('site'=>'https://na-ryby.eu','release_id'=>'synthetic-nry-release-http','slug'=>'nry-fixture-http','author_id'=>(int)$author->ID,'category_id'=>(int)$cat->term_id,
        'title'=>'Synthetic HTTP – český příklad','content_html'=>"<p>Fiktivní příklad ' a znak + / =.</p>",
        'seo_title'=>'Synthetic HTTP','seo_description'=>'Fiktivní obsah bez veřejného článku.');
    $raw=json_encode($c,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $m=array('enabled'=>true,'schema'=>1,'operation'=>'CREATE','site'=>'https://na-ryby.eu','release_id'=>$c['release_id'],
        'candidate_sha256'=>hash('sha256',$raw),'candidate_bytes'=>strlen($raw),'slug'=>$c['slug'],'author_id'=>$c['author_id'],'category_id'=>$c['category_id'],
        'actor_id'=>(int)$actor->ID,'not_before'=>time()-60,'expires_at'=>time()+1800);
    $old=umask(0077);
    $f=fopen($fixture,'x');
    if (!$f) exit(92);
    fwrite($f,json_encode(array('manifest'=>$m,'raw'=>$raw,'login'=>$actor->user_login,'password'=>$pass[0]),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
    fclose($f);umask($old);
    exit;
}
if (($argv[1]??'')!=='verify') exit(92);
$doc=json_decode(file_get_contents($fixture),true,32,JSON_THROW_ON_ERROR);$m=$doc['manifest'];$raw=$doc['raw'];
$receipt=get_option('nry_reviewed_create_v1_receipt_'.hash('sha256',$m['release_id']),false);
must_transport(is_array($receipt)&&$receipt['status']==='draft_verified_publish_hold_cas_unproven'&&$receipt['candidate_sha256']===$m['candidate_sha256'],'native HTTP exact receipt persisted');
$p=get_post($receipt['post_id']);$c=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
must_transport($p&&$p->post_status==='draft'&&$p->post_name===$c['slug']&&$p->post_content===$c['content_html']&&$p->post_title===$c['title'],'HTTP exact raw draft only');
must_transport((int)$GLOBALS['wpdb']->get_var("SELECT COUNT(*) FROM {$GLOBALS['wpdb']->posts} WHERE post_name='nry-fixture-http'")===1,'one HTTP draft despite replay');
must_transport(get_option('nry_gp_auto_lock_v1',false)===false,'HTTP shared lock released');
echo "PASS synthetic native authenticated HTTP transport only; no production credential, WAF, TLS, or publication proof.\n";
