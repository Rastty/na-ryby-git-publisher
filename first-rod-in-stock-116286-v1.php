<?php
/**
 * Render-only: the guide to a first rod (post 116286) recommended two rods that the
 * shop no longer sells. Shows two that were in stock on CHECKED and links the third
 * directly. Parameters come from the shop's product pages. Also drops the past year
 * from the titles of posts 116286 and 118340; addresses do not change.
 * Once an editor changes the stored text or title, the matching part stops acting.
 * Rollback: remove the require_once.
 */
if (!defined('ABSPATH')) { exit; }

final class NRY_First_Rod_In_Stock_116286_V1 {
    const ROD = 116286;
    const REEL = 118340;
    const CHECKED = '1. 1. 2027';
    const MARKER = 'data-nry-first-rod="v1"';
    const LINK = 'https://www.jdoqocy.com/click-8287231-12347575?url=';
    const SIENNA = 'https://www.chytapust.cz/Teleskopicke-pruty/Shimano-Prut-Sienna-AR-TEGT-Wrap-3-60m-40-80g';
    const ZEBCO = 'https://www.chytapust.cz/Sety-pro-zacatecniky/Zebco-Prut-Allround-Combo-3-m-20-70-g-Navijak-3000-FS-Vlasec-0-30mm';
    const LYCAN = 'https://www.chytapust.cz/Feederove-pruty-1620/Delphin-Prut-Lycan-TeleFeeder-3-spicky-300cm-80g';

    public static function boot() {
        if (!function_exists('add_filter') || !function_exists('is_singular')) { return; }
        add_filter('the_content', array(__CLASS__, 'render'), 30);
        add_filter('the_title', array(__CLASS__, 'post_title'), 20, 2);
        add_filter('wpseo_title', array(__CLASS__, 'page_title'), 20);
        add_filter('wpseo_opengraph_title', array(__CLASS__, 'page_title'), 20);
    }

    // Post => stored title, title without the past year.
    public static function titles() {
        return array(
            self::ROD => array('Jak vybrat první prut pro začátečníka: Průvodce (2026)', 'Jak vybrat první rybářský prut pro začátečníka'),
            self::REEL => array('Shimano Ultegra vs. Daiwa Emblem: který kaprový naviják vyhraje souboj roku 2026?', 'Shimano Ultegra vs. Daiwa Emblem: který naviják vybrat'),
        );
    }

    private static function card($color, $label, $name, $text, $points, $url, $button) {
        return '<div style="border:1px solid #d9e3ea; border-radius:12px; padding:18px; background:#fff;">'
            . '<p style="font-size:12px; font-weight:700; text-transform:uppercase; color:' . $color . '; margin:0 0 10px 0;">' . $label . '</p>'
            . '<h3 style="margin:0 0 10px 0; font-size:20px;">' . $name . '</h3><p style="margin:0 0 14px 0;">' . $text . '</p>'
            . '<ul style="margin:0 0 16px 18px; padding:0;"><li>' . implode('</li><li>', $points) . '</li></ul>'
            . '<p><a href="' . self::LINK . rawurlencode($url) . '" target="_blank" rel="sponsored nofollow noopener" style="display:inline-block; background:' . $color
            . '; color:#fff; text-decoration:none; padding:12px 18px; border-radius:8px; font-weight:700;">' . $button . ' →</a></p></div>';
    }

    public static function intro() {
        return '<p ' . self::MARKER . '>Vybrali jsme tři možnosti, které měl obchod Chyť a pusť ' . self::CHECKED . ' skladem: univerzální teleskop <strong>Shimano Sienna AR TEGT Wrap 3,60 m 40–80 g</strong>, '
            . 'hotový set <strong>Zebco Allround Combo 3 m 20–70 g</strong> s navijákem a vlascem a <strong>Delphin Lycan TeleFeeder 3 m 80 g</strong> pro chytání s krmítkem. '
            . 'Parametry uvádíme podle popisu obchodu, pruty jsme sami netestovali. Odkazy jsou partnerské: když přes ně nakoupíte, můžeme dostat provizi, cena se vám nezvýší.</p>';
    }

    public static function cards() {
        return self::card('#157347', 'Hotový set s navijákem', 'Zebco Allround Combo 3 m 20–70 g',
                'Nechcete vybírat naviják a vlasec zvlášť? V setu je teleskopický prut, naviják s volnoběžkou a navinutý vlasec 0,30 mm.',
                array('prut, naviják a vlasec v jednom balení', 'složený měří 73 cm', 'háčky, olova a splávky dokoupíte zvlášť'), self::ZEBCO, 'Zobrazit set')
            . self::card('#b54708', 'Na chytání s krmítkem', 'Delphin Lycan TeleFeeder 3 m 80 g',
                'Teleskopický prut se třemi výměnnými špičkami. Hodí se, když už víte, že chcete chytat ze dna s krmítkem a sledovat záběr na špičce.',
                array('tři špičky různé citlivosti', 'složený měří 76 cm', 'naviják a vlasec dokoupíte zvlášť'), self::LYCAN, 'Zobrazit prut');
    }

    // All parts or none, and only while the stored text still names the rods that are gone.
    private static function edit($html, $edits) {
        $result = $html;
        foreach ($edits as $pattern => $new) {
            $result = preg_replace_callback($pattern, function () use ($new) { return $new; }, $result, -1, $count);
            if ($result === null || $count !== 1) { return $html; }
        }
        return $result;
    }

    public static function apply($html, $id) {
        if (!is_string($html)) { return $html; }
        if ($id === self::REEL) {
            return self::edit($html, array(
                '~<h2>Shimano Ultegra vs\. Daiwa Emblem: který kaprový naviják vyhraje souboj roku 2026\?</h2>~u' => '<h2>Shimano Ultegra, nebo Daiwa Emblem?</h2>',
                '~<h2>Verdikt: který vyhraje v roce 2026</h2>~u' => '<h2>Verdikt: který si vybrat</h2>',
            ));
        }
        if ($id !== self::ROD || strpos($html, self::MARKER) !== false) { return $html; }
        $card = '<div style="border:1px solid #d9e3ea;[^"]*">(?:(?!</div>).)*?';
        return self::edit($html, array(
            '~<p>Na Chyť a pusť jsou pro začátečníky zajímavé(?:(?!</p>).)*Mivardi Active TeleCarp II(?:(?!</p>).)*Mikado Sasori(?:(?!</p>).)*</p>~su' => self::intro(),
            '~' . $card . 'Mivardi Active TeleCarp II(?:(?!</div>).)*</div>\s*' . $card . 'Mikado Sasori Tele Ground(?:(?!</div>).)*</div>~su' => self::cards(),
            '~href="[^"]*Teleskopicke-pruty-Shimano%2F"~u' => 'href="' . self::LINK . rawurlencode(self::SIENNA) . '"',
            '~Zobrazit Shimano teleskopy →~u' => 'Zobrazit prut →',
        ));
    }

    public static function render($html) {
        $id = is_singular('post') ? (int) get_queried_object_id() : 0;
        if (!in_array($id, array(self::ROD, self::REEL), true) || (int) get_the_ID() !== $id || is_admin() || is_feed()
            || is_preview() || !in_the_loop() || !is_main_query()) { return $html; }
        return self::apply($html, $id);
    }

    public static function post_title($title, $id = 0) {
        $all = self::titles(); $id = (int) $id;
        return !is_admin() && isset($all[$id]) && is_string($title) && trim($title) === $all[$id][0] ? $all[$id][1] : $title;
    }

    public static function page_title($title) {
        return is_singular('post') ? self::post_title($title, get_queried_object_id()) : $title;
    }
}
NRY_First_Rod_In_Stock_116286_V1::boot();
