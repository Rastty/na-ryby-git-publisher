<?php
/**
 * Render-only CJ article attribution for Na-ryby.eu posts.
 *
 * Adds sid=nr-<post id> to this site's own CJ links (property 8287231) that
 * have no SID yet, so CJ commission reports can name the selling article.
 * Destination, property and ad IDs never change. No database write, request,
 * cookie or visitor identifier. Removing the require_once is a full rollback.
 */
if (!defined('ABSPATH')) { exit; }

final class NRY_CJ_Article_SID_V1 {
    // Frozen measurement: 38064, 42671. Own SID scheme: 45602. Exact public
    // link comparison: 115678. Reserved by other work: the remaining posts.
    const EXCLUDED = array(38064, 42671, 45602, 115678, 118218, 118507, 118554, 119594, 119598);
    const LINK = '~(<a\s(?:[^>"\']|"[^"]*"|\'[^\']*\')*?(?<![\w-])href\s*=\s*)(["\'])(https?://(?:www\.)?(?:jdoqocy\.com|tkqlhce\.com|kqzyfj\.com|anrdoezrs\.net|dpbolvw\.net)/click-8287231-[0-9]{4,20})(\?.*?)?\2~is';

    public static function boot() {
        // Registered late so that it also sees links added by other modules.
        if (function_exists('add_action')) {
            add_action('wp', array(__CLASS__, 'register'), PHP_INT_MAX);
        }
    }

    public static function register() {
        if (is_admin() || is_feed() || is_preview() || !is_singular('post')
            || rtrim(home_url('/'), '/') !== 'https://na-ryby.eu') { return; }
        add_filter('the_content', array(__CLASS__, 'render'), PHP_INT_MAX);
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
