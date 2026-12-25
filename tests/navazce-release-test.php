<?php
// Standalone contract tests. No WordPress installation or production writes.
define('ABSPATH', __DIR__);
define('WPSEO_VERSION', 'test');
$options = array('permalink_structure'=>'/%postname%/');
$posts = array(); $meta = array(); $allowed = true; $nonce_ok = true;
class TestRedirect extends Exception {}
function add_action($a, $b) {}
function current_user_can($cap) { return $GLOBALS['allowed']; }
function is_user_logged_in() { return $GLOBALS['allowed']; }
function get_current_user_id() { return 509; }
function rest_ensure_response($value) { return $value; }
class WP_Error {
    public $code;
    public function __construct($code, $message, $data) { $this->code = $code; }
}
class TestRequest {
    private $body;
    public function __construct($body) { $this->body = $body; }
    public function get_json_params() { return $this->body; }
}
function check_admin_referer($action) { if (!$GLOBALS['nonce_ok']) { throw new Exception('nonce'); } }
function wp_die($message) { throw new Exception($message); }
function home_url($path) { return 'https://na-ryby.eu/'; }
function get_post_types($a, $b) { return array('post'=>'post', 'page'=>'page'); }
function get_post_stati($a, $b) { return array('draft'=>'draft', 'publish'=>'publish'); }
function get_posts($args) {
    foreach ($GLOBALS['posts'] as $p) {
        if ($p->post_name === $args['name']) { return array($p->ID); }
    }
    return array();
}
function get_option($key, $default = false) { return $GLOBALS['options'][$key] ?? $default; }
function add_option($key, $value, $unused = '', $autoload = '') {
    if (array_key_exists($key, $GLOBALS['options'])) { return false; }
    $GLOBALS['options'][$key] = $value; return true;
}
function update_option($key, $value, $autoload = '') { $GLOBALS['options'][$key] = $value; return true; }
function delete_option($key) { unset($GLOBALS['options'][$key]); return true; }
function wp_generate_uuid4() { return '00000000-0000-4000-8000-000000000001'; }
function wp_slash($value) { return $value; }
function wp_insert_post($a, $error) {
    $id = count($GLOBALS['posts']) + 1;
    $p = (object) $a; $p->ID = $id; $GLOBALS['posts'][$id] = $p;
    $GLOBALS['meta'][$id] = $a['meta_input']; return $id;
}
function is_wp_error($v) { return false; }
function update_post_meta($id, $key, $value) { $GLOBALS['meta'][$id][$key] = $value; return true; }
function get_post_meta($id, $key, $single) { return $GLOBALS['meta'][$id][$key] ?? ''; }
function get_post($id) { return $GLOBALS['posts'][$id] ?? null; }
function wp_update_post($a, $error) {
    $GLOBALS['posts'][$a['ID']]->post_status = $a['post_status']; return $a['ID'];
}
function get_post_status($id) { return get_post($id)->post_status; }
function get_permalink($id) { return 'https://na-ryby.eu/' . get_post($id)->post_name . '/'; }
function admin_url($path) { return $path; }
function wp_safe_redirect($url) { throw new TestRedirect($url); }
function verify($condition, $message) { if (!$condition) { throw new Exception($message); } }
require __DIR__ . '/fixtures/native-shared-claim-wpdb-mock.php';
require __DIR__ . '/../nry-navazce-release-v1.php';

// A fresh checkout contains both copies; production packages only the root JSON.
$packageCandidate = __DIR__ . '/../naryby-navazce-20261218.json';
$loaderSource = file_get_contents(__DIR__ . '/../nry-navazce-release-v1.php');
verify(is_readable($packageCandidate), 'packaged runtime candidate');
verify(strpos($loaderSource, "__DIR__ . '/naryby-navazce-20261218.json'") !== false, 'loader uses packaged runtime path');
verify(hash_file('sha256', $packageCandidate) === NRY_Navazce_Release_V1::SHA, 'packaged candidate matches approval');

$allowed = false;
verify(!NRY_Navazce_Release_V1::rest_permission(), 'REST authorization gate');
try { NRY_Navazce_Release_V1::apply(); throw new Exception('authorization missing'); }
catch (Exception $e) { verify($e->getMessage() === 'Access denied', 'authorization gate'); }
$allowed = true; $nonce_ok = false;
try { NRY_Navazce_Release_V1::apply(); throw new Exception('nonce missing'); }
catch (Exception $e) { verify($e->getMessage() === 'nonce', 'nonce gate'); }
$nonce_ok = true;
$options['nry_gp_auto_enabled_v1'] = 'yes';
try { NRY_Navazce_Release_V1::apply(); } catch (TestRedirect $e) {}
verify(count($posts) === 0 && get_option(NRY_Navazce_Release_V1::RECEIPT)['status'] === 'preflight_blocked', 'auto gate');
verify(NRY_Navazce_Release_V1::rest_permission(), 'REST admin permission');
$options[NRY_Navazce_Release_V1::LOCK] = array('token'=>'11111111-1111-4111-8111-111111111111', 'expires'=>time()+600);
$busy = NRY_Navazce_Release_V1::rest_apply(new TestRequest(array('candidate_sha256'=>NRY_Navazce_Release_V1::SHA)));
verify($busy['status'] === 'preflight_blocked' && count($posts) === 0, 'shared lock gate');
unset($options[NRY_Navazce_Release_V1::LOCK]);
$bad = NRY_Navazce_Release_V1::rest_apply(new TestRequest(array('candidate_sha256'=>'wrong')));
verify($bad instanceof WP_Error && count($posts) === 0, 'REST hash gate');
$result = NRY_Navazce_Release_V1::rest_apply(new TestRequest(array('candidate_sha256'=>NRY_Navazce_Release_V1::SHA)));
verify($result['actor_id'] === 509, 'authenticated receipt');
verify(NRY_Navazce_Release_V1::rest_apply(new TestRequest(array('candidate_sha256'=>NRY_Navazce_Release_V1::SHA))) === $result, 'REST replay');
verify(count($posts) === 1 && get_post_status(1) === 'publish', 'publication');
verify(get_option(NRY_Navazce_Release_V1::RECEIPT)['status'] === 'published_pending_public_readback', 'receipt');
verify(get_option(NRY_Navazce_Release_V1::LOCK) === false, 'lock released');
try { NRY_Navazce_Release_V1::apply(); } catch (TestRedirect $e) {}
verify(count($posts) === 1 && get_post_status(1) === 'publish', 'duplicate gate');
unset($options['nry_gp_auto_enabled_v1']);
try { NRY_Navazce_Release_V1::rollback(); } catch (TestRedirect $e) {}
verify(get_post_status(1) === 'draft', 'rollback');
echo "Na-Ryby release contract OK\n";
