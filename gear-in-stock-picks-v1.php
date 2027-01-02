<?php
/**
 * Render-only: three goods in stock in four gear articles that had no shop link.
 * Parameters come from the descriptions in the shops' CJ product feeds, read on
 * CHECKED. No price and no claim of our own test. cj-article-sid-v1.php adds the
 * SID to the links. Stored posts do not change. Rollback: remove the require_once.
 */
if (!defined('ABSPATH')) { exit; }

final class NRY_Gear_In_Stock_Picks_V1 {
    const CHECKED = '27. 12. 2026';
    // Separate existing-buyer-guide note: exact stored source and slug only.
    const BUDGET_POST = 118507;
    const BUDGET_SLUG = 'nejlepsi-kaprove-pruty-do-3-000-kc-srovnani-a-vyber';
    const BUDGET_SOURCE_SHA = 'e4fcc02daed8fbfa082a891aac03c193c371b9725cd26ab8a9e26d2329a5b3ca';
    const BUDGET_MARKER = 'data-nry-rod-budget="v1"';
    const BUDGET_ANCHOR = '<p style="margin: 0 0 18px 0; color: #374151;">Nechceš pročítat celý článek? Tady je rychlý rozcestník. Ceny a dostupnost se mohou měnit, proto si vždy ověř aktuální detail v obchodě.</p>';
    const BUDGET_INSERT = '<p data-nry-rod-budget="v1"><strong>Rozpočet na dva pruty (příklad z 2. 1. 2027):</strong> V obchodě Parys byl set DAM Iconic2 1+1 za 1 999 Kč na externím skladě. Třídílný Delphin Etna Legend4ry stál 1 604 Kč za kus (4 ks na skladě), takže dva kusy vycházejí na 3 208 Kč před dopravou. Pokud je vašich 3 000 Kč rozpočet na celou dvojici, nikoli na jeden prut, vychází tento konkrétní set levněji; Delphin šetří hlavně místo při transportu (126 cm proti 185 cm u DAM). Pro termín dodání nebo aktuální cenu otevřete přímo příslušné tlačítko níže. U externího skladu počítejte s odlišnou dostupností; obchod avizoval inventuru 4.–6. 1. a odesílání objednávek od 7. 1. Nejde o garantovanou cenu ani termín.</p>';
    const MARKER = 'data-nry-gear-picks="v1"';
    const NET_VIDEO = 'https://www.youtube.com/watch?v=vbhYh_CXpa8';
    const NET_VIDEO_MARKER = 'data-nry-gear-video="v1"';
    const ADS = array('www.chytapust.cz' => 'https://www.tkqlhce.com/click-8287231-12347575?url=',
        'www.parys.cz' => 'https://www.tkqlhce.com/click-8287231-12923227?url=');
    const SHOPS = array('www.chytapust.cz' => 'Chyť a pusť', 'www.parys.cz' => 'Parys');

    public static function boot() {
        if (function_exists('add_action')) { add_action('wp', array(__CLASS__, 'register')); }
    }

    public static function register() {
        if (is_singular('post')) { add_filter('the_content', array(__CLASS__, 'render'), 90); }
    }

    public static function sets() {
        $chairs = array(
            'title' => 'Křesla s nejvyšší nosností, která jsme našli skladem',
            'intro' => 'Křeslo s uvedenou nosností 200 kg jsme v nabídce obchodů Chyť a pusť a Parys nenašli. Nejvýš byla tato. Pokud s oblečením a výbavou vážíte víc, než je uvedená nosnost, žádné z nich nekupujte a zeptejte se prodejce na pevnější model.',
            'items' => array(
                array('Mivardi Premium Quattro', 'Nosnost 175 kg, ocelový rám, hmotnost 6,3 kg, sedák 53 × 45 cm.', 'https://www.chytapust.cz/Rybarske-sedacky-a-kresla/Mivardi-Kreslo-Premium-Quattro'),
                array('Anaconda Rockhopper', 'Nosnost 170 kg, hmotnost 6,3 kg, sedák 50 × 50 cm ve výšce 35–53 cm.', 'https://www.parys.cz/anaconda-kreslo-rockhopper-p64582/'),
                array('Mivardi Comfort Quattro', 'Nosnost 160 kg, hmotnost 5,1 kg, sedák 55 × 45 cm ve výšce 37–56 cm.', 'https://www.chytapust.cz/Rybarske-sedacky-a-kresla/Mivardi-Kreslo-Comfort-Quattro'),
            ));
        return array(
            48584 => array('slug' => 'nejlepsi-rybarska-kresla-s-nosnosti-200-kg-porovnani-a-recenze') + $chairs,
            42419 => array('slug' => 'rybarska-vybava-pro-tezsi-postavy-kreslo-s-nosnosti-200-kg') + $chairs,
            47222 => array('slug' => 'nejlepsi-skladaci-rybarsky-podberak-pro-zacatecniky-i-profesionaly',
                'title' => 'Skládací podběráky, které jsme našli skladem',
                'intro' => 'Vybírejte podle velikosti ryb a podle toho, odkud lovíte.',
                'video' => true,
                'items' => array(
                    array('Westin W3 CR Foldable, velikost L', 'Největší ze tří: hlava 60 × 70 cm, hloubka 65 cm, rukojeť 90–150 cm, pogumovaná síťka bez uzlů.', 'https://www.chytapust.cz/Rybarske-podberaky/Westin-Skladaci-podberak-W3-CR-Foldable-Landing-Net-vel-L'),
                    array('Delphin Halfer', 'Na přívlač ze břehu i z lodi: hlava 60 × 50 cm, celková délka 190 cm (nejde o délku samotné rukojeti), teleskopická rukojeť, pogumovaná síťka.', 'https://www.chytapust.cz/Rybarske-podberaky/Delphin-Podberak-Halfer-190cm-60x50cm'),
                    array('Delphin FoldSpin', 'Malý podběrák na brodění: hlava 40 × 40 cm, délka 70 cm, klip na opasek, rozloží se jednou rukou.', 'https://www.parys.cz/delphin-privlacovy-podberak-foldspin-40x40-cm-70-cm-p232871/'),
                )),
            36350 => array('slug' => 'nejlepsi-teleskopicke-pruty-na-trhu-porovnani-a-recenze',
                'title' => 'Teleskopické pruty, které jsme našli skladem',
                'intro' => 'Nejdřív si ujasněte, co budete házet. Vrhací zátěž rozhoduje víc než značka.',
                'items' => array(
                    array('Zebco Trophy X Tele 2,7 m, 10–40 g', 'Na lehčí nástrahy a cesty, karbonový blank.', 'https://www.chytapust.cz/Teleskopicke-pruty/Zebco-Prut-Trophy-X-Tele-2-7m-10-40g'),
                    array('Delphin Partisan Tele 3 m, 100 g', 'Kaprařský teleskop, očka s výplní SIC.', 'https://www.chytapust.cz/Teleskopicke-pruty/Delphin-Prut-Partisan-Tele-300cm-100g-58341'),
                    array('Shakespeare Cypry Carp Tele 3,3 m, 3 lb', 'Kaprový prut pro omezený rozpočet, uhlíkový blank, rukojeť EVA.', 'https://www.chytapust.cz/Teleskopicke-pruty/Shakespeare-Prut-Cypry-Carp-Tele-3-3m-3lb'),
                )),
        );
    }

    public static function panel($set) {
        $rows = '';
        foreach ($set['items'] as $item) {
            $host = (string)parse_url($item[2], PHP_URL_HOST);
            $rows .= '<li style="margin:0 0 14px"><strong>' . htmlspecialchars($item[0], ENT_QUOTES, 'UTF-8') . '</strong><br>'
                . htmlspecialchars($item[1], ENT_QUOTES, 'UTF-8') . '<br><a href="' . self::ADS[$host] . rawurlencode($item[2])
                . '" rel="sponsored nofollow noopener" target="_blank" style="display:inline-block;padding:10px 0">Zobrazit v obchodě ' . self::SHOPS[$host] . '</a></li>';
        }
        // The one published model-comparison video belongs only to the landing-net panel.
        $video = !empty($set['video']) ? '<p ' . self::NET_VIDEO_MARKER . ' style="margin:12px 0">190 cm u Delphinu značí celkovou délku, zatímco 90–150 cm u Westinu je rozsah rukojeti. '
            . '<a href="' . self::NET_VIDEO . '">Podívejte se na sedmiminutové srovnání Westin vs Delphin a tři situace u vody (YouTube).</a></p>' : '';
        return '<section ' . self::MARKER . ' style="border:1px solid #cdd8d0;border-radius:8px;padding:16px 18px;margin:20px 0">'
            . '<h2 style="margin-top:0">' . htmlspecialchars($set['title'], ENT_QUOTES, 'UTF-8') . '</h2><p>' . htmlspecialchars($set['intro'], ENT_QUOTES, 'UTF-8') . '</p>'
            . '<ul style="padding-left:20px;margin:0">' . $rows . '</ul>' . $video
            . '<p style="font-size:.9em;margin:8px 0 0">Údaje podle popisu prodejců, sklad ověřen ' . self::CHECKED . '. Výrobky jsme sami netestovali. Odkazy jsou partnerské: když přes ně nakoupíte, můžeme dostat provizi, cena se vám nezvýší.</p></section>';
    }

    // After the first paragraph, so that the article still starts with its own words.
    public static function insert($html, $id) {
        $sets = self::sets();
        if (!is_string($html) || !isset($sets[$id]) || strpos($html, self::MARKER) !== false) { return $html; }
        $at = stripos($html, '</p>');
        return $at === false ? $html : substr($html, 0, $at + 4) . self::panel($sets[$id]) . substr($html, $at + 4);
    }

    public static function budget_note($html, $source_hash) {
        if (!is_string($html) || !is_string($source_hash) || !hash_equals(self::BUDGET_SOURCE_SHA, $source_hash)
            || strpos($html, self::BUDGET_MARKER) !== false || substr_count($html, self::BUDGET_ANCHOR) !== 1) { return $html; }
        return str_replace(self::BUDGET_ANCHOR, self::BUDGET_ANCHOR . self::BUDGET_INSERT, $html);
    }

    public static function render($html) {
        if (is_admin() || is_feed() || is_preview() || !is_singular('post') || !in_the_loop() || !is_main_query()
            || rtrim(home_url('/'), '/') !== 'https://na-ryby.eu') { return $html; }
        $id = (int)get_queried_object_id();
        if ($id === self::BUDGET_POST) {
            if ((int)get_the_ID() !== $id || get_post_status($id) !== 'publish'
                || get_post_field('post_name', $id) !== self::BUDGET_SLUG) { return $html; }
            $raw = get_post_field('post_content', $id, 'raw');
            return is_string($raw) ? self::budget_note($html, hash('sha256', $raw)) : $html;
        }
        $sets = self::sets();
        if (!isset($sets[$id]) || (int)get_the_ID() !== $id
            || get_post_field('post_name', $id) !== $sets[$id]['slug']) { return $html; }
        return self::insert($html, $id);
    }
}
NRY_Gear_In_Stock_Picks_V1::boot();
