<?php
/** PRO-112: exact, opt-in presentation extension of the existing approved V5. */
if (!defined('ABSPATH')) { exit; }
final class NRY_Baitboat_Video_Link_Review_V1 {
    const APPROVAL = 'nry_baitboat_video_pro112_v1_approval';
    const LOCK = 'nry_gp_auto_lock_v1';
    const RECEIPT = 'nry_baitboat_video_pro112_v1_receipt';
    const SOURCE = '9ed0210c6bdf25e2b1ce658952dfacaae0fdcdd8be61cb1d75b4856cb13ab3cf';
    const CANDIDATE = '28f30761613c343c0a0a47f0a953d601b622640cafd597cee847f0ef1dd687fb';
    const ANCHOR = '<section class="section shell faq" aria-labelledby="faq-title">';
    const VIDEO_ID = 'oQrz-h_8-g8';
    const INSERT = '<section class="section shell" aria-label="Video srovnání Boatman Actor"><p>Chcete vidět Boatman Actor v praxi? Podívejte se na <a href="https://www.youtube.com/watch?v=oQrz-h_8-g8">video srovnání Boatman Actor</a>.</p></section>' . "\n";

    public static function exact_candidate($html) {
        if (!is_string($html) || strlen($html)!==44512 || !hash_equals(self::SOURCE,hash('sha256',$html))
            || strpos($html,'data-nry-baitboat-rc="v5-stock-guard"')===false
            || substr_count($html,self::ANCHOR)!==1 || strpos($html,self::VIDEO_ID)!==false) { return false; }
        $candidate=str_replace(self::ANCHOR,self::INSERT.self::ANCHOR,$html);
        if (strlen($candidate)!==44748 || !hash_equals(self::CANDIDATE,hash('sha256',$candidate))
            || substr_count($candidate,self::VIDEO_ID)!==1 || str_replace(self::INSERT,'',$candidate)!==$html) { return false; }
        return $candidate;
    }
    private static function v5_exact($state) {
        return is_array($state) && !empty($state['approved']) && !empty($state['ready'])
            && empty($state['conflict']) && ($state['sha256']??'')===self::SOURCE;
    }
    // Immutable date embedded in the exact reviewed V5 source; same 7-day rule
    // as the unchanged strict public verifier. Never renew a stock snapshot here.
    const STOCK_SNAPSHOT = '2026-11-13T00:00:00Z';
    const STOCK_MAX_AGE_DAYS = 7;
    public static function stock_fresh() {
        $now=current_time('timestamp',true);
        if (!is_int($now)) {return false;}
        $age=(int)floor(($now-strtotime(self::STOCK_SNAPSHOT))/86400);
        return $age>=0 && $age<=self::STOCK_MAX_AGE_DAYS;
    }
    const V6_APPROVAL = 'nry_baitboat_compromise_v1_approval';
    const V6_RECEIPT = 'nry_baitboat_compromise_v1_receipt';
    const V6_EPOCH = 'nry_baitboat_video_pro112_v6_epoch';
    private static function generation_valid($g) {
        return $g==='initial' || (is_string($g) && preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/D',$g)===1);
    }
    public static function state() {
        $missing=new stdClass;
        $s=get_option(self::APPROVAL,$missing);
        if ($s===$missing) {return array('status'=>'disarmed','generation'=>'initial');}
        if (!is_array($s) || !in_array($s['status']??'',array('disarmed','claimed','armed'),true)
            || !self::generation_valid($s['generation']??null)) {return false;}
        return $s;
    }
    public static function v6_snapshot() {
        // Any actual V6 option, even a malformed/conflicting approval, excludes the overlay.
        // Fail closed independent of whether the optional V6 class has been loaded.
        $missing=new stdClass;
        if (get_option(self::V6_APPROVAL,$missing)!==$missing) {return false;}
        $epoch=get_option(self::V6_EPOCH,'initial');
        if (!self::generation_valid($epoch)) {return false;}
        // Receipt change independently detects native V6 activation/disable history.
        return hash('sha256',serialize(array($epoch,get_option(self::V6_RECEIPT,false))));
    }
    public static function observe_v6_change($name) {
        // Native V6 still owns all its changes. Write only our own invalidation epoch.
        if ($name!==self::V6_APPROVAL) {return;}
        update_option(self::V6_EPOCH,wp_generate_uuid4(),false);
    }
    public static function approval_exact($approval) {
        $v6=self::v6_snapshot();
        return self::stock_fresh() && is_array($approval) && ($approval['status']??'')==='armed'
            && self::generation_valid($approval['generation']??null)
            && ($approval['source_sha256']??'')===self::SOURCE
            && ($approval['candidate_sha256']??'')===self::CANDIDATE
            && ($approval['scope']??'')==='PRO-112-video-link-only'
            && isset($approval['approved_by']) && is_int($approval['approved_by']) && $approval['approved_by']>0
            && $v6!==false && ($approval['v6_snapshot']??'')===$v6;
    }
    // Called only inside V5 serve after all existing request/approval/source checks.
    // Always return unchanged V5 on a missing/corrupt approval, source, V6 presence/history or candidate.
    public static function render($html,$v5_state) {
        if (!self::v5_exact($v5_state) || !self::approval_exact(self::state())) { return $html; }
        $candidate=self::exact_candidate($html);
        return $candidate!==false ? $candidate : $html;
    }
    private static function ready() {
        $state=NRY_Baitboat_Stock_Guard_V1::inspection();
        if (!self::v5_exact($state) || self::v6_snapshot()===false || !self::stock_fresh()) { return false; }
        $source=NRY_Baitboat_Release_V3::approved_asset_bytes($state['source_sha']);
        $v4=$source!==false ? NRY_Baitboat_Affiliate_Release_V1::selector_html($source) : false;
        $v5=$v4!==false ? NRY_Baitboat_Stock_Guard_V1::selector_html($v4) : false;
        return self::exact_candidate($v5)!==false;
    }
    private static function nonce_action($operation,$generation) {
        return 'nry_baitboat_video_pro112_'.$operation.'_'.self::SOURCE.'_'.self::CANDIDATE.'_'.$generation;
    }
    private static function actor() {return is_user_logged_in() && current_user_can('manage_options');}
    public static function exact_request($body,$action,$generation) {
        return is_array($body) && ($body['source_sha256']??'')===self::SOURCE
            && ($body['candidate_sha256']??'')===self::CANDIDATE
            && ($body['attestation']??'')===$action
            && self::generation_valid($generation) && ($body['generation']??'')===$generation;
    }
    private static function form($operation,$attestation,$label,$generation) {
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        echo '<input type="hidden" name="action" value="nry_baitboat_video_pro112_'.esc_attr($operation).'">';
        echo '<input type="hidden" name="source_sha256" value="'.esc_attr(self::SOURCE).'">';
        echo '<input type="hidden" name="candidate_sha256" value="'.esc_attr(self::CANDIDATE).'">';
        echo '<input type="hidden" name="generation" value="'.esc_attr($generation).'">';
        wp_nonce_field(self::nonce_action($operation,$generation));
        echo '<label>Pro potvrzení napište <code>'.esc_html($attestation).'</code> <input type="text" name="attestation" autocomplete="off" required></label>';
        submit_button($label,$operation==='disable'?'secondary':'primary'); echo '</form>';
    }
    public static function admin_menu() {
        add_management_page('Na-Ryby PRO-112 video link','Na-Ryby PRO-112 video link','manage_options','nry-baitboat-video-pro112',array(__CLASS__,'admin_page'));
    }
    public static function admin_page() {
        if (!self::actor()) { wp_die('Access denied'); }
        $ready=self::ready();
        $state=self::state();
        $receipt=get_option(self::RECEIPT,false);
        echo '<div class="wrap"><h1>PRO-112: video Boatman Actor</h1>';
        echo '<p>Jediný ověřený odkaz na YouTube před FAQ. Žádné změny skladového filtru, cen, affiliate, CSP, původních schválení ani WP obsahu. Nejdříve ověřte veřejný V5 a veřejné video. Schválení je vázáno na oba přesné otisky a jedinou aktuální generaci. Přítomnost nebo změna V6 blokuje překryv.</p>';
        echo '<p>V5 SHA256 <code>'.esc_html(self::SOURCE).'</code><br>PRO-112 SHA256 <code>'.esc_html(self::CANDIDATE).'</code></p>';
        if (!self::stock_fresh()) {echo '<p>BLOCKED: STOCK_SNAPSHOT_TOO_OLD_RECHECK_MERCHANT_AND_REVIEW_EXCLUSIONS</p>';}
        echo '<p>Stav: '.esc_html($ready && self::approval_exact($state)?'approved_pending_public_readback':($state!==false&&$state['status']==='disarmed'?($ready?'disarmed_ready':'disarmed_source_or_v6_blocked'):'blocked_claim_approval_or_source')).'</p>';
        if (is_array($receipt)) { echo '<p>Poslední akce: '.esc_html($receipt['status']??'unknown').'</p>'; }
        if ($state!==false && $state['status']==='disarmed' && $ready) {self::form('apply','APPROVE_PRO112_VIDEO_LINK_V1','Schválit pouze PRO-112',$state['generation']);}
        if ($state!==false && $state['status']!=='disarmed') {self::form('disable','ROLLBACK_PRO112_VIDEO_LINK_V1','Odebrat pouze PRO-112',$state['generation']);}
        echo '</div>';
    }
    private static function persist($state) {
        $missing=new stdClass;
        $old=get_option(self::APPROVAL,$missing);
        if ($old===$missing) {add_option(self::APPROVAL,$state,'',false);}
        else {update_option(self::APPROVAL,$state,false);}
        return get_option(self::APPROVAL,$missing)===$state;
    }
    private static function lock() {
        $token=wp_generate_uuid4();
        return add_option(self::LOCK,array('token'=>$token,'expires'=>time()+600),'','no')?$token:false;
    }
    private static function unlock($token) {
        $lock=get_option(self::LOCK,false);
        if (is_array($lock) && ($lock['token']??'')===$token) {delete_option(self::LOCK);}
    }
    // Real admin POST transition, also independently tested with WP mocks.
    // No action handler accepts arbitrary state, content, source or destination.
    public static function transition($operation,$body) {
        if (!self::actor() || ($_SERVER['REQUEST_METHOD']??'')!=='POST') {wp_die('Access denied');}
        if ($operation!=='apply' && $operation!=='disable') {wp_die('Invalid operation');}
        $generation=$body['generation']??null;
        $attestation=$operation==='apply'?'APPROVE_PRO112_VIDEO_LINK_V1':'ROLLBACK_PRO112_VIDEO_LINK_V1';
        if (!self::exact_request($body,$attestation,$generation)) {wp_die('Exact PRO-112 attestation required');}
        check_admin_referer(self::nonce_action($operation,$generation));
        $token=self::lock();
        if (!$token) {return 'writer_lock_busy';}
        try {
            $s=self::state();
            if ($s===false || $s['generation']!==$generation) {return 'stale_or_invalid_generation';}
            if ($operation==='disable') {
                if ($s['status']==='disarmed') {return 'already_disarmed';}
                // Consume prior form and state in one persisted change. Never delete
                // this option: a replayed valid WordPress nonce cannot re-arm.
                $next=array('status'=>'disarmed','generation'=>wp_generate_uuid4());
                $status=self::persist($next)?'disabled_pending_public_readback':'disable_uncertain_manual_review';
            } else {
                if ($s['status']!=='disarmed') {return 'generation_already_consumed';}
                $v6=self::v6_snapshot();
                if ($v6===false || !self::ready()) {return 'blocked_preflight';}
                // Persist claim before publishing approval. Interrupted/failed
                // claims fail closed and need separate exact rollback + fresh form.
                $claim=array('status'=>'claimed','generation'=>$generation,
                    'source_sha256'=>self::SOURCE,'candidate_sha256'=>self::CANDIDATE,
                    'scope'=>'PRO-112-video-link-only','approved_by'=>(int)get_current_user_id(),
                    'v6_snapshot'=>$v6,'at_utc'=>gmdate('c'));
                if (!self::persist($claim)) {return 'claim_uncertain_manual_review';}
                if (self::v6_snapshot()!==$v6 || !self::ready()) {return 'claimed_source_or_v6_changed';}
                $approval=array_replace($claim,array('status'=>'armed'));
                $verified=self::persist($approval) && self::ready() && self::approval_exact(self::state());
                $status=$verified?'approved_pending_public_readback':'approval_uncertain_manual_review';
            }
            update_option(self::RECEIPT,array('status'=>$status,'source_sha256'=>self::SOURCE,
                'candidate_sha256'=>self::CANDIDATE,'at_utc'=>gmdate('c')),false);
            return $status;
        } finally {self::unlock($token);}
    }
    public static function apply() {
        self::transition('apply',$_POST);
        wp_safe_redirect(admin_url('tools.php?page=nry-baitboat-video-pro112'));exit;
    }
    public static function disable() {
        self::transition('disable',$_POST);
        wp_safe_redirect(admin_url('tools.php?page=nry-baitboat-video-pro112'));exit;
    }
}
add_action('admin_menu',array('NRY_Baitboat_Video_Link_Review_V1','admin_menu'));
add_action('admin_post_nry_baitboat_video_pro112_apply',array('NRY_Baitboat_Video_Link_Review_V1','apply'));
add_action('admin_post_nry_baitboat_video_pro112_disable',array('NRY_Baitboat_Video_Link_Review_V1','disable'));
add_action('added_option',array('NRY_Baitboat_Video_Link_Review_V1','observe_v6_change'),10,1);
add_action('updated_option',array('NRY_Baitboat_Video_Link_Review_V1','observe_v6_change'),10,1);
add_action('deleted_option',array('NRY_Baitboat_Video_Link_Review_V1','observe_v6_change'),10,1);
