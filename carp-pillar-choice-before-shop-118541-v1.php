<?php
/**
 * Source-scoped, render-only buyer trust correction on the existing carp pillar.
 * Does not change WordPress post_content, affiliate hrefs, prices or metadata.
 * Rollback: remove the require_once from na-ryby-git-publisher.php.
 */
if (!defined('ABSPATH')) { exit; }

final class NRY_Carp_Pillar_Choice_118541_V1 {
    const ID = 118541;
    const SLUG = 'jak-vybrat-kaprovy-prut-kompletni-pruvodce-od-zacatecnika-po-profika';
    const URL = 'https://na-ryby.eu/jak-vybrat-kaprovy-prut-kompletni-pruvodce-od-zacatecnika-po-profika/';
    const SOURCE_MARKER = 'data-nry-carp-pillar-trust="118541-20261109-v1"';
    const NEW_MARKER = 'data-nry-carp-choice-before-shop="v1"';
    const OLD = 'Pokud už máte v hlavě základní směr a chcete si porovnat běžné kaprové pruty na jednom místě, dává smysl projít si hlavní kategorii a filtrovat podle délky, liber a ceny. Z obou mých ověřených obchodů mi tady aktuálně dává praktičtější smysl hlavně přehled kaprových dělených prutů na Chyť a pusť.';
    const NEW_BODY = '<span data-nry-carp-choice-before-shop="v1"></span><strong>Nejdřív vyberte typ prutu, potom obchod.</strong> Na menší vodě nebo úzkém břehu rozhoduje ovladatelnost a prostor pro nához; při lovu na větší vzdálenost správná délka a akce; ke krmení raketou slouží samostatný spodový prut. U přesné varianty porovnejte délku, testovací křivku, transportní rozměry a celkovou cenu. Odkaz níže vede do kategorie obchodu, není důkazem dnešní nejvýhodnější ceny ani dostupnosti.';

    public static function boot() {
        // Avoid activating the front-end hook in standalone publisher/KSES
        // contracts, which intentionally lack the WordPress query runtime.
        if (function_exists('add_filter') && function_exists('is_single')
            && function_exists('is_singular') && function_exists('get_queried_object_id')) {
            add_filter('the_content', array(__CLASS__, 'render'), 52);
        }
    }

    private static function eligible() {
        if (!function_exists('is_single') || !is_single(self::ID)
            || !function_exists('is_singular') || !is_singular('post')
            || !function_exists('get_queried_object_id')
            || (int) get_queried_object_id() !== self::ID
            || !function_exists('is_main_query') || !is_main_query()
            || !function_exists('in_the_loop') || !in_the_loop()
            || !function_exists('is_admin') || is_admin()
            || !function_exists('is_preview') || is_preview()
            || !function_exists('home_url')
            || rtrim(home_url('/'), '/') !== 'https://na-ryby.eu'
            || !function_exists('get_permalink')
            || get_permalink(self::ID) !== self::URL
            || !function_exists('get_post')) return false;
        $post = get_post(self::ID);
        return is_object($post)
            && (int) ($post->ID ?? 0) === self::ID
            && ($post->post_type ?? '') === 'post'
            && ($post->post_status ?? '') === 'publish'
            && ($post->post_name ?? '') === self::SLUG;
    }

    public static function transform($content) {
        if (!is_string($content) || strlen($content) < 1000
            || substr_count($content, self::SOURCE_MARKER) !== 1
            || strpos($content, self::NEW_MARKER) !== false
            || !preg_match_all('~<p\b[^>]*>(.*?)</p>~isu', $content,
                $paragraphs, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return $content;
        }
        $matches = array();
        foreach ($paragraphs as $paragraph) {
            $body = $paragraph[1][0];
            if (strpos($body, 'aktuálně dává praktičtější smysl') === false) continue;
            $normalized = html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $normalized = trim(preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $normalized));
            if ($normalized !== self::OLD || preg_match('~<[^>]+>~s', $body)) {
                // Unexpected editing or inline commercial links: never rewrite.
                return $content;
            }
            $matches[] = $paragraph;
        }
        if (count($matches) !== 1) return $content;
        $paragraph = $matches[0];
        $full = $paragraph[0][0];
        $body = $paragraph[1][0];
        $relative = strpos($full, $body);
        if ($relative === false) return $content;
        $revised = substr_replace($full, self::NEW_BODY, $relative, strlen($body));
        return substr_replace($content, $revised, $paragraph[0][1], strlen($full));
    }

    public static function render($content) {
        return self::eligible() ? self::transform($content) : $content;
    }
}
NRY_Carp_Pillar_Choice_118541_V1::boot();

/** Existing budget guide: decision panel, independent of the pillar and spinning writer. */
final class NRY_Carp_Budget_Pair_V1 {
    const URL='https://na-ryby.eu/nejlepsi-kaprove-pruty-do-3-000-kc-srovnani-a-vyber/';
    const SLUG='nejlepsi-kaprove-pruty-do-3-000-kc-srovnani-a-vyber';
    const TITLE='Nejlepší kaprové pruty do 3 000 Kč: Srovnání a výběr';
    const ANCHOR='Pro koho mají kaprové pruty do 3 000 Kč největší smysl';
    const MARKER='data-nry-carp-budget-pair="v1"';
    private static function plain($s) {return trim(preg_replace('~\s+~u',' ',html_entity_decode(strip_tags($s),ENT_QUOTES|ENT_HTML5,'UTF-8')));}
    public static function panel() {
        return <<<'HTML'
<section data-nry-carp-budget-pair="v1" aria-labelledby="nry-carp-budget-heading" style="border:1px solid #c5d6d1;border-radius:12px;padding:clamp(12px,3vw,20px);margin:24px 0;background:#f3f8f6;color:#203a32;line-height:1.55">
<h2 id="nry-carp-budget-heading" style="margin-top:0">Rozpočet 3 000 Kč: jeden prut, nebo dvojice do auta?</h2>
<p>Nejdřív si ujasněte, zda je 3 000 Kč limit za jeden prut, nebo za oba. Stejná cena na štítku neznamená stejnou cenu za kus. U historických akcí 1+1 ověřte, zda skutečně dostanete dva pruty a zda akce stále platí.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px">
<div data-nry-carp-budget-card="pair" style="padding:14px;background:#fff;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Chci dva pruty</h3><p>DAM Iconic a Mivardi Alcon jsou v původním výběru uvedeny jako 1+1. U DAM ověřte přesnou generaci, u obou počet kusů a celkovou cenu. Mivardi má katalogové balení po dvou; to nepotvrzuje dostupnost konkrétní obchodní akce.</p></div>
<div data-nry-carp-budget-card="transport" style="padding:14px;background:#fff;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Mám krátké pouzdro</h3><p>Prologic 72810 má podle prodejce 126 cm, Mivardi 360H podle výrobce 127 cm. Shimano TX2A12300 má 187 cm. Délku DAM Iconic v přesné původní variantě ověřte; nezaměňujte s Iconic2.</p></div>
<div data-nry-carp-budget-card="single" style="padding:14px;background:#fff;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Chci jeden dvoudíl</h3><p>Shimano TX2A12300: 3,66 m, 3 lb, 346 g, dva díly. Výrobce potvrzuje transport 187 cm. Porovnejte jej s DAM v ruce; značka ani počet dílů samy o sobě nezaručují lepší odhoz.</p></div>
</div>
<h3>Kolik zaplatíte za oba pruty?</h3>
<p>Modelový rozpočet, nikoli aktuální ceny uvedených výrobků:</p>
<div role="region" aria-label="Srovnání ceny dvojice prutů" tabindex="0" style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;min-width:420px"><thead><tr><th scope="col">Nabídka</th><th scope="col">Cena dvojice</th><th scope="col">Včetně dopravy 100 Kč</th></tr></thead><tbody><tr><th scope="row">Sada 1+1 za 2 800 Kč</th><td>2 800 Kč</td><td>2 900 Kč</td></tr><tr><th scope="row">Dva kusy po 1 400 Kč</th><td>2 800 Kč</td><td>2 900 Kč</td></tr><tr><th scope="row">Dva kusy po 1 600 Kč</th><td>3 200 Kč</td><td>3 300 Kč</td></tr></tbody></table></div>
<p>Při limitu 3 000 Kč včetně dopravy 100 Kč je strop 1 450 Kč za jeden samostatně kupovaný prut. Pokud potřebujete i dva navijáky, vlasec, pouzdro nebo koncovou montáž, jejich výdaje odečtěte předem. Přepočítejte podle skutečné ceny v košíku.</p>
<h3>Kontrola transportu před objednáním</h3>
<p>Při využitelné vnitřní délce pouzdra 130 cm vychází nominální rezerva 4 cm u Prologic a 3 cm u Mivardi. Shimano přesahuje limit o 57 cm. U DAM bez potvrzené délky nelze shodu vyhodnotit. Přeměřte vnitřní prostor, polstrování a šířku u oček; nominální rezerva není zárukou bezpečného uložení.</p>
<p><strong>Libráž není vrhací zátěž v gramech.</strong> 3 lb a 3,25 lb jsou testovací křivky. Nepřevádějte je mechanicky na maximální hmotnost olova. Dodržujte pokyny výrobce pro konkrétní prut a celou odhazovanou sestavu.</p>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><a data-nry-carp-budget-next="reels" href="https://na-ryby.eu/nejlepsi-kaprove-navijaky/" style="display:inline-block;padding:12px 14px;min-height:24px;background:#176a57;color:#fff;border-radius:7px;font-weight:700;text-decoration:underline">Porovnat kaprové navijáky →</a><a data-nry-carp-budget-next="advisor" href="https://na-ryby.eu/poradce-vybavy/" style="display:inline-block;padding:12px 14px;min-height:24px;color:#203a32;border:1px solid #8da49b;border-radius:7px;font-weight:700;text-decoration:underline">Vybrat celou sestavu →</a></div>
<p style="font-size:.9em">Podklady k přesným variantám: <a href="https://fish.shimano.com/en-GB/product/rods/carp/carp/p-tribal-tx-2a-carp.html">Shimano TX-2A</a>, <a href="https://www.mivardi.cz/prut-alcon-carp-mk2-360h-sada-1-1">Mivardi Alcon 360H</a>, <a href="https://www.rybashop.com/en/prologic-c-series-sc-ar-360m-325lbs-3-sec">Prologic 72810 (údaj prodejce)</a>. Ověřeno 30. 11. 2026; nikoli vlastní test ani kontrola affiliate dostupnosti.</p>
</section>
HTML;
    }
    public static function transform($html) {
        if(!is_string($html)||strlen($html)<3000||strlen($html)>300000||strpos($html,self::MARKER)!==false)return $html;
        foreach(array('DAM Iconic Carp','Shimano TX-2A','Prologic C-Series','Mivardi Alcon Carp MK2','Porovnávací tabulka: kaprové pruty do 3 000 Kč z Chyť a pusť') as $n)
            if(strpos(self::plain($html),$n)===false)return $html;
        preg_match_all('~<h2\b[^>]*>[^<]*(?:<[^>]+>[^<]*)*?</h2\s*>~iu',$html,$matches,PREG_OFFSET_CAPTURE);
        $hits=array_values(array_filter($matches[0],function($m){return self::plain($m[0])===self::ANCHOR;}));
        preg_match_all('~<a\b[^>]*\bhref\s*=\s*(["\x27])(https://www\.tkqlhce\.com/[^"\x27]+)\1~i',$html,$links);
        if(count($hits)!==1||count(array_unique($links[2]))!==5)return $html;
        return substr_replace($html,self::panel()."\n",$hits[0][1],0);
    }
    public static function render($html) {
        if(!is_singular('post')||is_admin()||is_preview()||!is_main_query()||!in_the_loop()||(function_exists('is_feed')&&is_feed())||($_SERVER['REQUEST_METHOD']??'GET')!=='GET'||rtrim(home_url('/'),'/')!=='https://na-ryby.eu')return $html;
        $id=(int)get_queried_object_id();$p=get_post($id);
        if(!$p||$id<=0||!is_single($id)||(int)$p->ID!==$id||$p->post_type!=='post'||$p->post_status!=='publish'||$p->post_name!==self::SLUG||get_permalink($id)!==self::URL||substr($p->post_date,0,10)!=='2026-03-21'||self::plain($p->post_title)!==self::TITLE||strpos(self::plain($p->post_content),self::ANCHOR)===false)return $html;
        return self::transform($html);
    }
    public static function boot(){if(function_exists('is_single')&&function_exists('is_singular')&&function_exists('add_filter'))add_filter('the_content',array(__CLASS__,'render'),PHP_INT_MAX);}
}
NRY_Carp_Budget_Pair_V1::boot();


/** Existing premium-budget guide; no stored edits or new affiliate destinations. */
final class NRY_Carp_5000_Variant_V1 {
    const URL='https://na-ryby.eu/nejlepsi-kaprove-pruty-pod-5000-kc/';
    const SLUG='nejlepsi-kaprove-pruty-pod-5000-kc';
    const TITLE='Nejlepší kaprové pruty pod 5000 Kč: Srovnání a tipy (2026)';
    const ANCHOR='TOP 3 výběr: Kaprové pruty do 5 000 Kč';
    const MARKER='data-nry-carp-5000-variant="v1"';
    private static function plain($s){return trim(preg_replace('~\s+~u',' ',html_entity_decode(strip_tags($s),ENT_QUOTES|ENT_HTML5,'UTF-8')));}
    public static function panel(){return <<<'HTML'
<section data-nry-carp-5000-variant="v1" aria-labelledby="nry-carp-5000-title" style="border:1px solid #c5d6d1;border-radius:12px;padding:clamp(12px,3vw,20px);margin:24px 0;background:#f3f8f6;color:#203a32;line-height:1.55">
<h2 id="nry-carp-5000-title" style="margin-top:0">Který prut do 5 000 Kč opravdu dává smysl?</h2>
<p>Rozhodujte podle přesné varianty a celého košíku. Původní trojice níže je seznam kandidátů, nikoli potvrzený aktuální žebříček pod 5 000 Kč. Uvedené odkazy vedou na stejný historický obchodní odkaz, nikoli na tři samostatně ověřené produktové nabídky.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px">
<div data-nry-carp-5000-card="etna" style="background:white;border:1px solid #c5d6d1;border-radius:9px;padding:14px"><h3 style="margin-top:0">Delphin ETNA E3: běžná voda</h3><p><strong>360 cm / 3 lb</strong>. Výrobce uvádí u dvoudílu 334 g a 187 cm ve složeném stavu; u třídílu 348 g a 126 cm. Stejné označení délky a libráže tedy nestačí. Třídíl ušetří 61 cm přepravní délky za rozdíl 14 g.</p></div>
<div data-nry-carp-5000-card="okuma" style="background:white;border:1px solid #c5d6d1;border-radius:9px;padding:14px"><h3 style="margin-top:0">Okuma 8K: lehčí dvoudíl</h3><p><strong>8K-CA-1202MH, 360 cm / 3 lb</strong>. Evropský katalog uvádí 300 g, dva díly a akci medium fast. Přepravní délka v této tabulce chybí: vyžádejte si ji před koupí. O 34 g lehčí než uvedený dvoudíl Etna, nikoli automaticky lepší při zdolávání.</p></div>
<div data-nry-carp-5000-card="mivardi" style="background:white;border:1px solid #c5d6d1;border-radius:9px;padding:14px"><h3 style="margin-top:0">Mivardi G50 MK2: až po kontrole ceny</h3><p><strong>MIV-G502390SH, 3,9 m / 3,5 lb</strong>. Prodejní specifikace uvádí dva díly a transport 202 cm. Cenová srovnání tuto variantu uvádějí i nad 5 000 Kč; proto ji nepovažujte za potvrzenou rozpočtovou volbu. Nezaměňujte s G50 SHX, FC ani spodovou verzí.</p></div>
</div>
<h3>Kolik zbude na naviják a zbytek sestavy?</h3>
<p>Ilustrační rozdělení celkového rozpočtu 5 000 Kč na jednu sestavu, nikoli skutečné ceny produktů:</p>
<div role="region" aria-label="Modelové rozpočty kompletní sestavy" tabindex="0" style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;min-width:380px"><thead><tr><th scope="col">Položka</th><th scope="col">Vyvážená sestava</th><th scope="col">Dražší prut</th></tr></thead><tbody><tr><th scope="row">Prut</th><td>2 000 Kč</td><td>3 500 Kč</td></tr><tr><th scope="row">Naviják</th><td>2 100 Kč</td><td>900 Kč</td></tr><tr><th scope="row">Vlasec, montáž, doprava</th><td>900 Kč</td><td>600 Kč</td></tr><tr><th scope="row">Celkem</th><td>5 000 Kč</td><td>5 000 Kč</td></tr></tbody></table></div>
<p>U vlastní sestavy odečtěte nejprve cenu chybějícího navijáku, vlasce, montáže a dopravy. Jestli už naviják máte, můžete větší část rozpočtu přesunout do prutu. Z uvedených příkladů nelze odvodit dostupnost ani kvalitu konkrétního navijáku.</p>
<h3>Co si ověřit před objednáním</h3>
<ul><li>Máte pouzdro s využitelnou délkou 130 cm? Etna třídíl má nominálně 4 cm rezervy, dvoudíl přesahuje o 57 cm. G50 přesahuje o 72 cm; u Okumy zatím výsledek neznáme. Změřte i prostor pro očka a polstrování.</li><li>Lovíte převážně blízko, nebo skutečně potřebujete delší odhoz? Vyšší libráž ani větší první očko samy nezaručují vzdálenost hodu. Libráž není maximální vrhací zátěž.</li><li>Ověřte konkrétní objednací kód, počet dílů, cenu jednoho kusu, dodání, servis a dostupnost náhradní špičky. Přesná varianta musí souhlasit s objednávkou.</li></ul>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><a data-nry-carp-5000-next="budget" href="https://na-ryby.eu/nejlepsi-kaprove-pruty-do-3-000-kc-srovnani-a-vyber/" style="display:inline-block;padding:12px 14px;background:#176a57;color:white;border-radius:7px;font-weight:700;text-decoration:underline">Levnější pruty do 3 000 Kč →</a><a data-nry-carp-5000-next="reels" href="https://na-ryby.eu/nejlepsi-kaprove-navijaky/" style="display:inline-block;padding:12px 14px;border:1px solid #8da49b;color:#203a32;border-radius:7px;font-weight:700;text-decoration:underline">Porovnat navijáky →</a><a data-nry-carp-5000-next="advisor" href="https://na-ryby.eu/poradce-vybavy/" style="display:inline-block;padding:12px 14px;border:1px solid #8da49b;color:#203a32;border-radius:7px;font-weight:700;text-decoration:underline">Vybrat celou výbavu →</a></div>
<p style="font-size:.9em">Podklady: <a href="https://delphin.sk/delphin-etna-e3-2-parts">Delphin – technické varianty</a>, <a href="https://okumafishing.eu/product/8k-carp/">Okuma – evropská specifikace</a>, <a href="https://www.modernirybar.cz/p/mivardi-prut-g50-carp-mk2-39m-35lb/56447">G50 – prodejní parametry</a> a <a href="https://www.zbozi.cz/vyrobek/mivardi-g50-carp-mk2-390-cm-3-5-lb/">cenové srovnání G50</a>. Kontrola 30. 11. 2026; nejde o vlastní test, garanci skladovosti ani ověřenou partnerskou cenu.</p>
</section>
HTML;
    }
    public static function transform($html){
        if(!is_string($html)||strlen($html)<1000||strlen($html)>300000||strpos($html,self::MARKER)!==false)return $html;
        foreach(array('Delphin ETNA E3','Mivardi G50 MK2','Okuma 8K','Srovnávací tabulka parametrů','Časté chyby při výběru prutu do 5 000 Kč') as $n)
            if(stripos(self::plain($html),$n)===false)return $html;
        preg_match_all('~<h2\b[^>]*>[^<]*(?:<[^>]+>[^<]*)*?</h2\s*>~iu',$html,$matches,PREG_OFFSET_CAPTURE);
        $hits=array_values(array_filter($matches[0],function($m){return self::plain($m[0])===self::ANCHOR;}));
        preg_match_all('~<a\b[^>]*\bhref\s*=\s*(["\x27])(https://www\.jdoqocy\.com/[^"\x27]+)\1~i',$html,$links);
        if(count($hits)!==1||count($links[2])!==4||count(array_unique($links[2]))!==1)return $html;
        return substr_replace($html,self::panel()."\n",$hits[0][1],0);
    }
    public static function render($html){
        if(!is_singular('post')||is_admin()||is_preview()||!is_main_query()||!in_the_loop()||(function_exists('is_feed')&&is_feed())||($_SERVER['REQUEST_METHOD']??'GET')!=='GET'||rtrim(home_url('/'),'/')!=='https://na-ryby.eu')return $html;
        $id=(int)get_queried_object_id();if($id<=0||in_array($id,array(38064,42671),true))return $html;
        $p=get_post($id);
        if(!$p||!is_single($id)||(int)$p->ID!==$id||$p->post_type!=='post'||$p->post_status!=='publish'||$p->post_name!==self::SLUG||get_permalink($id)!==self::URL||substr($p->post_date,0,10)!=='2026-03-12'||self::plain($p->post_title)!==self::TITLE||strpos(self::plain($p->post_content),self::ANCHOR)===false)return $html;
        return self::transform($html);
    }
    public static function boot(){if(function_exists('is_single')&&function_exists('is_singular')&&function_exists('add_filter'))add_filter('the_content',array(__CLASS__,'render'),PHP_INT_MAX);}
}
NRY_Carp_5000_Variant_V1::boot();


/** Exact beginner feeder article: compare actual variants without changing historic affiliate targets. */
final class NRY_Feeder_Budget_Model_119714_V1 {
    const ID=119714;
    const URL='https://na-ryby.eu/nejlepsi-feederove-pruty-do-2-000-kc-pro-zacatecnika/';
    const SLUG='nejlepsi-feederove-pruty-do-2-000-kc-pro-zacatecnika';
    const TITLE='Nejlepší feederové pruty do 2 000 Kč pro začátečníka';
    const ANCHOR='Dvě reálně dohledatelné cesty v rozpočtu';
    const TOP_ANCHOR='Rychlé shrnutí rozdílu a stručný verdikt';
    const INNER_H1='Nejlepší feederové pruty do 2 000 Kč pro začátečníka: lehčí univerzál vs silovější jistota';
    const MARKER='data-nry-feeder-budget-model="v1"';
    private static function plain($s){return trim(preg_replace('~\s+~u',' ',html_entity_decode(strip_tags($s),ENT_QUOTES|ENT_HTML5,'UTF-8')));}
    public static function panel(){return <<<'HTML'
<section data-nry-feeder-budget-model="v1" aria-labelledby="nry-feeder-budget-title" style="border:1px solid #c5d6d1;border-radius:12px;padding:clamp(12px,3vw,20px);margin:24px 0;background:#f3f8f6;color:#203a32;line-height:1.55">
<h2 id="nry-feeder-budget-title" style="margin-top:0">Tři konkrétní feedery: hmotnost, krmítko a přeprava</h2>
<p>Pokud začínáte, vybírejte podle hmotnosti skutečně naplněného krmítka, místa pro nahazování a rozpočtu na celou výbavu. Níže jsou tři katalogové varianty, nikoli výsledek vlastního testu. U každé ověřte současnou cenu a dostupnost; označení do 2 000 Kč není cenová garance.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px">
<div data-nry-feeder-budget-card="dam" style="padding:14px;background:white;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">DAM Base-X 330/90</h3><p><strong>3,3 m / do 90 g</strong><br>350 g • transport 116 cm • 3+2</p><p>Původní model článku, kód 70395. Údaje z katalogu prodejce. Počítejte s vyšší hmotností; při občasném lovu může být rozhodující pořizovací cena, při častém přehazování i vyvážení v ruce.</p></div>
<div data-nry-feeder-budget-card="rubicon330" style="padding:14px;background:white;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Mivardi Rubicon 330M</h3><p><strong>3,3 m / 80 g</strong><br>218 g • transport 116 cm • 3+2</p><p>Kód M-RORUF330M. Výrobce uvádí stejnou přepravní délku jako u DAM v tomto srovnání, ale samotný prut je o 132 g lehčí. Kandidát pro běžnou stojatou vodu, pokud vyhoví celková zátěž.</p></div>
<div data-nry-feeder-budget-card="rubicon360" style="padding:14px;background:white;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Mivardi Rubicon 360H</h3><p><strong>3,6 m / 100 g</strong><br>231 g • transport 128 cm • 3+2</p><p>Kód M-RORUF360H. Proti variantě 330M přidává 30 cm délky prutu a 20 g jmenovité zátěže, za cenu 12 cm navíc při přepravě. Ani 100 g nemusí stačit do silného proudu.</p></div>
</div>
<h3>Prázdné krmítko 60 g neznamená nához 60 g</h3>
<p>Zvažte krmítko připravené k náhozu, tedy i vlhké krmení, nástrahu, návazec a další části sestavy. Následující příklady jsou ilustrace aritmetiky, nikoli doporučené zátěže:</p>
<div role="region" aria-label="Příklady celkové vrhací zátěže" tabindex="0" style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;min-width:420px"><thead><tr><th scope="col">Krmítko</th><th scope="col">Krmení a zbytek</th><th scope="col">Celkem</th><th scope="col">Porovnání s označením prutu</th></tr></thead><tbody><tr><td>30 g</td><td>20 g</td><td>50 g</td><td>Pod všemi třemi údaji</td></tr><tr><td>50 g</td><td>25 g</td><td>75 g</td><td>Jen 5 g pod údajem 80 g</td></tr><tr><td>60 g</td><td>30 g</td><td>90 g</td><td>Na hranici 90 g, nad 80 g</td></tr><tr><td>80 g</td><td>30 g</td><td>110 g</td><td>Nad všemi třemi údaji</td></tr></tbody></table></div>
<p><strong>Nenahazujte nad mez určenou výrobcem.</strong> Pouhé aritmetické splnění štítku není zárukou bezpečného náhozu; zohledněte doporučení výrobce, techniku a stav prutu. Tvrdost výměnné špičky a maximální vrhací zátěž nejsou totéž. Silnější prut nepoužívejte jako omluvu k přetěžování.</p>
<h3>Celá první sestava místo samotného prutu</h3>
<p>Modelový rozpočet 3 000 Kč: například prut 1 400 Kč, naviják 1 000 Kč, vlasec a krmítka s montáží 500 Kč, doprava 100 Kč. Pokud za prut dáte 2 000 Kč, zůstane 1 000 Kč na všechno ostatní. Nejde o ceny uvedených modelů. Při výběru navijáku ověřte vyvážení se skutečným prutem.</p>
<p><strong>Máte pouzdro dlouhé 120 cm?</strong> Obě varianty 3,3 m mají nominálně 4 cm rezervy, Rubicon 360H je o 8 cm delší než uvedený limit. Přeměřte využitelný vnitřní prostor i samostatné špičky.</p>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><a data-nry-feeder-budget-next="reels" href="https://na-ryby.eu/nejlepsi-feederove-navijaky-srovnani/" style="display:inline-block;padding:12px 14px;background:#176a57;color:white;border-radius:7px;font-weight:700;text-decoration:underline">Porovnat feederové navijáky →</a><a data-nry-feeder-budget-next="advisor" href="https://na-ryby.eu/poradce-vybavy/" style="display:inline-block;padding:12px 14px;border:1px solid #8da49b;color:#203a32;border-radius:7px;font-weight:700;text-decoration:underline">Vybrat celou sestavu →</a></div>
<p><strong>Potřebujete větší zátěž nebo vybíráte přímo na method feeder?</strong> <a data-nry-feeder-budget-next="method" href="https://na-ryby.eu/nejlepsi-method-feeder-pruty-do-3-500-kc/">Porovnejte tři method feederové pruty do 3 500 Kč →</a></p>
<p style="font-size:.9em">Technické zdroje, nikoli ověřené partnerské nabídky: Mivardi <a href="https://www.mivardi.cz/prut-rubicon-feeder-330m">330M</a> a <a href="https://www.mivardi.cz/prut-rubicon-feeder-360h">360H</a>; DAM 70395 – katalogová tabulka prodejce Zvejys.lt (DAM Base-X Feeder). Kontrola 30. 11. 2026. Údaje o skutečné dostupnosti a záruce vždy ověřte u konkrétního prodejce.</p>
</section>
HTML;
    }
    public static function replace_unique_plain_claims($html,$pairs){
        foreach($pairs as $old=>$new){
            if(substr_count($html,$old)!==1)continue;
            $html=preg_replace_callback('~<(p|li|td)\b[^>]*>.*?</\1\s*>~isu',function($m)use($old,$new){
                // Edit only a unique literal inside a plain text node; never markup or hrefs.
                if(substr_count($m[0],$old)!==1||preg_match('~<a\b~i',$m[0]))return $m[0];
                $parts=preg_split('~(<[^>]+>)~s',$m[0],-1,PREG_SPLIT_DELIM_CAPTURE);
                if(!is_array($parts))return $m[0];
                foreach($parts as $k=>$part)if($k%2===0&&strpos($part,$old)!==false)$parts[$k]=str_replace($old,$new,$part);
                return implode('',$parts);
            },$html);
        }
        return $html;
    }
    public static function correct_beginner_claims($html){
        return self::replace_unique_plain_claims($html,array(
            'bez strachu, že prut přetížíš při každé chybě'=>'pouze při respektování vrhací zátěže konkrétního prutu',
            'protože víc odpustí technické chyby, snese širší rozsah použití a nezačne tě limitovat hned po pár vycházkách'=>'pokud jeho vrhací zátěž odpovídá naplněnému krmítku a vyhovuje ti jeho akce',
            'lepší rezerva při těžším košíku a silovějším náhozu'=>'vyšší jmenovitá zátěž podle modelu; nepřetěžovat',
            'Pokud jsi úplný začátečník a máš tendenci to rvát silou, odolnější varianta bývá bezpečnější.'=>'Jako začátečník trénuj plynulý nához a zvaž naplněné krmítko; silnější prut nenahrazuje správnou techniku.',
            'Důvod je prostý: začátečník zpravidla ještě přesně neví, kde bude chytat, občas přetíží košík, ne vždy nahazuje čistě a často chce jeden prut na všechno. A právě tady širší rezerva dává větší smysl než jemnější charakter.'=>'Začátečník často neví, kde bude chytat. Proto nejprve zvaž naplněné krmítko, ověř limit prutu a nacvič plynulý nához. Větší jmenovitá zátěž není povolením k přetěžování.',
            'Ano, ale bez přehánění. Důležité je hlavně to, jak těžká krmítka budeš reálně používat a na jaké vodě. Samotné číslo na blanku není všechno.'=>'Ano. Zvaž celé naplněné krmítko s montáží a respektuj jmenovitou vrhací zátěž i pokyny výrobce. Akci, délku a vyvážení posuzuj samostatně.'
        ));
    }
    public static function transform($html){
        if(!is_string($html)||strlen($html)<3000||strlen($html)>300000||strpos($html,self::MARKER)!==false)return $html;
        foreach(array('DAM Base-X Feeder 3,3 m 90 g','Co si pohlídat ještě před koupí','Přímé srovnání: lehčí univerzál vs silovější začátečnický feeder') as $n)
            if(strpos(self::plain($html),$n)===false)return $html;
        preg_match_all('~<h2\b[^>]*>[^<]*(?:<[^>]+>[^<]*)*?</h2\s*>~iu',$html,$matches,PREG_OFFSET_CAPTURE);
        $hits=array_values(array_filter($matches[0],function($m){return self::plain($m[0])===self::ANCHOR;}));
        preg_match_all('~<a\b[^>]*\bhref\s*=\s*(["\x27])(https://www\.tkqlhce\.com/[^"\x27]+)\1~i',$html,$links);
        if(count($hits)!==1||count($links[2])!==1)return $html;
        $top=array_values(array_filter($matches[0],function($m){return self::plain($m[0])===self::TOP_ANCHOR;}));
        if(count($top)>1)return $html;
        $offset=count($top)===1?$top[0][1]:$hits[0][1];
        $out=substr_replace($html,self::panel()."\n",$offset,0);
        // Only demote the exact duplicate in-content heading; preserve its attributes and body.
        preg_match_all('~<h1\b[^>]*>[^<]*(?:<[^>]+>[^<]*)*?</h1\s*>~iu',$out,$headings,PREG_OFFSET_CAPTURE);
        $duplicate=array_values(array_filter($headings[0],function($m){return self::plain($m[0])===self::INNER_H1;}));
        if(count($duplicate)===1){
            $old=$duplicate[0][0];$new=preg_replace('~^<h1\b~i','<h2',$old,1);
            $new=preg_replace('~</h1\s*>$~i','</h2>',$new,1);
            $out=substr_replace($out,$new,$duplicate[0][1],strlen($old));
        }
        return self::correct_beginner_claims($out);
    }
    public static function render($html){
        if(!is_singular('post')||is_admin()||is_preview()||!is_main_query()||!in_the_loop()||(function_exists('is_feed')&&is_feed())||($_SERVER['REQUEST_METHOD']??'GET')!=='GET'||rtrim(home_url('/'),'/')!=='https://na-ryby.eu'||(int)get_queried_object_id()!==self::ID||!is_single(self::ID))return $html;
        $p=get_post(self::ID);
        if(!$p||(int)$p->ID!==self::ID||$p->post_type!=='post'||$p->post_status!=='publish'||$p->post_name!==self::SLUG||get_permalink(self::ID)!==self::URL||substr($p->post_date,0,10)!=='2026-05-27'||self::plain($p->post_title)!==self::TITLE||strpos(self::plain($p->post_content),self::ANCHOR)===false)return $html;
        return self::transform($html);
    }
    public static function boot(){if(function_exists('is_single')&&function_exists('is_singular')&&function_exists('add_filter'))add_filter('the_content',array(__CLASS__,'render'),PHP_INT_MAX);}
}
NRY_Feeder_Budget_Model_119714_V1::boot();


/** Existing method feeder article: same-series length comparison and heavy alternative. */
final class NRY_Method_Feeder_3500_V1 {
    const URL='https://na-ryby.eu/nejlepsi-method-feeder-pruty-do-3-500-kc/';
    const SLUG='nejlepsi-method-feeder-pruty-do-3-500-kc';
    const TITLE='Nejlepší method feeder pruty do 3 500 Kč';
    const ANCHOR='Rychlé srovnání: 3,3 m vs 3,6 m';
    const TOP_ANCHOR='Rychlý verdikt bez omáčky';
    const INNER_H1='Nejlepší method feeder pruty do 3 500 Kč: kratší 3,3 m vs delší 3,6 m – co dává u vody větší smysl';
    const MARKER='data-nry-method-feeder-model="v1"';
    private static function plain($s){return trim(preg_replace('~[\s\x{00a0}\x{202f}]+~u',' ',html_entity_decode(strip_tags($s),ENT_QUOTES|ENT_HTML5,'UTF-8')));}
    public static function panel(){return <<<'HTML'
<section data-nry-method-feeder-model="v1" aria-labelledby="nry-method-feeder-model-title" style="border:1px solid #c5d6d1;border-radius:12px;padding:clamp(12px,3vw,20px);margin:24px 0;background:#f3f8f6;color:#203a32;line-height:1.55">
<h2 id="nry-method-feeder-model-title" style="margin-top:0">Tři konkrétní varianty: stejná délka neznamená stejnou zátěž</h2>
<p>Pokud máte 3 500 Kč na prut, nezačínejte nejdražším modelem. Nejprve zvažte naplněné krmítko a změřte místo v pouzdře. Dvě varianty ze stejné řady Delphin umožňují oddělit délku od jmenovité vrhací zátěže; třetí prut je příkladem výrazně silnější konstrukce. Jde o katalogové srovnání, nikoli vlastní test ani garanci aktuální ceny.</p>
<p style="padding:12px;background:#fff;border-left:4px solid #176a57"><strong>Rychlá orientace:</strong> krátké pouzdro a lehká montáž → CONXEPT 330; delší prut při stejné zátěži → CONXEPT 360; těžší naplněné krmítko → ověřte Ranger 360SH. Nejdříve vylučte nevyhovující modely podle údajů výrobce.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px">
<div data-nry-method-feeder-card="conxept330" style="padding:14px;background:white;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Delphin Method CONXEPT 330</h3><p><strong>3,3 m / 60 g</strong><br>186 g · transport 116 cm</p><p>Kód 101003236, 3 díly, 3 dodávané špičky. Kandidát pro lehčí montáže a omezený prostor. Z těchto tří modelů nejnižší katalogová hmotnost.</p></div>
<div data-nry-method-feeder-card="conxept360" style="padding:14px;background:white;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Delphin Method CONXEPT 360</h3><p><strong>3,6 m / 60 g</strong><br>220 g · transport 126,5 cm</p><p>Kód 101003237, 3 díly, 3 dodávané špičky. O 30 cm delší, o 34 g těžší, v pouzdře potřebuje o 10,5 cm více. Údaj o vrhací zátěži zůstává stejný.</p></div>
<div data-nry-method-feeder-card="ranger360" style="padding:14px;background:white;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Mivardi Ranger Method 360SH</h3><p><strong>3,6 m / 150 g</strong><br>295 g · transport 128 cm</p><p>Kód M-RORAME360SH, 3+3 díly. Výrobce jej určuje pro těžší method krmítka. Přestože má stejnou délku jako CONXEPT 360, jeho jmenovitá zátěž je o 90 g vyšší. Na lehké sestavy nemusí být nejvhodnější.</p></div>
</div>
<h3>Rozhodnutí podle skutečné hmotnosti montáže</h3>
<p>Modelový příklad: krmítko 40 g a dalších 25 g krmení a montáže znamená celkem 65 g. To je nad údajem 60 g obou CONXEPT, nikoli nad údajem 150 g Rangeru. Nenahazujte nad mez výrobce. Aritmetické splnění limitu samo o sobě neprokazuje bezpečnost ani vhodnou akci; zohledněte techniku náhozu, stav prutu a návod výrobce. Tvrdší výměnná špička nezvyšuje jmenovitý limit prutu.</p>
<h3>Výběr podle pouzdra a rozpočtu</h3>
<p>Máte využitelných 125 cm? CONXEPT 330 má nominální rezervu 9 cm, CONXEPT 360 limit přesahuje o 1,5 cm a Ranger o 3 cm. Změřte i prostor pro očka, polstrování a samostatné špičky.</p>
<p>Jestli je 3 500 Kč limit na celou sestavu, ilustrační rozdělení může být 2 000 Kč na prut, 1 000 Kč na naviják a 500 Kč na vlasec, montáže a dopravu. Nejde o ceny modelů. Při limitu pouze na prut porovnejte přesný kód, balení špiček, servis a konečnou cenu v košíku. Dražší prut neznamená automaticky lepší výsledek.</p>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><a data-nry-method-feeder-next="beginner" href="https://na-ryby.eu/nejlepsi-feederove-pruty-do-2-000-kc-pro-zacatecnika/" style="display:inline-block;padding:12px 14px;background:#176a57;color:white;border-radius:7px;font-weight:700;text-decoration:underline">Levnější pruty do 2 000 Kč →</a><a data-nry-method-feeder-next="reels" href="https://na-ryby.eu/nejlepsi-feederove-navijaky-srovnani/" style="display:inline-block;padding:12px 14px;border:1px solid #8da49b;color:#203a32;border-radius:7px;font-weight:700;text-decoration:underline">Porovnat navijáky →</a><a data-nry-method-feeder-next="advisor" href="https://na-ryby.eu/poradce-vybavy/" style="display:inline-block;padding:12px 14px;border:1px solid #8da49b;color:#203a32;border-radius:7px;font-weight:700;text-decoration:underline">Vybrat celou sestavu →</a></div>
<p style="font-size:.9em">Katalogové zdroje: <a href="https://delphin.sk/delphin-method-conxept-3-spicky">Delphin Method CONXEPT</a>, <a href="https://www.mivardi.cz/ranger-method-360sh">Mivardi Ranger 360SH</a>. Podklady kontrolovány 30. 11. 2026. Nejde o partnerské nabídky ani potvrzení skladovosti.</p>
</section>
HTML;
    }
    public static function correct_length_claims($html){
        $pairs=array(
            'má větší rezervu při těžším krmítku'=>'u těžšího krmítka však rozhoduje vrhací zátěž konkrétního modelu',
            's větší rezervou na dálku, těžší krmítka a širší použití'=>'pro delší hody a širší použití; těžší krmítko vyžaduje odpovídající vrhací zátěž',
            'Obvykle jistější cesta'=>'Pouze při odpovídající vrhací zátěži',
            'jistější práce s těžším method krmítkem'=>'práce s těžším method krmítkem pouze v mezích konkrétního modelu',
            'Jen se dostaneš na jeho limit dřív.'=>'Samotná délka neurčuje limit vrhací zátěže; porovnej údaj výrobce.',
            'Delší délka ti tak v praxi částečně pomůže získat rezervu, kterou by u kratšího modelu musela dohánět vyšší kvalita blanku.'=>'Délka sama nenahrazuje konstrukci blanku ani jeho jmenovitou vrhací zátěž.'
        );
        $pairs+=array(
            'chceš větší rezervu pro těžší krmítka,'=>'potřebuješ delší prut, jehož vrhací zátěž odpovídá naplněnému krmítku,',
            'Ve chvíli, kdy potřebuješ pravidelně nahazovat dál a mít jistotu i s těžší náplní v krmítku, je delší prut rozumnější.'=>'Při pravidelném lovu dál od břehu může být delší prut praktický; pro těžší náplň ale vyber model s odpovídající vrhací zátěží.',
            'Pokud chceš jeden prut na víc situací, nejbezpečnější volba bývá 3,6 m. Začátečníkovi odpustí víc při změně revíru a nabídne širší použití.'=>'Pro více revírů zvaž 3,6 m, pokud máš prostor pro nához. Začátečník ale potřebuje především odpovídající vrhací zátěž, vhodnou akci a pohodlnou manipulaci.',
            'Když chceš univerzálnější volbu, lovíš i na větších vodách, občas potřebuješ delší hod nebo pracuješ s těžším method krmítkem.'=>'Delší prut zvaž na větší vodě a tam, kde potřebuješ delší hody. Pro těžší krmítko je rozhodující vrhací zátěž konkrétního modelu.',
            'Kdybych měl poradit jednou větou: pokud přesně nevíš, co chceš, vezmi method feeder prut 3,6 m. V běžné praxi je to rozumnější a univerzálnější cesta.'=>'Nejdřív zvaž naplněné krmítko a změř pouzdro, potom vybírej mezi 3,3 a 3,6 m. Na větší vodě může delší prut dávat smysl, na stísněném břehu často kratší.',
            'Pokud nevíš úplně přesně, kam budeš jezdit a co od prutu čekáš, vezmi 3,6 m.'=>'Pokud zatím nevíš, kam budeš jezdit, začni typickou hmotností naplněného krmítka a místem pro nához.'
        );
        return NRY_Feeder_Budget_Model_119714_V1::replace_unique_plain_claims($html,$pairs);
    }
    public static function transform($html){
        if(!is_string($html)||strlen($html)<3000||strlen($html)>300000||strpos($html,self::MARKER)!==false)return $html;
        foreach(array('Co přesně se tady porovnává a proč','Jasný rozhodovací rámec','FAQ: nejčastější otázky kolem method feeder prutů do 3 500 Kč') as $n)
            if(strpos(self::plain($html),$n)===false)return $html;
        preg_match_all('~<h2\b[^>]*>[^<]*(?:<[^>]+>[^<]*)*?</h2\s*>~iu',$html,$matches,PREG_OFFSET_CAPTURE);
        $hits=array_values(array_filter($matches[0],function($m){return self::plain($m[0])===self::ANCHOR;}));
        if(count($hits)!==1)return $html;
        $top=array_values(array_filter($matches[0],function($m){return self::plain($m[0])===self::TOP_ANCHOR;}));
        if(count($top)>1)return $html;
        // Put the decision cards before the old verdict when its exact heading is present.
        $offset=count($top)===1?$top[0][1]:$hits[0][1];
        $out=substr_replace($html,self::panel()."\n",$offset,0);
        preg_match_all('~<h1\b[^>]*>[^<]*(?:<[^>]+>[^<]*)*?</h1\s*>~iu',$out,$headings,PREG_OFFSET_CAPTURE);
        $duplicate=array_values(array_filter($headings[0],function($m){return self::plain($m[0])===self::INNER_H1;}));
        if(count($duplicate)===1){
            $old=$duplicate[0][0];$new=preg_replace('~^<h1\b~i','<h2',$old,1);
            $new=preg_replace('~</h1\s*>$~i','</h2>',$new,1);
            $out=substr_replace($out,$new,$duplicate[0][1],strlen($old));
        }
        return self::correct_length_claims($out);
    }
    public static function render($html){
        if(!is_singular('post')||is_admin()||is_preview()||!is_main_query()||!in_the_loop()||(function_exists('is_feed')&&is_feed())||($_SERVER['REQUEST_METHOD']??'GET')!=='GET'||rtrim(home_url('/'),'/')!=='https://na-ryby.eu')return $html;
        $id=(int)get_queried_object_id();if($id<=0||in_array($id,array(38064,42671),true)||!is_single($id))return $html;
        $p=get_post($id);
        if(!$p||(int)$p->ID!==$id||$p->post_type!=='post'||$p->post_status!=='publish'||$p->post_name!==self::SLUG||get_permalink($id)!==self::URL||substr($p->post_date,0,10)!=='2026-05-27'||self::plain($p->post_title)!==self::TITLE||strpos(self::plain($p->post_content),self::ANCHOR)===false)return $html;
        return self::transform($html);
    }
    public static function boot(){if(function_exists('is_single')&&function_exists('is_singular')&&function_exists('add_filter'))add_filter('the_content',array(__CLASS__,'render'),PHP_INT_MAX);}
}
NRY_Method_Feeder_3500_V1::boot();
