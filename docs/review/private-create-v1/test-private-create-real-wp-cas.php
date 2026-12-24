<?php
/**
 * Experimental TEST ONLY: actual WP core/Yoast + isolated MySQL transaction.
 * No production registration, manifest, publish implementation, credentials,
 * external HTTP or mail. Only an ephemeral synthetic post in PR CI.
 */
function cas_must($condition,$name) {
    if (!$condition) throw new RuntimeException('FAIL '.$name);
    echo 'PASS '.$name."\n";
}
function cas_require($condition,$name) {
    if (!$condition) throw new RuntimeException('FAIL '.$name);
}
if (PHP_SAPI!=='cli' || getenv('GITHUB_ACTIONS')!=='true' || getenv('GITHUB_EVENT_NAME')!=='pull_request' || getenv('RUNNER_OS')!=='Linux') exit(90);
$root=realpath(getenv('NRY_REVIEW_WP_ROOT')?:'/nonexistent');
$tmp=realpath(getenv('RUNNER_TEMP')?:'/nonexistent');
if (!$root || !$tmp || !str_starts_with($root,$tmp.'/nry-private-create-synthetic.') || basename($root)!=='wordpress') exit(91);
$mode=$argv[1]??'';
if (!in_array($mode,array('experiment','editor-child','readback-child'),true)) exit(92);
require $root.'/wp-load.php';
cas_require(DB_NAME==='nry_private_create_review' && DB_USER==='nry_review' && DB_HOST==='127.0.0.1','fixture DB only');
cas_require(get_bloginfo('version')==='6.8.13' && defined('WPSEO_VERSION') && WPSEO_VERSION==='26.3','fixture WP and Yoast');
cas_require(WP_ENVIRONMENT_TYPE==='local' && DISABLE_WP_CRON && WP_HTTP_BLOCK_EXTERNAL,'fixture network gates');
global $wpdb;
cas_require($wpdb->prefix==='nry_review_','fixture table prefix');
$actor=get_user_by('login','nry_fixture_admin');
$author=get_user_by('login','nry_fixture_author');
$category=get_term_by('slug','synthetic-only','category');
cas_require($actor && $author && $category && user_can($actor,'manage_options') && user_can($actor,'publish_posts'),'fixture roles/category');
wp_set_current_user($actor->ID);

const CAS_SLUG='nry-fixture-cas-transaction-only';
const CAS_TITLE='Synthetic CAS – český příklad';
const CAS_BODY="<p>Fiktivní příklad ' pro atomický test, žádný článek.</p>";
const CAS_SEO_TITLE='Synthetic CAS fixture';
const CAS_SEO_DESCRIPTION='Izolovaný transakční test, žádný článek.';
const CAS_CHILD_TITLE='Synthetic concurrent editor must not win';

function cas_get_rows($sql) {
    global $wpdb;
    $rows=$wpdb->get_results($sql,ARRAY_A);
    cas_require(is_array($rows) && $wpdb->last_error==='','fixture DB query');
    return $rows;
}
function cas_sql($sql,$name) {
    global $wpdb;
    $result=$wpdb->query($sql);
    cas_require($result!==false && $wpdb->last_error==='',$name);
    return $result;
}
function cas_snapshot($id,$lock=false) {
    global $wpdb;
    $suffix=$lock?' FOR UPDATE':'';
    // The explicit primary/object/post_id indexed row/range queries lock the
    // owned post and related rows using the same transaction/connection.
    $posts=cas_get_rows($wpdb->prepare("SELECT * FROM {$wpdb->posts} WHERE ID=%d".$suffix,$id));
    $meta=cas_get_rows($wpdb->prepare("SELECT * FROM {$wpdb->postmeta} WHERE post_id=%d ORDER BY meta_id".$suffix,$id));
    $rels=cas_get_rows($wpdb->prepare("SELECT * FROM {$wpdb->term_relationships} WHERE object_id=%d ORDER BY term_taxonomy_id".$suffix,$id));
    $children=cas_get_rows($wpdb->prepare("SELECT * FROM {$wpdb->posts} WHERE post_parent=%d ORDER BY ID".$suffix,$id));
    cas_require(count($posts)===1,'owned post ID unique');
    cas_require($posts[0]['post_name']===CAS_SLUG && $posts[0]['post_type']==='post','owned synthetic post only');
    return array('post'=>$posts[0],'meta'=>$meta,'relationships'=>$rels,'children'=>$children);
}
function cas_sha($snapshot) {
    return hash('sha256',json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
}
function cas_exact($snapshot,$status,$actor_id,$author_id,$category) {
    $p=$snapshot['post'];
    cas_require($p['post_status']===$status && $p['post_title']===CAS_TITLE && $p['post_content']===CAS_BODY
        && (int)$p['post_author']===$author_id,'exact fixture post raw/title/body/author/status');
    $meta=array();
    foreach($snapshot['meta'] as $row) {
        if (in_array($row['meta_key'],array('_yoast_wpseo_title','_yoast_wpseo_metadesc'),true)) {
            cas_require(!isset($meta[$row['meta_key']]),'no duplicate expected SEO meta');
            $meta[$row['meta_key']]=$row['meta_value'];
        }
    }
    cas_require(($meta['_yoast_wpseo_title']??null)===CAS_SEO_TITLE && ($meta['_yoast_wpseo_metadesc']??null)===CAS_SEO_DESCRIPTION,'exact SEO fixture');
    $ids=array_map(static fn($v)=>(int)$v['term_taxonomy_id'],$snapshot['relationships']);
    cas_require(in_array((int)$category->term_taxonomy_id,$ids,true),'exact fixture category retained');
    cas_require(count($ids)===1,'exact fixture taxonomy count');
}
function cas_child($mode,$id,$sha) {
    // All child input is synthetic ID/digest only; no shell, no external traffic.
    $flags=array('-d','allow_url_fopen=0','-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect,mail');
    $cmd=array_merge(array(PHP_BINARY),$flags,array(__FILE__,$mode,(string)$id,$sha));
    $p=proc_open($cmd,array(0=>array('pipe','r'),1=>array('pipe','w'),2=>array('pipe','w')),$pipes,null,null,array('bypass_shell'=>true));
    cas_require(is_resource($p),'spawn isolated CLI process');
    fclose($pipes[0]); stream_set_blocking($pipes[1],false); stream_set_blocking($pipes[2],false);
    $out='';$err='';$exit=null;$deadline=microtime(true)+25;
    try {
        do {
            $out.=(string)stream_get_contents($pipes[1]);
            $err.=(string)stream_get_contents($pipes[2]);
            cas_require(strlen($out)<16384 && strlen($err)<16384,'bounded child output');
            $state=proc_get_status($p);
            if (!$state['running']) { $exit=$state['exitcode']; break; }
            if (microtime(true)>$deadline) throw new RuntimeException('FAIL isolated editor/readback child timeout');
            usleep(20000);
        } while(true);
        $out.=(string)stream_get_contents($pipes[1]);
        $err.=(string)stream_get_contents($pipes[2]);
    } finally {
        if ($exit===null) proc_terminate($p);
        fclose($pipes[1]);fclose($pipes[2]);
        $closed=proc_close($p);
        if ($exit===-1) $exit=$closed;
    }
    // Never print raw WP/DB child messages or values.
    cas_require($exit===0,'isolated child successful '.$mode);
    $sentinel=$mode==='editor-child'?'NRY_CAS_EDITOR_LOCKED_NO_WRITE':'NRY_CAS_FRESH_ORIGINAL_EXACT';
    cas_require(str_contains($out,$sentinel),'isolated child sentinel '.$mode);
}

if ($mode==='editor-child' || $mode==='readback-child') {
    $id=filter_var($argv[2]??'',FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
    $sha=$argv[3]??'';
    if (!$id || preg_match('/^[a-f0-9]{64}$/D',$sha)!==1) exit(93);
    // Independent DB connection, ordinary WordPress read/update path. No inherited object cache.
    $before=cas_snapshot($id);
    cas_exact($before,'draft',$actor->ID,(int)$author->ID,$category);
    cas_require(hash_equals($sha,cas_sha($before)),'child exact original draft');
    if($mode==='readback-child') {
        echo "NRY_CAS_FRESH_ORIGINAL_EXACT\n";
        exit(0);
    }
    cas_sql('SET SESSION innodb_lock_wait_timeout=1','child finite row lock timeout');
    $start=hrtime(true);
    // Real ordinary editor API, deliberately contends on parent's locked row.
    // WP_Error is required, not just elapsed time or a mock.
    $result=wp_update_post(array('ID'=>$id,'post_title'=>CAS_CHILD_TITLE),true);
    $elapsed=(hrtime(true)-$start)/1000000000;
    $error_data=is_wp_error($result)?$result->get_error_data():null;
    $lock_error=(is_string($error_data)&&stripos($error_data,'lock wait timeout')!==false)
        || (is_string($wpdb->last_error)&&stripos($wpdb->last_error,'lock wait timeout')!==false);
    cas_require(is_wp_error($result)&&$result->get_error_code()==='db_update_error'&&$lock_error&&$elapsed>=0.7,
        'ordinary WP editor returned row-lock timeout WP_Error');
    $after=cas_snapshot($id);
    cas_require(hash_equals($sha,cas_sha($after)),'blocked editor caused no post/meta/taxonomy/child changes');
    echo "NRY_CAS_EDITOR_LOCKED_NO_WRITE\n";
    exit(0);
}

// Test only actual installed fixture engines. No live database or arbitrary schema.
// Include every present fixture table, not just three primary CAS relations.
$engines=cas_get_rows($wpdb->prepare("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=%s AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME",DB_NAME));
$engine_map=array_column($engines,'ENGINE','TABLE_NAME');
foreach(array($wpdb->posts,$wpdb->postmeta,$wpdb->term_relationships,$wpdb->term_taxonomy,$wpdb->terms,$wpdb->options) as $table)
    cas_require(($engine_map[$table]??null)==='InnoDB','required fixture table InnoDB');
foreach($engine_map as $table=>$engine)
    cas_require(str_starts_with($table,$wpdb->prefix)&&$engine==='InnoDB','all present fixture base tables transactional');
cas_must(count($engine_map)>=6,'actual fixture InnoDB table engines verified');

cas_require((int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_name=%s",CAS_SLUG))===0,'unique fresh CAS fixture');
$id=wp_insert_post(wp_slash(array('post_type'=>'post','post_status'=>'draft','post_title'=>CAS_TITLE,'post_content'=>CAS_BODY,
    'post_name'=>CAS_SLUG,'post_author'=>(int)$author->ID,'post_category'=>array((int)$category->term_id),
    'meta_input'=>array('_yoast_wpseo_title'=>CAS_SEO_TITLE,'_yoast_wpseo_metadesc'=>CAS_SEO_DESCRIPTION))),true);
cas_must(is_int($id)&&$id>0,'fresh ordinary synthetic WP draft');
$source=cas_snapshot($id);
cas_exact($source,'draft',$actor->ID,(int)$author->ID,$category);
$sha=cas_sha($source);
cas_must(strlen($sha)===64,'exact initial direct DB source digest');
$tx=false;
try {
    cas_sql('START TRANSACTION','start fixture transaction');
    $tx=true;
    $locked=cas_snapshot($id,true);
    cas_must(hash_equals($sha,cas_sha($locked)),'SELECT FOR UPDATE exact source post/meta/tax/children');
    // Savepoint must remain valid across the actual native promotion and hooks.
    cas_sql('SAVEPOINT nry_private_cas_before','transaction savepoint');
    cas_child('editor-child',$id,$sha);
    cas_must(true,'independent ordinary WordPress editor blocked at locked row and could not write');
    cas_must(hash_equals($sha,cas_sha(cas_snapshot($id,true))),'parent lock-held source remains exact after concurrent attempt');

    // Only ephemeral test, server stopped before this test, native HTTP and mail blocked.
    // No such code exists in the disarmed contract and this is not a production recipe.
    $published=wp_update_post(array('ID'=>$id,'post_status'=>'publish'),true);
    cas_must($published===$id,'native WP status transition within isolated transaction');
    $promoted=cas_snapshot($id,true);
    cas_exact($promoted,'publish',$actor->ID,(int)$author->ID,$category);
    cas_must($promoted['post']['post_name']===CAS_SLUG,'native status/raw/slug/category/SEO preserved in transaction');
    // If a WP/Yoast hook performed an implicit commit/reconnect, RELEASE fails.
    cas_sql('RELEASE SAVEPOINT nry_private_cas_before','savepoint still present after native publish/hook execution');
    cas_must(true,'transaction savepoint preserved (no detected implicit commit)');
    cas_sql('ROLLBACK','rollback synthetic promotion');
    $tx=false;
} finally {
    if ($tx) $wpdb->query('ROLLBACK');
}
// Fresh child uses an independent DB connection, direct SELECT only, not WP post cache.
cas_child('readback-child',$id,$sha);
cas_must(true,'fresh independent direct DB readback exact original draft+meta+tax+children after rollback');
cas_must((int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->posts} WHERE ID=%d AND post_status='publish'",$id))===0,'no published CAS fixture remains');
echo "PASS experimental synthetic WP+Yoast+MySQL transaction/row-lock/rollback only; not production atomicity or publication authorization.\n";
