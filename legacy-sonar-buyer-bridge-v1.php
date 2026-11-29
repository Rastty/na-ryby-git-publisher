<?php
/**
 * Legacy echolot offer-trust bridge on two exact older public articles.
 * Render-only. Original post_content, merchant hrefs and SEO fields stay intact.
 * No WordPress writes, merchant HTTP requests, tracking or invented prices.
 */
if (!defined('ABSPATH')) { exit; }

final class NRY_Legacy_Sonar_Buyer_Bridge_V1 {
    const HOST = 'https://na-ryby.eu';
    const GUIDE = 'https://na-ryby.eu/jak-vybrat-echolot-pro-rybareni-kompletni-pruvodce/';
    const MARKER = 'data-nry-legacy-sonar-bridge="v1"';

    private static function cases() {
        return array(
            'recenze-a-zkusenosti-lowrance-echolot-hds-live-7-se-sondou-active-imaging-3v1-baterie-nabijecka-zdarma' => array(
                'kind' => 'hds_live_7',
                'title' => 'Lowrance Echolot HDS LIVE 7',
                'needles' => array('HDS LIVE 7', 'ZDARMA'),
            ),
            'lowrance-echolot-hook-4-chirp-gps' => array(
                'kind' => 'hook_4',
                'title' => 'Lowrance Echolot Hook-4',
                'needles' => array('Hook-4', 'CHIRP'),
            ),
        );
    }

    public static function panel($kind) {
        if ($kind === 'hds_live_7') {
            $heading = 'Historická nabídka HDS LIVE 7: bonus a cenu ověřte znovu';
            $detail = 'Tento článek pochází z roku 2023. Uvedená cena, skladovost a baterie s nabíječkou „ZDARMA“ jsou historické údaje, nikoli potvrzená dnešní nabídka. Před nákupem porovnejte přesný kód sady, typ sondy, kompatibilní napájení, obsah balení a aktuální záruční podmínky přímo u prodejce.';
        } elseif ($kind === 'hook_4') {
            $heading = 'Starší generace HOOK-4: nekupujte jen podle historického hodnocení';
            $detail = 'Tato recenze popisuje starší model. Původní hodnocení a odkazy s tvrzením o nejnižší ceně nejsou aktuálním nezávislým srovnáním. Před koupí ověřte stav a stáří zařízení, přiloženou sondu, dostupnost mapových podkladů, aktualizací a náhradních dílů.';
        } else {
            return '';
        }
        return '<aside '.self::MARKER.' data-nry-legacy-sonar-kind="'.$kind.'" '
            .'style="border:1px solid #c5d6d1;border-left:5px solid #176a57;border-radius:10px;'
            .'padding:16px 18px;margin:18px 0 24px;background:#f3f8f6" '
            .'aria-label="Aktuální upozornění před nákupem echolotu">'
            .'<p style="margin:0 0 8px"><strong>'.$heading.'</strong></p>'
            .'<p style="margin:0 0 10px">'.$detail.'</p>'
            .'<p style="margin:0"><a href="'.self::GUIDE.'">'
            .'Vybrat echolot podle použití, sondy a rozpočtu →</a>'
            .' <small>(praktický nákupní průvodce Na-ryby.eu)</small></p>'
            .'</aside>';
    }


    private static function buying_decision($kind) {
        if ($kind === 'hds_live_7') {
            $intro = 'U staršího HDS LIVE 7 zvažte zejména, zda využijete funkce konkrétní jednotky a sondy. Nápis 3 v 1 v historickém názvu sady nepotvrzuje dnešní obsah balení. Pokud už máte kompatibilní sestavu, může být výhodnější vyměnit jen vadnou část.';
            $first = '<h3>Chci podrobně prohledávat dno z člunu</h3><p>Ověřte podporované režimy zobrazení u přesné kombinace jednotky a sondy. Při výběru řešte čitelnost na slunci, umístění držáku a možnost rozdělení obrazovky podle vlastních potřeb.</p>';
            $second = '<h3>Mám již sondu nebo mapové karty</h3><p>Zapište si označení konektorů, sondy a mapového média. Ověřte kompatibilitu v návodu výrobce; stejná značka ani název řady samy o sobě nestačí.</p>';
        } elseif ($kind === 'hook_4') {
            $intro = 'Starší HOOK-4 dává smysl posuzovat podle jednoduchosti, stavu a kompletnosti sestavy, nikoli podle starého procentního hodnocení. Pokud potřebujete častěji sledovat více údajů najednou, porovnejte čitelnost obrazovky s novější jednotkou při stejném rozpočtu.';
            $first = '<h3>Chci hlavně hloubku a profil dna</h3><p>Začněte ověřením, že konkrétní sonda a jednotka spolehlivě zobrazují hloubku v podmínkách, kde lovíte. Nekupujte dražší funkce, které na své vodě nevyužijete.</p>';
            $second = '<h3>Chci levný použitý komplet</h3><p>Porovnejte cenu včetně funkční sondy, kabeláže, držáku a napájení. Levný samotný displej může po dokoupení chybějících dílů vyjít dráž než kompletní nabídka.</p>';
        } else {
            return '';
        }
        return '<section data-nry-legacy-sonar-decision="v1" aria-label="Praktické rozhodnutí před koupí echolotu" style="margin:18px 0 24px;padding:16px;border:1px solid #c5d6d1;border-radius:12px;background:#fff;color:#203a32;line-height:1.55">'
            .'<h2 style="margin-top:0">Vyplatí se tento echolot, nebo jiná sestava?</h2><p>'.$intro.'</p>'
            .'<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:12px">'
            .'<div data-nry-sonar-decision-card="use" style="padding:12px;border:1px solid #c5d6d1;border-radius:8px">'.$first.'</div>'
            .'<div data-nry-sonar-decision-card="compatibility" style="padding:12px;border:1px solid #c5d6d1;border-radius:8px">'.$second.'</div>'
            .'</div>'
            .'<h3>Celková cena: porovnejte kompletní sestavy</h3>'
            .'<p>Sečtěte cenu jednotky, sondy, potřebného držáku, napájení, případných map a dopravy. Použitelné díly, které už vlastníte, neplaťte podruhé. Níže jsou pouze ilustrační částky, ne ceny těchto modelů ani nabídky obchodů.</p>'
            .'<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse"><caption style="text-align:left">Modelový příklad v Kč</caption><thead><tr><th scope="col">Položka</th><th scope="col">Neúplná sestava</th><th scope="col">Komplet</th></tr></thead><tbody>'
            .'<tr><th scope="row">Nákup</th><td>4 000</td><td>6 500</td></tr><tr><th scope="row">Chybějící díly</th><td>3 000</td><td>0</td></tr><tr><th scope="row">Doprava</th><td>200</td><td>200</td></tr><tr><th scope="row">Celkem</th><td><strong>7 200</strong></td><td><strong>6 700</strong></td></tr></tbody></table></div>'
            .'<p>V příkladu vyjde kompletní nabídka o 500 Kč levněji, i když má vyšší vstupní cenu. U skutečných nabídek použijte vlastní částky a ověřené příslušenství.</p>'
            .'<h3>Kontrolní seznam při koupi z druhé ruky</h3>'
            .'<ol><li><strong>Identita:</strong> ověřte přesné označení jednotky i sondy, doklad o původu a dostupnost návodu.</li><li><strong>Stav:</strong> zkontrolujte displej, tlačítka, konektory, kabely a známky koroze či poškození.</li><li><strong>Funkce:</strong> požádejte o předvedení s odpovídající sondou ve vodě a napájením podle návodu, nejen o fotografii zapnutého displeje.</li><li><strong>Podpora:</strong> ověřte dostupnost potřebných dílů, map a aktualizací, podmínky vrácení a případnou záruku.</li></ol>'
            .'<p><strong>Kdy raději zvolit novější komplet?</strong> Když chybí důležitá funkce, nejsou dostupné kompatibilní díly nebo celková cena po doplnění výbavy přestává být výhodná. Echolot nenahrazuje bezpečnou navigaci a žádný režim nezaručuje nalezení ryb.</p></section>';
    }

    public static function transform($html, $kind) {
        if (!is_string($html) || strlen($html) < 1200
            || strpos($html, self::MARKER) !== false) return $html;
        foreach (self::cases() as $case) {
            if ($case['kind'] !== $kind) continue;
            foreach ($case['needles'] as $needle) {
                if (stripos($html, $needle) === false) return $html;
            }
            $panel = self::panel($kind);
            if ($panel === '' || substr_count($panel, self::MARKER) !== 1
                || substr_count($panel, 'href="'.self::GUIDE.'"') !== 1) return $html;
            return $panel.self::buying_decision($kind).$html;
        }
        return $html;
    }

    public static function render($html) {
        foreach (array('is_single','is_singular','get_queried_object_id','get_post',
            'get_permalink','home_url','is_admin','is_preview','is_main_query','in_the_loop') as $fn) {
            if (!function_exists($fn)) return $html;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET'
            || is_admin() || is_preview() || !is_singular('post')
            || !is_main_query() || !in_the_loop()
            || rtrim(home_url('/'), '/') !== self::HOST) return $html;
        $id = (int) get_queried_object_id();
        if ($id <= 0 || !is_single($id)) return $html;
        $post = get_post($id);
        if (!is_object($post) || (int) ($post->ID ?? 0) !== $id
            || ($post->post_type ?? '') !== 'post'
            || ($post->post_status ?? '') !== 'publish') return $html;
        $slug = (string) ($post->post_name ?? '');
        $cases = self::cases();
        if (!isset($cases[$slug])
            || get_permalink($id) !== self::HOST.'/'.$slug.'/') return $html;
        $case = $cases[$slug];
        if (stripos((string) ($post->post_title ?? ''), $case['title']) === false
            || !is_string($post->post_content ?? null)) return $html;
        foreach ($case['needles'] as $needle) {
            if (stripos($post->post_content, $needle) === false) return $html;
        }
        return self::transform($html, $case['kind']);
    }

    public static function boot() {
        if (function_exists('add_filter') && function_exists('is_single')
            && function_exists('is_singular') && function_exists('get_post')) {
            add_filter('the_content', array(__CLASS__, 'render'), 94);
        }
    }
}
NRY_Legacy_Sonar_Buyer_Bridge_V1::boot();
