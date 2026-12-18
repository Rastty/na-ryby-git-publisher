<?php
// Standalone contract tests. No WordPress installation or production writes.
define('ABSPATH', __DIR__);
define('WPSEO_VERSION', 'test');
$options = array('permalink_structure'=>'/%postname%/');
$posts = array(); $meta = array(); $allowed = true; $nonce_ok = true;
class TestRedirect extends Exception {}
function add_action($a, $b) {}
function current_user_can($cap) { return $GLOBALS['allowed']; }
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
function wp_generate_uuid4() { return 'test-token'; }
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
require __DIR__ . '/../nry-navazce-release-v1.php';

$allowed = false;
try { NRY_Navazce_Release_V1::apply(); throw new Exception('authorization missing'); }
catch (Exception $e) { verify($e->getMessage() === 'Access denied', 'authorization gate'); }
$allowed = true; $nonce_ok = false;
try { NRY_Navazce_Release_V1::apply(); throw new Exception('nonce missing'); }
catch (Exception $e) { verify($e->getMessage() === 'nonce', 'nonce gate'); }
$nonce_ok = true;
$options['nry_gp_auto_enabled_v1'] = 'yes';
try { NRY_Navazce_Release_V1::apply(); throw new Exception('auto gate missing'); }
catch (Exception $e) { verify($e->getMessage() === 'Preflight blocked', 'auto gate'); }
unset($options['nry_gp_auto_enabled_v1']);
try { NRY_Navazce_Release_V1::apply(); } catch (TestRedirect $e) {}
verify(count($posts) === 1 && get_post_status(1) === 'publish', 'publication');
verify(get_option(NRY_Navazce_Release_V1::RECEIPT)['status'] === 'published_pending_public_readback', 'receipt');
verify(get_option(NRY_Navazce_Release_V1::LOCK) === false, 'lock released');
try { NRY_Navazce_Release_V1::apply(); throw new Exception('duplicate allowed'); }
catch (Exception $e) { verify($e->getMessage() === 'Preflight blocked', 'duplicate gate'); }
try { NRY_Navazce_Release_V1::rollback(); } catch (TestRedirect $e) {}
verify(get_post_status(1) === 'draft', 'rollback');
echo "Na-Ryby release contract OK\n";
