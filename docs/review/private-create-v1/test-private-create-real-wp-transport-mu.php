<?php
/** TEST FIXTURE ONLY. Copied into ephemeral local WP mu-plugins, never shipped. */
if (PHP_SAPI!=='cli-server'||getenv('GITHUB_ACTIONS')!=='true'||getenv('GITHUB_EVENT_NAME')!=='pull_request'||($_SERVER['REMOTE_ADDR']??'')!=='127.0.0.1'||($_SERVER['HTTP_HOST']??'')!=='127.0.0.1:9999'||DB_NAME!=='nry_private_create_review') return;
$root=realpath(getenv('NRY_REVIEW_WP_ROOT')?:'/nonexistent');
$tmp=realpath(getenv('RUNNER_TEMP')?:'/nonexistent');
$fixture=getenv('NRY_REVIEW_TRANSPORT_FIXTURE');$source=getenv('NRY_REVIEW_PLUGIN_SOURCE');
if (!$root||!$tmp||!str_starts_with($root,$tmp.'/nry-private-create-synthetic.')||basename($root)!=='wordpress'||$fixture!==dirname($root).'/private-transport.json'||!is_file($source)) return;
require_once $source;
add_action('rest_api_init',static function()use($fixture){
    // Private manifest injection is *only* this synthetic integration seam, not the reviewed code.
    $m=json_decode(file_get_contents($fixture),true,32,JSON_THROW_ON_ERROR)['manifest'];
    register_rest_route('nry-publisher/v1','/private-create-v1',array(
        'methods'=>'POST',
        'permission_callback'=>static function()use($m){return is_user_logged_in()&&get_current_user_id()===$m['actor_id']&&current_user_can('manage_options')&&current_user_can('publish_posts');},
        'callback'=>static function($req)use($m){$dispatch=new ReflectionMethod(NRY_Private_Create_Reviewed_V1::class,'dispatch');return rest_ensure_response($dispatch->invoke(null,$m,$req));},
    ));
});
