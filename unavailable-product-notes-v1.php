<?php
/**
 * Render-only: a short dated note after links to products that Chyť a pusť did
 * not sell on CHECKED, with a link to similar goods in the same shop category.
 * The list comes from scripts/report-unavailable-products.py, whose weekly report
 * also says when a listed product is back. Article text and existing links stay.
 * cj-article-sid-v1.php adds the SID. Rollback: remove the require_once.
 */
if (!defined('ABSPATH')) { exit; }

final class NRY_Unavailable_Product_Notes_V1 {
    const CHECKED = '1. 1. 2027';
    const MARKER = 'data-nry-unavailable="v1"';
    const AD = 'https://www.tkqlhce.com/click-8287231-12347575?url=';
    // Frozen measurements and articles reserved by other work, as in cj-article-sid-v1.php.
    const EXCLUDED = array(38064, 42671, 44102, 45602, 115678, 118218, 118507, 118554, 119594, 119598);
    // Shop category => products, separated by spaces.
    const GONE = array(
        'Baterie-nabijecky-k-elektromotorum' => 'A2D2-Baterie-LiFePO4-12-8V-100Ah-M8-Size-of-75Ah',
        'Bivaky' => 'Fox-Bivak-Frontier-X-67562 Fox-Bivak-Frontier-X-Camo-Prehoz-Camo-Vapour-Peak Fox-Bivak-Frontier-XD Fox-Bivak-Retreat-2-Man Giants-Fishing-Bivak-CLX-Bivvy-1Man Giants-Fishing-Bivak-Deluxe-QT-Bivvy-2-Man Giants-Fishing-Bivak-Luxury-2-Man-Bivvy Giants-Fishing-Bivak-MX-Dome-Bivvy-2-Man Giants-Fishing-Bivak-Monster-Bivvy-2-5-Man-47523 Giants-Fishing-Bivak-Monster-Bivvy-2-5-Man-druhy-plast-Zdarma Mivardi-Bivak-New-Dynasty Mivardi-Bivak-New-Dynasty-XL Nash-Bivak-Titan-Hide-Pro Nash-Bivak-Titan-Hide-Pro-XL Nash-Bivak-Titan-T2-Mk-II Prologic-Bivak-C-Series-Bivvy-2-man Prologic-Bivak-Cruzade-Bivvy-W-Overwrap-1Man-prehoz-zdarma Prologic-Bivak-Cruzade-Bivvy-W-Overwrap-2-Man Trakker-Bivak-Tempest-150 Trakker-Bivak-Tempest-150-Bivvy-Aquatexx-EV-1-0 Zfish-Bivak-Deluxe-King-Size-2-Man',
        'Boilies-v-dipu-3015' => 'G-B-U-Boilies-v-dipu-Bullets-Livero',
        'Brolly-destnikova-konstrukce' => 'Fox-Pristresek-Easy-Shelter-Camo Fox-Pristresek-Supa-Brolly-60-MK2-System-Camo',
        'Brolly-pristresky' => 'Nash-Bivak-Gazebo-Pro Nash-Bivak-Gazebo-Pro-XL',
        'Chemicka-svetla-2137' => 'Delphin-Chemicke-svetlo-Neon-2ks',
        'Cihatka-rolnicky' => 'Delphin-Cihatko-krouzek-na-chemicke-svetlo',
        'Destniky-177' => 'Giants-Fishing-Destnik-2-20m-s-odnimatelnou-bocnici',
        'Doplnky-k-signalizatorum' => 'Trakker-Zachytne-usi-Snag-Ears',
        'Drzaky-echolotu-sond' => 'Railblaza-Drzak-na-obrazovky-R-Lock-R',
        'Echoloty-na-lod' => 'Lowrance-Echolot-Elite-5-Ti-TotalScan-sonda-baterie-nabijecka-ZDARMA Lowrance-Echolot-HDS-LIVE-12-se-sondou-Active-Imaging-3v1-baterie-nabijecka-ZDARMA-40174 Lowrance-Echolot-HDS-LIVE-16-se-sondou-Active-Imaging-3v1-baterie-nabijecka-ZDARMA-40175 Lowrance-Echolot-HDS-LIVE-7-se-sondou-Active-Imaging-3v1-baterie-nabijecka-ZDARMA-43672 Lowrance-Echolot-HDS-LIVE-9-se-sondou-Active-Imaging-3v1-baterie-nabijecka-ZDARMA-40172 Lowrance-Echolot-HDS-PRO-10-se-sondou-Active-Imaging-HD-baterie-nabijecka-ZDARMA Lowrance-Echolot-HOOK-3x-baterie-ZDARMA Lowrance-Echolot-Hook-Reveal-7-se-Sondou-HDI-83-200khz Lowrance-Echolot-Hook-Reveal-7-se-Sondou-HDI-83-200khz-baterie-nabijecka-ZDARMA Lowrance-Echolot-Hook-Reveal-7-se-Sondou-Tripleshot-baterie-nabijecka-ZDARMA',
        'Feederove-pruty-1620' => 'DAM-Prut-Base-X-Feeder-3-3m-90g Mivardi-Prut-Enigma-Feeder-3-3-m-20-75-g Sensas-Prut-Feeder-White-Arrow-300-3-6m-Medium-Heavy-40-120g',
        'Holinky-a-prsacky' => 'Goodyear-Detske-prsacky-Kidsplay-Marine-Blue Leeda-Brodici-prsacky-Volare-Breathable-Chest-Waders Spro-Neoprenove-prsacky-4mm-s-PVC-botou-30638 Spro-Prsacky-100-nylon-s-PVC',
        'Kaprove-delene-pruty' => 'Chyt-a-pust-Prut-Thunder-Carp-3-6m-3lbs-50mm-tridilny-1-1-ZDARMA-46895 DAM-Prut-Base-X-Carp-3-6m-3lb-Navijak DAM-Prut-Iconic-Carp-3-60m-3-50lb-Akce-1-1-2dil Delphin-Prut-Armada-Carp-BlackWay-300cm-2-5lbs-2dil Delphin-Prut-Etna-E3-270cm-2-5lbs-2dil Fox-Prut-Horizon-X5-12ft-3-75lb-Abbreviated-Handle Giants-Fishing-Kaprovy-prut-XRS200-12ft-3-50lb-2pc Mivardi-Prut-Alcon-Carp-3-6m-3-00lb-3dily-1-1-ZDARMA-43665 Prologic-Prut-C-Series-AB-3-6m-3-5lb-XD-3dil Prologic-Prut-C-Series-AB-XD-3-6m-3-5lb Prologic-Prut-C-Series-Compact-3m-3-5lb Shimano-Prut-Alivio-DX-Specimen-12-2753-12ft-2-75lb-3dil Shimano-Prut-TX-5A-Carp-Intensity-3-66m-3-5lb-2dil Shimano-Prut-Tribal-Velocity-10ft-3-00lb Sonik-Prut-Xtractor-10-3m-3-5lb Sonik-Prut-Xtractor-PRO-9-2-7m-2-75lb Wychwood-Kaprovy-prut-Riot-12ft-3-25lb-Cork-Kup-2-a-treti-mas-zdarma',
        'Klasicke-privlacove-pruty' => 'Giants-fishing-Akcni-set-Prut-Radiant-MX-Spin-2-7m-7-28g-Vlaceci-taska-Compact Shimano-Prut-Catana-FX-Spinning-Fast-2-39m-7-10-14-40g-2pc Westin-Prut-W3-Finesse-T-C-2nd-2-13m-L-2-10g Zeck-Prut-All-Black-213cm-5-20g',
        'Klasicke-pruty' => 'Shimano-Prut-Catana-FX-Spinning-Moderate-Fast-2-69m-8-10-10-30g',
        'Koncova-olova' => 'Taska-Zatez-Flat-Pear-plocha-hruska-s-obratlikem',
        'Lehatka-232' => 'Avid-Lehatko-Benchmark-LevelTech-Bed Chyt-a-pust-Lehatko-Thunder-8-leg-taska-na-lehatko-Zdarma Delphin-Lehatko-GT6-Carpath Fox-Lehatko-Duralite-Bed Fox-Lehatko-Eos-1-Bed Fox-Lehatko-Eos-3-Bed Fox-Lehatko-Flatliner-8-Leg-Bedchair Fox-Lehatko-R-Series-Camo-Bedchairs Fox-Lehatko-Voyager-Compact-Bed Fox-Lehatko-Voyager-XL-Bed Fox-Lehatko-se-spacakem-Flatliner-8-Leg-5-Season-Sleep-System Fox-Lehatko-se-spacakem-R-Series-Camo-Sleep-System Giants-Fishing-Lehatko-Bedchair-Flat-Fleece-Camo-XXL-8Leg Giants-Fishing-Lehatko-FLX-Plus-8Leg-Bedchair Giants-Fishing-Lehatko-Gaube-XT-Bedchair-8leg Giatnts-Fishing-Lehatko-Gaube-XT-Bedchair-6leg Mivardi-Lehatko-New-Dynasty-AIR8 Mivardi-Lehatko-Premium-prepravni-taska Mivardi-Lehatko-Professional-FLAT8 Mivardi-Lehatko-Professional-Hex-8 Nash-Detske-lehatko-Junior-Sleep-System Nash-Lehatko-Indulgence-All-Season-Compact Nash-Lehatko-Indulgence-All-Season-SS3 Nash-Lehatko-Indulgence-All-Season-SS3-Wide Nash-Lehatko-Indulgence-All-Season-SS4 Nash-Lehatko-Indulgence-All-Season-SS4-Wide Nash-Lehatko-MF60-Indulgence-5-Season-Sleep-System-Compact Nash-Lehatko-MF60-Indulgence-All-Season-4-Fold-Sleep-System Nash-Lehatko-Tackle-Bedchair Nash-Lehatko-Tackle-Sleep-System Nash-Lehatko-Tackle-Sleep-System-Wide Nash-Lehatko-se-spacakem-Dwarf-4-Fold-Sleep-System Nash-Lehatko-se-spacakem-MF60-Indulgence-SS3-Wide-5-Season-Sleep-System-Mk-II Prologic-Lehatko-C-Series-6-Leg-Bed Sonik-Lehatko-SK-TEK-Levelbed-Compact Starbaits-Lehatko-Bed-chair-Bivie-8leg Suretti-Lehatko-Fishmaster Suretti-Lehatko-Therapy-Camo Trakker-Lehatko-Levelite-Oval-Bed-System-v2 Trakker-Lehatko-RLX-8-Leg-Wide Zfish-Lehatko-Bedchair-Siesta-X6 Zfish-Lehatko-Bedchair-Siesta-X8 Zfish-Lehatko-Diablo-MF-Bedchair',
        'Lehatka-se-spacakem' => 'Nash-Lehatko-Tackle-Sleep-System',
        'Mikiny-5532' => 'Hotspot-Design-Mikina-Fishing-Mania-zelena',
        'Nahazovaci-echoloty-4723' => 'Deeper-Nahazovaci-sonar-Fishfinder-CHIRP-2 Deeper-Nahazovaci-sonar-Wifi-s-GPS-Fishfinder-Pro-2-a-Husi-krk-2-0-zdarma',
        'Peany-a-vyprostovace' => 'Zfish-Pean-Zahnuty-Forceps-Curved-15cm',
        'Podberaky-1555' => 'Prologic-Podberak-CC30-Landing-Net-42',
        'Podlozky-vanicky-pod-ryby' => 'Delphin-Podlozka-C-Mat',
        'Predni-brzda-211' => 'Shimano-Navijak-Nasci-C3000-FC Shimano-Navijak-Ultegra-XTE-14000',
        'Rybarske-podberaky' => 'Zfish-Skladaci-Podberak-Landing-Net-Compact-RM',
        'Rybarske-sedacky-a-kresla' => 'Delphin-Kreslo-CM-Carpath Delphin-Kreslo-Yogeen-C2G Giants-Fishing-Sedacka-Chair-Gaube-XT Giants-Fishing-Sedacka-Chair-Long-Back-nerezovy-thermo-hrnek-400ml-ZDARMA Kinetic-Sedacka-Tripod-Swivel-Chair-Foldable Sensas-Sedacka-3810-World-Champion-Black Suretti-Kreslo-Master Zfish-Camo-Set-Kreslo-Prepravni-Taska',
        'Sady-signalizatoru' => 'Giants-Fishing-Sada-hlasicu-Wireless-Set-TX2-3-1 Prologic-Sada-hlasicu-SNZ-Bite-Alarm-Kit-4-1 Zfish-Sada-Hlasicu-Bite-Alarm-Set-Merkur-3-1 Zfish-Sada-Hlasicu-Bite-Alarm-Set-Zx8-2-1 Zfish-Sada-Hlasicu-Optimus-2-1',
        'Sedacky-kresla-1601' => 'Chyt-a-pust-Sedacka-Thunder-Brown Delphin-Kreslo-GS Fox-Kreslo-Duralite-Combo-Chair Fox-Kreslo-Duralite-XL-Chair Fox-Kreslo-R2-Camo-Chair Fox-Kreslo-R3-Camo-Chair Fox-Sedacka-R-Series-Guest-Chair JAF-Capture-Sedacka-Holiday JAF-Capture-Sedacka-Holiday-Plus JAF-Capture-Stolicka-Essential JAF-Sedacka-Elegance Mivardi-Kreslo-Comfort Mivardi-Kreslo-Comfort-Feeder Mivardi-Kreslo-Feeder-Master Mivardi-Kreslo-Stealth-Duralite NGT-Sedacka-XPR-Chair Nash-Kreslo-Indulgence-Daddy-Long-Legs-Auto-Recline Nash-Sedacka-Dwarf-Compact-Chair Prologic-Kreslo-Commander-Daddy-Long-Chair Zfish-Kreslo-Deluxe-Chair Zfish-Kreslo-Quick-Session-Camo-Chair',
        'Signalizatory-zaberu' => 'Flajzar-Signalizator-Feeder',
        'Sondy-prislusenstvi' => 'Lowrance-Sonda-Active-Target-Komplet',
        'Spaci-pytle-2895' => 'Nash-Vyhrivana-deka-Scope-OPS-Heated-Blanket',
        'Spod-rod-pruty-1301' => 'Sonik-Prut-Vader-X-S-M-Rod',
        'Spodove-pruty-1301' => 'Prologic-Prut-C-Series-Spod-Marker-AB-XD-12ft-5lb-3dil',
        'Stojany' => 'Avid-Stojan-Revolve-Multi-Pod',
        'Sumcove-morske-pruty' => 'Black-Cat-Prut-Black-Passion-G2-Bank-3m-600g Black-Cat-Prut-Black-Passion-G2-Vertica-1-8m-240g',
        'Teleskopicke-pruty' => 'Delphin-Detsky-set-Yupie-180cm-3T-0-22mm Delphin-Prut-Capri-Tele-3-3m-120g Delphin-Prut-Stalx-300cm-3-25lb-TeleFIX Mikado-Prut-Sasori-Tele-Ground-300cm-20-80g Mivardi-Prut-Active-TeleCarp-II-240cm-40-80g Mivardi-Prut-Insignia-Tele-2-7m-5-25g Mivardi-Prut-Predator-Tele-6-m',
        'Volnobezna-brzda-203' => 'Fox-Navijak-Eos-10000-Pro Giants-Fishing-Navijak-Gaube-Reel-FS-6000 Prologic-Navijak-C-Series-6000-BF',
        'Zavazeci-lodky-2165' => 'Boatman-Zavazeci-lodicka-Actor-Plus-Basic-cerna',
    );
    // Categories of old products that are empty or closed now => where similar goods are.
    const MOVED = array(
        'Brolly-destnikova-konstrukce' => 'Brolly-pristresky',
        'Holinky-a-prsacky' => 'Prsacky-5535',
        'Klasicke-pruty' => 'Klasicke-privlacove-pruty',
        'Rybarske-podberaky' => 'Podberaky-1555',
        'Rybarske-sedacky-a-kresla' => 'Sedacky-kresla-1601',
        'Sondy-prislusenstvi' => 'Sondy-1565',
        'Spod-rod-pruty-1301' => 'Spodove-pruty-1301',
    );

    // The same goods sold under a new address, checked on CHECKED: the link leads there, without a note.
    const SAME = array(
        'Bivaky/Delphin-Bivak-Cubicon-AirSpace-C2G' => 'Bivaky/Delphin-Bivak-Cubicon-AirSpace-C2G-116709',
        'Bivaky/Nash-Bivak-Titan-T1' => 'Bivaky/Nash-Bivak-Titan-T1-71709',
    );
    // This guide means the larger Duralite+; the review of the old Duralite Bed keeps its note,
    // because the bed sold now has other dimensions and weight.
    const SAME_IN_POST = array(
        118619 => array('Lehatka-232/Fox-Lehatko-Duralite-Bed' => 'Lehatka-232/Fox-Lehatko-Duralite-Bed-116609'),
    );

    public static function boot() {
        if (!function_exists('add_action') || !function_exists('is_singular')) { return; }
        add_action('wp', array(__CLASS__, 'register'), PHP_INT_MAX - 1);
    }

    // After the modules that look for exact stored text, before the one that adds the SID.
    public static function register() {
        if (is_singular('post')) { add_filter('the_content', array(__CLASS__, 'render'), PHP_INT_MAX); }
    }

    /** Shop category with similar goods and the product's path; empty when the address is not on the list. */
    public static function category($href) {
        $href = html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        parse_str((string)parse_url($href, PHP_URL_QUERY), $query);
        $target = isset($query['url']) && is_string($query['url']) ? $query['url'] : $href;
        if (!preg_match('~^https://www\.chytapust\.cz/([^/?#]+)/([^/?#]+)(?:[?#]|$)~', $target, $m)
            || !isset(self::GONE[$m[1]]) || !in_array($m[2], explode(' ', self::GONE[$m[1]]), true)) { return array('', ''); }
        $moved = self::MOVED;
        return array(isset($moved[$m[1]]) ? $moved[$m[1]] : $m[1], $m[1] . '/' . $m[2]);
    }

    /** Replaces only the product path inside the address; the ad, its parameters and the text stay. */
    public static function readdress($html, $id) {
        $same = self::SAME; $own = self::SAME_IN_POST;
        foreach ($same + (isset($own[$id]) ? $own[$id] : array()) as $old => $new) {
            foreach (array('/', '%2F') as $slash) {
                $from = 'www.chytapust.cz' . $slash . str_replace('/', $slash, $old);
                $out = preg_replace('~(<a\s[^>]*?(?<![\w-])href\s*=\s*["\'][^"\'>]*?)' . preg_quote($from, '~') . '(?=["\'?&\#]|%3F)~i',
                    '${1}www.chytapust.cz' . $slash . str_replace('/', $slash, $new), $html);
                if (is_string($out)) { $html = $out; }
            }
        }
        return $html;
    }

    public static function apply($html, $id = 0) {
        if (!is_string($html) || strpos($html, self::MARKER) !== false || strpos($html, 'chytapust.cz') === false) { return $html; }
        $html = self::readdress($html, $id);
        $seen = array();
        // First after text links; a picture or a picture button gets the note only when the product has no text link.
        return self::pass(self::pass($html, $seen, false), $seen, true);
    }

    private static function pass($html, &$seen, $pictures) {
        // A link, unless it closes a heading: notes do not belong into headings.
        $out = preg_replace_callback('~<a\s[^>]*?(?<![\w-])href\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)</a>(?![^<]*(?:</(?:strong|em|b|span)>[^<]*)*</h[1-6]>)~is', function ($m) use (&$seen, $pictures) {
            list($category, $product) = self::category($m[2]);
            if ($category === '' || isset($seen[$product]) || (trim(strip_tags($m[3])) === '') !== $pictures) { return $m[0]; }
            $seen[$product] = true;
            return $m[0] . '<small ' . self::MARKER . ' style="display:block;margin:6px 0;font-weight:400">Tento výrobek obchod Chyť a pusť ' . self::CHECKED
                . ' neprodával nebo ho neměl skladem. <a href="' . self::AD . rawurlencode('https://www.chytapust.cz/' . $category . '/')
                . '" rel="sponsored nofollow noopener" target="_blank">Podobné zboží v obchodě</a> (partnerský odkaz)</small>';
        }, $html);
        return is_string($out) ? $out : $html;
    }

    public static function render($html) {
        $id = (int)get_queried_object_id();
        if (is_admin() || is_feed() || is_preview() || !is_singular('post') || !in_the_loop() || !is_main_query()
            || $id < 1 || (int)get_the_ID() !== $id || in_array($id, self::EXCLUDED, true)
            || rtrim(home_url('/'), '/') !== 'https://na-ryby.eu') { return $html; }
        return self::apply($html, $id);
    }
}
NRY_Unavailable_Product_Notes_V1::boot();
