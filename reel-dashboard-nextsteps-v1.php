<?php
/**
 * Render-only navigation repair for exact published reel dashboard page #118015.
 * Fail closed if an editor supplies links or changes the source section.
 * No database writes, merchants, user tracking, redirects or AJAX.
 */
if (!defined('ABSPATH')) { exit; }

final class NRY_Reel_Dashboard_Nextsteps_V1 {
    const ID = 118015;
    const SLUG = 'navijaky-dashboard';
    const PERMALINK = 'https://na-ryby.eu/navijaky-dashboard/';
    const MARKER = 'data-nry-reel-nextsteps="v1"';
    const SITUATIONS_MARKER = 'data-nry-reel-situations="v1"';

    public static function boot() {
        // Isolated PHP publisher tests do not implement the full WordPress hook API.
        if (function_exists('is_page') && function_exists('add_filter')) {
            add_filter('the_content', array(__CLASS__, 'render'), 35);
        }
        if (function_exists('is_page') && function_exists('add_action')) {
            add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue'), 26);
        }
        // Search-intent snippet only, never a post/meta write. Editor Yoast
        // overrides win; no titles or descriptions are changed elsewhere.
        if (function_exists('is_page') && function_exists('add_filter')) {
            add_filter('wpseo_title', array(__CLASS__, 'seo_title'), 20);
            add_filter('wpseo_metadesc', array(__CLASS__, 'seo_description'), 20);
        }
    }

    private static function seo_eligible($meta_key) {
        if (!function_exists('is_page') || !is_page(self::ID)
            || !function_exists('is_singular') || !is_singular('page')
            || !function_exists('get_queried_object_id')
            || (int) get_queried_object_id() !== self::ID
            || !function_exists('home_url')
            || rtrim(home_url('/'), '/') !== 'https://na-ryby.eu'
            || !function_exists('get_permalink')
            || get_permalink(self::ID) !== self::PERMALINK
            || !function_exists('get_post')
            || !function_exists('metadata_exists')
            || metadata_exists('post', self::ID, $meta_key)
            || (function_exists('is_admin') && is_admin())
            || (function_exists('is_preview') && is_preview())) return false;
        $post = get_post(self::ID);
        if (!$post || (int)($post->ID ?? 0) !== self::ID
            || ($post->post_type ?? '') !== 'page'
            || ($post->post_status ?? '') !== 'publish'
            || ($post->post_name ?? '') !== self::SLUG
            || !in_array(($post->post_title ?? ''), array('Navijáky – Dashboard', 'Navijáky - Dashboard'), true)) return false;
        return true;
    }

    public static function seo_title($current) {
        if (!is_string($current)
            || !self::seo_eligible('_yoast_wpseo_title')) return $current;
        return 'Jak vybrat rybářský naviják: přívlač, feeder, kaprařina';
    }

    public static function seo_description($current) {
        if (!is_string($current)
            || !self::seo_eligible('_yoast_wpseo_metadesc')) return $current;
        return 'Jaký naviják zvolit na přívlač, feeder nebo kapry? Rozdíly velikostí, brzdy a použití. Srovnejte možnosti a pokračujte do podrobného průvodce.';
    }

    public static function enqueue() {
        if (!function_exists('is_page') || !is_page(self::ID)
            || !function_exists('is_singular') || !is_singular('page')
            || !function_exists('get_queried_object_id')
            || !function_exists('get_permalink') || !function_exists('home_url')
            || !function_exists('wp_enqueue_script') || !function_exists('plugins_url'))
            return;
        $id = (int) get_queried_object_id();
        if ($id !== self::ID || get_permalink($id) !== self::PERMALINK
            || rtrim(home_url('/'), '/') !== 'https://na-ryby.eu') return;
        wp_enqueue_script(
            'nry-reel-guide-handoff-v1',
            plugins_url('assets/nry-reel-handoff-v1.js', __FILE__),
            array(), '1.1.0', true
        );
    }

    public static function render($content) {
        if (!is_string($content) || strlen($content) < 300 || strpos($content, self::MARKER) !== false
            || !function_exists('is_page') || !is_page(self::ID)
            || is_admin() || !is_main_query() || !in_the_loop()
            || rtrim(home_url('/'), '/') !== 'https://na-ryby.eu'
            || get_permalink(self::ID) !== self::PERMALINK) return $content;
        $post = get_post(self::ID);
        if (!$post || (int)$post->ID !== self::ID || $post->post_type !== 'page'
            || $post->post_status !== 'publish' || $post->post_name !== self::SLUG) return $content;

        $heading = strpos($content, 'Pokračuj dál');
        if ($heading === false || substr_count($content, 'Pokračuj dál') !== 1) return $content;
        $end_heading = strpos($content, '</h2>', $heading);
        if ($end_heading === false || $end_heading - $heading > 160) return $content;
        $insert_at = $end_heading + strlen('</h2>');
        $next_h2 = stripos($content, '<h2', $insert_at);
        if ($next_h2 === false) return $content;
        $section = substr($content, $insert_at, $next_h2 - $insert_at);
        foreach (array('Jak vybrat naviják', 'Nejlepší přívlačové navijáky',
            'Nejlepší feederové navijáky', 'Údržba a servis navijáku') as $required) {
            if (strpos($section, $required) === false) return $content;
        }
        if (preg_match('~<a\b[^>]*\bhref\s*=~i', $section)) return $content;

        $links = array(
            array('Jak vybrat naviják: velikost, brzda a použití',
                'https://na-ryby.eu/jak-vybrat-rybarsky-navijak-velikost-prevod-brzda-a-typy-navijaku/'),
            array('Nejlepší feederové navijáky: praktické srovnání',
                'https://na-ryby.eu/nejlepsi-feederove-navijaky-srovnani/'),
            array('Jak pečovat o naviják po sezóně',
                'https://na-ryby.eu/pece-o-navijak-po-sezone-jak-ho-neznicit-spatnym-mazanim/'),
            array('Rybářský poradce: doporučení podle stylu lovu',
                'https://na-ryby.eu/poradce-vybavy/'),
        );
        $nav = '<nav class="nry-reel-nextsteps" '.self::MARKER
            .' aria-label="Další kroky pro výběr navijáku">'
            .'<p><strong>Vyberte další krok podle toho, co řešíte:</strong></p><ul>';
        foreach ($links as $link) {
            $nav .= '<li><a href="'.esc_url($link[1]).'">'.esc_html($link[0]).'</a></li>';
        }
        $nav .= '</ul></nav>';
        $updated = substr($content, 0, $insert_at) . $nav . substr($content, $insert_at);
        return self::add_situations_nav($updated);
    }

    private static function add_situations_nav($content) {
        // Separate optional decision navigation. The existing bottom nav stays
        // untouched if this section is edited, already linked or structurally
        // different from the current source.
        if (strpos($content, self::SITUATIONS_MARKER) !== false
            || substr_count($content, 'Vyber podle situace') !== 1) return $content;
        $heading = strpos($content, 'Vyber podle situace');
        $open = strripos(substr($content, 0, $heading), '<h2');
        if ($open === false || $heading - $open > 150) return $content;
        $after_heading = stripos($content, '</h2>', $heading);
        if ($after_heading === false || $after_heading - $heading > 120) return $content;
        $insert_at = $after_heading + strlen('</h2>');
        $next_h2 = stripos($content, '<h2', $insert_at);
        if ($next_h2 === false || $next_h2 - $insert_at > 6000) return $content;
        $section = substr($content, $insert_at, $next_h2 - $insert_at);
        foreach (array('Jsem začátečník', 'Chytám přívlačí',
            'Chci naviják na feeder', 'Řeším kaprařinu') as $required) {
            if (substr_count($section, $required) !== 1) return $content;
        }
        if (preg_match('~<a\\b[^>]*\\bhref\\s*=~i', $section)) return $content;

        $links = array(
            array('Začínám: jak vybrat první naviják',
                'https://na-ryby.eu/jak-vybrat-rybarsky-navijak-velikost-prevod-brzda-a-typy-navijaku/'),
            array('Chytám přívlačí: srovnání přívlačových navijáků',
                'https://na-ryby.eu/nejlepsi-privlacove-navijaky-jak-vybrat/'),
            array('Chytám na feeder: výběr feederového navijáku',
                'https://na-ryby.eu/nejlepsi-feederove-navijaky-srovnani/'),
            array('Chytám kapry: výběr kaprového navijáku',
                'https://na-ryby.eu/nejlepsi-kaprove-navijaky/'),
        );
        $nav = '<nav '.self::SITUATIONS_MARKER
            .' aria-label="Vyberte průvodce podle způsobu rybolovu">'
            .'<p><strong>Kam pokračovat podle situace:</strong></p><ul>';
        foreach ($links as $link) {
            $nav .= '<li><a href="'.esc_url($link[1]).'">'.esc_html($link[0]).'</a></li>';
        }
        $nav .= '</ul></nav>';
        return substr($content, 0, $insert_at) . $nav . substr($content, $insert_at);
    }
}
NRY_Reel_Dashboard_Nextsteps_V1::boot();

/** Related reel-guide content, separately gated to the exact public article. */
final class NRY_Carp_Reel_Comparison_V1 {
    const URL='https://na-ryby.eu/nejlepsi-kaprove-navijaky/';
    const SLUG='nejlepsi-kaprove-navijaky';
    const MARKER='data-nry-carp-reel-comparison="v1"';
    const ANCHOR='Co od kaprového navijáku vlastně čekat';
    private static function plain($s) {
        return trim(preg_replace('~\s+~u',' ',html_entity_decode(strip_tags($s),ENT_QUOTES|ENT_HTML5,'UTF-8')));
    }
    public static function panel() {
        return <<<'HTML'
<section data-nry-carp-reel-comparison="v1" aria-labelledby="nry-carp-reel-spec-title" style="border:1px solid #c5d6d1;border-radius:12px;padding:clamp(12px,3vw,20px);margin:24px 0;background:#f3f8f6;color:#203a32;line-height:1.55">
<h2 id="nry-carp-reel-spec-title" style="margin-top:0">Shimano Ultegra XR, Okuma 8K a Mivardi Titanus DX: technické srovnání</h2>
<p><strong>Rychlé rozhodnutí:</strong> Shimano má z této trojice nejnižší katalogovou hmotnost, Okuma stejnou deklarovanou kapacitu pro vlasec 0,35 mm a Mivardi nabízí samostatně dokoupitelné hlubší cívky. Nejde o praktický test odhozů ani aktuální cenový žebříček.</p>
<div data-nry-reel-limit-tool hidden style="display:none;padding:14px;margin:16px 0;background:#fff;border:1px solid #c5d6d1;border-radius:10px">
<h3 style="margin-top:0">Najděte naviják podle vlastních limitů</h3>
<p>Porovnejte kapacitu pro vlasec <strong>0,35 mm</strong> a hmotnost samotného navijáku. Nechte pole prázdné, pokud pro vás daný limit není důležitý. Výsledky nejsou doporučením vzdálenosti lovu ani zárukou kompatibility.</p>
<form data-nry-reel-limit-form>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,200px),1fr));gap:12px">
<label for="nry-reel-min-capacity" style="display:block;font-weight:600">Minimální kapacita cívky (m)<input id="nry-reel-min-capacity" data-nry-reel-capacity type="number" min="1" max="2000" step="1" inputmode="numeric" placeholder="např. 400" style="display:block;width:100%;box-sizing:border-box;min-height:44px;font-size:16px;padding:8px;margin-top:4px"></label>
<label for="nry-reel-max-weight" style="display:block;font-weight:600">Maximální hmotnost (g)<input id="nry-reel-max-weight" data-nry-reel-weight type="number" min="1" max="2000" step="1" inputmode="numeric" placeholder="např. 650" style="display:block;width:100%;box-sizing:border-box;min-height:44px;font-size:16px;padding:8px;margin-top:4px"></label>
</div>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><button type="submit" style="min-height:44px;padding:10px 18px;background:#176a57;color:#fff;border:1px solid #176a57;border-radius:7px;font-size:16px;font-weight:700;cursor:pointer">Porovnat navijáky</button><button type="reset" style="min-height:44px;padding:10px 18px;background:#fff;color:#203a32;border:1px solid #8da49b;border-radius:7px;font-size:16px;cursor:pointer">Vymazat limity</button></div>
<p role="status" aria-live="polite" data-nry-reel-limit-summary style="margin-bottom:0">Zadejte alespoň jeden limit. Všechny tři modely zůstanou viditelné.</p>
</form>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px">
<div data-nry-carp-reel-card="shimano" data-capacity="550" data-weight="535" style="padding:14px;background:#fff;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Shimano Ultegra 14000 XR XTD</h3><p><strong>535 g</strong> · 550 m / 0,35 mm</p><p>Převod 4,3:1; návin 103 cm na otočku podle výrobce. Kandidát při častém nahazování, pokud vyšší cena odpovídá využití. Zkontrolujte přesnou variantu XTD a obsah balení.</p><p data-nry-reel-limit-result hidden style="display:none;margin:12px 0 0;padding:10px;border:1px solid #c5d6d1;border-radius:7px;font-weight:600"></p></div>
<div data-nry-carp-reel-card="okuma" data-capacity="550" data-weight="743" style="padding:14px;background:#fff;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Okuma 8K</h3><p><strong>743 g</strong> · 550 m / 0,35 mm</p><p>Převod 4,7:1; návin 108 cm na otočku. Vhodný kandidát tam, kde potřebujete velkou kapacitu a vyšší hmotnost vám na prutu nevadí. Nezaměňujte s variantou Surf 8K.</p><p data-nry-reel-limit-result hidden style="display:none;margin:12px 0 0;padding:10px;border:1px solid #c5d6d1;border-radius:7px;font-weight:600"></p></div>
<div data-nry-carp-reel-card="mivardi" data-capacity="250" data-weight="637" style="padding:14px;background:#fff;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Mivardi Titanus DX</h3><p><strong>637 g</strong> · 250 m / 0,35 mm</p><p>Převod 4,6:1; cívka 12000 v balení. Pokud potřebujete větší návin, započítejte samostatně prodávanou kompatibilní cívku 14000 nebo 16000. Návin na otočku v uvedené specifikaci není doložen.</p><p data-nry-reel-limit-result hidden style="display:none;margin:12px 0 0;padding:10px;border:1px solid #c5d6d1;border-radius:7px;font-weight:600"></p></div>
</div>
<h3>Kapacita a hmotnost: srovnání při stejném průměru vlasce</h3>
<div role="region" aria-label="Technické parametry navijáků" tabindex="0" style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;min-width:520px"><caption style="text-align:left">Katalogové údaje základních variant</caption><thead><tr><th scope="col">Parametr</th><th scope="col">Shimano</th><th scope="col">Okuma</th><th scope="col">Mivardi</th></tr></thead><tbody><tr><th scope="row">Hmotnost</th><td>535 g</td><td>743 g</td><td>637 g</td></tr><tr><th scope="row">Kapacita 0,35 mm</th><td>550 m</td><td>550 m</td><td>250 m</td></tr><tr><th scope="row">Převod</th><td>4,3:1</td><td>4,7:1</td><td>4,6:1</td></tr><tr><th scope="row">Návin na otočku</th><td>103 cm</td><td>108 cm</td><td>Neuveden</td></tr></tbody></table></div>
<p>Rozdíl mezi Shimano a Okumou činí 208 g na jeden naviják, tedy 416 g při dvojici. To je rozdíl při přenášení; při nahazování posuzujte každou sestavu samostatně. Samotná hmotnost, převod ani počet ložisek neurčují délku hodu a životnost.</p>
<h3>Potřebuji 250, 400 nebo více metrů vlasce?</h3>
<p>Pokud je vaším vlastním nákupním požadavkem 400 m vlasce 0,35 mm na cívku, Shimano a Okuma tuto hodnotu podle katalogu překračují. Základní Mivardi nikoliv; samostatná cívka 14000 má deklarovaných 705 m a 16000 má 1 010 m při stejném průměru. Při požadavku 200 m se do základních údajů vejdou všechny tři. Jde o porovnání kapacity, nikoli doporučení vzdálenosti lovu. Skutečné množství ovlivňuje průměr a uložení vlasce. Respektujte podmínky revíru, potřebnou rezervu i omezení sestavy.</p>
<p>Pro předběžnou představu o počtu otočení klikou při plné cívce: 100 m / 1,03 m ≈ 97 otočení u Shimano, 100 m / 1,08 m ≈ 93 u Okumy. Při odvinuté cívce se efektivní návin mění; nejde o změřenou rychlost navíjení.</p>
<h3>Jak porovnat konečnou cenu dvou navijáků</h3>
<p>Sečtěte dvě jednotky, potřebné cívky, potřebný vlasec a dopravu. Ilustrační příklad: dva navijáky po 2 000 Kč, dvě cívky po 400 Kč, dva náviny po 300 Kč a doprava 100 Kč znamenají celkem 5 500 Kč. Dva navijáky po 2 400 Kč bez potřeby dokupovat cívky, se stejným vlascem a dopravou, vyjdou také na 5 500 Kč. Částky nejsou ceny konkrétních modelů.</p>
<p><strong>Před objednáním:</strong> zkontrolujte přesný kód varianty, balení, kapacitu při vlastním průměru, dostupnost náhradní cívky, kompatibilitu sedla prutu a podmínky servisu. Použijte původní nabídky v článku až po této kontrole.</p>
<p style="font-size:.9em">Zdroje parametrů, ověřeno 29. 11. 2026: <a href="https://fish.shimano.com/en-GB/product/reels/bigpit_carp/a075f00003tn0gzqaq_t.html">Shimano XR XTD</a>, <a href="https://www.okumafishing.com/en/product/8k-Spinning-Reel.html">Okuma 8K</a>, <a href="https://www.mivardi.cz/titanus-dx">Mivardi Titanus DX</a>. Katalogové údaje výrobců, nikoli vlastní měření.</p>
</section>
HTML;
    }
    public static function transform($html) {
        if (!is_string($html)||strlen($html)<3000||strlen($html)>300000||strpos($html,self::MARKER)!==false) return $html;
        foreach (array('Shimano Ultegra 14000 XR XTD','Okuma 8K','Mivardi Titanus DX','Tři rychlá doporučení') as $needle)
            if (strpos(self::plain($html),$needle)===false) return $html;
        // Exact insertion: unique heading and all three existing merchant cards.
        preg_match_all('~<h2\b[^>]*>[^<]*(?:<[^>]+>[^<]*)*?</h2\s*>~iu',$html,$matches,PREG_OFFSET_CAPTURE);
        $hits=array_values(array_filter($matches[0],function($m){return self::plain($m[0])===self::ANCHOR;}));
        if (count($hits)!==1) return $html;
        preg_match_all('~<a\b[^>]*\bhref\s*=\s*(["\x27])https://www\.jdoqocy\.com/[^"\x27]+\1~i',$html,$merchant);
        if (count($merchant[0])!==4) return $html;
        return substr_replace($html,self::panel()."\n",$hits[0][1],0);
    }
    private static function eligible($loop=false) {
        if (!is_singular('post')||is_admin()||is_preview()||($loop&&(!is_main_query()||!in_the_loop()))
            ||(function_exists('is_feed')&&is_feed())||($_SERVER['REQUEST_METHOD']??'GET')!=='GET'
            ||rtrim(home_url('/'),'/')!=='https://na-ryby.eu') return false;
        $id=(int)get_queried_object_id();$p=get_post($id);
        if (!$p||$id<=0||!is_single($id)||(int)$p->ID!==$id||$p->post_type!=='post'||$p->post_status!=='publish'
            ||$p->post_name!==self::SLUG||get_permalink($id)!==self::URL
            ||substr($p->post_date,0,10)!=='2026-03-12'
            ||self::plain($p->post_title)!=='Jak vybrat nejlepší kaprový naviják: Kompletní průvodce'
            ||strpos(self::plain($p->post_content),self::ANCHOR)===false) return false;
        return true;
    }
    public static function render($html) { return self::eligible(true)?self::transform($html):$html; }
    public static function enqueue() {
        if (self::eligible()&&function_exists('wp_enqueue_script')&&function_exists('plugins_url'))
            wp_enqueue_script('nry-carp-reel-limits-v1',plugins_url('assets/nry-carp-reel-limits-v1.js',__FILE__),array(),'1.2.0',true);
    }
    public static function boot() {
        if (function_exists('is_single')&&function_exists('is_singular')&&function_exists('add_filter'))
            add_filter('the_content',array(__CLASS__,'render'),PHP_INT_MAX);
        if (function_exists('is_single')&&function_exists('is_singular')&&function_exists('add_action'))
            add_action('wp_enqueue_scripts',array(__CLASS__,'enqueue'),27);
    }
}
NRY_Carp_Reel_Comparison_V1::boot();

/** Exact existing feeder article, independent of dashboard and carp overlay. */
final class NRY_Feeder_Reel_Comparison_V1 {
    const URL='https://na-ryby.eu/nejlepsi-feederove-navijaky-srovnani/';
    const SLUG='nejlepsi-feederove-navijaky-srovnani';
    const MARKER='data-nry-feeder-reel-comparison="v1"';
    const ANCHOR='Co dělá z navijáku opravdu dobrý feederový naviják';
    private static function plain($s) {
        return trim(preg_replace('~\s+~u',' ',html_entity_decode(strip_tags($s),ENT_QUOTES|ENT_HTML5,'UTF-8')));
    }
    public static function panel() {
        return <<<'HTML'
<section data-nry-feeder-reel-comparison="v1" aria-labelledby="nry-feeder-reel-heading" style="border:1px solid #c5d6d1;border-radius:12px;padding:clamp(12px,3vw,20px);margin:24px 0;background:#f3f8f6;color:#203a32;line-height:1.55">
<h2 id="nry-feeder-reel-heading" style="margin-top:0">Tři konkrétní feederové navijáky: technické srovnání</h2>
<p>Pokud hledáte konkrétní modely, začněte třemi rozdílnými konstrukcemi. Všechny porovnáváme při stejném průměru monofilního vlasce 0,30 mm. Jde o výběr kandidátů podle katalogových parametrů, nikoli vlastní test, cenový žebříček nebo tvrzení o aktuální dostupnosti.</p>
<div data-nry-reel-limit-tool hidden style="display:none;padding:14px;margin:16px 0;background:#fff;border:1px solid #c5d6d1;border-radius:10px">
<h3 style="margin-top:0">Který feederový naviják odpovídá vašim požadavkům?</h3>
<p>Vyberte modelový scénář nebo zadejte vlastní minimální kapacitu pro vlasec <strong>0,30 mm</strong> a maximální hmotnost navijáku. Nevyplněný limit se neposuzuje. Příklady nejsou univerzálními doporučeními pro konkrétní vzdálenost nebo prut.</p>
<form data-nry-reel-limit-form>
<p style="margin-bottom:6px"><strong>Rychlé modelové scénáře</strong></p>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px">
<button type="button" data-nry-reel-preset="120:300" style="min-height:44px;padding:8px 12px;background:#fff;color:#203a32;border:1px solid #8da49b;border-radius:7px;cursor:pointer">Lehčí sestava: 120 m / 300 g</button>
<button type="button" data-nry-reel-preset="150:" style="min-height:44px;padding:8px 12px;background:#fff;color:#203a32;border:1px solid #8da49b;border-radius:7px;cursor:pointer">Větší kapacita: 150 m</button>
<button type="button" data-nry-reel-preset="120:450" style="min-height:44px;padding:8px 12px;background:#fff;color:#203a32;border:1px solid #8da49b;border-radius:7px;cursor:pointer">Volnější hmotnost: 120 m / 450 g</button>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,200px),1fr));gap:12px">
<label for="nry-feeder-min-capacity" style="display:block;font-weight:600">Minimální kapacita cívky (m)<input id="nry-feeder-min-capacity" data-nry-reel-capacity type="number" min="1" max="2000" step="1" inputmode="numeric" placeholder="např. 120" style="display:block;width:100%;box-sizing:border-box;min-height:44px;font-size:16px;padding:8px;margin-top:4px"></label>
<label for="nry-feeder-max-weight" style="display:block;font-weight:600">Maximální hmotnost (g)<input id="nry-feeder-max-weight" data-nry-reel-weight type="number" min="1" max="2000" step="1" inputmode="numeric" placeholder="např. 300" style="display:block;width:100%;box-sizing:border-box;min-height:44px;font-size:16px;padding:8px;margin-top:4px"></label>
</div>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><button type="submit" style="min-height:44px;padding:10px 18px;background:#176a57;color:#fff;border:1px solid #176a57;border-radius:7px;font-size:16px;font-weight:700;cursor:pointer">Porovnat navijáky</button><button type="reset" style="min-height:44px;padding:10px 18px;background:#fff;color:#203a32;border:1px solid #8da49b;border-radius:7px;font-size:16px;cursor:pointer">Vymazat limity</button></div>
<p role="status" aria-live="polite" data-nry-reel-limit-summary style="margin-bottom:0">Zadejte alespoň jeden limit. Všechny tři modely zůstanou viditelné.</p>
</form>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px">
<div data-nry-feeder-card="shimano" data-capacity="180" data-weight="245" style="padding:14px;background:#fff;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Shimano Aero XR 4000</h3><p><strong>245 g</strong> · 180 m / 0,30 mm</p><p>Převod 4,7:1, návin 75 cm na otočku. Nejlehčí z této trojice, kandidát pro pravidelný feeder na střední vzdálenosti. Výrobce uvádí i náhradní cívku; ověřte konkrétní balení.</p><p data-nry-reel-limit-result hidden style="display:none;margin:12px 0 0;padding:10px;border:1px solid #c5d6d1;border-radius:7px;font-weight:600"></p></div>
<div data-nry-feeder-card="okuma" data-capacity="125" data-weight="291" style="padding:14px;background:#fff;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Okuma Custom Black Feeder CLX-40F</h3><p><strong>291 g</strong> · 125 m / 0,30 mm</p><p>Převod 5,0:1, návin 76 cm na otočku. Výrobce uvádí mělkou hliníkovou cívku a další standardní cívku. Kapacitu druhé cívky ověřte zvlášť. Nezaměňujte s větší CLX-55F.</p><p data-nry-reel-limit-result hidden style="display:none;margin:12px 0 0;padding:10px;border:1px solid #c5d6d1;border-radius:7px;font-weight:600"></p></div>
<div data-nry-feeder-card="mivardi" data-capacity="140" data-weight="413" style="padding:14px;background:#fff;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Mivardi Method Master 6000</h3><p><strong>413 g</strong> · 140 m / 0,30 mm</p><p>Převod 4,6:1, náhradní cívka není uvedena v balení. Výrobce jej určuje i pro těžší feeder. Zvažte, zda vyšší hmotnost vyhovuje vašemu prutu a rytmu nahazování.</p><p data-nry-reel-limit-result hidden style="display:none;margin:12px 0 0;padding:10px;border:1px solid #c5d6d1;border-radius:7px;font-weight:600"></p></div>
</div>
<h3>Parametry vedle sebe</h3>
<div role="region" aria-label="Srovnání parametrů feederových navijáků" tabindex="0" style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;min-width:500px"><caption style="text-align:left">Údaje výrobců pro přesně uvedené varianty</caption><thead><tr><th scope="col">Parametr</th><th scope="col">Shimano</th><th scope="col">Okuma</th><th scope="col">Mivardi</th></tr></thead><tbody><tr><th scope="row">Hmotnost</th><td>245 g</td><td>291 g</td><td>413 g</td></tr><tr><th scope="row">Kapacita 0,30 mm</th><td>180 m</td><td>125 m</td><td>140 m</td></tr><tr><th scope="row">Převod</th><td>4,7:1</td><td>5,0:1</td><td>4,6:1</td></tr><tr><th scope="row">Návin na otočku</th><td>75 cm</td><td>76 cm</td><td>Neuveden</td></tr><tr><th scope="row">Náhradní cívka dle výrobce</th><td>Ano</td><td>Ano</td><td>Ne</td></tr></tbody></table></div>
<p>Shimano je o 46 g lehčí než Okuma a o 168 g lehčí než Mivardi. Přesto nelze ze samotné hmotnosti vyvodit, který naviják lépe vyváží konkrétní prut. Označení 4000 a 6000 nejsou mezi značkami univerzálním měřítkem.</p>
<h3>Jak výběr přizpůsobit svému feederu</h3>
<p><strong>Picker a krátké vycházky:</strong> zkoušejte lehčí sestavu; v řadě Aero XR nabízí výrobce také C3000 s katalogovou hmotností 210 g. Pro běžný method feeder porovnejte 4000 a CLX-40F na vlastním prutu. Pro těžší krmítka je Method Master kandidátem, ale ověřte odpovídající prut, jeho vrhací zátěž a pokyny výrobce.</p>
<p><strong>Kapacita podle vlastního požadavku:</strong> pokud potřebujete alespoň 150 m monofilu 0,30 mm, z uvedených základních cívek tuto podmínku splňuje pouze Shimano. Při 120 m ji splňují všechny tři. Jde o modelovou nákupní podmínku, nikoli doporučenou vzdálenost lovu; skutečná kapacita se může lišit podle průměru a uložení vlasce.</p>
<p><strong>Rychlost návinu:</strong> katalogových 75 a 76 cm na otočku je téměř stejná hodnota. Rozdílný převodový poměr sám o sobě neznamená výrazně odlišnou rychlost stahování. Návin závisí i na naplnění cívky.</p>
<h3>Co započítat do rozpočtu</h3>
<p>Při porovnání dvou nabídek přičtěte potřebný vlasec, případnou druhou cívku a dopravu. Modelově: naviják za 1 800 Kč, další cívka 400 Kč, vlasec 200 Kč a doprava 100 Kč znamenají 2 500 Kč. Naviják za 2 200 Kč s již potřebnou cívkou, stejným vlascem a dopravou vyjde stejně. Částky jsou ilustrativní, nikoli ceny zde uvedených modelů.</p>
<p><strong>Před nákupem:</strong> ověřte přesné označení, skutečný obsah balení, kapacitu pro vlastní průměr vlasce, dostupnost náhradní cívky a usazení v sedle prutu. Pokud nakupujete celý komplet, využijte stávající odkaz na poradce feederové výbavy v úvodu článku.</p>
<div data-nry-feeder-advisor-path style="padding:14px;margin:16px 0;background:#fff;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Vybíráte i feederový prut?</h3><p>Pokud ještě nemáte prut, vyberte nejprve styl lovu a rozpočet celé sestavy. Samotné parametry navijáku nepotvrzují jeho vyvážení s vaším prutem.</p><a href="https://na-ryby.eu/poradce-vybavy/" style="display:inline-block;padding:10px 14px;min-height:24px;color:#fff;background:#176a57;border-radius:7px;font-weight:700;text-decoration:underline">Otevřít poradce prutu a navijáku →</a></div>
<p style="font-size:.9em">Zdroje parametrů (ověřeno 29. 11. 2026): <a href="https://fish.shimano.com/en-GB/product/reels/spinning/frontdrag/a075f00003iimvnqae.html">Shimano Aero XR</a> (hmotnost ze specifikační tabulky AEROXR4000), <a href="https://www.okumafishing.com/en/product/Custom-Black-Feeder-reel.html">Okuma CLX-40F</a>, <a href="https://www.mivardi.cz/navijak-method-master">Mivardi Method Master</a>. Katalogová data, ne nezávislé měření.</p>
</section>
HTML;
    }
    public static function transform($html) {
        if (!is_string($html)||strlen($html)<3000||strlen($html)>300000||strpos($html,self::MARKER)!==false) return $html;
        foreach (array('První otázka před výběrem: jaký feeder vlastně chytáte','Method feeder a běžný univerzální feeder','Prohlédnout feederové navijáky') as $needle)
            if (strpos(self::plain($html),$needle)===false) return $html;
        preg_match_all('~<h2\b[^>]*>[^<]*(?:<[^>]+>[^<]*)*?</h2\s*>~iu',$html,$matches,PREG_OFFSET_CAPTURE);
        $hits=array_values(array_filter($matches[0],function($m){return self::plain($m[0])===self::ANCHOR;}));
        if (count($hits)!==1) return $html;
        preg_match_all('~<a\b[^>]*\bhref\s*=\s*(["\x27])https://www\.jdoqocy\.com/[^"\x27]+\1~i',$html,$merchant);
        if (count($merchant[0])!==1) return $html;
        return substr_replace($html,self::panel()."\n",$hits[0][1],0);
    }
    private static function eligible($loop=false) {
        if (!is_singular('post')||is_admin()||is_preview()||($loop&&(!is_main_query()||!in_the_loop()))
            ||(function_exists('is_feed')&&is_feed())||($_SERVER['REQUEST_METHOD']??'GET')!=='GET'
            ||rtrim(home_url('/'),'/')!=='https://na-ryby.eu') return false;
        $id=(int)get_queried_object_id();$p=get_post($id);
        if (!$p||$id<=0||!is_single($id)||(int)$p->ID!==$id||$p->post_type!=='post'||$p->post_status!=='publish'
            ||$p->post_name!==self::SLUG||get_permalink($id)!==self::URL
            ||substr($p->post_date,0,10)!=='2026-03-12'
            ||!in_array(self::plain($p->post_title),array('Nejlepší feederové navijáky – srovnání','Nejlepší feederové navijáky - srovnání'),true)
            ||strpos(self::plain($p->post_content),self::ANCHOR)===false) return false;
        return true;
    }
    public static function render($html) { return self::eligible(true)?self::transform($html):$html; }
    public static function enqueue() {
        if (self::eligible()&&function_exists('wp_enqueue_script')&&function_exists('plugins_url'))
            wp_enqueue_script('nry-carp-reel-limits-v1',plugins_url('assets/nry-carp-reel-limits-v1.js',__FILE__),array(),'1.2.0',true);
    }
    public static function boot() {
        if (function_exists('is_single')&&function_exists('is_singular')&&function_exists('add_filter'))
            add_filter('the_content',array(__CLASS__,'render'),PHP_INT_MAX);
        if (function_exists('is_single')&&function_exists('is_singular')&&function_exists('add_action'))
            add_action('wp_enqueue_scripts',array(__CLASS__,'enqueue'),27);
    }
}
NRY_Feeder_Reel_Comparison_V1::boot();

/** Correct the unrelated feeder sales block on the existing spinning guide. */
final class NRY_Spinning_Reel_Comparison_V1 {
    const URL='https://na-ryby.eu/nejlepsi-privlacove-navijaky-jak-vybrat/';
    const SLUG='nejlepsi-privlacove-navijaky-jak-vybrat';
    const MARKER='data-nry-spinning-reel-comparison="v1"';
    const ANCHOR='Co dělá z navijáku opravdu dobrý přívlačový naviják';
    const OLD='Doporučené feederové navijáky podle stylu lovu';
    private static function plain($s) {
        return trim(preg_replace('~\s+~u',' ',html_entity_decode(strip_tags($s),ENT_QUOTES|ENT_HTML5,'UTF-8')));
    }
    private static function heading($html,$needle) {
        preg_match_all('~<h2\b[^>]*>[^<]*(?:<[^>]+>[^<]*)*?</h2\s*>~iu',$html,$matches,PREG_OFFSET_CAPTURE);
        $hits=array_values(array_filter($matches[0],function($m)use($needle){return self::plain($m[0])===$needle;}));
        return count($hits)===1?$hits[0]:null;
    }
    public static function panel() {
        return <<<'HTML'
<section data-nry-spinning-reel-comparison="v1" aria-labelledby="nry-spinning-reel-heading" style="border:1px solid #c5d6d1;border-radius:12px;padding:clamp(12px,3vw,20px);margin:24px 0;background:#f3f8f6;color:#203a32;line-height:1.55">
<h2 id="nry-spinning-reel-heading" style="margin-top:0">Konkrétní přívlačové navijáky 1000, 2500 a 4000</h2>
<p>Pro jemné nástrahy, běžnou přívlač a větší nástrahy vybíráme tři rozdílné kandidáty podle údajů výrobců. Nejde o praktický test ani cenový žebříček. Rozhodující je také konkrétní prut, odpor nástrahy a vyvážení celé sestavy.</p>
<div data-nry-reel-limit-tool hidden style="display:none;padding:14px;margin:16px 0;background:#fff;border:1px solid #c5d6d1;border-radius:10px">
<h3 style="margin-top:0">Najděte přívlačový naviják podle vlastních limitů</h3>
<p>Porovnejte maximální hmotnost a minimální katalogový návin na otočku při plné cívce. Zvolte modelový scénář nebo vlastní hodnoty. Nevyplněné pole se neposuzuje. Výsledek neověřuje vhodnost nástrahy, prutu ani skutečnou rychlost vedení.</p>
<form data-nry-reel-limit-form>
<p style="margin-bottom:6px"><strong>Rychlé modelové scénáře</strong></p>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px">
<button type="button" data-nry-reel-preset="64:200" style="min-height:44px;padding:8px 12px;background:#fff;color:#203a32;border:1px solid #8da49b;border-radius:7px;cursor:pointer">Lehký: 64 cm / 200 g</button>
<button type="button" data-nry-reel-preset="73:250" style="min-height:44px;padding:8px 12px;background:#fff;color:#203a32;border:1px solid #8da49b;border-radius:7px;cursor:pointer">Střední: 73 cm / 250 g</button>
<button type="button" data-nry-reel-preset="75:300" style="min-height:44px;padding:8px 12px;background:#fff;color:#203a32;border:1px solid #8da49b;border-radius:7px;cursor:pointer">Větší návin: 75 cm / 300 g</button>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,200px),1fr));gap:12px">
<label for="nry-spin-min-retrieve" style="display:block;font-weight:600">Minimální návin (cm/otočku)<input id="nry-spin-min-retrieve" data-nry-reel-retrieve type="number" min="1" max="200" step="1" inputmode="numeric" placeholder="např. 73" style="display:block;width:100%;box-sizing:border-box;min-height:44px;font-size:16px;padding:8px;margin-top:4px"></label>
<label for="nry-spin-max-weight" style="display:block;font-weight:600">Maximální hmotnost (g)<input id="nry-spin-max-weight" data-nry-reel-weight type="number" min="1" max="2000" step="1" inputmode="numeric" placeholder="např. 250" style="display:block;width:100%;box-sizing:border-box;min-height:44px;font-size:16px;padding:8px;margin-top:4px"></label>
</div>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><button type="submit" style="min-height:44px;padding:10px 18px;background:#176a57;color:#fff;border:1px solid #176a57;border-radius:7px;font-size:16px;font-weight:700;cursor:pointer">Porovnat navijáky</button><button type="reset" style="min-height:44px;padding:10px 18px;background:#fff;color:#203a32;border:1px solid #8da49b;border-radius:7px;font-size:16px;cursor:pointer">Vymazat limity</button></div>
<p role="status" aria-live="polite" data-nry-reel-limit-summary style="margin-bottom:0">Zadejte alespoň jeden limit. Všechny tři modely zůstanou viditelné.</p>
</form>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px">
<div data-nry-spinning-card="legalis" data-retrieve="64" data-weight="175" style="padding:14px;background:#fff;border:1px solid #c5d6d1;border-radius:9px"><p style="font-weight:700;color:#176a57">Jemná přívlač</p><h3>Daiwa 23 Legalis LT 1000D</h3><p><strong>175 g · 64 cm/otočku</strong></p><p>Převod 5,2:1, monofil 150 m / 0,20 mm. Kandidát pro lehké pruty a drobné nástrahy; zkontrolujte kapacitu pro vaši šňůru a potřebnou jemnost brzdy.</p><p>Kód 10435-100.</p><p data-nry-reel-limit-result hidden style="display:none;margin:12px 0 0;padding:10px;border:1px solid #c5d6d1;border-radius:7px;font-weight:600"></p></div>
<div data-nry-spinning-card="sahara" data-retrieve="73" data-weight="240" style="padding:14px;background:#fff;border:1px solid #c5d6d1;border-radius:9px"><p style="font-weight:700;color:#176a57">Univerzální přívlač</p><h3>Shimano Sahara 2500 FJ</h3><p><strong>240 g · 73 cm/otočku</strong></p><p>Převod 5,0:1, monofil 160 m / 0,25 mm. Kandidát pro běžné vláčení s přiměřeným prutem. Nezaměňujte s generací FK nebo rychlejší variantou HG.</p><p>Kód SH2500FJ.</p><p data-nry-reel-limit-result hidden style="display:none;margin:12px 0 0;padding:10px;border:1px solid #c5d6d1;border-radius:7px;font-weight:600"></p></div>
<div data-nry-spinning-card="nasci" data-retrieve="75" data-weight="280" style="padding:14px;background:#fff;border:1px solid #c5d6d1;border-radius:9px"><p style="font-weight:700;color:#176a57">Větší nástrahy</p><h3>Shimano Nasci FD 4000</h3><p><strong>280 g · 75 cm/otočku</strong></p><p>Převod 4,7:1, monofil 180 m / 0,30 mm. Kandidát pro robustnější sestavu; nejde o univerzální řešení pro extrémně těžkou přívlač nebo sumce.</p><p>Kód NAS4000FD.</p><p data-nry-reel-limit-result hidden style="display:none;margin:12px 0 0;padding:10px;border:1px solid #c5d6d1;border-radius:7px;font-weight:600"></p></div>
</div>
<h3>Co se skutečně mění mezi velikostmi?</h3>
<div role="region" aria-label="Technické parametry přívlačových navijáků" tabindex="0" style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;min-width:500px"><caption style="text-align:left">Katalogová data přesných variant</caption><thead><tr><th scope="col">Parametr</th><th scope="col">Legalis 1000D</th><th scope="col">Sahara 2500 FJ</th><th scope="col">Nasci FD 4000</th></tr></thead><tbody><tr><th scope="row">Hmotnost</th><td>175 g</td><td>240 g</td><td>280 g</td></tr><tr><th scope="row">Návin na otočku</th><td>64 cm</td><td>73 cm</td><td>75 cm</td></tr><tr><th scope="row">Převod</th><td>5,2:1</td><td>5,0:1</td><td>4,7:1</td></tr><tr><th scope="row">Kapacita monofilu</th><td>150 m / 0,20 mm</td><td>160 m / 0,25 mm</td><td>180 m / 0,30 mm</td></tr><tr><th scope="row">Maximální katalogová brzda</th><td>5 kg</td><td>9 kg</td><td>11 kg</td></tr></tbody></table></div>
<p><strong>Pozor:</strong> kapacity jsou uvedeny pro různé průměry, proto z nich nelze bez dalšího určit největší kapacitu při stejné tloušťce. Údaj o maximální brzdě není doporučené nastavení, nosnost sestavy ani hmotnost ryby, kterou naviják zvládne. Brzdu nastavujte podle nejslabší části sestavy a pokynů výrobce.</p>
<h3>Pomalá nebo rychlá přívlač?</h3>
<p>Pro představu při plné cívce odpovídá 20 m vlasce přibližně 31 otočkám u Legalisu, 27 u Sahary a 27 u Nasci. Při odvinuté cívce je návin menší. Převod sám o sobě rychlost neurčuje: Nasci má v této trojici nejnižší převod, ale nejvyšší katalogový návin na otočku. Rychlejší varianta Nasci FD 4000 XG má 99 cm při 280 g, běžná 4000 má 75 cm. Zvolte variantu podle vedení nástrahy, ne podle nejvyššího čísla.</p>
<h3>Než zaplatíte: jednoduchý filtr</h3>
<ul><li>Pokud máte vlastní limit 200 g, splní ho z této trojice pouze Legalis. Při limitu 250 g přibude Sahara.</li><li>Pokud požadujete alespoň 75 cm na otočku, standardní Nasci tuto hranici splňuje. Nejde o doporučení rychlosti vedení nástrahy.</li><li>Ujistěte se, že sestava vyhovuje skutečné hmotnosti a odporu vašich nástrah. Zkoušejte naviják s prutem, zkontrolujte jeho sedlo, rolničku, překlapěč a servisní dostupnost.</li></ul>
<div data-nry-spinning-advisor-path style="padding:14px;background:#fff;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Přejděte od srovnání k výběru</h3><p>V rozcestníku navijáků jsou existující nabídky Shimano Sahara 2500 FJ a Sedona 2500 FJ. Pokud vybíráte i prut, začněte v poradci kompletní výbavy. Aktuální cenu a variantu ověřte až u prodejce.</p><div style="display:flex;flex-wrap:wrap;gap:8px"><a href="https://na-ryby.eu/navijaky-dashboard/" style="display:inline-block;padding:10px 14px;min-height:24px;background:#176a57;color:#fff;border-radius:7px;font-weight:700;text-decoration:underline">Nabídky přívlačových navijáků →</a><a href="https://na-ryby.eu/poradce-vybavy/" style="display:inline-block;padding:10px 14px;min-height:24px;border:1px solid #8da49b;border-radius:7px;font-weight:700;color:#203a32;text-decoration:underline">Vybrat prut i naviják →</a></div></div>
<p style="font-size:.9em">Zdroje parametrů (ověřeno 29. 11. 2026): <a href="https://en.daiwa.de/23_legalis_lt--8838m1.html">Daiwa Legalis LT</a>, <a href="https://fish.shimano.com/en-GB/product/reels/spinning/frontdrag/a075f00003iili7qam.html">Shimano Sahara FJ</a>, <a href="https://fish.shimano.com/en-GB/product/reels/spinning/frontdrag/a075f00003slx0xqac.html">Shimano Nasci FD</a>.</p>
</section>
HTML;
    }
    public static function related_heading($heading) {
        return str_replace(self::OLD,'Související technika: feederové navijáky (nikoli přívlač)',$heading)
            .'<p data-nry-spinning-feeder-note="v1"><strong>Následující nabídky patří k feederu, nikoli k výše uvedeným přívlačovým modelům.</strong> Pokud chytáte s krmítkem, pokračujte přes <a href="https://na-ryby.eu/nejlepsi-feederove-navijaky-srovnani/">samostatné srovnání feederových navijáků</a>. Historické odkazy níže zůstávají dostupné.</p>';
    }
    public static function transform($html) {
        if (!is_string($html)||strlen($html)<3000||strlen($html)>300000||strpos($html,self::MARKER)!==false) return $html;
        foreach (array('Jak vybrat přívlačový naviják podle cílové ryby','DAM Impulse 3L 4000 FD','Mivardi Method Master','Sensas Pro Feeder 5500 FV','Prohlédnout všechny feederové navijáky') as $needle)
            if (strpos(self::plain($html),$needle)===false) return $html;
        $first=self::heading($html,self::ANCHOR);$related=self::heading($html,self::OLD);
        if (!$first||!$related||$first[1]>=$related[1]||substr_count($related[0],self::OLD)!==1) return $html;
        preg_match_all('~<a\b[^>]*\bhref\s*=\s*(["\x27])https://www\.jdoqocy\.com/[^"\x27]+\1~i',$html,$merchant);
        if (count($merchant[0])!==4) return $html;
        $html=substr_replace($html,self::related_heading($related[0]),$related[1],strlen($related[0]));
        return substr_replace($html,self::panel()."\n",$first[1],0);
    }
    private static function eligible($loop=false) {
        if (!is_singular('post')||is_admin()||is_preview()||($loop&&(!is_main_query()||!in_the_loop()))
            ||(function_exists('is_feed')&&is_feed())||($_SERVER['REQUEST_METHOD']??'GET')!=='GET'
            ||rtrim(home_url('/'),'/')!=='https://na-ryby.eu') return false;
        $id=(int)get_queried_object_id();$p=get_post($id);
        if (!$p||$id<=0||!is_single($id)||(int)$p->ID!==$id||$p->post_type!=='post'||$p->post_status!=='publish'
            ||$p->post_name!==self::SLUG||get_permalink($id)!==self::URL
            ||substr($p->post_date,0,10)!=='2026-03-12'
            ||!in_array(self::plain($p->post_title),array('Nejlepší přívlačové navijáky – jak vybrat','Nejlepší přívlačové navijáky - jak vybrat'),true)
            ||strpos(self::plain($p->post_content),self::ANCHOR)===false) return false;
        return true;
    }
    public static function render($html) { return self::eligible(true)?self::transform($html):$html; }
    public static function enqueue() {
        if (self::eligible()&&function_exists('wp_enqueue_script')&&function_exists('plugins_url'))
            wp_enqueue_script('nry-carp-reel-limits-v1',plugins_url('assets/nry-carp-reel-limits-v1.js',__FILE__),array(),'1.2.0',true);
    }
    public static function boot() {
        if (function_exists('is_single')&&function_exists('is_singular')&&function_exists('add_filter'))
            add_filter('the_content',array(__CLASS__,'render'),PHP_INT_MAX);
        if (function_exists('is_single')&&function_exists('is_singular')&&function_exists('add_action'))
            add_action('wp_enqueue_scripts',array(__CLASS__,'enqueue'),27);
    }
}
NRY_Spinning_Reel_Comparison_V1::boot();

/** Existing two-model spinning rod comparison: exact post, no merchant changes. */
final class NRY_Spinning_Rods_Pairing_V1 {
    const URL='https://na-ryby.eu/nejlepsi-privlacove-pruty-do-3-000-kc/';
    const SLUG='nejlepsi-privlacove-pruty-do-3-000-kc';
    const MARKER='data-nry-spinning-rod-pairing="v1"';
    const TITLE='Nejlepší přívlačové pruty do 3 000 Kč';
    const INNER_TITLE='Nejlepší přívlačové pruty do 3 000 Kč: jemnější univerzál vs silovější univerzál';
    const ANCHOR='Praktické příklady dvou smysluplných směrů do 3 000 Kč';
    private static function plain($s) {
        return trim(preg_replace('~\s+~u',' ',html_entity_decode(strip_tags($s),ENT_QUOTES|ENT_HTML5,'UTF-8')));
    }
    public static function panel() {
        return <<<'HTML'
<section data-nry-spinning-rod-pairing="v1" aria-labelledby="nry-spin-rods-specs" style="border:1px solid #c5d6d1;border-radius:12px;padding:clamp(12px,3vw,20px);margin:24px 0;background:#f3f8f6;color:#203a32;line-height:1.55">
<h2 id="nry-spin-rods-specs" style="margin-top:0">SEMA Zuul 5–25 g vs ZFISH Skynet 5–35 g: skutečné parametry</h2>
<p><strong>Překvapivý rozdíl:</strong> Skynet má vyšší horní vrhací zátěž, ale je podle katalogu o 21 g lehčí než delší Zuul. Vyšší gramáž tedy sama o sobě neznamená těžší prut. Oba modely už mají v článku vlastní obchodní nabídky; aktuální cenu a dostupnost ověřte před nákupem.</p>
<div data-nry-rod-fit-tool hidden style="display:none;padding:14px;margin:16px 0;background:#fff;border:1px solid #c5d6d1;border-radius:10px">
<h3 style="margin-top:0">Který prut odpovídá vaší nástraze a přepravě?</h3>
<p>Zadejte skutečnou hmotnost celé odhazované sestavy, nikoli jen jigové hlavičky. Délka obalu je využitelný vnitřní rozměr. Výsledek porovnává katalogové údaje; nezaručuje bezpečnost náhozu ani fyzické uložení.</p>
<form data-nry-rod-fit-form>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px"><button type="button" data-nry-rod-preset="12:130" style="min-height:44px;padding:8px 12px;border:1px solid #8da49b;border-radius:7px;background:#fff;color:#203a32">Lehčí nástraha: 12 g / 130 cm</button><button type="button" data-nry-rod-preset="23:125" style="min-height:44px;padding:8px 12px;border:1px solid #8da49b;border-radius:7px;background:#fff;color:#203a32">Kratší obal: 23 g / 125 cm</button><button type="button" data-nry-rod-preset="31:" style="min-height:44px;padding:8px 12px;border:1px solid #8da49b;border-radius:7px;background:#fff;color:#203a32">Těžší nástraha: 31 g</button></div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,200px),1fr));gap:12px">
<label for="nry-rod-lure" style="font-weight:600">Celková hmotnost nástrahy (g)<input id="nry-rod-lure" data-nry-rod-lure type="number" min="0.1" max="200" step="0.1" inputmode="decimal" placeholder="např. 23" style="display:block;width:100%;box-sizing:border-box;min-height:44px;font-size:16px;padding:8px"></label>
<label for="nry-rod-case" style="font-weight:600">Vnitřní délka obalu (cm)<input id="nry-rod-case" data-nry-rod-case type="number" min="1" max="300" step="1" inputmode="numeric" placeholder="např. 125" style="display:block;width:100%;box-sizing:border-box;min-height:44px;font-size:16px;padding:8px"></label>
</div><div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><button type="submit" style="min-height:44px;padding:10px 18px;background:#176a57;color:#fff;border:1px solid #176a57;border-radius:7px;font-size:16px;font-weight:700">Porovnat pruty</button><button type="reset" style="min-height:44px;padding:10px 18px;background:#fff;color:#203a32;border:1px solid #8da49b;border-radius:7px">Vymazat</button></div>
<p role="status" aria-live="polite" data-nry-rod-summary style="margin:0">Vyberte příklad nebo zadejte vlastní hodnoty. Oba modely zůstávají viditelné.</p></form></div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px">
<div data-nry-spinning-rod-card="zuul" data-min-cast="5" data-max-cast="25" data-transport="126" style="padding:14px;background:#fff;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">SEMA Zuul Spinning L 240</h3><p><strong>2,40 m · 5–25 g</strong></p><p>145 g · 2 díly · transport 126 cm.</p><p>Delší kandidát na běžnou přívlač s menšími až středními nástrahami. Přesná varianta 1751240ES. Pokud máte krátký obal, změřte jeho využitelný vnitřek.</p><p data-nry-rod-result hidden style="display:none;margin:12px 0 0;padding:10px;border:1px solid #c5d6d1;border-radius:7px;font-weight:600"></p></div>
<div data-nry-spinning-rod-card="skynet" data-min-cast="5" data-max-cast="35" data-transport="119" style="padding:14px;background:#fff;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">ZFISH Skynet 228</h3><p><strong>2,28 m · 5–35 g</strong></p><p>124 g · 2 díly · transport 119 cm.</p><p>Kandidát pro širší hmotnostní rozsah nástrah. Výrobce uvádí rychlou akci; kód ZF-8576. Nezaměňujte s modelem Skynet 2,10 m / 2–10 g.</p><p data-nry-rod-result hidden style="display:none;margin:12px 0 0;padding:10px;border:1px solid #c5d6d1;border-radius:7px;font-weight:600"></p></div>
</div>
<h3>Kolik opravdu váží vaše nástraha?</h3>
<p>Vrhací zátěž se posuzuje podle celé odhazované sestavy, ne jen čísla na jigové hlavičce. Zvažte gumu, háček, zátěž a další připojené části dohromady. Příklady níže jsou ilustrativní, nikoli naměřené vlastnosti konkrétních nástrah.</p>
<div role="region" aria-label="Příklady celkové hmotnosti nástrahy" tabindex="0" style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;min-width:470px"><caption style="text-align:left">Porovnání pouze podle deklarované vrhací zátěže</caption><thead><tr><th scope="col">Příklad kompletu</th><th scope="col">Zuul 5–25 g</th><th scope="col">Skynet 5–35 g</th></tr></thead><tbody><tr><th scope="row">7 + 4 + 1 = 12 g</th><td>V rozsahu</td><td>V rozsahu</td></tr><tr><th scope="row">14 + 8 + 1 = 23 g</th><td>Blízko horní hranice</td><td>V rozsahu</td></tr><tr><th scope="row">20 + 10 + 1 = 31 g</th><td>Mimo rozsah</td><td>Blízko horní hranice</td></tr><tr><th scope="row">38 g celkem</th><td>Mimo rozsah</td><td>Mimo rozsah</td></tr></tbody></table></div>
<p>Nepovažujte horní číslo za optimální pracovní bod ani záruku bezpečného silového náhozu. Záleží také na technice odhozu, stavu spojů a odporu nástrahy při vedení. Dodržujte pokyny výrobce a nepřekračujte deklarovaný rozsah.</p>
<h3>Vejde se prut do obalu a auta?</h3>
<p>U pouzdra s využitelnou vnitřní délkou 125 cm je Zuul (126 cm) mimo limit, Skynet (119 cm) má nominálně 6 cm volného místa. U obou přeměřte i koncové polstrování, šířku u oček a případný nasazený naviják. Obal se nesmí zavírat tlakem na špičku.</p>
<h3>Prut a naviják posuzujte společně</h3>
<p>Pokud orientačně přidáte naviják Sahara 2500 FJ (240 g), dvojice váží bez vlasce a nástrahy 385 g se Zuulem nebo 364 g se Skynetem. Nejde o potvrzení kompatibility ani vyvážení. Porovnejte sestavy v ruce: místo těžiště vzhledem k úchopu, dosah kliky a sedlo navijáku. U stejné hmotnosti mohou být dva pruty pocitově velmi odlišné.</p>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><a data-nry-spinning-rod-next="reels" href="https://na-ryby.eu/nejlepsi-privlacove-navijaky-jak-vybrat/" style="display:inline-block;padding:12px 14px;min-height:24px;color:#fff;background:#176a57;border-radius:7px;font-weight:700;text-decoration:underline">Porovnat přívlačové navijáky →</a><a data-nry-spinning-rod-next="advisor" href="https://na-ryby.eu/poradce-vybavy/" style="display:inline-block;padding:12px 14px;min-height:24px;color:#203a32;border:1px solid #8da49b;border-radius:7px;font-weight:700;text-decoration:underline">Vybrat celou sestavu →</a></div>
<p style="font-size:.9em">Zdroje parametrů, ověřeno 29. 11. 2026: <a href="https://www.egerfish.cz/zuul-spinning-l-240">Egerfish / SEMA, 1751240ES</a>; <a href="https://www.zfish.eu/cz/zfish-prut-skynet-2-28m-5-35g-p105051/?cid=1280">ZFISH, ZF-8576</a>. Katalogová data, nikoli vlastní test.</p>
</section>
HTML;
    }
    public static function transform($html) {
        if (!is_string($html)||strlen($html)<3000||strlen($html)>300000||strpos($html,self::MARKER)!==false) return $html;
        foreach (array('Zuul Spinning L','ZFISH Skynet','Na co ještě navázat, aby sestava fungovala') as $needle)
            if (strpos(self::plain($html),$needle)===false) return $html;
        preg_match_all('~<h2\b[^>]*>[^<]*(?:<[^>]+>[^<]*)*?</h2\s*>~iu',$html,$matches,PREG_OFFSET_CAPTURE);
        $hits=array_values(array_filter($matches[0],function($m){return self::plain($m[0])===self::ANCHOR;}));
        if (count($hits)!==1) return $html;
        foreach (array('www\\.tkqlhce\\.com','go\\.dognet\\.com') as $host) {
            preg_match_all('~<a\b[^>]*\bhref\s*=\s*(["\x27])https://'.$host.'/[^"\x27]+\1~i',$html,$merchant);
            if (count($merchant[0])!==1) return $html;
        }
        // Insert before existing product examples; preserve original merchant anchors.
        $html=substr_replace($html,self::panel()."\n",$hits[0][1],0);
        // Theme already provides the page H1; demote only the exact duplicated inner title.
        preg_match_all('~<h1\b[^>]*>[^<]*(?:<[^>]+>[^<]*)*?</h1\s*>~iu',$html,$headings,PREG_OFFSET_CAPTURE);
        $inner=array_values(array_filter($headings[0],function($m){return self::plain($m[0])===self::INNER_TITLE;}));
        if(count($headings[0])===1&&count($inner)===1){
            $old=$inner[0][0];$new=preg_replace(array('~^<h1\b~i','~</h1\s*>$~i'),array('<h2','</h2>'),$old);
            $html=substr_replace($html,$new,$inner[0][1],strlen($old));
        }
        return $html;
    }
    private static function eligible($loop=false) {
        if (!is_singular('post')||is_admin()||is_preview()||($loop&&(!is_main_query()||!in_the_loop()))
            ||(function_exists('is_feed')&&is_feed())||($_SERVER['REQUEST_METHOD']??'GET')!=='GET'
            ||rtrim(home_url('/'),'/')!=='https://na-ryby.eu') return false;
        $id=(int)get_queried_object_id();$p=get_post($id);
        if (!$p||$id<=0||!is_single($id)||(int)$p->ID!==$id||$p->post_type!=='post'||$p->post_status!=='publish'
            ||$p->post_name!==self::SLUG||get_permalink($id)!==self::URL
            ||substr($p->post_date,0,10)!=='2026-05-30'||self::plain($p->post_title)!==self::TITLE
            ||strpos(self::plain($p->post_content),self::ANCHOR)===false) return false;
        return true;
    }
    public static function render($html) { return self::eligible(true)?self::transform($html):$html; }
    public static function enqueue() {
        if (self::eligible()&&function_exists('wp_enqueue_script')&&function_exists('plugins_url'))
            wp_enqueue_script('nry-spinning-rod-fit-v1',plugins_url('assets/nry-spinning-rod-fit-v1.js',__FILE__),array(),'1.0.0',true);
    }
    public static function boot() {
        if (function_exists('is_single')&&function_exists('is_singular')&&function_exists('add_filter'))
            add_filter('the_content',array(__CLASS__,'render'),PHP_INT_MAX);
        if (function_exists('is_single')&&function_exists('is_singular')&&function_exists('add_action'))
            add_action('wp_enqueue_scripts',array(__CLASS__,'enqueue'),27);
    }
}
NRY_Spinning_Rods_Pairing_V1::boot();
