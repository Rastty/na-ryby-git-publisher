<?php
/**
 * Render-only: links to matching shop categories in gear articles without a
 * commission link that people saw in Google. No price, stock or claim of our own test. An article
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

    // Heading, one sentence, shop category => label, numbers of the articles. Only articles
    // that people saw in Google (28 days before 24. 12. 2026) and that had no commission link.
    // Left out: recipes, frozen 38064 and 42671, protected 44102, articles run by another module.
    public static function sets() {
        return array(
            array('Kde vybrat hlásič záběru',
                'Než objednáte sadu, spočítejte, kolik prutů opravdu používáte, a ověřte, že hlásiče půjdou našroubovat na váš stojan.',
                array('signalizatory-zaberu-c469' => 'Signalizátory záběru', 'sady-signalizatoru' => 'Sady signalizátorů'),
                array(51918, 52458, 118316)),
            array('Stojany a hlásiče',
                'U stojanu porovnejte rozpětí hrazd s délkou svých prutů a stabilitu na povrchu, na kterém nejčastěji chytáte.',
                array('stojany-na-pruty' => 'Stojany na pruty', 'signalizatory-zaberu-c469' => 'Signalizátory záběru'),
                array(36580)),
            array('Křesla a pruty pro děti',
                'U křesla zkontrolujte výšku sedáku a nosnost. Dítě má dosáhnout nohama na zem.',
                array('rybarska-kresla-c306' => 'Rybářská křesla', 'detske-rybarske-pruty-c569' => 'Dětské pruty'),
                array(49530)),
            array('Pruty pro děti',
                'Prut má dítě udržet samo, proto hlídejte hlavně délku a hmotnost.',
                array('detske-rybarske-pruty-c569' => 'Dětské pruty'),
                array(39601, 50873)),
            array('Přesnější než tabulka',
                'Tabulka dává jen odhad. Skutečnou hmotnost zjistíte vážením, rybu při něm mějte na mokré podložce.',
                array('vahy' => 'Rybářské váhy', 'podlozky-na-ryby' => 'Podložky na ryby'),
                array(56398)),
            array('Kde vybrat pelety',
                'V zimě kupujte raději menší balení a menší průměr, krmíte jen málo.',
                array('halibut-pelety' => 'Halibut pelety'),
                array(41293)),
            array('Výbava na muškaření',
                'Prut, naviják a šňůra k sobě musí sedět třídou AFTMA.',
                array('muskarske-pruty' => 'Muškařské pruty', 'muskarske-navijaky' => 'Muškařské navijáky', 'muskarske-snury' => 'Muškařské šňůry'),
                array(44110, 14337, 44548, 51976, 52867, 103016, 112564)),
            array('Navijáky podle způsobu lovu',
                'Velikost a převod hledejte v popisu konkrétního modelu, u každého způsobu lovu se nabídka liší.',
                array('kaprove-navijaky-c459' => 'Kaprové navijáky', 'privlacove-navijaky-c421' => 'Přívlačové navijáky', 'feederove-navijaky-c443' => 'Feederové navijáky'),
                array(38954, 43319, 49523, 118329)),
            array('Péče o naviják',
                'Olej a vazelínu volte podle návodu výrobce, náhradní cívku podle přesného modelu.',
                array('prislusenstvi-k-navijakum' => 'Příslušenství k navijákům', 'nahradni-civky' => 'Náhradní cívky'),
                array(35749, 55018, 117679)),
            array('Výbava na přívlač',
                'Prut a naviják vybírejte jako dvojici podle vrhací zátěže nástrah, se kterými budete chytat.',
                array('privlacove-pruty' => 'Přívlačové pruty', 'privlacove-navijaky-c421' => 'Přívlačové navijáky'),
                array(58885, 38653, 58912, 34902, 37867, 47298, 51928, 54163, 54930, 55038, 55484, 63251)),
            array('Výbava na kapra',
                'Prut a naviják mají sedět k sobě, podložku mějte připravenou ještě před záběrem.',
                array('kaprove-pruty' => 'Kaprové pruty', 'kaprove-navijaky-c459' => 'Kaprové navijáky', 'podlozky-na-ryby' => 'Podložky na ryby'),
                array(35334, 41560, 49289, 36705, 46694, 49116, 49135, 50634, 52468, 55232)),
            array('Kde vybrat boilies a pelety',
                'Začněte menším balením a na nové vodě nejdřív ověřte, na co ryby berou.',
                array('boilies' => 'Boilies', 'pelety' => 'Pelety'),
                array(42705, 47794)),
            array('Háčky na boilies',
                'Čísla velikostí se mezi výrobci liší, porovnejte proto i rozměr v popisu.',
                array('hacky-s-ockem' => 'Háčky s očkem'),
                array(119572)),
            array('Feederové pruty',
                'Vybírejte podle zátěže krmítka, se kterým budete chytat.',
                array('feederove-pruty' => 'Feederové pruty'),
                array(40942)),
            array('Teleskopické pruty',
                'Porovnejte vrhací zátěž a délku ve složeném stavu.',
                array('teleskopicke-pruty' => 'Teleskopické pruty'),
                array(38309)),
            array('Pruty na dírky',
                'Rozhoduje citlivá špička a krátká délka.',
                array('pruty-na-dirky-c560' => 'Pruty na dírky'),
                array(53922)),
            array('Pruty podle způsobu lovu',
                'Rozhodněte se nejdřív pro způsob lovu a vrhací zátěž, teprve potom pro značku.',
                array('kaprove-pruty' => 'Kaprové pruty', 'privlacove-pruty' => 'Přívlačové pruty', 'feederove-pruty' => 'Feederové pruty'),
                array(48031, 42252, 34654, 34754, 34943, 35013, 40381, 43545, 44675, 45683, 50581, 52094, 53984, 90676)),
        );
    }

    public static function pick($id) {
        foreach (self::sets() as $set) { if (in_array($id, $set[3], true)) { return $set; } }
        return null;
    }

    public static function panel($set) {
        $rows = '';
        foreach ($set[2] as $path => $label) {
            $rows .= '<li style="margin:0 0 8px"><a href="' . self::LINK . rawurlencode('https://www.parys.cz/' . $path . '/')
                . '" rel="sponsored nofollow noopener" target="_blank" style="display:inline-block;padding:8px 0">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</a></li>';
        }
        return '<section ' . self::MARKER . ' style="border:1px solid #cdd8d0;border-radius:8px;padding:16px 18px;margin:20px 0;background:#fff;color:#222">'
            . '<h2 style="margin-top:0">' . htmlspecialchars($set[0], ENT_QUOTES, 'UTF-8') . '</h2><p>' . htmlspecialchars($set[1], ENT_QUOTES, 'UTF-8') . '</p>'
            . '<ul style="padding-left:20px;margin:0">' . $rows . '</ul>'
            . '<p style="font-size:.9em;margin:8px 0 0">Partnerské odkazy do obchodu Parys: když přes ně nakoupíte, můžeme dostat provizi, cena se vám nezvýší.</p></section>';
    }

    // In front of the second heading, so that the answer comes first; without one at the end.
    public static function insert($html, $set) {
        if (!is_string($html) || !$set || strpos($html, self::MARKER) !== false
            || preg_match('~/click-8287231-|//go\.dognet\.|//ehub\.cz/|//www\.booking\.com/~i', $html)) { return $html; }
        $at = preg_match_all('~<h2\b~i', $html, $m, PREG_OFFSET_CAPTURE) > 1 ? $m[0][1][1] : strlen($html);
        // Not inside the frame that belongs to the heading.
        $at -= strlen(preg_match('~(?:<(?:div|section|p)\b[^>]*>\s*)+$~i', substr($html, 0, $at), $open) ? $open[0] : '');
        return substr($html, 0, $at) . self::panel($set) . substr($html, $at);
    }

    public static function render($html) {
        if (is_admin() || is_feed() || is_preview() || !is_singular('post') || !in_the_loop() || !is_main_query()
            || rtrim(home_url('/'), '/') !== 'https://na-ryby.eu') { return $html; }
        $id = (int)get_queried_object_id();
        if ($id < 1 || (int)get_the_ID() !== $id) { return $html; }
        return self::insert($html, self::pick($id));
    }
}
NRY_Gear_Category_Links_V1::boot();
