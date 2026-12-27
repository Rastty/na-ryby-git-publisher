<?php
/**
 * Render-only: links to matching shop categories in gear articles without a
 * commission link: named articles first, then whole gear topics. Recipes never. No price, stock or claim of our own test. An article
 * that already has our CJ link stays as it is. cj-article-sid-v1.php adds the
 * SID. Stored posts do not change. Rollback: remove the require_once.
 */
if (!defined('ABSPATH')) { exit; }

final class NRY_Gear_Category_Links_V1 {
    const MARKER = 'data-nry-gear-categories="v1"';
    const LINK = 'https://www.tkqlhce.com/click-8287231-12923227?url=';

    public static function boot() {
        if (function_exists('add_action')) { add_action('wp', array(__CLASS__, 'register')); }
    }

    // After the other content modules (at most 100), before the SID module.
    public static function register() {
        if (is_singular('post')) { add_filter('the_content', array(__CLASS__, 'render'), PHP_INT_MAX - 1); }
    }

    // Address of the article => heading, one sentence, shop category => label.
    public static function sets() {
        $lure = array('Výbava na přívlač', 'Prut a naviják vybírejte jako dvojici podle vrhací zátěže nástrah, se kterými budete chytat.',
            array('privlacove-pruty' => 'Přívlačové pruty', 'privlacove-navijaky-c421' => 'Přívlačové navijáky'));
        return array(
            'jak-pouzivat-rybarske-hlasice-zaberu-prakticky-navod-pro-zacatecniky' => array('Kde vybrat hlásič záběru',
                'Než objednáte sadu, spočítejte, kolik prutů opravdu používáte, a ověřte, že hlásiče půjdou našroubovat na váš stojan.',
                array('signalizatory-zaberu-c469' => 'Signalizátory záběru', 'sady-signalizatoru' => 'Sady signalizátorů')),
            'navod-jak-spravne-umistit-pruty-na-stojan-na-dva-pruty' => array('Stojany a hlásiče',
                'U stojanu porovnejte rozpětí hrazd s délkou svých prutů a stabilitu na povrchu, na kterém nejčastěji chytáte.',
                array('stojany-na-pruty' => 'Stojany na pruty', 'signalizatory-zaberu-c469' => 'Signalizátory záběru')),
            'kvalitni-detske-rybarske-kreslo-od-renomovaneho-vyrobce' => array('Křesla a pruty pro děti',
                'U křesla zkontrolujte výšku sedáku a nosnost. Dítě má dosáhnout nohama na zem.',
                array('rybarska-kresla-c306' => 'Rybářská křesla', 'detske-rybarske-pruty-c569' => 'Dětské pruty')),
            'jaky-je-rozdil-mezi-progresivni-a-parabolickou-akci-prutu-a-kterou-zvolit-pro-vas-styl-rybolovu' => array('Pruty podle způsobu lovu',
                'Akci prutu hledejte v popisu konkrétního modelu, u každého způsobu lovu se nabídka liší.',
                array('privlacove-pruty' => 'Přívlačové pruty', 'kaprove-pruty' => 'Kaprové pruty', 'feederove-pruty' => 'Feederové pruty')),
            'orientacni-tabulka-pro-delky-a-vahy-ryb' => array('Přesnější než tabulka',
                'Tabulka dává jen odhad. Skutečnou hmotnost zjistíte vážením, rybu při něm mějte na mokré podložce.',
                array('vahy' => 'Rybářské váhy', 'podlozky-na-ryby' => 'Podložky na ryby')),
            '5-tipu-pro-uspesny-lov-kapra-na-halibut-pelety-v-zime' => array('Kde vybrat pelety',
                'V zimě kupujte raději menší balení a menší průměr, krmíte jen málo.',
                array('halibut-pelety' => 'Halibut pelety')),
            'muskareni-v-zime-jak-vyuzit-i-chladne-obdobi-pro-rybareni' => array('Výbava na muškaření',
                'Prut, naviják a šňůra k sobě musí sedět třídou AFTMA.',
                array('muskarske-pruty' => 'Muškařské pruty', 'muskarske-navijaky' => 'Muškařské navijáky', 'muskarske-snury' => 'Muškařské šňůry')),
            'top-5-nejdrazsich-prutu-na-svete-podrobny-prehled-cen-a-specifikaci' => array('Pruty pro běžné chytání',
                'Vybírejte nejdřív podle způsobu lovu a vrhací zátěže, teprve potom podle značky.',
                array('kaprove-pruty' => 'Kaprové pruty', 'privlacove-pruty' => 'Přívlačové pruty', 'feederove-pruty' => 'Feederové pruty')),
            'zimni-privlac-na-brnenskych-vodach-zajimavosti-a-tipy-pro-mistni-rybare' => $lure,
            'nejlepsi-mista-pro-lov-privlaci-v-jiznich-cechach' => $lure,
            'nejlepsi-mista-pro-rybareni-na-privlac-v-ceske-republice' => $lure,
        );
    }

    // Topic (category of the article) => the same three parts. The first match wins.
    public static function topics() {
        $sets = self::sets();
        return array(
            'signalizatory' => $sets['jak-pouzivat-rybarske-hlasice-zaberu-prakticky-navod-pro-zacatecniky'],
            'muskarina' => $sets['muskareni-v-zime-jak-vyuzit-i-chladne-obdobi-pro-rybareni'],
            'navijaky' => array('Navijáky podle způsobu lovu', 'Velikost a převod hledejte v popisu konkrétního modelu, u každého způsobu lovu se nabídka liší.',
                array('kaprove-navijaky-c459' => 'Kaprové navijáky', 'privlacove-navijaky-c421' => 'Přívlačové navijáky', 'feederove-navijaky-c443' => 'Feederové navijáky')),
            'privlac' => $sets['nejlepsi-mista-pro-rybareni-na-privlac-v-ceske-republice'],
            'kaprarina' => array('Výbava na kapra', 'Prut a naviják mají sedět k sobě, podložku mějte připravenou ještě před záběrem.',
                array('kaprove-pruty' => 'Kaprové pruty', 'kaprove-navijaky-c459' => 'Kaprové navijáky', 'podlozky-na-ryby' => 'Podložky na ryby')),
            'pruty' => array('Pruty podle způsobu lovu', 'Rozhodněte se nejdřív pro způsob lovu a vrhací zátěž, teprve potom pro značku.',
                array('kaprove-pruty' => 'Kaprové pruty', 'privlacove-pruty' => 'Přívlačové pruty', 'feederove-pruty' => 'Feederové pruty')),
        );
    }

    // Frozen, protected, or shown by another module of this plugin.
    const LEFT_OUT = array(38064, 42671, 44102);

    public static function pick($id, $slug, $has) {
        $sets = self::sets();
        if (in_array($id, self::LEFT_OUT, true)) { return null; }
        if (isset($sets[$slug])) { return $sets[$slug]; }
        if ($has('rybi-recepty') || preg_match('~recept|uvarit|upect|peceni|smazen~', $slug)) { return null; }
        foreach (self::topics() as $topic => $set) { if ($has($topic)) { return $set; } }
        return null;
    }

    public static function panel($set) {
        $rows = '';
        foreach ($set[2] as $path => $label) {
            $rows .= '<li style="margin:0 0 8px"><a href="' . self::LINK . rawurlencode('https://www.parys.cz/' . $path . '/')
                . '" rel="sponsored nofollow noopener" target="_blank" style="display:inline-block;padding:8px 0">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</a></li>';
        }
        return '<section ' . self::MARKER . ' style="border:1px solid #cdd8d0;border-radius:8px;padding:16px 18px;margin:20px 0">'
            . '<h2 style="margin-top:0">' . htmlspecialchars($set[0], ENT_QUOTES, 'UTF-8') . '</h2><p>' . htmlspecialchars($set[1], ENT_QUOTES, 'UTF-8') . '</p>'
            . '<ul style="padding-left:20px;margin:0">' . $rows . '</ul>'
            . '<p style="font-size:.9em;margin:8px 0 0">Partnerské odkazy do obchodu Parys: když přes ně nakoupíte, můžeme dostat provizi, cena se vám nezvýší.</p></section>';
    }

    // In front of the second heading, so that the answer comes first; without one at the end.
    public static function insert($html, $set) {
        if (!is_string($html) || !$set || strpos($html, self::MARKER) !== false
            || preg_match('~/click-8287231-|//go\.dognet\.|//ehub\.cz/|//www\.booking\.com/~i', $html)) { return $html; }
        $at = preg_match_all('~<h2\b~i', $html, $m, PREG_OFFSET_CAPTURE) > 1 ? $m[0][1][1] : strlen($html);
        return substr($html, 0, $at) . self::panel($set) . substr($html, $at);
    }

    public static function render($html) {
        if (is_admin() || is_feed() || is_preview() || !is_singular('post') || !in_the_loop() || !is_main_query()
            || rtrim(home_url('/'), '/') !== 'https://na-ryby.eu') { return $html; }
        $id = (int)get_queried_object_id();
        if ($id < 1 || (int)get_the_ID() !== $id) { return $html; }
        return self::insert($html, self::pick($id, get_post_field('post_name', $id), function ($topic) use ($id) { return has_category($topic, $id); }));
    }
}
NRY_Gear_Category_Links_V1::boot();
