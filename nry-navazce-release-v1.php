<?php
/** Fixed, administrator-approved creation of one editorial post. */
if (!defined('ABSPATH')) { exit; }
require_once __DIR__ . '/native-shared-writer-lock.php';

final class NRY_Navazce_Release_V1 {
    const SLUG = 'fluorocarbon-na-okouna-a-candata-jak-vybrat-prumer-navazce';
    const SHA = 'dd45e3739e8a8cf42f8fc627e590fd4a1bab844dcec7c13dff42b62fe40d217c';
    const SNAP = 'nry_navazce_v1_private_snapshot';
    const RECEIPT = 'nry_navazce_v1_receipt';
    const LOCK = 'nry_gp_auto_lock_v1';
    const MARK = '_nry_navazce_release_v1';

    private static function candidate() {
        $file = __DIR__ . '/naryby-navazce-20261218.json';
        if (!is_readable($file) || filesize($file) > 100000) { return false; }
        $raw = file_get_contents($file);
        if (!is_string($raw) || !hash_equals(self::SHA, hash('sha256', $raw))) { return false; }
        $c = json_decode($raw, true);
        if (!is_array($c) || ($c['site'] ?? '') !== 'https://na-ryby.eu'
            || ($c['slug'] ?? '') !== self::SLUG || empty($c['title'])
            || empty($c['contentHtml']) || empty($c['seo']['title'])
            || empty($c['seo']['description'])) { return false; }
        return $c;
    }

    private static function collision() {
        $types = array_values(get_post_types(array(), 'names'));
        $statuses = array_values(get_post_stati(array(), 'names'));
        if (!$types || !$statuses) { return true; }
        return (bool) get_posts(array('name'=>self::SLUG, 'post_type'=>$types,
            'post_status'=>$statuses, 'numberposts'=>1, 'fields'=>'ids',
            'suppress_filters'=>true));
    }

    private static function checks($shared_writer = false) {
        return array(
            'origin'=>rtrim(home_url('/'), '/') === 'https://na-ryby.eu',
            'candidate'=>self::candidate() !== false,
            'no_collision'=>!self::collision(),
            'no_snapshot'=>NRY_Shared_Claim_V1::absent(self::SNAP),
            'writer_mode'=>$shared_writer || NRY_Shared_Claim_V1::mode() === 'disabled',
            'no_lock'=>NRY_Shared_Claim_V1::absent(self::LOCK),
            'permalinks'=>in_array(get_option('permalink_structure'), array('/%postname%/', '/%postname%'), true),
            'yoast'=>defined('WPSEO_VERSION'),
            'publish_permission'=>current_user_can('publish_posts'),
        );
    }

    private static function ready($shared_writer = false) {
        return !in_array(false, self::checks($shared_writer), true);
    }

    public static function menu() {
        add_management_page('Na-Ryby návazce', 'Na-Ryby návazce', 'manage_options',
            'nry-navazce-release', array(__CLASS__, 'page'));
    }

    public static function page() {
        if (!current_user_can('manage_options')) { wp_die('Access denied'); }
        echo '<div class="wrap"><h1>Vydání článku o návazcích</h1><p>SHA-256: <code>'
            . esc_html(self::SHA) . '</code></p>';
        $receipt = get_option(self::RECEIPT, array());
        if (isset($receipt['status'])) {
            echo '<p>Poslední stav: ' . esc_html($receipt['status']) . '</p>';
        }
        if (self::ready()) {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">'
                . '<input type="hidden" name="action" value="nry_navazce_v1_apply">';
            wp_nonce_field('nry_navazce_v1_apply');
            submit_button('Apply: publikovat schválený článek');
            echo '</form>';
        } else {
            echo '<p>Vydání blokováno nebo již zahájeno. Zkontrolujte stav a zálohu.</p>';
        }
        if (!NRY_Shared_Claim_V1::absent(self::SNAP)) {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">'
                . '<input type="hidden" name="action" value="nry_navazce_v1_rollback">';
            wp_nonce_field('nry_navazce_v1_rollback');
            submit_button('Rollback: vrátit článek do konceptu', 'secondary');
            echo '</form>';
        }
        echo '</div>';
    }

    private static function lock($shared_writer = false) {
        if (!$shared_writer && NRY_Shared_Claim_V1::mode() !== 'disabled') { return false; }
        return NRY_Shared_Claim_V1::acquire();
    }
    private static function unlock($token) {
        NRY_Shared_Claim_V1::release($token);
    }
    private static function receipt($status, $id = 0) {
        update_option(self::RECEIPT, array('status'=>$status, 'post_id'=>(int)$id,
            'candidate_sha256'=>self::SHA, 'actor_id'=>get_current_user_id(),
            'at_utc'=>gmdate('c')), false);
    }
    private static function redirect() {
        wp_safe_redirect(admin_url('tools.php?page=nry-navazce-release')); exit;
    }

    public static function apply() {
        if (!current_user_can('manage_options') || !current_user_can('publish_posts')) {
            wp_die('Access denied');
        }
        check_admin_referer('nry_navazce_v1_apply');
        self::execute();
        self::redirect();
    }

    // WordPress REST authentication validates application passwords or cookie
    // authentication with its REST nonce before this capability check.
    public static function rest_permission() {
        return is_user_logged_in() && current_user_can('manage_options')
            && current_user_can('publish_posts');
    }

    public static function rest_routes() {
        register_rest_route('nry-publisher/v1', '/navazce-release', array(
            array('methods'=>'GET', 'callback'=>array(__CLASS__, 'rest_receipt'),
                'permission_callback'=>array(__CLASS__, 'rest_permission')),
            array('methods'=>'POST', 'callback'=>array(__CLASS__, 'rest_apply'),
                'permission_callback'=>array(__CLASS__, 'rest_permission')),
        ));
    }

    public static function rest_receipt() {
        return rest_ensure_response(array(
            'receipt'=>get_option(self::RECEIPT, array('status'=>'not_applied')),
            'preflight'=>self::checks(true),
        ));
    }

    public static function rest_apply($request) {
        // Never accept content, URLs or metadata from the caller.
        $body = $request->get_json_params();
        if (!is_array($body) || count($body) !== 1 || !isset($body['candidate_sha256'])
            || !is_string($body['candidate_sha256']) || !hash_equals(self::SHA, $body['candidate_sha256'])) {
            return new WP_Error('candidate_mismatch', 'Exact approved candidate SHA required.', array('status'=>400));
        }
        $prior = get_option(self::RECEIPT, array());
        if (($prior['status'] ?? '') === 'published_pending_public_readback'
            && ($prior['candidate_sha256'] ?? '') === self::SHA) {
            return rest_ensure_response($prior);
        }
        self::execute(true);
        return rest_ensure_response(get_option(self::RECEIPT, array('status'=>'no_receipt')));
    }

    private static function execute($shared_writer = false) {
        if (!NRY_Shared_Claim_V1::absent(self::SNAP)) { return; }
        if (!self::ready($shared_writer)) { self::receipt('preflight_blocked'); return; }
        // The opt-in REST writer shares the auto publisher's atomic lock.
        // The manual admin path still requires the automatic writer to be off.
        $token = self::lock($shared_writer);
        if (!$token) { self::receipt('writer_lock_busy'); return; }
        $id = 0;
        try {
            $c = self::candidate();
            if (!$c || self::collision() || !NRY_Shared_Claim_V1::absent(self::SNAP)
                || !NRY_Shared_Claim_V1::owns($token)
                || (!$shared_writer && NRY_Shared_Claim_V1::mode() !== 'disabled')
                || !in_array(get_option('permalink_structure'), array('/%postname%/', '/%postname%'), true)
                || rtrim(home_url('/'), '/') !== 'https://na-ryby.eu') {
                self::receipt('preflight_blocked'); return;
            }
            // Private, non-autoloaded record of the verified prior absence.
            if (!NRY_Shared_Claim_V1::claim_snapshot(self::SNAP, array('prior'=>'absent', 'slug'=>self::SLUG,
                'sha256'=>self::SHA, 'at_utc'=>gmdate('c')))) {
                self::receipt('snapshot_failed'); return;
            }
            if (!NRY_Shared_Claim_V1::owns($token)) { self::receipt('writer_lock_lost_hold'); return; }
            $result = wp_insert_post(wp_slash(array('post_type'=>'post', 'post_status'=>'draft',
                'post_name'=>self::SLUG, 'post_title'=>$c['title'],
                'post_content'=>$c['contentHtml'], 'meta_input'=>array(self::MARK=>self::SHA))), true);
            if (is_wp_error($result) || !$result) { self::receipt('draft_creation_failed'); return; }
            $id = (int)$result;
            $snap = get_option(self::SNAP);
            $snap['post_id'] = $id;
            update_option(self::SNAP, $snap, false);
            $stored = get_option(self::SNAP, false);
            if (!is_array($stored) || (int)($stored['post_id'] ?? 0) !== $id) {
                self::receipt('snapshot_readback_failed', $id); return;
            }
            update_post_meta($id, '_yoast_wpseo_title', wp_slash($c['seo']['title']));
            update_post_meta($id, '_yoast_wpseo_metadesc', wp_slash($c['seo']['description']));
            $post = get_post($id);
            if (!$post || $post->post_status !== 'draft' || $post->post_name !== self::SLUG
                || $post->post_title !== $c['title'] || $post->post_content !== $c['contentHtml']
                || get_post_meta($id, self::MARK, true) !== self::SHA
                || get_post_meta($id, '_yoast_wpseo_title', true) !== $c['seo']['title']
                || get_post_meta($id, '_yoast_wpseo_metadesc', true) !== $c['seo']['description']) {
                self::receipt('draft_readback_failed', $id); return;
            }
            if (!NRY_Shared_Claim_V1::owns($token) || (!$shared_writer && NRY_Shared_Claim_V1::mode() !== 'disabled')) { self::receipt('writer_authority_lost_hold', $id); return; }
            $published = wp_update_post(array('ID'=>$id, 'post_status'=>'publish'), true);
            $post = get_post($id);
            if (is_wp_error($published) || !$post || $post->post_status !== 'publish'
                || rtrim(get_permalink($id), '/') !== 'https://na-ryby.eu/' . self::SLUG
                || $post->post_content !== $c['contentHtml']) {
                if (NRY_Shared_Claim_V1::owns($token)) wp_update_post(array('ID'=>$id, 'post_status'=>'draft'), true);
                self::receipt('publication_failed_check_draft', $id); return;
            }
            self::receipt('published_pending_public_readback', $id);
        } catch (\Throwable $e) {
            self::receipt('exception_manual_review', $id);
        } finally {
            self::unlock($token);
        }
    }

    public static function rollback() {
        if (!current_user_can('manage_options') || !current_user_can('publish_posts')) {
            wp_die('Access denied');
        }
        check_admin_referer('nry_navazce_v1_rollback');
        $token = self::lock();
        if (!$token) { wp_die('Writer lock busy'); }
        try {
            $snap = get_option(self::SNAP, false);
            $id = is_array($snap) ? (int)($snap['post_id'] ?? 0) : 0;
            $c = self::candidate();
            $post = $id ? get_post($id) : null;
            if (!$c || !$post || ($snap['sha256'] ?? '') !== self::SHA
                || get_post_meta($id, self::MARK, true) !== self::SHA
                || $post->post_content !== $c['contentHtml'] || $post->post_name !== self::SLUG) {
                self::receipt('rollback_blocked_manual_review', $id); return;
            }
            if (!NRY_Shared_Claim_V1::owns($token) || NRY_Shared_Claim_V1::mode() !== 'disabled') { self::receipt('rollback_authority_lost_hold', $id); return; }
            $result = wp_update_post(array('ID'=>$id, 'post_status'=>'draft'), true);
            self::receipt(!is_wp_error($result) && get_post_status($id) === 'draft'
                ? 'rolled_back_to_draft' : 'rollback_failed', $id);
        } finally {
            self::unlock($token);
            self::redirect();
        }
    }
}
add_action('admin_menu', array('NRY_Navazce_Release_V1', 'menu'));
add_action('rest_api_init', array('NRY_Navazce_Release_V1', 'rest_routes'));
add_action('admin_post_nry_navazce_v1_apply', array('NRY_Navazce_Release_V1', 'apply'));
add_action('admin_post_nry_navazce_v1_rollback', array('NRY_Navazce_Release_V1', 'rollback'));
