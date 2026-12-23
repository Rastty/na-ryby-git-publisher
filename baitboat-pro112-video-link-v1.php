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
    public static function approval_exact($approval) {
        return is_array($approval) && ($approval['source_sha256']??'')===self::SOURCE
            && ($approval['candidate_sha256']??'')===self::CANDIDATE
            && ($approval['scope']??'')==='PRO-112-video-link-only'
            && isset($approval['approved_by']) && is_int($approval['approved_by']) && $approval['approved_by']>0;
    }
    // Called only inside V5 serve after all existing request/approval/source checks.
    // Always return unchanged V5 on a missing/corrupt approval, source or candidate.
    public static function render($html,$v5_state) {
        if (!self::v5_exact($v5_state) || !self::approval_exact(get_option(self::APPROVAL,false))) { return $html; }
        $candidate=self::exact_candidate($html);
        return $candidate!==false ? $candidate : $html;
    }
    private static function ready() {
        $state=NRY_Baitboat_Stock_Guard_V1::inspection();
        if (!self::v5_exact($state)) { return false; }
        $source=NRY_Baitboat_Release_V3::approved_asset_bytes($state['source_sha']);
        $v4=$source!==false ? NRY_Baitboat_Affiliate_Release_V1::selector_html($source) : false;
        $v5=$v4!==false ? NRY_Baitboat_Stock_Guard_V1::selector_html($v4) : false;
        return self::exact_candidate($v5)!==false;
    }
    private static function nonce_action($operation) {
        return 'nry_baitboat_video_pro112_'.$operation.'_'.self::SOURCE.'_'.self::CANDIDATE;
    }
    private static function actor() {return is_user_logged_in() && current_user_can('manage_options');}
    public static function exact_request($body,$action) {
        return is_array($body) && ($body['source_sha256']??'')===self::SOURCE
            && ($body['candidate_sha256']??'')===self::CANDIDATE
            && ($body['attestation']??'')===$action;
    }
    private static function form($operation,$attestation,$label) {
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        echo '<input type="hidden" name="action" value="nry_baitboat_video_pro112_'.esc_attr($operation).'">';
        echo '<input type="hidden" name="source_sha256" value="'.esc_attr(self::SOURCE).'">';
        echo '<input type="hidden" name="candidate_sha256" value="'.esc_attr(self::CANDIDATE).'">';
        wp_nonce_field(self::nonce_action($operation));
        echo '<label>Pro potvrzení napište <code>'.esc_html($attestation).'</code> <input type="text" name="attestation" autocomplete="off" required></label>';
        submit_button($label,$operation==='disable'?'secondary':'primary'); echo '</form>';
    }
    public static function admin_menu() {
        add_management_page('Na-Ryby PRO-112 video link','Na-Ryby PRO-112 video link','manage_options','nry-baitboat-video-pro112',array(__CLASS__,'admin_page'));
    }
    public static function admin_page() {
        if (!self::actor()) { wp_die('Access denied'); }
        $ready=self::ready();
        $approval=get_option(self::APPROVAL,false);
        $receipt=get_option(self::RECEIPT,false);
        echo '<div class="wrap"><h1>PRO-112: video Boatman Actor</h1>';
        echo '<p>Jediný ověřený odkaz na YouTube před FAQ. Žádné změny skladového filtru, cen, affiliate, CSP, původních schválení ani WP obsahu. Nejdříve ověřte veřejný V5 a veřejné video. Schválení je vázáno na oba přesné otisky.</p>';
        echo '<p>V5 SHA256 <code>'.esc_html(self::SOURCE).'</code><br>PRO-112 SHA256 <code>'.esc_html(self::CANDIDATE).'</code></p>';
        echo '<p>Stav: '.esc_html($ready && self::approval_exact($approval)?'approved_pending_public_readback':($approval===false?($ready?'disarmed_ready':'disarmed_source_blocked'):'blocked_approval_or_source')).'</p>';
        if (is_array($receipt)) { echo '<p>Poslední akce: '.esc_html($receipt['status']??'unknown').'</p>'; }
        if ($ready && $approval===false) {self::form('apply','APPROVE_PRO112_VIDEO_LINK_V1','Schválit pouze PRO-112');}
        if ($approval!==false) {self::form('disable','ROLLBACK_PRO112_VIDEO_LINK_V1','Odebrat pouze PRO-112');}
        echo '</div>';
    }
    private static function validated_request($operation,$attestation) {
        if (!self::actor() || ($_SERVER['REQUEST_METHOD']??'')!=='POST') {wp_die('Access denied');}
        check_admin_referer(self::nonce_action($operation));
        if (!self::exact_request($_POST,$attestation)) {wp_die('Exact PRO-112 attestation required');}
    }
    private static function lock() {
        $token=wp_generate_uuid4();
        return add_option(self::LOCK,array('token'=>$token,'expires'=>time()+600),'','no')?$token:false;
    }
    private static function unlock($token) {
        $lock=get_option(self::LOCK,false);
        if (is_array($lock) && ($lock['token']??'')===$token) {delete_option(self::LOCK);}
    }
    public static function apply() {
        self::validated_request('apply','APPROVE_PRO112_VIDEO_LINK_V1');
        $token=self::lock();
        if (!$token) {wp_die('Writer lock busy; inspect existing work');}
        try {
            // One independent option, never re-arm or overwrite an unrelated approval.
            $old=get_option(self::APPROVAL,false);
            if (!self::ready() || ($old!==false && !self::approval_exact($old))) {
                $status='blocked_preflight';
            } else {
                $ok=$old===false ? add_option(self::APPROVAL,array(
                    'source_sha256'=>self::SOURCE,'candidate_sha256'=>self::CANDIDATE,
                    'scope'=>'PRO-112-video-link-only','approved_by'=>(int)get_current_user_id(),
                    'at_utc'=>gmdate('c')),'',false) : true;
                $verified=$ok && self::ready() && self::approval_exact(get_option(self::APPROVAL,false));
                $status=$verified?'approved_pending_public_readback':'approval_uncertain_manual_review';
            }
            update_option(self::RECEIPT,array('status'=>$status,'source_sha256'=>self::SOURCE,
                'candidate_sha256'=>self::CANDIDATE,'at_utc'=>gmdate('c')),false);
        } finally {self::unlock($token);}
        wp_safe_redirect(admin_url('tools.php?page=nry-baitboat-video-pro112'));exit;
    }
    public static function disable() {
        self::validated_request('disable','ROLLBACK_PRO112_VIDEO_LINK_V1');
        $token=self::lock();
        if (!$token) {wp_die('Writer lock busy; inspect existing work');}
        try {
            // Removes only this overlay flag. Never disables the existing V5 or changes V3/V4/V6.
            delete_option(self::APPROVAL);
            update_option(self::RECEIPT,array('status'=>get_option(self::APPROVAL,false)===false
                ?'disabled_pending_public_readback':'disable_uncertain_manual_review','at_utc'=>gmdate('c')),false);
        } finally {self::unlock($token);}
        wp_safe_redirect(admin_url('tools.php?page=nry-baitboat-video-pro112'));exit;
    }
}
add_action('admin_menu',array('NRY_Baitboat_Video_Link_Review_V1','admin_menu'));
add_action('admin_post_nry_baitboat_video_pro112_apply',array('NRY_Baitboat_Video_Link_Review_V1','apply'));
add_action('admin_post_nry_baitboat_video_pro112_disable',array('NRY_Baitboat_Video_Link_Review_V1','disable'));
