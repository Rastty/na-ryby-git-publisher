<?php
/**
 * Render-only correction of the fish length and weight table in post 56398.
 *
 * The stored table is wrong by multiples (pike 80 cm = 10 kg, catfish 100 cm = 20 kg).
 * Weights are computed as W[g] = a * L[cm, total length]^b with the length-weight
 * parameters published by FishBase (Froese et al., Bayesian estimates, read 2026-12-27).
 * Sturgeon and stone loach are left out: FishBase gives a wide estimate for the first
 * and the second does not grow to the sizes listed.
 * The post, its address and its links do not change. Once an editor corrects the stored
 * table or title, the matching part of this module stops acting. Rollback: remove the require_once.
 */
if (!defined('ABSPATH')) { exit; }

final class NRY_Fish_Weight_Table_56398_V1 {
    const ID = 56398;
    const MARKER = 'data-nry-fish-weight="v1"';
    const OLD_TITLE = 'Orientační tabulka pro délky a váhy ryb';
    const TITLE = 'Váha ryb podle délky: tabulka pro kapra, sumce a štiku';
    const DESCRIPTION = 'Kolik váží kapr 60 cm nebo sumec 150 cm? Tabulka délek a vah pro 13 druhů ryb: kapr, amur, sumec, štika, candát, lín, cejn, okoun a další.';

    public static function boot() {
        if (!function_exists('add_filter') || !function_exists('is_single')) return;
        add_filter('the_content', array(__CLASS__, 'render'), 30);
        add_filter('wpseo_title', array(__CLASS__, 'title'), 20);
        add_filter('wpseo_opengraph_title', array(__CLASS__, 'title'), 20);
        add_filter('wpseo_metadesc', array(__CLASS__, 'description'), 20);
        add_filter('wpseo_opengraph_desc', array(__CLASS__, 'og_description'), 20);
    }

    // Name => genitive for the heading, a, b, first and last length, step.
    public static function species() {
        return array(
            'Kapr' => array('kapra', 0.01778, 2.95, 30, 100, 10),
            'Sumec' => array('sumce', 0.00631, 2.99, 60, 240, 20),
            'Štika' => array('štiky', 0.00447, 3.08, 40, 120, 10),
            'Candát' => array('candáta', 0.00589, 3.12, 40, 100, 10),
            'Amur' => array('amura', 0.00933, 3.09, 50, 110, 10),
            'Lín' => array('lína', 0.01122, 3.02, 20, 60, 10),
            'Cejn' => array('cejna', 0.00759, 3.14, 20, 70, 10),
            'Okoun' => array('okouna', 0.00912, 3.11, 15, 50, 5),
            'Plotice' => array('plotice', 0.00741, 3.16, 15, 45, 5),
            'Pstruh duhový' => array('pstruha duhového', 0.00933, 3.03, 20, 70, 10),
            'Lipan' => array('lipana', 0.00741, 3.07, 20, 50, 5),
            'Jelec jesen' => array('jelce jesena', 0.00589, 3.15, 20, 60, 10),
            'Hrouzek' => array('hrouzka', 0.00708, 3.12, 10, 15, 5),
        );
    }

    public static function weight($name, $cm) {
        $all = self::species();
        $g = $all[$name][1] * pow($cm, $all[$name][2]);
        if ($g < 100) return number_format(max(5, round($g / 5) * 5), 0, ',', ' ') . ' g';
        if ($g < 995) return number_format(round($g / 10) * 10, 0, ',', ' ') . ' g';
        return number_format($g / 1000, $g < 9950 ? 1 : 0, ',', ' ') . ' kg';
    }

    public static function table() {
        $cell = 'padding:6px 10px;border:1px solid #d9e2da;text-align:left;';
        $out = '<div ' . self::MARKER . ' style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:8px 24px;align-items:start;">';
        foreach (self::species() as $name => $s) {
            $out .= '<div><h3>Váha ' . $s[0] . ' podle délky</h3><table style="width:100%;border-collapse:collapse;">'
                . '<thead><tr><th style="' . $cell . '">Délka</th><th style="' . $cell . '">Obvyklá váha</th></tr></thead><tbody>';
            for ($cm = $s[3]; $cm <= $s[4]; $cm += $s[5]) {
                $out .= '<tr><td style="' . $cell . '">' . $cm . ' cm</td><td style="' . $cell . '">' . self::weight($name, $cm) . '</td></tr>';
            }
            $out .= '</tbody></table></div>';
        }
        return $out . '</div><p>Délka se měří od špičky hlavy po konec ocasní ploutve. Váhy jsou vypočtené z průměrných vztahů délky a váhy, které pro jednotlivé druhy uvádí databáze '
            . '<a href="https://www.fishbase.se/" rel="nofollow noopener" target="_blank">FishBase</a>. Jde o průměr: dobře živená ryba může být znatelně těžší, vyhublá po zimě nebo po tření lehčí.</p>';
    }

    public static function answer() {
        return '<p><strong>Rychlá odpověď:</strong> Kapr dlouhý 60 cm váží obvykle kolem ' . self::weight('Kapr', 60) . ' a 80cm kapr kolem ' . self::weight('Kapr', 80)
            . '. Sumec má při 100 cm zhruba ' . self::weight('Sumec', 100) . ' a při 200 cm kolem ' . self::weight('Sumec', 200)
            . '. Štika dlouhá 80 cm váží přibližně ' . self::weight('Štika', 80) . ' a candát stejné délky ' . self::weight('Candát', 80)
            . '. Hodnoty pro 13 druhů najdete v <a href="#vaha-podle-delky">tabulkách níže</a>. Skutečná váha se liší podle kondice, potravy, vody i ročního období.</p>';
    }

    // Changes the text only while the wrong stored table is still there, and all parts or none.
    public static function apply($html) {
        if (!is_string($html) || strpos($html, self::MARKER) !== false) return $html;
        $edits = array(
            '~<figure class="wp-block-table">(?:(?!</figure>).)*?<td>Sumec</td>\s*<td>100 cm</td>\s*<td>20 kg</td>(?:(?!</figure>).)*</figure>~su' => self::table(),
            '~<p><strong>Rychlá odpověď:</strong> Tady nejde o přesnou vědu(?:(?!</p>).)*</p>~su' => self::answer(),
            '~<h2>Orientační tabulka: délka a váha ryb</h2>~u' => '<h2 id="vaha-podle-delky">Tabulka: kolik váží ryba podle délky</h2>',
            '~odhad 3,5 až 4,5 kg~u' => 'odhad 2,5 až 4 kg',
        );
        $result = $html;
        foreach ($edits as $pattern => $new) {
            $result = preg_replace_callback($pattern, function () use ($new) { return $new; }, $result, -1, $count);
            if ($result === null || $count !== 1) return $html;
        }
        return $result;
    }

    private static function here() {
        return is_single(self::ID) && (int) get_queried_object_id() === self::ID
            && !is_admin() && !is_preview();
    }

    public static function render($html) {
        if (!self::here() || !in_the_loop() || !is_main_query()) return $html;
        return self::apply($html);
    }

    public static function title($current) {
        return is_string($current) && trim($current) === self::OLD_TITLE && self::here() ? self::TITLE : $current;
    }

    public static function description($current) {
        return ($current === '' || $current === null || $current === false) && self::here() ? self::DESCRIPTION : $current;
    }

    // Yoast fills the shared description from the first paragraph when none is written.
    public static function og_description($current) {
        return (!is_string($current) || $current === '' || strpos($current, self::OLD_TITLE . ' Rychlá odpověď') === 0) && self::here()
            ? self::DESCRIPTION : $current;
    }
}
NRY_Fish_Weight_Table_56398_V1::boot();
