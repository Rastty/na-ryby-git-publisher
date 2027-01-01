<?php
/**
 * Render-only replacement of the carp depth article (post 105991).
 *
 * The stored text contradicts itself (summer 3-6, 1-3, 3-5 and 2-4 m) and ends with a
 * summary about sustainable development. The owner approved this text on 2027-01-01.
 * Both shop buttons and both pictures are taken from the stored post; the address stays.
 * Once an editor changes the stored text, title or description, the matching part of
 * this module stops acting. Rollback: remove the require_once.
 */
if (!defined('ABSPATH')) { exit; }

final class NRY_Carp_Depth_Article_105991_V1 {
    const ID = 105991;
    const MARKER = 'data-nry-carp-depth="v1"';
    const OLD_TITLE = 'jaká hloubka je ideální pro lov kaprů';
    const TITLE = 'V jaké hloubce chytat kapry: jaro, léto, podzim a zima';
    const OLD_DESCRIPTION = 'Ideální hloubka pro lov kaprů se pohybuje mezi 1 a 3 metry';
    const DESCRIPTION = 'Jedna ideální hloubka pro kapra neexistuje. V teplé části roku začněte na mělčině, v zimě hlouběji. Co ukázalo sledování kaprů a jak hloubku najít na své vodě.';
    const DISCLOSURE = '<p style="text-align:center;font-size:14px;">Partnerský odkaz: z nákupu můžeme mít provizi, cena se pro vás nemění.</p>';

    public static function boot() {
        if (!function_exists('add_filter') || !function_exists('is_single')) { return; }
        add_filter('the_content', array(__CLASS__, 'render'), 30);
        add_filter('the_title', array(__CLASS__, 'post_title'), 20, 2);
        add_filter('wpseo_title', array(__CLASS__, 'page_title'), 20);
        add_filter('wpseo_opengraph_title', array(__CLASS__, 'page_title'), 20);
        add_filter('wpseo_metadesc', array(__CLASS__, 'description'), 20);
        add_filter('wpseo_opengraph_desc', array(__CLASS__, 'description'), 20);
    }

    private static function table() {
        $cell = 'padding:8px 10px;border:1px solid #d9e2da;text-align:left;vertical-align:top;';
        $rows = array(
            array('Jaro', 'Mělké zátoky a místa s rostlinami', 'Kapři se tam shromažďují před třením a během něj'),
            array('Léto', 'Ve dne mělčina, v noci i hlubší místa u dna', 'Kapři během dne a noci mění hloubku'),
            array('Podzim', 'Přechod mezi mělčinou a hloubkou', 'Ryby se postupně stahují od břehu'),
            array('Zima', 'Hlubší voda dál od břehu, ne nutně nejhlubší místo', 'Kapři se shlukují a na většině vody nejsou'),
        );
        $out = '<div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;"><thead><tr>';
        foreach (array('Období', 'Kde začít', 'Proč') as $head) { $out .= '<th scope="col" style="' . $cell . '">' . $head . '</th>'; }
        $out .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $out .= '<tr><td style="' . $cell . '">' . implode('</td><td style="' . $cell . '">', $row) . '</td></tr>';
        }
        return $out . '</tbody></table></div>';
    }

    // $top and $bottom are the stored buttons, $images the two stored pictures.
    public static function article($top, $bottom, $images) {
        $source = function ($url, $name) { return '<a href="' . $url . '" target="_blank" rel="noopener">' . $name . '</a>'; };
        return '<div ' . self::MARKER . '>'
            . '<h2>V jaké hloubce kapry hledat</h2>'
            . '<p>Jedna ideální hloubka pro kapra neexistuje. V teplé části roku začněte na mělčině, zhruba do 3 metrů, v zimě hledejte hlouběji. Vždy ale záleží na tom, jak hluboká je vaše voda.</p>'
            . '<p style="text-align:center;">' . $top . '</p>' . self::DISCLOSURE
            . '<p>Dobře je to vidět na německém jezeře Kleiner Döllnsee. Vědci tam v roce 2015 sledovali 36 dospělých kaprů. Jezero má v nejhlubším místě 7,8 metru. V lednu se kapři drželi průměrně v 5,2 metru, v červnu v 1,5 metru. Ani v zimě přitom nestáli úplně nejhlouběji.</p>'
            . '<h2>Kde začít podle ročního období</h2>' . self::table()
            . '<p>Berte tabulku jako začátek hledání, ne jako pravidlo. Na mělkém rybníku může být i v zimě nejhlubší místo jen dva metry.</p>'
            . '<p>' . $images[0] . '</p>'
            . '<h2>Den a noc</h2>'
            . '<p>Ve španělské nádrži Flix sledovali vědci kapry devatenáct měsíců. V teplé části roku byli ve dne častěji v mělčí vodě a v noci hlouběji u dna. V zimě se tento rozdíl téměř ztratil. Při silnějším průtoku se kapři drželi mělčeji.</p>'
            . '<p>Na jiné vodě to může být jinak. Pokud vám ale v létě v noci přestanou jezdit mělčiny, zkuste jeden prut položit hlouběji.</p>'
            . '<h2>Jak najít správnou hloubku na své vodě</h2><ol>'
            . '<li><strong>Zjistěte hloubku a dno.</strong> Pomůže <a href="https://na-ryby.eu/marker-float-pro-kaprare-co-z-dna-opravdu-vyctes/">marker float</a> nebo echolot.</li>'
            . '<li><strong>Hledejte změnu.</strong> Zajímavá je hrana, lavice nebo přechod mezi bahnem a tvrdším dnem. Jak je poznat, radí článek o <a href="https://na-ryby.eu/tvrde-vs-mekke-dno-na-echolotu-jak-poznat-hranu-bahno-sterk-a-kamen/">tvrdém a měkkém dnu na echolotu</a>.</li>'
            . '<li><strong>Dejte každý prut jinam.</strong> Jeden položte na mělčinu, druhý na hranu nebo pod ni.</li>'
            . '<li><strong>Sledujte vodu.</strong> Výskoky, bubliny a zakalená voda prozradí víc než tabulka.</li>'
            . '<li><strong>Zapisujte si záběry.</strong> Hloubka, hodina a počasí po několika výpravách ukážou, co na vaší vodě platí.</li></ol>'
            . '<p>Počet prutů a pravidla pro zimní lov se liší podle revíru, proto si je předem ověřte.</p>'
            . '<h2>Časté chyby</h2><ul>'
            . '<li><strong>Stejná hloubka celý rok.</strong> Co fungovalo v červnu, v lednu nejspíš fungovat nebude.</li>'
            . '<li><strong>Vždy na nejhlubší místo.</strong> V létě může být u dna hluboké vody málo kyslíku.</li>'
            . '<li><strong>Oba pruty vedle sebe.</strong> Nezjistíte pak, jestli ryby nejsou o dva metry výš.</li></ul>'
            . '<p>' . $images[1] . '</p>'
            . '<h2>Časté otázky</h2>'
            . '<h3>V jaké hloubce chytat kapry v létě?</h3><p>Začněte zhruba do 3 metrů, hlavně ve dne. V noci zkuste i hlubší místa u dna.</p>'
            . '<h3>V jaké hloubce jsou kapři v zimě?</h3><p>Většinou hlouběji než v létě a ve skupinách. V jezeře s největší hloubkou 7,8 metru to bylo v lednu průměrně 5,2 metru.</p>'
            . '<h3>Je lepší mělčina, nebo hloubka?</h3><p>Záleží na období, denní době a vodě. Nejrychleji to zjistíte, když na začátku chytáte ve dvou různých hloubkách.</p>'
            . '<p style="text-align:center;">' . $bottom . '</p>' . self::DISCLOSURE
            . '<h2>Zdroje</h2><ul>'
            . '<li>' . $source('https://pmc.ncbi.nlm.nih.gov/articles/PMC10502983', 'Sledování kaprů v jezeře Kleiner Döllnsee') . ': hloubky v lednu a červnu</li>'
            . '<li>' . $source('https://dugi-doc.udg.edu/handle/10256/12998', 'Benito a kol., 2015, nádrž Flix') . ': den a noc, vliv průtoku</li>'
            . '<li>' . $source('https://www.usgs.gov/publications/seasonal-distribution-aggregation-and-habitat-selection-common-carp-clear-lake-iowa', 'Penne a Pierce, 2008, Clear Lake') . ': mělčiny na jaře, shluky dál od břehu v zimě</li></ul>'
            . '<p>Rady k podzimu, rozmístění prutů a čtení vody jsou praktická doporučení, ne výsledky těchto studií.</p></div>';
    }

    // Replaces only the span between the two stored buttons, and only the known stored text.
    public static function apply($html) {
        if (!is_string($html) || strpos($html, self::MARKER) !== false) { return $html; }
        foreach (array('použít techniku deštníku', 'Článek se zaměřuje na význam udržitelného rozvoje') as $old) {
            if (substr_count($html, $old) !== 1) { return $html; }
        }
        $button = '<p[^>]*>\s*(<a\s[^>]*href="https://na-ryby\.eu/lov-kapra"(?:(?!</a>).)*</a>)';
        if (preg_match_all('~' . $button . '~su', $html, $found, PREG_OFFSET_CAPTURE) !== 2) { return $html; }
        $start = $found[0][0][1];
        $end = $found[0][1][1] + strlen($found[0][1][0]);
        $span = substr($html, $start, $end - $start);
        if (strpos($span, 'použít techniku deštníku') === false || strpos($span, 'udržitelného rozvoje') === false
            || preg_match_all('~<img\b[^>]*>~i', $span, $images) !== 2) { return $html; }
        $buttons = array();
        foreach ($found[1] as $link) { $buttons[] = preg_replace('~^<a\s~', '<a rel="sponsored nofollow" ', $link[0]); }
        return substr($html, 0, $start) . self::article($buttons[0], $buttons[1], $images[0]) . substr($html, $end);
    }

    private static function here() {
        return is_single(self::ID) && (int) get_queried_object_id() === self::ID && !is_admin() && !is_preview();
    }

    public static function render($html) {
        if (!self::here() || is_feed() || (int) get_the_ID() !== self::ID || !in_the_loop() || !is_main_query()) { return $html; }
        return self::apply($html);
    }

    public static function post_title($title, $id = 0) {
        return (int) $id === self::ID && !is_admin() && is_string($title) && trim($title) === self::OLD_TITLE ? self::TITLE : $title;
    }

    public static function page_title($title) {
        return self::here() ? self::post_title($title, self::ID) : $title;
    }

    public static function description($current) {
        return is_string($current) && strpos($current, self::OLD_DESCRIPTION) === 0 && self::here() ? self::DESCRIPTION : $current;
    }
}
NRY_Carp_Depth_Article_105991_V1::boot();
