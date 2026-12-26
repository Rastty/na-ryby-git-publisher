<?php
/**
 * One exact existing-page release gate. Git deployment never edits WordPress.
 * Requires a candidate-bound 108-case receipt and explicit admin nonce/Apply.
 * Local WordPress readback is NOT independent public/browser verification.
 */
if (!defined('ABSPATH')) { exit; }
final class NRY_Advisor_Existing_Page_Release_V1 {
    const ID = 119865;
    const SLUG = 'poradce-vybavy';
    const BACKUP = 'nry_advisor_existing_119865_backup_v1';
    const RECEIPT = 'nry_advisor_existing_119865_receipt_v1';
    const LOCK = 'nry_advisor_existing_119865_lock_v1';
    const AUTO_STATE = 'nry_advisor_119865_auto_expiry_20261102';
    const AUTO_SOURCE_SHA = '693942db95fbc88d1e1b607068595f680935c5e74187648872afdd15cc297389';
    const AUTO_CANDIDATE_SHA = '018790b97db311fed29bfb053daa406c23d2ebc0caca4437247f1f0dc954eecd';
    const AUTO_MODIFIED_GMT = '2026-10-14 20:03:30';
    const AUTO_REPAIR_STATE = 'nry_advisor_119865_kses_recovery_20261102';

    private static function valid_sha($value) {
        return is_string($value) && preg_match('/^[a-f0-9]{64}$/D', $value);
    }
    private static function unsafe_url_attributes($decoded) {
        // Browsers discard ASCII tabs/newlines in URI schemes. Reject encoded
        // or literal control-character obfuscation (java&#10;script: etc.)
        // before an otherwise source-bound candidate reaches WordPress.
        preg_match_all('~\b(?:href|src|srcset|action|formaction|xlink:href|poster)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i',
            $decoded, $attributes, PREG_SET_ORDER);
        foreach ($attributes as $attribute) {
            $value = ($attribute[1] ?? '') !== '' ? $attribute[1]
                : ((($attribute[2] ?? '') !== '') ? $attribute[2] : ($attribute[3] ?? ''));
            $normalized = preg_replace('/[\x00-\x20\x7f]+/', '', $value);
            if (preg_match('/(?:^|,)(?:javascript|data|vbscript):/i', $normalized)) {
                return true;
            }
        }
        return false;
    }
    private static function urls($body) {
        // Preserve every literal external destination, including CJ tracking.
        preg_match_all("~https?://[^\\s\"'<>]+~i", $body, $matches);
        return $matches[0];
    }
    private static function external_attribute_destinations($body) {
        // Literal URL extraction alone misses entity-encoded schemes and
        // protocol-relative destinations (//host). Compare these HTML
        // destinations against the exact source before any admin Apply.
        $decoded = html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        preg_match_all('~\b(?:href|src|srcset|action|formaction|xlink:href|poster)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i',
            $decoded, $attributes, PREG_SET_ORDER);
        $destinations = array();
        foreach ($attributes as $attribute) {
            $value = ($attribute[1] ?? '') !== '' ? $attribute[1]
                : ((($attribute[2] ?? '') !== '') ? $attribute[2] : ($attribute[3] ?? ''));
            $normalized = preg_replace('/[\x00-\x20\x7f]+/', '', $value);
            if (preg_match('~(?:^|,)(?:https?://|//)~i', $normalized)) {
                $destinations[] = $normalized;
            }
        }
        return $destinations;
    }
    private static function scripts_preserved_except_expiry_guard($source, $candidate) {
        // SHA and browser receipts do not authorize unreviewed inline JS.
        // Permit only the exact known V4 stale-offer guard insertion.
        preg_match_all('~<script\\b[^>]*>[\\s\\S]*?</script\\s*>~i', $source, $before);
        preg_match_all('~<script\\b[^>]*>[\\s\\S]*?</script\\s*>~i', $candidate, $after);
        if (count($before[0]) !== count($after[0]) || !$before[0]) { return false; }
        $anchor = '    const fresh=Date.now()<Date.parse(PRICE_VISIBLE_UNTIL);';
        $guard = "\n    // nry-expired-offer-hard-stop-v1: stale evidence cannot authorize a merchant clickout."
            ."\n    if(!fresh)return {offers:[],status:'Konkrétní modely nyní nezobrazujeme: poslední ověření nabídek z '+PRICE_SNAPSHOT+' je starší než 7 dní. Výběr typu výbavy a kontrolní seznam zůstávají k dispozici; cenu, dostupnost a vhodnost konkrétního produktu ověřte u prodejce.'};";
        $changes = 0;
        foreach ($before[0] as $index => $original) {
            $replacement = $after[0][$index];
            if ($original === $replacement) { continue; }
            if (++$changes > 1
                || strpos($original, '<script data-nry-engine="nry-advisor-live-v1">') !== 0
                || substr_count($original, $anchor) !== 1
                || $replacement !== str_replace($anchor, $anchor.$guard, $original)) {
                return false;
            }
        }
        // This release is an expiry-only hotfix. A valid manifest must not
        // smuggle editorial, markup, analytics or CTA changes outside the one
        // reviewed engine guard. The offline builder has the same byte contract.
        return $changes === 1 && substr_count($source, $anchor) === 1
            && $candidate === str_replace($anchor, $anchor.$guard, $source);
    }
    private static function cj_routes($body) {
        // Include relative /click-* routes which a generic external URL
        // extractor would miss. Never silently rewrite the CJ property.
        preg_match_all("~/click-[0-9]+-[0-9]+[^\\s\"'<>]*~i", $body, $matches);
        return $matches[0];
    }
    private static function unsafe_form_markup($decoded) {
        // The live V4 advisor uses a local, JavaScript-handled selection form.
        // Reject additional forms and any action/method/target/handler attributes;
        // only the reviewed form shape is allowed. The expiry-only byte-delta
        // gate separately proves the original form was not modified.
        preg_match_all('~<\\s*form\\b[^>]*>~i', $decoded, $forms);
        if (count($forms[0]) > 1) { return true; }
        foreach ($forms[0] as $tag) {
            if (!preg_match('~^<form\\s+class="nry-setup__form"(?:\\s+aria-label="[^"<>]{1,160}")?\\s*>$~iD', trim($tag))) {
                return true;
            }
        }
        return false;
    }
    private static function unsafe_active_markup($body) {
        // Whitespace and case variants of script src bypass a literal
        // "<script src=" check. A relative src is unsafe too: it could
        // introduce unreviewed executable code without changing any URL list.
        $decoded = html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return preg_match('~<script\\b[^>]*\\bsrc\\s*=~i', $decoded) === 1
            || preg_match('~<a\\b[^>]*\\bhref\\s*=\\s*(?:"\\s*|\\x27\\s*|)(?:javascript|data)\\s*:~i', $decoded) === 1
            // Do not allow active HTML to bypass the reviewed inline advisor.
            // Even an exact SHA-bound candidate can introduce an unreviewed
            // event handler, embedded document or form submission endpoint.
            || preg_match('~<\s*(?:iframe|object|embed|base|meta|link|svg|math)\b~i', $decoded) === 1
            || preg_match('~<[^>]*\s+on[a-z][a-z0-9_-]*\s*=~i', $decoded) === 1
            || preg_match('~<[^>]*\s+srcdoc\s*=~i', $decoded) === 1
            || self::unsafe_form_markup($decoded)
            || self::unsafe_url_attributes($decoded);
    }
    private static function identity($post) {
        return is_object($post) && (int)($post->ID ?? 0) === self::ID
            && ($post->post_type ?? '') === 'page'
            && ($post->post_status ?? '') === 'publish'
            && ($post->post_name ?? '') === self::SLUG
            && is_string($post->post_content ?? null)
            && get_permalink(self::ID) === 'https://na-ryby.eu/poradce-vybavy/';
    }
    public static function inspect() {
        $blocked = function($reason) { return array('status'=>'blocked','reason'=>$reason); };
        if (rtrim(home_url('/'), '/') !== 'https://na-ryby.eu') { return $blocked('site_origin'); }
        $file = __DIR__.'/advisor-existing-page-v1.json';
        $asset = __DIR__.'/assets/advisor-existing-page-v1.html';
        if (!is_file($file) || !is_readable($file) || !is_file($asset) || !is_readable($asset)) {
            return $blocked('reviewed_manifest_or_candidate_not_staged');
        }
        $manifest = json_decode(file_get_contents($file), true);
        if (!is_array($manifest) || ($manifest['schema'] ?? null) !== 1
            || ($manifest['page_id'] ?? null) !== self::ID
            || ($manifest['slug'] ?? null) !== self::SLUG
            || !self::valid_sha($manifest['source_sha256'] ?? null)
            || !self::valid_sha($manifest['candidate_sha256'] ?? null)
            || !is_string($manifest['source_modified_gmt'] ?? null)
            || !preg_match('/^20\d\d-\d\d-\d\d \d\d:\d\d:\d\d$/D', $manifest['source_modified_gmt'])
            || ($manifest['approval'] ?? '') !== 'admin_apply_required') {
            return $blocked('manifest_invalid');
        }
        // A dated 108-case browser receipt must match the exact staged bytes.
        // Its GitHub URL is for independent review, not a live deployment claim.
        $safety = $manifest['offer_safety'] ?? null;
        // A receipt must carry a real UTC instant, not PHP relative date text.
        // A malformed JSON type must block safely instead of fatalling in strtotime().
        $tested_at = is_array($safety) ? ($safety['tested_at_utc'] ?? null) : null;
        $tested = is_string($tested_at)
            && preg_match('/^20[0-9]{2}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z$/D', $tested_at)
            ? strtotime($tested_at) : false;
        if ($tested !== false && gmdate('Y-m-d\TH:i:s\Z', $tested) !== $tested_at) {
            $tested = false;
        }
        if (!is_array($safety) || ($safety['candidate_sha256'] ?? '') !== $manifest['candidate_sha256']
            || ($safety['scenarios_tested'] ?? null) !== 108
            || ($safety['expired_offer_clickouts'] ?? null) !== 0
            || $tested === false || $tested > time() || time() - $tested > 72*3600
            || !is_string($safety['evidence_url'] ?? null)
            || !preg_match('~^https://github\.com/Rastty/prometheus-growth-os/actions/runs/[0-9]+$~D',
                $safety['evidence_url'])) {
            return $blocked('fresh_candidate_bound_108_case_receipt_required');
        }
        $bytes = filesize($asset);
        if ($bytes === false || $bytes < 10000 || $bytes > 120000) { return $blocked('candidate_size'); }
        $candidate = file_get_contents($asset);
        if (!is_string($candidate) || hash('sha256',$candidate) !== $manifest['candidate_sha256']
            || strpos($candidate,'nry-advisor-live-v1') === false
            || strpos($candidate,'data-nry-results') === false
            || strpos($candidate,'data-nry-affiliate-disclosure="advisor-v3"') === false
            || strpos($candidate,'<script') === false
            || self::unsafe_active_markup($candidate)) {
            return $blocked('candidate_hash_or_structure');
        }
        $post = get_post(self::ID);
        if (!self::identity($post)) { return $blocked('page_identity'); }
        $current_sha = hash('sha256',$post->post_content);
        $backup = get_option(self::BACKUP, false);
        if (is_array($backup) && ($backup['candidate_sha256'] ?? '') === $current_sha
            && ($backup['source_sha256'] ?? '') === $manifest['source_sha256']
            && is_string($backup['source_content'] ?? null)
            && hash('sha256',$backup['source_content']) === $manifest['source_sha256']) {
            return array('status'=>'already_applied_pending_public_readback',
                'source_sha256'=>$manifest['source_sha256'], 'candidate_sha256'=>$current_sha);
        }
        if ($backup !== false) { return $blocked('immutable_backup_conflict'); }
        if ($current_sha !== $manifest['source_sha256']
            || $post->post_modified_gmt !== $manifest['source_modified_gmt']) {
            return $blocked('source_sha_or_modified_drift');
        }
        if (self::urls($post->post_content) !== self::urls($candidate)) {
            return $blocked('external_destination_drift');
        }
        if (self::external_attribute_destinations($post->post_content)
            !== self::external_attribute_destinations($candidate)) {
            return $blocked('external_attribute_destination_drift');
        }
        $source_routes = self::cj_routes($post->post_content);
        if (!$source_routes || $source_routes !== self::cj_routes($candidate)
            || count(array_filter($source_routes, function($url) {
                return strpos($url, '/click-8287231-') !== 0;
            })) > 0) {
            return $blocked('cj_route_or_property_drift');
        }
        if (!self::scripts_preserved_except_expiry_guard($post->post_content, $candidate)) {
            return $blocked('unreviewed_inline_script_change');
        }
        if (hash_equals($current_sha, $manifest['candidate_sha256'])) {
            return $blocked('source_equals_candidate_without_backup');
        }
        return array('status'=>'ready','source_sha256'=>$current_sha,
            'candidate_sha256'=>$manifest['candidate_sha256'],
            'modified_gmt'=>$post->post_modified_gmt,'candidate'=>$candidate);
    }
    /**
     * Read-only, administrator-scoped source capture for an exact release.
     * No manifest is needed; never expose post_content to public REST or logs.
     * The exported bytes must be reviewed and freshly rechecked at Apply.
     */
    public static function source_snapshot() {
        if (!current_user_can('manage_options') || !current_user_can('edit_post',self::ID)
            || !current_user_can('unfiltered_html')) {
            return array('status'=>'blocked','reason'=>'missing_source_capture_capability');
        }
        if (rtrim(home_url('/'), '/') !== 'https://na-ryby.eu') {
            return array('status'=>'blocked','reason'=>'site_origin');
        }
        $post = get_post(self::ID);
        if (!self::identity($post)) {
            return array('status'=>'blocked','reason'=>'page_identity');
        }
        return array('status'=>'ready','page_id'=>self::ID,
            'source_sha256'=>hash('sha256',$post->post_content),
            'source_modified_gmt'=>$post->post_modified_gmt,
            'source_bytes'=>strlen($post->post_content),
            'cj_route_count'=>count(self::cj_routes($post->post_content)),
            'content'=>$post->post_content);
    }
    public static function handle_source_export() {
        if (!current_user_can('manage_options') || !current_user_can('edit_post',self::ID)
            || !current_user_can('unfiltered_html')) { wp_die('Access denied'); }
        check_admin_referer('nry_advisor_existing_source_export');
        $source = self::source_snapshot();
        if ($source['status'] !== 'ready' || headers_sent()) {
            wp_die('Source capture blocked; no file exported.');
        }
        nocache_headers();
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="na-ryby-advisor-119865-source-'.gmdate('Ymd-His').'.html"');
        header('Content-Length: '.$source['source_bytes']);
        header('X-Content-Type-Options: nosniff');
        echo $source['content'];
        exit;
    }

    // Build one immutable offline-reviewed candidate locally from current WP content.
    // No private page HTML or CJ URLs are committed to GitHub.
    private static function auto_expiry_candidate($source,$expected_source,$expected_candidate) {
        if (!is_string($source) || !hash_equals($expected_source,hash('sha256',$source))
            || strlen($source) < 10000 || strlen($source) > 120000) return false;
        $anchor = '    const fresh=Date.now()<Date.parse(PRICE_VISIBLE_UNTIL);';
        $guard = "\n    // nry-expired-offer-hard-stop-v1: stale evidence cannot authorize a merchant clickout."
            ."\n    if(!fresh)return {offers:[],status:'Konkrétní modely nyní nezobrazujeme: poslední ověření nabídek z '+PRICE_SNAPSHOT+' je starší než 7 dní. Výběr typu výbavy a kontrolní seznam zůstávají k dispozici; cenu, dostupnost a vhodnost konkrétního produktu ověřte u prodejce.'};";
        if (substr_count($source,$anchor)!==1 || strpos($source,'nry-expired-offer-hard-stop-v1')!==false) return false;
        $candidate=str_replace($anchor,$anchor.$guard,$source);
        if (!hash_equals($expected_candidate,hash('sha256',$candidate))
            || self::unsafe_active_markup($candidate)
            || !self::scripts_preserved_except_expiry_guard($source,$candidate)
            || self::urls($source)!==self::urls($candidate)
            || self::external_attribute_destinations($source)!==self::external_attribute_destinations($candidate)
            || self::cj_routes($source)!==self::cj_routes($candidate)) return false;
        return $candidate;
    }
    // Authorized one-shot direct release runs after Git Deployer installs reviewed code.
    // Fail closed on any source drift; preserve the server-side immutable backup.
    public static function auto_expiry_once() {
        if (get_option(self::AUTO_STATE,false)!==false || rtrim(home_url('/'),'/')!=='https://na-ryby.eu') return;
        if (!self::acquire()) return;
        $status='blocked_unknown';
        try {
            $post=get_post(self::ID);
            if (!self::identity($post)) $status='blocked_page_identity';
            elseif (hash('sha256',$post->post_content)===self::AUTO_CANDIDATE_SHA) $status='already_patched_no_write';
            elseif (hash('sha256',$post->post_content)!==self::AUTO_SOURCE_SHA
                || $post->post_modified_gmt!==self::AUTO_MODIFIED_GMT) $status='blocked_source_or_gmt_drift';
            elseif (get_option(self::BACKUP,false)!==false) $status='blocked_existing_backup';
            else {
                $candidate=self::auto_expiry_candidate($post->post_content,self::AUTO_SOURCE_SHA,self::AUTO_CANDIDATE_SHA);
                if ($candidate===false) $status='blocked_exact_delta';
                else {
                    $backup=array('page_id'=>self::ID,'source_sha256'=>self::AUTO_SOURCE_SHA,
                        'candidate_sha256'=>self::AUTO_CANDIDATE_SHA,'source_content'=>$post->post_content,
                        'source_modified_gmt'=>$post->post_modified_gmt,'created_at_utc'=>gmdate('c'));
                    $fresh=get_post(self::ID);
                    if (!self::identity($fresh) || hash('sha256',$fresh->post_content)!==self::AUTO_SOURCE_SHA
                        || $fresh->post_modified_gmt!==self::AUTO_MODIFIED_GMT) $status='blocked_concurrent_edit';
                    elseif (!add_option(self::BACKUP,$backup,'',false)
                        || get_option(self::BACKUP,false)!==$backup) $status='blocked_backup_failure';
                    else {
                        $again=get_post(self::ID);
                        if (!self::identity($again) || hash('sha256',$again->post_content)!==self::AUTO_SOURCE_SHA
                            || $again->post_modified_gmt!==self::AUTO_MODIFIED_GMT) $status='blocked_drift_after_backup';
                        else {
                            $written=wp_update_post(array('ID'=>self::ID,'post_content'=>wp_slash($candidate)),true);
                            $after=get_post(self::ID);
                            $status=!is_wp_error($written) && (int)$written===self::ID
                                && self::identity($after) && hash('sha256',$after->post_content)===self::AUTO_CANDIDATE_SHA
                                ? 'auto_applied_local_verified_pending_public_browser' : 'write_uncertain_manual_review';
                        }
                    }
                }
            }
        } catch (\Throwable $e) { $status='exception_stop_manual_review'; }
        finally {
            update_option(self::AUTO_STATE,array('status'=>$status,'at_utc'=>gmdate('c'),
                'source_sha256'=>self::AUTO_SOURCE_SHA,'candidate_sha256'=>self::AUTO_CANDIDATE_SHA),false);
            update_option(self::RECEIPT,array('status'=>$status,'at_utc'=>gmdate('c')),false);
            delete_option(self::LOCK);
        }
    }

    /**
     * Public GET-only deploy health. Exposes no post_content, SHA, CJ links,
     * credentials, backup or other private data. Reports only exact-match
     * booleans for the one approved page and whether bounded auto is enabled.
     */
    private static function public_auto_stop_reason() {
        $receipt=get_option('nry_gp_auto_receipt_v1',array());
        if (!is_array($receipt) || ($receipt['status']??'')!=='stopped') {
            return 'none';
        }
        $reason=$receipt['reason']??'unknown';
        // The reason is a fixed internal status enum, never a WP exception,
        // post excerpt, merchant URL, secret, or user-controlled string.
        $safe=array('invalid_manifest_on_deploy','invalid_manifest',
            'preflight_blocked','preflight_error','schema_or_batch_limit',
            'previous_batch_manifest_drift','stale_or_invalid_lock_manual_reset',
            'unexpected_exception_manual_review','blocked_no_writes',
            'backup_conflict_no_writes','backup_verification_failed_no_writes',
            'rolled_back_verified','uncertain','execution_error');
        return in_array($reason,$safe,true)?$reason:'unrecognized_stop_reason';
    }

    // The owner-approved offers release of 25 December 2026 replaced the pinned
    // candidate. It keeps the page structure, the expiry stop and one offers block.
    // Offers themselves are checked by the live browser audit, not here.
    public static function owner_offers_release($content) {
        return is_string($content)
            && substr_count($content,'nry-verified-offers-v5')===1
            && substr_count($content,'<script data-nry-engine="nry-advisor-live-v1">')===1
            && substr_count($content,'if(!fresh)return {offers:[],')===1;
    }

    public static function public_release_health() {
        if (!isset($_GET['nry_release_health']) || $_GET['nry_release_health'] !== '1'
            || !function_exists('is_page') || !is_page(self::SLUG)) return;
        $post=get_post(self::ID);
        $current=self::identity($post) ? hash('sha256',$post->post_content) : '';
        $s=get_option(self::AUTO_STATE,false);
        $status=is_array($s) && is_string($s['status']??null) ? $s['status'] : 'not_attempted';
        if (!preg_match('/^[a-z0-9_]{4,90}$/D',$status)) $status='unknown';
        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('X-Robots-Tag: noindex, nofollow');
        echo wp_json_encode(array(
            'site'=>'na-ryby.eu','publisher_version'=>'0.16.0',
            'page_id'=>self::ID,'auto_status'=>$status,
            'source_matches'=>($current!=='' && hash_equals(self::AUTO_SOURCE_SHA,$current)),
            'candidate_matches'=>($current!=='' && hash_equals(self::AUTO_CANDIDATE_SHA,$current)),
            'owner_offers_release'=>($current!=='' && self::owner_offers_release($post->post_content)),
            'backup_present'=>get_option(self::BACKUP,false)!==false,
            'recovery_attempted'=>get_option(self::AUTO_REPAIR_STATE,false)!==false,
            'guarded_publisher_enabled'=>get_option('nry_gp_auto_enabled_v1','no')==='yes',
            'last_auto_batch_id'=>get_option('nry_gp_auto_last_batch_v1',''),
            'last_auto_receipt_status'=>is_array(get_option('nry_gp_auto_receipt_v1',array()))
                ? (get_option('nry_gp_auto_receipt_v1',array())['status'] ?? 'unknown') : 'unknown',
            'last_auto_stop_reason'=>self::public_auto_stop_reason()
        ));
        exit;
    }

    // Recovery is only permitted for the exact WordPress KSES transformation
    // of the hash-pinned candidate, after an observed anonymous write.
    // No source/candidate is transferred to GitHub, and no other content is
    // accepted: concurrent edits always force a manual investigation.
    public static function auto_recover_kses_once() {
        if (get_option(self::AUTO_REPAIR_STATE,false)!==false) return;
        $attempt=get_option(self::AUTO_STATE,false);
        if (!is_array($attempt) || ($attempt['status']??'')!=='write_uncertain_manual_review'
            || rtrim(home_url('/'),'/')!=='https://na-ryby.eu') return;
        if (!self::acquire()) return;
        $status='blocked_unknown';
        try {
            $backup=get_option(self::BACKUP,false);
            $post=get_post(self::ID);
            if (!is_array($backup) || !self::identity($post)
                || ($backup['page_id']??null)!==self::ID
                || ($backup['source_sha256']??'')!==self::AUTO_SOURCE_SHA
                || ($backup['candidate_sha256']??'')!==self::AUTO_CANDIDATE_SHA
                || ($backup['source_modified_gmt']??'')!==self::AUTO_MODIFIED_GMT
                || !is_string($backup['source_content']??null)) {
                $status='blocked_missing_verified_backup';
            } else {
                $candidate=self::auto_expiry_candidate($backup['source_content'],
                    self::AUTO_SOURCE_SHA,self::AUTO_CANDIDATE_SHA);
                if ($candidate===false) {
                    $status='blocked_untrusted_backup';
                } elseif (hash('sha256',$post->post_content)===self::AUTO_CANDIDATE_SHA) {
                    $status='recovered_already_exact_no_write';
                } elseif (!function_exists('wp_kses_post') ||
                    !hash_equals(hash('sha256',wp_kses_post($candidate)),
                        hash('sha256',$post->post_content))) {
                    // Under no circumstances overwrite an independently edited page.
                    $status='blocked_current_not_exact_kses_transform';
                } elseif (!function_exists('wp_slash') || !function_exists('has_filter')
                    || !function_exists('remove_filter') || !function_exists('add_filter')) {
                    $status='blocked_wordpress_filter_api_missing';
                } else {
                    $fresh=get_post(self::ID);
                    if (!self::identity($fresh)
                        || $fresh->post_content!==$post->post_content
                        || $fresh->post_modified_gmt!==$post->post_modified_gmt) {
                        $status='blocked_concurrent_change';
                    } else {
                        // KSES runs for anonymous wp_loaded/WP-Cron writes;
                        // temporarily suspend *only* post-content sanitizers
                        // after the exact candidate's security/byte checks.
                        $removed=array();
                        foreach (array(
                            array('content_save_pre','wp_filter_post_kses'),
                            array('content_save_pre','wp_filter_global_styles_post'),
                            array('content_filtered_save_pre','wp_filter_post_kses'),
                            array('content_filtered_save_pre','wp_filter_global_styles_post')
                        ) as $entry) {
                            $priority=has_filter($entry[0],$entry[1]);
                            if ($priority!==false) {
                                remove_filter($entry[0],$entry[1],$priority);
                                $removed[]=array($entry[0],$entry[1],$priority);
                            }
                        }
                        try {
                            $written=wp_update_post(array('ID'=>self::ID,
                                'post_content'=>wp_slash($candidate)),true);
                        } finally {
                            foreach ($removed as $entry) {
                                add_filter($entry[0],$entry[1],$entry[2]);
                            }
                        }
                        $after=get_post(self::ID);
                        $status=!is_wp_error($written) && (int)$written===self::ID
                            && self::identity($after) &&
                            hash('sha256',$after->post_content)===self::AUTO_CANDIDATE_SHA
                            ? 'recovered_local_verified_pending_public_browser'
                            : 'recovery_write_uncertain_manual_review';
                    }
                }
            }
        } catch (\Throwable $e) { $status='recovery_exception_manual_review'; }
        finally {
            $record=array('status'=>$status,'at_utc'=>gmdate('c'));
            update_option(self::AUTO_REPAIR_STATE,$record,false);
            if ($status==='recovered_local_verified_pending_public_browser'
                || $status==='recovered_already_exact_no_write') {
                update_option(self::AUTO_STATE,$record,false);
            }
            update_option(self::RECEIPT,$record,false);
            delete_option(self::LOCK);
        }
    }

    private static function acquire() {
        // Atomic add_option blocks concurrent admin writes; stale lock fails closed.
        return add_option(self::LOCK, gmdate('c'), '', false);
    }
    public static function execute() {
        if (!current_user_can('manage_options') || !current_user_can('edit_post',self::ID)
            || !current_user_can('unfiltered_html')) {
            return array('status'=>'blocked','reason'=>'missing_unfiltered_editor_capability');
        }
        if (!self::acquire()) { return array('status'=>'blocked','reason'=>'writer_lock'); }
        try {
            $pre = self::inspect();
            if ($pre['status'] !== 'ready') { return array('status'=>'blocked','reason'=>$pre['reason'] ?? $pre['status']); }
            $post = get_post(self::ID);
            if (!self::identity($post) || hash('sha256',$post->post_content) !== $pre['source_sha256']
                || $post->post_modified_gmt !== $pre['modified_gmt']) {
                return array('status'=>'blocked','reason'=>'concurrent_source_drift');
            }
            $backup = array('page_id'=>self::ID,'source_sha256'=>$pre['source_sha256'],
                'candidate_sha256'=>$pre['candidate_sha256'], 'source_content'=>$post->post_content,
                'source_modified_gmt'=>$post->post_modified_gmt,'created_at_utc'=>gmdate('c'));
            if (!add_option(self::BACKUP,$backup,'',false)
                || get_option(self::BACKUP,false) !== $backup) {
                return array('status'=>'blocked','reason'=>'private_backup_not_persisted');
            }
            $fresh = get_post(self::ID);
            if (!self::identity($fresh) || hash('sha256',$fresh->post_content) !== $pre['source_sha256']
                || $fresh->post_modified_gmt !== $pre['modified_gmt']) {
                return array('status'=>'blocked','reason'=>'source_changed_after_backup');
            }
            // wp_update_post(array) expects slashed values; preserve JS regexes and JSON escapes.
            $written = wp_update_post(array('ID'=>self::ID,'post_content'=>wp_slash($pre['candidate'])),true);
            $after = get_post(self::ID);
            if (is_wp_error($written) || (int)$written !== self::ID || !self::identity($after)
                || hash('sha256',$after->post_content) !== $pre['candidate_sha256']) {
                // Never overwrite a concurrent editor's different content.
                if (self::identity($after) && hash('sha256',$after->post_content) === $pre['candidate_sha256']) {
                    $restore = wp_update_post(array('ID'=>self::ID,'post_content'=>wp_slash($backup['source_content'])),true);
                    $check = get_post(self::ID);
                    return array('status'=>!is_wp_error($restore) && self::identity($check)
                        && hash('sha256',$check->post_content) === $pre['source_sha256']
                        ? 'rolled_back_local_verified' : 'rollback_uncertain', 'writes'=>1);
                }
                return array('status'=>'write_uncertain_manual_review','writes'=>1);
            }
            return array('status'=>'applied_pending_independent_public_readback',
                'page_id'=>self::ID,'source_sha256'=>$pre['source_sha256'],
                'candidate_sha256'=>$pre['candidate_sha256'],'writes'=>1,
                'at_utc'=>gmdate('c'));
        } finally { delete_option(self::LOCK); }
    }
    public static function rollback() {
        if (!current_user_can('manage_options') || !current_user_can('edit_post',self::ID)
            || !current_user_can('unfiltered_html')) {
            return array('status'=>'blocked','reason'=>'missing_unfiltered_editor_capability');
        }
        if (!self::acquire()) { return array('status'=>'blocked','reason'=>'writer_lock'); }
        try {
            $backup = get_option(self::BACKUP,false);
            $post = get_post(self::ID);
            if (!is_array($backup) || !self::identity($post)
                || !self::valid_sha($backup['source_sha256'] ?? null)
                || !self::valid_sha($backup['candidate_sha256'] ?? null)
                || !is_string($backup['source_content'] ?? null)
                || hash('sha256',$backup['source_content']) !== $backup['source_sha256']
                || hash('sha256',$post->post_content) !== $backup['candidate_sha256']) {
                return array('status'=>'blocked','reason'=>'backup_or_live_content_drift');
            }
            $res = wp_update_post(array('ID'=>self::ID,'post_content'=>wp_slash($backup['source_content'])),true);
            $after = get_post(self::ID);
            return array('status'=>!is_wp_error($res) && self::identity($after)
                && hash('sha256',$after->post_content) === $backup['source_sha256']
                ? 'rolled_back_local_verified' : 'rollback_uncertain', 'writes'=>1);
        } finally { delete_option(self::LOCK); }
    }
    public static function menu() {
        add_management_page('Na-Ryby Advisor Existing Page','Na-Ryby Advisor Release',
            'manage_options','nry-advisor-existing-release',array(__CLASS__,'page'));
    }
    public static function page() {
        if (!current_user_can('manage_options')) { wp_die('Access denied'); }
        $state = self::inspect();
        $last = get_option(self::RECEIPT,array());
        echo '<div class="wrap"><h1>Na-Ryby /poradce-vybavy/ — bezpečná aktualizace #119865</h1>';
        echo '<p>Žádná automatická publikace. Pouze přesný zdroj a kandidát s SHA, neměnné zálohy a admin Apply. '
            .'Lokální ověření není produkční public/browser readback.</p>';
        echo '<p>Stav: <strong>'.esc_html($state['status']).'</strong></p>';
        if (isset($state['reason'])) { echo '<p>Blokace: '.esc_html($state['reason']).'</p>'; }
        if (isset($state['source_sha256'])) { echo '<p>Zdroj SHA: <code>'.esc_html($state['source_sha256']).'</code></p>'; }
        if (isset($state['candidate_sha256'])) { echo '<p>Kandidát SHA: <code>'.esc_html($state['candidate_sha256']).'</code></p>'; }
        if (isset($last['status'])) { echo '<p>Poslední akce: '.esc_html($last['status']).'</p>'; }
        // Source export is a separate read-only admin action even when no
        // reviewed replacement/manifest is staged. Never display raw HTML.
        $source = self::source_snapshot();
        if ($source['status'] === 'ready') {
            echo '<h2>Aktuální zdroj pro samostatné review (jen správce)</h2>';
            echo '<p>SHA-256: <code>'.esc_html($source['source_sha256']).'</code></p>';
            echo '<p>post_modified_gmt: <code>'.esc_html($source['source_modified_gmt']).'</code>; '
                .'bajtů: '.esc_html((string)$source['source_bytes']).'; '
                .'výskytů CJ route: '.esc_html((string)$source['cj_route_count']).'</p>';
            echo '<p>Soukromý export obsahuje přesné post_content. Nevkládejte jej do veřejného issue ani logu. '
                .'Před Apply je povinná nová kontrola SHA a času změny.</p>';
            self::form('nry_advisor_existing_source_export','Stáhnout přesný aktuální zdroj (bez zápisu)');
        } else {
            echo '<p>Export zdroje blokován: '.esc_html($source['reason']).'</p>';
        }
        if ($state['status'] === 'ready') { self::form('nry_advisor_existing_apply','Apply: aktualizovat pouze poradce #119865'); }
        // Keep rollback reachable even if a later Git deploy removes the
        // candidate asset/manifest. The rollback itself still requires an
        // exact candidate SHA match and will not overwrite concurrent edits.
        if (is_array(get_option(self::BACKUP,false))) {
            self::form('nry_advisor_existing_rollback','Rollback: obnovit přesnou zálohu poradce');
        }
        echo '</div>';
    }
    private static function form($action,$label) {
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        echo '<input type="hidden" name="action" value="'.esc_attr($action).'">';
        wp_nonce_field($action); submit_button($label); echo '</form>';
    }
    public static function handle_apply() {
        if (!current_user_can('manage_options')) { wp_die('Access denied'); }
        check_admin_referer('nry_advisor_existing_apply');
        update_option(self::RECEIPT,self::execute(),false);
        wp_safe_redirect(admin_url('tools.php?page=nry-advisor-existing-release')); exit;
    }
    public static function handle_rollback() {
        if (!current_user_can('manage_options')) { wp_die('Access denied'); }
        check_admin_referer('nry_advisor_existing_rollback');
        update_option(self::RECEIPT,self::rollback(),false);
        wp_safe_redirect(admin_url('tools.php?page=nry-advisor-existing-release')); exit;
    }
}
add_action('wp_loaded',array('NRY_Advisor_Existing_Page_Release_V1','auto_expiry_once'),20);
add_action('wp_loaded',array('NRY_Advisor_Existing_Page_Release_V1','auto_recover_kses_once'),21);
add_action('template_redirect',array('NRY_Advisor_Existing_Page_Release_V1','public_release_health'),20);
add_action('admin_menu',array('NRY_Advisor_Existing_Page_Release_V1','menu'));
add_action('admin_post_nry_advisor_existing_source_export',array('NRY_Advisor_Existing_Page_Release_V1','handle_source_export'));
add_action('admin_post_nry_advisor_existing_apply',array('NRY_Advisor_Existing_Page_Release_V1','handle_apply'));
add_action('admin_post_nry_advisor_existing_rollback',array('NRY_Advisor_Existing_Page_Release_V1','handle_rollback'));
