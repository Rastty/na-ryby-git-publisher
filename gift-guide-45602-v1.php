<?php
/** Exact legacy gift page replacement, render-only, rollback by removing require.
 * Affiliate evidence: Core run 47104382835, merchant source run 47104321746.
 * No database writes; preserves original source and existing admin/FTPS gates.
 */
if (!defined('ABSPATH')) exit;
final class NRY_Gift_Guide_45602_V1 {
    const ID=45602;
    const SLUG='vanocni-darky-pro-rybare-mate-nejake-napady';
    const URL='https://na-ryby.eu/'.self::SLUG.'/';
    const MODIFIED='2023-05-09 02:35:11';
    const SOURCE_SHA='a50ff28d979fb92c32fec612ce646f84929c478193f3b6ae259a36cf4acb1e26';
    const FRONT_SHA='76bbbf1ddb715caeeb368fd12d2f174e02aa04f7e16c2d7b40b06577136b9eb1';
    const MARKER='data-nry-gift-guide="45602-v1"';
    private static function eligible($loop=false){
        if(!is_singular('post')||is_admin()||is_preview()||is_feed()||($_SERVER['REQUEST_METHOD']??'GET')!=='GET'||rtrim(home_url('/'),'/')!=='https://na-ryby.eu'||(function_exists('is_customize_preview')&&is_customize_preview()))return false;
        $id=(int)get_queried_object_id();$p=get_post($id);
        if($loop&&(!isset($GLOBALS['post'])||!is_object($GLOBALS['post'])||(int)($GLOBALS['post']->ID??0)!==self::ID))return false;
        return $id===self::ID&&is_object($p)&&(int)$p->ID===self::ID&&$p->post_type==='post'&&$p->post_status==='publish'&&$p->post_name===self::SLUG&&$p->post_modified_gmt===self::MODIFIED&&get_permalink($id)===self::URL;
    }
    public static function transform($html){
        if(!is_string($html)||strpos($html,self::MARKER)!==false)return $html;
        $length=self::source_length($html);
        if($length===0)return $html;
        $new=file_get_contents(__DIR__.'/editorial/gift-guide-45602-20261203.html');
        if(!is_string($new)||substr_count($new,self::MARKER)!==1||substr_count($new,'data-price=')!==21||substr_count($new,'click-8287231-15734253')!==20||strpos($new,'click-101949383-')!==false||substr_count($new,'https://i00.eu/img/202/')!==20||stripos($new,'<script')!==false)return $html;
        return $new."\n".substr($html,$length);
    }
    // Only replace an exact reviewed article prefix; preserve any theme-added suffix byte for byte.
    public static function source_length($html){
        if(!is_string($html))return 0;
        foreach(array(9655=>self::SOURCE_SHA,9640=>self::FRONT_SHA) as $length=>$sha){
            if(strlen($html)>=$length&&hash_equals($sha,hash('sha256',substr($html,0,$length)))){
                $tail=substr($html,$length);
                if($tail===''||trim($tail)===''||strpos(ltrim($tail),"<div class='code-block code-block-1'")===0)return $length;
            }
        }
        return 0;
    }
    public static function render($html){return self::eligible(true)?self::transform($html):$html;}
    public static function enqueue(){if(!self::eligible()||!function_exists('plugins_url'))return;
      wp_enqueue_style('nry-gift-guide-45602-v1',plugins_url('assets/nry-gift-guide-45602-v1.css',__FILE__),array(),'1.3.0');
      wp_enqueue_script('nry-gift-guide-45602-v1',plugins_url('assets/nry-gift-guide-45602-v1.js',__FILE__),array(),'1.3.0',true);
    }
    public static function boot(){if(function_exists('is_singular')&&function_exists('add_filter')&&function_exists('add_action')){
       add_filter('the_content',array(__CLASS__,'render'),PHP_INT_MAX);
       add_action('wp_enqueue_scripts',array(__CLASS__,'enqueue'),32);
    }}
}
NRY_Gift_Guide_45602_V1::boot();
