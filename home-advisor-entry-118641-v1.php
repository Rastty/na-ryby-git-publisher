<?php
/**
 * One reversible, render-only homepage bridge to the existing safe advisor.
 * No WordPress writes, product offers, merchant href rewrites or analytics.
 */
if (!defined('ABSPATH')) { exit; }
final class NRY_Home_Advisor_Entry_118641_V1 {
    const ID = 118641;
    const SOURCE_MARKER = 'data-nry-home-trust="source-bound-118641-20261109-v1"';
    const MARKER = 'data-nry-home-advisor-entry="v1"';
    const HERO = 'Průvodci výběrem vybavení, praktické rady, testy, srovnání i inspirace k vodě. Přehledně, vizuálně a bez zbytečného chaosu pro začátečníky i zkušené rybáře.';
    const ADVISOR = 'https://na-ryby.eu/poradce-vybavy/';
    const PROBLEMS_MARKER = 'data-nry-home-problem-shortcuts="v5"';
    const PREVIOUS_PROBLEMS_MARKER = 'data-nry-home-problem-shortcuts="v4"';
    const OLDER_PROBLEMS_MARKER = 'data-nry-home-problem-shortcuts="v3"';
    const LEGACY_PROBLEMS_MARKER = 'data-nry-home-problem-shortcuts="v2"';
    const OLDEST_PROBLEMS_MARKER = 'data-nry-home-problem-shortcuts="v1"';
    const CARP_GUIDE = 'https://na-ryby.eu/jak-vybrat-kaprovy-prut-kompletni-pruvodce-od-zacatecnika-po-profika/';
    const SONAR_BUDGET = 'https://na-ryby.eu/nejlepsi-echoloty-do-15-000-kc-co-realne-uvidite-za-rozumny-peniz/';
    const SONAR_OWNER = 'https://na-ryby.eu/jak-efektivne-pouzivat-echolot-a-sonar-na-lod-nebo-clun/';
    const BAITBOAT_BUYER = 'https://na-ryby.eu/jak-vybrat-zavazeci-lodku/';
    const CHAIR_HUB = 'https://na-ryby.eu/nejlepsi-rybarske-kreslo-vybirame-zidlicku-na-ryby/';
    const BIVAK_BUYER = 'https://na-ryby.eu/jak-vybrat-rybarsky-bivak-pruvodce-materialy-konstrukci-a-velikosti/';
    const STAY_GUIDE = 'https://na-ryby.eu/rybarske-pobyty-v-prirode-nejlepe-hodnocene-ubytovani-pro-rybare/';
    const REVIR_ARCHIVE = 'https://na-ryby.eu/category/soukrome-rybarske-reviry/';
    const PROBLEM_SHORTCUTS = '<nav data-nry-home-problem-shortcuts="v5" aria-label="Rychlé cesty podle rybářského problému">'
        .'<p><strong>Co právě potřebujete vyřešit?</strong> Vyberte nejkratší cestu k praktickému návodu:</p>'
        .'<ul><li><a href="https://na-ryby.eu/jak-vybrat-kaprovy-prut-kompletni-pruvodce-od-zacatecnika-po-profika/">'
        .'Vybírám kaprový prut podle vody a stylu lovu</a></li>'
        .'<li><a href="https://na-ryby.eu/nejlepsi-echoloty-do-15-000-kc-co-realne-uvidite-za-rozumny-peniz/">'
        .'Hledám echolot do 15 000 Kč</a></li>'
        .'<li><a href="https://na-ryby.eu/jak-efektivne-pouzivat-echolot-a-sonar-na-lod-nebo-clun/">'
        .'Echolot už mám: jak ho správně nastavit</a></li>'
        .'<li><a href="https://na-ryby.eu/jak-vybrat-zavazeci-lodku/">'
        .'Zavážecí loďka: vybírám podle dosahu, GPS a sonaru</a></li>'
        .'<li><a href="https://na-ryby.eu/nejlepsi-rybarske-kreslo-vybirame-zidlicku-na-ryby/">'
        .'Vybírám rybářské křeslo podle pohodlí a nosnosti</a></li>'
        .'<li><a href="https://na-ryby.eu/jak-vybrat-rybarsky-bivak-pruvodce-materialy-konstrukci-a-velikosti/">'
        .'Vybírám bivak podle délky výpravy a prostoru</a></li>'
        .'<li><a href="https://na-ryby.eu/rybarske-pobyty-v-prirode-nejlepe-hodnocene-ubytovani-pro-rybare/">'
        .'Plánuji rybářský pobyt u vody</a></li>'
        .'<li><a href="https://na-ryby.eu/category/soukrome-rybarske-reviry/">'
        .'Hledám soukromý rybářský revír</a></li></ul></nav>';
    const GIFT_URL = 'https://na-ryby.eu/vanocni-darky-pro-rybare-mate-nejake-napady/';
    const GIFT_MARKER = 'data-nry-home-gift-entry="v1"';
    const GIFT_INSERT = '<p '.self::GIFT_MARKER.'><strong>Hledáte dárek pro rybáře?</strong> '
        .'Vyberte podle rozpočtu a způsobu lovu. <a href="'.self::GIFT_URL.'">'
        .'Prohlédnout 21 tipů a dárkového poradce</a>.</p>';
    const INSERT = '<p data-nry-home-advisor-entry="v1"><strong>Nevíte, čím začít?</strong> '
        .'Získejte orientační doporučení prutu a navijáku podle stylu rybaření, '
        .'typu vody a rozpočtu. <a href="https://na-ryby.eu/poradce-vybavy/">'
        .'Spustit průvodce výběrem výbavy</a>. Konkrétní produktové nabídky '
        .'zobrazujeme jen po ověření jejich aktuálnosti.</p>';

    public static function boot() {
        // Standalone publisher/KSES tests do not implement the front-end query.
        if (function_exists('add_filter') && function_exists('is_front_page')
            && function_exists('is_page') && function_exists('is_main_query')) {
            add_filter('the_content', array(__CLASS__, 'render'), 54);
        }
    }

    private static function eligible() {
        if (!is_front_page() || !is_page(self::ID)
            || !function_exists('get_queried_object_id')
            || (int)get_queried_object_id() !== self::ID
            || !is_main_query() || !function_exists('in_the_loop')
            || !in_the_loop() || !function_exists('is_admin') || is_admin()
            || !function_exists('is_preview') || is_preview()
            || !function_exists('home_url')
            || rtrim(home_url('/'), '/') !== 'https://na-ryby.eu'
            || !function_exists('get_permalink')
            || get_permalink(self::ID) !== 'https://na-ryby.eu/'
            || !function_exists('get_post')) return false;
        $p=get_post(self::ID);
        return is_object($p) && (int)($p->ID ?? 0) === self::ID
            && ($p->post_type ?? '') === 'page'
            && ($p->post_status ?? '') === 'publish'
            && ($p->post_name ?? '') === 'na-ryby-eu-vse-pro-rybare';
    }

    public static function transform($html) {
        if (!is_string($html) || strlen($html) < 2500
            || substr_count($html, self::SOURCE_MARKER) !== 1
            || substr_count($html, self::MARKER) !== 0
            || substr_count($html, self::PROBLEMS_MARKER) !== 0
            || substr_count($html, self::PREVIOUS_PROBLEMS_MARKER) !== 0
            || substr_count($html, self::OLDER_PROBLEMS_MARKER) !== 0
            || substr_count($html, self::LEGACY_PROBLEMS_MARKER) !== 0
            || substr_count($html, self::OLDEST_PROBLEMS_MARKER) !== 0
            || substr_count($html, self::HERO) !== 1) return $html;
        $markerPos = strpos($html, self::SOURCE_MARKER);
        $at = strpos($html, self::HERO);
        $close = strpos($html, '</p>', $at);
        $category = strpos($html, 'Vybavení podle hlavních kategorií');
        if ($markerPos === false || $at === false || $close === false
            || $category === false || $at < $markerPos || $at > $markerPos + 5000
            || $category < $close || $close - $at > 300) return $html;
        // Expect plain introductory copy. Editorial markup and other changes
        // are protected rather than silently flattened or altered.
        if (strpos(substr($html,$at,$close-$at),'<') !== false) return $html;
        $insertAt=$close+strlen('</p>');
        $gift = strpos($html,self::GIFT_URL)===false && strpos($html,self::GIFT_MARKER)===false
            ? self::GIFT_INSERT."\n" : '';
        return substr($html,0,$insertAt)."\n".self::INSERT."\n"
            .$gift.self::PROBLEM_SHORTCUTS.substr($html,$insertAt);
    }

    public static function render($html) {
        return self::eligible() ? self::transform($html) : $html;
    }
}
NRY_Home_Advisor_Entry_118641_V1::boot();
