<?php
/** TEST ONLY: isolated concurrent MyISAM claims; no production API/DB. */
function must_lock_fixture($condition,$name) {
    if (!$condition) throw new RuntimeException('FAIL '.$name);
}
function ok_lock_fixture($condition,$name) {
    must_lock_fixture($condition,$name); echo 'PASS '.$name."\n";
}
if (PHP_SAPI!=='cli'||getenv('GITHUB_ACTIONS')!=='true'||getenv('GITHUB_EVENT_NAME')!=='pull_request'||getenv('RUNNER_OS')!=='Linux') exit(90);
$root=realpath(getenv('NRY_REVIEW_WP_ROOT')?:'/nonexistent');
$tmp=realpath(getenv('RUNNER_TEMP')?:'/nonexistent');
if (!$root||!$tmp||!str_starts_with($root,$tmp.'/nry-private-create-synthetic.')||basename($root)!=='wordpress') exit(91);
require $root.'/wp-load.php';
must_lock_fixture(DB_NAME==='nry_private_create_review'&&DB_USER==='nry_review'&&DB_HOST==='127.0.0.1'&&WP_ENVIRONMENT_TYPE==='local'&&DISABLE_WP_CRON&&WP_HTTP_BLOCK_EXTERNAL,'fixture scope');
require_once dirname(__DIR__,3).'/native-shared-writer-lock.php';
global $wpdb;
must_lock_fixture($wpdb->prefix==='nry_review_'&&$wpdb->options==='nry_review_options','fixture prefix');
$table='nry_review_lock_fixture_options';
$original_table=$wpdb->options;
$barrier=dirname($root).'/myisam-lock-barrier';
$mode=$argv[1]??'';
function fixture_wait($condition,$name) {
    $deadline=microtime(true)+15;
    while (true) {
        clearstatcache(); if ($condition()) break;
        if (microtime(true)>$deadline) throw new RuntimeException('FAIL timeout '.$name);
        usleep(20000);
    }
}
if ($mode==='child') {
    $worker=$argv[2]??'';
    $kind=$argv[3]??'';
    if (!in_array($worker,array('a','b'),true)||!in_array($kind,array('lock','snapshot'),true)||!is_dir($barrier)) exit(92);
    $wpdb->options=$table;
    try {
        $key=$kind==='lock'?NRY_Shared_Claim_V1::LOCK:'nry_reviewed_create_v1_snapshot_'.str_repeat('a',64);
        must_lock_fixture(NRY_Shared_Claim_V1::absent($key),'both workers saw prior absence');
        file_put_contents("$barrier/$worker.ready","READY\n",LOCK_EX);
        fixture_wait(static fn()=>is_file("$barrier/go"),'parent barrier');
        $value=$kind==='lock'?NRY_Shared_Claim_V1::acquire():NRY_Shared_Claim_V1::claim_snapshot($key,array('worker'=>$worker));
        file_put_contents("$barrier/$worker.result",json_encode(array('worker'=>$worker,'value'=>$value),JSON_THROW_ON_ERROR),LOCK_EX);
    } finally { $wpdb->options=$original_table; }
    exit(0);
}
if ($mode!=='experiment') exit(93);
must_lock_fixture(!is_dir($barrier),'fresh barrier');mkdir($barrier,0700);
must_lock_fixture($wpdb->query("CREATE TABLE `$table` (option_id bigint unsigned NOT NULL AUTO_INCREMENT, option_name varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL, option_value longtext NOT NULL, autoload varchar(20) NOT NULL DEFAULT 'yes', PRIMARY KEY(option_id), UNIQUE KEY option_name(option_name)) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")!==false,'create synthetic MyISAM table');
$engine=$wpdb->get_var($wpdb->prepare("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=%s AND TABLE_NAME=%s",DB_NAME,$table));
ok_lock_fixture($engine==='MyISAM','actual synthetic MyISAM engine');
$wpdb->options=$table;
function race_lock_fixture($kind,$barrier) {
    $procs=array();
    foreach (array('a','b') as $worker) {
        $cmd=array(PHP_BINARY,'-d','allow_url_fopen=0','-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect,mail',__FILE__,'child',$worker,$kind);
        $proc=proc_open($cmd,array(0=>array('pipe','r'),1=>array('file',"$barrier/$worker.out",'w'),2=>array('file',"$barrier/$worker.err",'w')),$pipes,null,null,array('bypass_shell'=>true));
        must_lock_fixture(is_resource($proc),'spawn synthetic child');
        fclose($pipes[0]);$procs[]=$proc;
    }
    try {
        fixture_wait(static fn()=>is_file("$barrier/a.ready")&&is_file("$barrier/b.ready"),'both stale reads');
        touch("$barrier/go");
        fixture_wait(static fn()=>is_file("$barrier/a.result")&&is_file("$barrier/b.result")&&filesize("$barrier/a.result")>0&&filesize("$barrier/b.result")>0,'both SQL attempts');
        // Wait for child shutdown without sleeps that could hang CI.
        $out=array();
        foreach (array('a','b') as $i=>$w) {
            $p=$procs[$i];
            $exit=null;
            fixture_wait(static function()use($p,&$exit){$s=proc_get_status($p);if(!$s['running']){$exit=$s['exitcode'];return true;}return false;},'child finish');
            $exit2=proc_close($p);$procs[$i]=null;
            must_lock_fixture($exit===0||$exit2===0,'synthetic child exit');
            $out[]=json_decode(file_get_contents("$barrier/$w.result"),true,32,JSON_THROW_ON_ERROR);
        }
        foreach (glob("$barrier/*") as $file) unlink($file);
        return $out;
    } finally {
        foreach ($procs as $p) if (is_resource($p)) {proc_terminate($p);proc_close($p);}
    }
}
try {
    $results=race_lock_fixture('lock',$barrier);
    $wins=array_values(array_filter($results,static fn($r)=>is_string($r['value'])));
    ok_lock_fixture(count($wins)===1,'two simultaneous stale absence reads yield one DB lock winner');
    $winner=$wins[0]['value'];
    ok_lock_fixture(NRY_Shared_Claim_V1::owns($winner),'winner still owns exact persisted bytes');
    $other=wp_generate_uuid4();
    ok_lock_fixture(!NRY_Shared_Claim_V1::release($other)&&NRY_Shared_Claim_V1::owns($winner),'wrong token cannot remove winner');
    // Simulate an out-of-protocol replacement between the real helper SELECT and DELETE.
    // The test table alone is affected; this is not a production replacement mechanism.
    $replacement=array('token'=>$other,'expires'=>time()+600);
    $injected=false;
    $intercept=static function($sql)use($wpdb,$table,$replacement,&$injected){
        if (!$injected&&str_starts_with($sql,"DELETE FROM `$table`")) {
            $injected=true;
            must_lock_fixture($wpdb->query($wpdb->prepare("UPDATE `$table` SET option_value=%s WHERE option_name=%s",serialize($replacement),NRY_Shared_Claim_V1::LOCK))===1,'inject exact synthetic replacement');
        }
        return $sql;
    };
    add_filter('query',$intercept);
    try { $released=NRY_Shared_Claim_V1::release($winner); } finally { remove_filter('query',$intercept); }
    ok_lock_fixture($injected&&!$released&&NRY_Shared_Claim_V1::owns($other),'race replacement survives original owner's conditional DELETE');
    ok_lock_fixture(NRY_Shared_Claim_V1::release($other)&&NRY_Shared_Claim_V1::absent(NRY_Shared_Claim_V1::LOCK),'exact owner releases only its own row');
    $expired=array('token'=>wp_generate_uuid4(),'expires'=>time()-1);
    must_lock_fixture($wpdb->query($wpdb->prepare("INSERT INTO `$table` (option_name,option_value,autoload) VALUES (%s,%s,'no')",NRY_Shared_Claim_V1::LOCK,serialize($expired)))===1,'inject stale synthetic row');
    ok_lock_fixture(NRY_Shared_Claim_V1::state()==='stale'&&!NRY_Shared_Claim_V1::acquire()&&!NRY_Shared_Claim_V1::release($other),'expired lock is never stolen/reset');
    ok_lock_fixture(NRY_Shared_Claim_V1::release($expired['token']),'actual old owner can finish releasing exact stale row');
    $results=race_lock_fixture('snapshot',$barrier);
    $wins=array_values(array_filter($results,static fn($r)=>$r['value']===true));
    ok_lock_fixture(count($wins)===1,'two simultaneous stale reads yield one immutable snapshot');
    $key='nry_reviewed_create_v1_snapshot_'.str_repeat('a',64);
    ok_lock_fixture(NRY_Shared_Claim_V1::matches($key,array('worker'=>$wins[0]['worker']))&&!NRY_Shared_Claim_V1::claim_snapshot($key,array('worker'=>'late')),'snapshot cannot overwrite winner or replay');
    must_lock_fixture($wpdb->query("ALTER TABLE `$table` DROP INDEX option_name")!==false,'drop fixture unique index only');
    ok_lock_fixture(!NRY_Shared_Claim_V1::acquire(),'missing unique option_name index fails closed');
} finally {
    $wpdb->options=$original_table;
    $wpdb->query("DROP TABLE `$table`");
    foreach(glob("$barrier/*") as $file) unlink($file);rmdir($barrier);
}
echo "PASS synthetic MyISAM claim exclusivity only; ordinary editor/content promotion/CAS not authorized or proven.\n";
