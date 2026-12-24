<?php
/**
 * REVIEW ONLY. No hooks, no route registration, no deployment.
 * Proposed private-byte intake for a reviewed exact CREATE on Na-Ryby.
 * Review-only adapter: no real manifest, route registration or publication.
 * A future protected deployment must compile one independently approved manifest.
 * The current source cannot authorize a draft, let alone publish.
 */
if (!defined('ABSPATH')) { exit; }

final class NRY_Private_Create_Reviewed_V1 {
    const SITE = 'https://na-ryby.eu';
    const LOCK = 'nry_gp_auto_lock_v1';
    const MAX_BYTES = 100000;
    const MAX_AGE = 86400;
    const MAX_ENVELOPE_BYTES = 133760; // 100000 raw bytes encoded + bounded JSON whitespace.
    const ROUTE = '/nry-publisher/v1/private-create-v1';
    const ENABLED = 'nry_gp_auto_enabled_v1';

    // Exactly one server-compiled manifest, intentionally invalid/disarmed here.
    // No DB option, environment variable, filter, request field, URL or dynamic loader
    // can supply/override the manifest. A separate protected reviewed delta is required.
    private const MANIFEST = array('enabled'=>false);

    private static function result($status, $id = 0) {
        return array('status'=>$status, 'post_id'=>(int)$id);
    }

    private static function exact_keys($value, $expected) {
        if (!is_array($value)) return false;
        $actual = array_keys($value);
        sort($actual); sort($expected);
        return $actual === $expected;
    }

    private static function manifest_ok($m, $now) {
        return self::exact_keys($m, array('enabled','schema','operation','site','release_id',
                'candidate_sha256','candidate_bytes','slug','author_id','category_id','actor_id',
                'not_before','expires_at'))
            && $m['enabled'] === true && $m['schema'] === 1 && $m['operation'] === 'CREATE'
            && $m['site'] === self::SITE
            && is_string($m['release_id']) && preg_match('/^[a-z0-9][a-z0-9-]{15,63}$/D',$m['release_id'])
            && is_string($m['candidate_sha256']) && preg_match('/^[a-f0-9]{64}$/D',$m['candidate_sha256'])
            && is_int($m['candidate_bytes']) && $m['candidate_bytes'] > 0 && $m['candidate_bytes'] <= self::MAX_BYTES
            && is_string($m['slug']) && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$m['slug'])
            && strlen($m['slug']) <= 160
            && is_int($m['author_id']) && $m['author_id'] > 0
            && is_int($m['category_id']) && $m['category_id'] > 0
            && is_int($m['actor_id']) && $m['actor_id'] > 0
            && is_int($m['not_before']) && is_int($m['expires_at'])
            && $m['not_before'] <= $now && $now < $m['expires_at']
            && $m['expires_at'] > $m['not_before']
            && $m['expires_at'] - $m['not_before'] <= self::MAX_AGE;
    }

    /** Standard native REST authentication must already have been validated by WordPress. */
    private static function permission($m) {
        return is_user_logged_in() && get_current_user_id() === $m['actor_id']
            && current_user_can('manage_options') && current_user_can('publish_posts')
            && ($m['actor_id'] === $m['author_id'] || current_user_can('edit_others_posts'));
    }

    /** No method override, URL/query/file/form params, batch subrequest or alternate route. */
    private static function exact_request($request) {
        if (!($request instanceof WP_REST_Request)) return false;
        $ct=$request->get_header('content-type');
        return is_string($ct)
            && defined('REST_REQUEST') && REST_REQUEST === true
            && ($_SERVER['REQUEST_METHOD']??'') === 'POST'
            && ($_SERVER['REQUEST_URI']??'') === '/wp-json'.self::ROUTE
            && $request->get_method() === 'POST'
            && $request->get_route() === self::ROUTE
            && $request->get_query_params() === array()
            && $request->get_url_params() === array()
            && $request->get_body_params() === array()
            && $request->get_file_params() === array()
            && in_array($request->get_header('x-http-method-override'),array(null,''),true)
            && preg_match('/\Aapplication\/json(?:[ \t]*;[ \t]*charset=utf-8)?\z/i',
                $ct) === 1;
    }

    /** Respect the actual guarded-auto publisher's administrator disable and safety stop. */
    private static function running() {
        return get_option(self::ENABLED,'no') === 'yes';
    }

    // Proposed permission callback only. Nothing here registers a route or hook.
    public static function rest_permission($request) {
        $m=self::MANIFEST;
        try {
            return self::manifest_ok($m,time()) && self::exact_request($request)
                && self::permission($m) && self::running();
        } catch (\Throwable $e) { return false; }
    }

    /**
     * Proposed handler only. No manifest argument; no external selector.
     * The private dispatcher can be exercised via Reflection in a synthetic CLI test,
     * but must never become a callable REST surface or dynamic PHP execution interface.
     */
    public static function handle_request($request) {
        try { return self::dispatch(self::MANIFEST,$request); }
        catch (\Throwable $e) { return self::result('adapter_exception_manual_review'); }
    }

    private static function decode_envelope($body,$manifest) {
        if (!is_string($body) || strlen($body)>self::MAX_ENVELOPE_BYTES) return false;
        // Exact single unescaped JSON key and canonical RFC 4648 base64 string.
        // Tolerate harmless JSON whitespace only; transport must preserve literal base64,
        // never duplicate/unknown fields, escape sequences, URLs or alternate encodings.
        if (preg_match('/\A[ \t\r\n]*\{[ \t\r\n]*"candidate_b64"[ \t\r\n]*:[ \t\r\n]*"([A-Za-z0-9+\/=]+)"[ \t\r\n]*\}[ \t\r\n]*\z/D',$body,$matches)!==1)
            return false;
        $expected=4*(int)ceil($manifest['candidate_bytes']/3);
        if (strlen($matches[1])!==$expected) return false;
        $raw=base64_decode($matches[1],true);
        return is_string($raw) && strlen($raw)===$manifest['candidate_bytes']
            && base64_encode($raw)===$matches[1] ? $raw : false;
    }

    private static function dispatch($manifest,$request) {
        if (!self::manifest_ok($manifest,time())) return self::result('manifest_disarmed_or_invalid');
        if (!self::exact_request($request)) return self::result('request_mismatch');
        if (!self::permission($manifest)) return self::result('permission_denied');
        if (!self::running()) return self::result('publisher_disabled');
        $raw=self::decode_envelope($request->get_body(),$manifest);
        if ($raw===false) return self::result('envelope_invalid');
        return self::apply_reviewed($manifest,$raw);
    }

    private static function decode($raw, $m) {
        // Hash actual private UTF-8 bytes before decoding; no recanonicalization.
        if (!is_string($raw) || strlen($raw) !== $m['candidate_bytes']
            || !hash_equals($m['candidate_sha256'], hash('sha256',$raw))) return false;
        try {
            $c = json_decode($raw,true,32,JSON_THROW_ON_ERROR);
            // Refuse ambiguous duplicate keys / alternate encodings; producer uses this exact compact format.
            if (json_encode($c,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)!==$raw) return false;
        }
        catch (\Throwable $e) { return false; }
        if (!self::exact_keys($c,array('site','release_id','slug','author_id','category_id',
                'title','content_html','seo_title','seo_description'))) return false;
        foreach (array('site','release_id','slug','author_id','category_id') as $k) {
            if ($c[$k] !== $m[$k]) return false;
        }
        foreach (array('title','content_html','seo_title','seo_description') as $k) {
            if (!is_string($c[$k]) || trim($c[$k]) === '' || strpos($c[$k],"\0") !== false) return false;
        }
        if (strlen($c['title'])>500 || strlen($c['seo_title'])>500 || strlen($c['seo_description'])>1500
            || sanitize_text_field($c['title']) !== $c['title']
            || sanitize_text_field($c['seo_title']) !== $c['seo_title']
            || sanitize_text_field($c['seo_description']) !== $c['seo_description']
            || sanitize_title($c['slug']) !== $c['slug']
            || preg_match('/\[(?:\/)?[a-z][a-z0-9_-]*(?:[\s\/\]]|$)|<!--\s*wp:/i',$c['content_html'])
            || wp_kses_post($c['content_html']) !== $c['content_html']) return false;
        return $c;
    }

    private static function option_name($m, $suffix) {
        return 'nry_reviewed_create_v1_' . $suffix . '_' . hash('sha256',$m['release_id']);
    }

    private static function ready($m, $c, $inside_lock = false) {
        $author=get_userdata($m['author_id']);
        $term=term_exists($m['category_id'],'category');
        return self::running() && rtrim(home_url('/'),'/') === self::SITE
            && in_array(get_option('permalink_structure'),array('/%postname%/','/%postname%'),true)
            && defined('WPSEO_VERSION') && $author && (int)$author->ID===$m['author_id']
            && !is_wp_error($term) && is_array($term) && (int)($term['term_id']??0)===$m['category_id']
            && !self::collision($m['slug'],$c['title'])
            && get_option(self::option_name($m,'receipt'),false) === false
            && get_option(self::option_name($m,'snapshot'),false) === false
            && ($inside_lock || get_option(self::LOCK,false) === false);
    }

    /** Conservative site-wide collision query across all statuses/types, incl. trash suffixes. */
    private static function collision($slug,$title,$exclude=0) {
        global $wpdb;
        if (!isset($wpdb->posts) || !is_object($wpdb)) return true;
        $query = $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE ID <> %d AND (post_name = %s OR post_name = %s OR post_name LIKE %s OR post_title = %s) LIMIT 1",
            $exclude, $slug, $slug.'__trashed', $wpdb->esc_like($slug.'-').'%', $title);
        if (!is_string($query)) return true;
        $id = $wpdb->get_var($query);
        return !empty($wpdb->last_error) || $id !== null;
    }

    private static function owns_lock($token) {
        $held=get_option(self::LOCK,false);
        return is_array($held) && ($held['token']??'')===$token
            && is_int($held['expires']??null) && $held['expires']>time();
    }

    private static function same_post($id,$m,$c,$status) {
        $p=get_post($id);
        if (!$p || (int)$p->ID!==$id || $p->post_type!=='post' || $p->post_status!==$status
            || $p->post_name!==$m['slug'] || (int)$p->post_author!==$m['author_id']
            || $p->post_title!==$c['title'] || $p->post_content!==$c['content_html']) return false;
        $cats=wp_get_post_categories($id);
        return !is_wp_error($cats) && count($cats)===1 && (int)$cats[0]===$m['category_id']
            && get_post_meta($id,'_nry_reviewed_create_digest_v1',true)===$m['candidate_sha256']
            && get_post_meta($id,'_yoast_wpseo_title',true)===$c['seo_title']
            && get_post_meta($id,'_yoast_wpseo_metadesc',true)===$c['seo_description'];
    }

    private static function save_receipt($m,$status,$id=0) {
        $r=array('status'=>$status,'post_id'=>(int)$id,'release_id'=>$m['release_id'],
            'candidate_sha256'=>$m['candidate_sha256'],'at_utc'=>gmdate('c'));
        try {
            update_option(self::option_name($m,'receipt'),$r,false);
            if (get_option(self::option_name($m,'receipt'),false) === $r)
                return self::result($status,$id);
        } catch (\Throwable $e) { /* Sanitized failure, no error/HTML response. */ }
        return self::result('receipt_persistence_failed_manual_review',$id);
    }

    /**
     * Proposed callable body: expected manifest is server-side only, raw body
     * is the private exact reviewed JSON bytes. Nothing auto-executes here.
     * Return sanitized state, never article content or credentials.
     */
    private static function apply_reviewed($manifest,$raw) {
        $now=time();
        if (!self::manifest_ok($manifest,$now)) return self::result('manifest_disarmed_or_invalid');
        $m=$manifest;
        if (!self::permission($m)) return self::result('permission_denied');
        if (!self::running()) return self::result('publisher_disabled');
        $c=self::decode($raw,$m);
        if (!$c) return self::result('candidate_mismatch_or_unsafe');
        if (get_option(self::option_name($m,'receipt'),false)!==false
            || get_option(self::option_name($m,'snapshot'),false)!==false) {
            return self::result('one_use_already_consumed');
        }
        if (!self::ready($m,$c)) return self::result('preflight_blocked');
        $token=wp_generate_uuid4();
        if (!add_option(self::LOCK,array('token'=>$token,'expires'=>time()+600),'','no'))
            return self::result('writer_lock_busy');
        $id=0;
        try {
            // Revalidate immediately after the shared atomic lock; never steal a stale lock.
            if (!self::manifest_ok($m,time()) || !self::permission($m)
                || !self::owns_lock($token) || !self::ready($m,$c,true))
                return self::result('preflight_blocked_under_lock');
            // Persist immutable prior absence before ANY wp_insert_post.
            $snap=array('prior'=>'absent','observation'=>'shared_lock_check_not_global_cas',
                'slug'=>$m['slug'],'candidate_sha256'=>$m['candidate_sha256'],
                'release_id'=>$m['release_id'],'at_utc'=>gmdate('c'));
            $sn=self::option_name($m,'snapshot');
            if (!add_option($sn,$snap,'','no') || get_option($sn,false)!==$snap)
                return self::result('snapshot_persistence_failed');
            // Recheck authority/stop/lock and apparent prior absence after the
            // snapshot, immediately before the only permitted synthetic write.
            if (!self::manifest_ok($m,time()) || !self::permission($m) || !self::running()
                || !self::owns_lock($token) || self::collision($m['slug'],$c['title']))
                return self::save_receipt($m,'snapshot_then_preflight_blocked_hold');
            $created=wp_insert_post(wp_slash(array('post_type'=>'post','post_status'=>'draft',
                'post_name'=>$m['slug'],'post_title'=>$c['title'],'post_content'=>$c['content_html'],
                'post_author'=>$m['author_id'],'post_category'=>array($m['category_id']),
                'meta_input'=>array('_nry_reviewed_create_digest_v1'=>$m['candidate_sha256'],
                    '_yoast_wpseo_title'=>$c['seo_title'],'_yoast_wpseo_metadesc'=>$c['seo_description']))),true);
            if (is_wp_error($created) || !is_int($created) || $created<=0)
                return self::save_receipt($m,'draft_creation_ambiguous_manual_review');
            $id=$created;
            // Do not edit the absence snapshot; store the exact draft id in a separate durable receipt.
            $draft=self::save_receipt($m,'draft_created_pending_verification',$id);
            if ($draft['status']!=='draft_created_pending_verification') return $draft;
            if (!self::same_post($id,$m,$c,'draft') || !self::manifest_ok($m,time())
                || !self::permission($m) || !self::running() || !self::owns_lock($token)
                || self::collision($m['slug'],$c['title'],$id))
                return self::save_receipt($m,'draft_readback_or_authority_failed_hold',$id);
            // Ordinary WordPress editors/cron do not demonstrably honor this
            // shared publisher lock. Readback is not atomic compare-and-swap.
            // There is deliberately NO status promotion, automatic rollback,
            // deletion or second post write until real independent CAS proof.
            return self::save_receipt($m,'draft_verified_publish_hold_cas_unproven',$id);
        } catch (\Throwable $e) {
            return self::save_receipt($m,'exception_manual_review',$id);
        } finally {
            $held=get_option(self::LOCK,false);
            if (is_array($held) && ($held['token']??'')===$token) delete_option(self::LOCK);
        }
    }
}
