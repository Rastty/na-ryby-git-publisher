<?php
/**
 * Render-only CJ attribution for Na-ryby.eu posts and shop products.
 *
 * Adds sid=nr-<post id> to this site's own CJ links (property 8287231) that
 * have no SID yet, so CJ commission reports can name the selling article.
 * On shop products it first repairs two known defects in imported links to
 * chytapust.cz: the ad of another merchant (12923227) and the owner's other
 * CJ property (7745769). Destinations never change. No database write, request,
 * cookie or visitor identifier. Removing the require_once is a full rollback.
 */
if (!defined('ABSPATH')) { exit; }

final class NRY_CJ_Article_SID_V1 {
    // Frozen measurement: 38064, 42671. Own SID scheme: 45602. Exact public
    // link comparison: 115678. Reserved by other work: the remaining posts.
    const EXCLUDED = array(38064, 42671, 45602, 115678, 118218, 118507, 118554, 119594, 119598);
    const LINK = '~(<a\s(?:[^>"\']|"[^"]*"|\'[^\']*\')*?(?<![\w-])href\s*=\s*)(["\'])(https?://(?:www\.)?(?:jdoqocy\.com|tkqlhce\.com|kqzyfj\.com|anrdoezrs\.net|dpbolvw\.net)/click-8287231-[0-9]{4,20})(\?.*?)?\2~is';

    // CJ click URLs that lead to chytapust.cz. Old imports end with a feed item number.
    const SHOP_LINK = '~(https?://(?:www\.)?(?:jdoqocy\.com|tkqlhce\.com|kqzyfj\.com|anrdoezrs\.net|dpbolvw\.net)/click-)(?:8287231-12923227|7745769-12347575(?:-[0-9]{4,20})?)(?=\?url=https?(?:://|%3A%2F%2F)(?:www\.)?chytapust\.cz(?:[/?"\'&\s]|%2F|$))~i';

    public static function boot() {
        // Registered late so that it also sees links added by other modules.
        if (function_exists('add_action')) {
            add_action('wp', array(__CLASS__, 'register'), PHP_INT_MAX);
        }
    }

    public static function register() {
        if (is_admin() || is_feed() || is_preview()
            || rtrim(home_url('/'), '/') !== 'https://na-ryby.eu') { return; }
        if (is_singular('post')) {
            add_filter('the_content', array(__CLASS__, 'render'), PHP_INT_MAX);
            return;
        }
        // Buy buttons also appear in product lists, so they are not page-bound.
        add_filter('woocommerce_product_add_to_cart_url', array(__CLASS__, 'button'), PHP_INT_MAX, 2);
        if (is_singular('product')) {
            add_filter('the_content', array(__CLASS__, 'product'), PHP_INT_MAX);
            add_filter('woocommerce_short_description', array(__CLASS__, 'product'), PHP_INT_MAX);
        }
    }

    public static function repair($text) {
        if (!is_string($text) || strpos($text, '/click-') === false) { return $text; }
        $out = preg_replace(self::SHOP_LINK, '${1}8287231-12347575', $text);
        return is_string($out) ? $out : $text;
    }

    public static function product($html) {
        $id = (int)get_queried_object_id();
        if ($id < 1 || (int)get_the_ID() !== $id) { return $html; }
        return self::tag(self::repair($html), $id);
    }

    // A bare URL, not HTML: WooCommerce escapes it when it prints the button.
    public static function button($url, $product = null) {
        $id = is_object($product) && method_exists($product, 'get_id') ? (int)$product->get_id() : 0;
        $url = self::repair($url);
        if ($id < 1 || !is_string($url)
            || !preg_match('~^(https?://(?:www\.)?(?:jdoqocy\.com|tkqlhce\.com|kqzyfj\.com|anrdoezrs\.net|dpbolvw\.net)/click-8287231-[0-9]{4,20})(?:\?(.*))?$~is', $url, $m)
            || preg_match('~(?:^|[?&;])sid=~i', isset($m[2]) ? $m[2] : '')) { return $url; }
        return $m[1] . '?sid=nr-' . $id . (empty($m[2]) ? '' : '&' . $m[2]);
    }

    public static function render($html) {
        $id = (int)get_queried_object_id();
        if ($id < 1 || (int)get_the_ID() !== $id) { return $html; }
        return self::tag($html, $id);
    }

    public static function tag($html, $id) {
        if (!is_string($html) || in_array($id, self::EXCLUDED, true)
            || strpos($html, '/click-8287231-') === false) { return $html; }
        $out = preg_replace_callback(self::LINK, function ($m) use ($id) {
            $query = isset($m[4]) ? substr($m[4], 1) : '';
            if (preg_match('~(?:^|[?&;])sid=~i', $query)) { return $m[0]; }
            return $m[1] . $m[2] . $m[3] . '?sid=nr-' . $id
                . ($query === '' ? '' : '&amp;' . $query) . $m[2];
        }, $html);
        return is_string($out) ? $out : $html;
    }
}
NRY_CJ_Article_SID_V1::boot();
