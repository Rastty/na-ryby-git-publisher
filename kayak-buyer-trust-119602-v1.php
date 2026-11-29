<?php
/**
 * Public buyer-trust repair on the reviewed existing kayak article.
 * No database writes; no merchant URL changes; exact revision and text guard.
 */
if (!defined('ABSPATH')) { exit; }
final class NRY_Kayak_Buyer_Trust_119602_V1 {
    const ID = 119602;
    const SLUG = 'rybarsky-kajak-pro-koho-dava-smysl-a-jak-vybrat';
    const URL = 'https://na-ryby.eu/rybarsky-kajak-pro-koho-dava-smysl-a-jak-vybrat/';
    const GMT = '2026-05-24 22:01:58';
    const HEADING = 'Rybářský kajak: pro koho dává smysl a jak vybrat stabilitu, nosnost a výbavu';
    const NOTE = 'Poznámka k obrázkům: níže jsou připravené produktové bloky pro obrázky z Chyť a pusť. Do atributu src vlož URL konkrétní produktové fotky z Chyť a pusť nebo fotku nahraj do médií ve WordPressu. Vyhneš se tím nefunkčním obrázkům a problémům s hotlinkováním.';
    const MARKER = 'data-nry-kayak-buyer-trust="119602-v1"';
    private static function normalized($html) {
        return trim(preg_replace('~\s+~u',' ',html_entity_decode(strip_tags($html),ENT_QUOTES|ENT_HTML5,'UTF-8')));
    }
    private static function eligible($loop=false) {
        if (is_admin() || !is_singular('post') || (int)get_queried_object_id()!==self::ID
            || is_preview() || is_feed() || (function_exists('is_customize_preview') && is_customize_preview())
            || ($_SERVER['REQUEST_METHOD']??'GET')!=='GET'
            || rtrim(home_url('/'),'/')!=='https://na-ryby.eu'
            || ($loop && (!in_the_loop() || !is_main_query()))) return false;
        $p=get_post(self::ID);
        return is_object($p) && (int)$p->ID===self::ID && $p->post_type==='post'
            && $p->post_status==='publish' && $p->post_name===self::SLUG
            && $p->post_modified_gmt===self::GMT && get_permalink(self::ID)===self::URL
            && is_string($p->post_content) && strpos($p->post_content,'Poznámka k obrázkům:')!==false
            && strpos($p->post_content,'jak vybrat stabilitu, nosnost a výbavu')!==false;
    }
    private static function field($name,$label,$min,$max,$value='') {
        return '<label style="display:block;font-weight:650;min-width:0">'.$label
            .'<input name="'.$name.'" type="number" inputmode="decimal" min="'.$min.'" max="'.$max.'" step="0.5" required '
            .($value===''?'placeholder="Podle vašich údajů"':'value="'.$value.'"')
            .' style="display:block;width:100%;min-height:44px;box-sizing:border-box;padding:8px;margin-top:5px;border:1px solid #759b86;border-radius:6px"></label>';
    }
    private static function load_form() {
        return '<div data-nry-kayak-load="v1" style="border:1px solid #bdd5c7;background:#fff;border-radius:10px;padding:14px;margin:16px 0">'
            .'<h3 style="margin:0 0 8px">Zkontrolujte vlastní sestavu kajaku</h3>'
            .'<p>Opište výrobcem povolenou celkovou hmotnost osob a nákladu ze štítku či návodu. Pokud údaj zahrnuje i samotný kajak, nejprve ověřte, jak správně určit povolenou užitečnou zátěž. Nezadávejte odhadnutý limit.</p>'
            .'<form data-nry-boat-load-form="v1" hidden>'
            .'<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));gap:12px">'
            .self::field('capacity','Povolená zátěž podle výrobce (kg)',1,2500)
            .self::field('people','Všechny osoby včetně oblečení (kg)',1,1000)
            .self::field('motor','Volitelný motor a držák (kg)',0,800,'0')
            .self::field('battery','Baterie a její box (kg)',0,800,'0')
            .self::field('gear','Rybářská výbava (kg)',0,800,'0')
            .self::field('other','Vesta, voda a ostatní náklad (kg)',0,800,'0')
            .'</div><div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:14px"><button type="submit" style="min-height:44px;padding:8px 14px;border:0;border-radius:8px;background:#17674a;color:#fff;font-weight:700;cursor:pointer">Spočítat zátěž</button>'
            .'<button type="reset" style="min-height:44px;padding:8px 14px;border:1px solid #17674a;border-radius:8px;background:#fff;color:#17674a;cursor:pointer">Vymazat</button></div></form>'
            .'<p data-nry-boat-load-result="v1" role="status" aria-live="polite" aria-atomic="true" style="padding:12px;background:#edf7f0;border-radius:8px;font-weight:650">Zadejte údaje výrobce a hmotnost výbavy.</p>'
            .'<p>Bez kalkulačky: od povolené zátěže odečtěte součet všech přepravovaných osob a věcí, bez dvojího započítání. Výsledek neověřuje stabilitu, rozložení nákladu, povolený pohon, počet osob ani bezpečnost plavby.</p></div>';
    }
    private static function block() {
        return '<section class="nry-gear-archive-entry" '.self::MARKER.' aria-label="Praktický výběr rybářského kajaku">'
        .'<p class="nry-gear-archive-entry__eyebrow">Než koupíte kajak</p><h2>Spočítejte nosnost a kompletní výbavu</h2>'
        .'<p>Porovnejte vždy celou sestavu: vlastní hmotnost kajaku pro manipulaci na břehu, nejvyšší výrobcem povolené zatížení na vodě, způsob pohonu, sedadlo a přepravní rozměry. Pevný nebo nafukovací trup sám o sobě nezaručuje stabilitu; rozhoduje konstrukce a podmínky použití.</p>'
        .'<h3>Modelový příklad zatížení</h3><p>Rybář 85 kg + výbava a oblečení 12 kg + pití a další náklad 5 kg + elektronika a její napájení 8 kg = <strong>110 kg celkového nákladu</strong>. Pokud výrobce konkrétního kajaku výslovně povoluje 140 kg celkového nákladu, zbývá v tomto příkladu 30 kg do limitu. Nepřičítejte ani neodečítejte vlastní hmotnost plavidla bez ověření definice nosnosti v návodu. Rozdíl do limitu není zárukou bezpečnosti; záleží také na rozložení nákladu, počasí, určeném použití a zkušenostech.</p>'
        .self::load_form()
        .'<h3>Co řešit podle způsobu lovu</h3><ul>'
        .'<li><strong>Častá přívlač:</strong> ověřte, zda pohodlně dosáhnete na prut a podběrák a zda držáky nepřekážejí pádlu.</li>'
        .'<li><strong>Přeprava v malém autě:</strong> porovnejte skutečné rozměry balení, hmotnost celého kompletu a možnost sušení doma.</li>'
        .'<li><strong>Elektronika:</strong> ověřte uchycení displeje a sondy, kompatibilní napájení, hmotnost a vedení kabelů dříve, než objednáte příslušenství.</li></ul>'
        .'<h3>Vyberte kompletní sestavu, ne jen samotný kajak</h3>'
        .'<div data-nry-kayak-choices="v1" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));gap:10px;margin:12px 0">'
        .'<div style="background:white;border:1px solid #bdd5c7;border-radius:8px;padding:12px"><strong>Lehký kajak na krátké výpravy</strong><p>Počítejte s pádlem, vhodnou vestou, sedadlem, podběrákem a přepravou. Ověřte, co už je v balení.</p></div>'
        .'<div style="background:white;border:1px solid #bdd5c7;border-radius:8px;padding:12px"><strong>Kajak s elektronikou</strong><p>Přidejte kompatibilní uchycení sondy a displeje, napájení a ochranu kabeláže. Započítejte také hmotnost příslušenství.</p></div>'
        .'<div style="background:white;border:1px solid #bdd5c7;border-radius:8px;padding:12px"><strong>Kajak s motorovým pohonem</strong><p>Jen pokud to výrobce a pravidla vody dovolují: motor, držák, odpovídající baterie a nabíječka. Porovnejte s vhodným člunem, jestli potřebujete více prostoru.</p></div></div>'
        .'<p><strong>Před objednáním:</strong> sečtěte cenu všech potřebných položek, které nejsou součástí balení, a zvažte jejich přepravu. Zkontrolujte servis, náhradní díly, záruku a možnost vyzkoušení. Nejde o aktuální nabídku ani doporučení konkrétní kombinace výrobků.</p>'
        .'<nav aria-label="Další kroky při výběru kajaku" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr))">'
        .'<a class="nry-gear-archive-entry__choice" data-nry-kayak-path="sonar" href="https://na-ryby.eu/echolot-na-kajak-a-belly-boat-jak-vybrat-kompaktni-sonar/"><strong>Echolot na kajak a belly boat</strong><span>Výběr kompaktního sonaru, napájení a montáže</span></a>'
        .'<a class="nry-gear-archive-entry__choice" data-nry-kayak-path="boat" href="https://na-ryby.eu/nejlepsi-nafukovaci-cluny-pro-rybare/"><strong>Kajak, nebo nafukovací člun?</strong><span>Porovnejte prostor, přepravu, výbavu a konkrétní čluny</span></a>'
        .'<a class="nry-gear-archive-entry__choice" data-nry-kayak-path="motor" href="https://na-ryby.eu/nejlepsi-lodni-elektromotory-pro-rybare/"><strong>Elektromotor a baterie</strong><span>Výběr kompatibilní sestavy a odhad kapacity baterie</span></a>'
        .'<a class="nry-gear-archive-entry__choice" data-nry-kayak-path="energy" href="https://na-ryby.eu/powerbanka-nebo-solarni-panel-na-ryby/"><strong>Napájení elektroniky</strong><span>Spočítejte spotřebu v Wh a rezervu na výpravu</span></a></nav>'
        .'<p class="nry-gear-archive-entry__note">Před koupí vyzkoušejte nastupování, posed a manipulaci s výbavou. Před vyplutím ověřte pravidla konkrétní vody a pokyny výrobce; používejte odpovídající záchrannou vestu. Článek obsahuje partnerské odkazy; nabídky a jejich dostupnost si ověřte u prodejce.</p></section>';
    }
    public static function candidate($html) {
        if (!is_string($html) || strpos($html,self::MARKER)!==false) return $html;
        if (preg_match_all('~<h1\b[^>]*>.*?</h1\s*>~isu',$html,$headings)!==false
            && count($headings[0])===1 && self::normalized($headings[0][0])===self::HEADING
            && !preg_match('~<(?:a|img|iframe|script)\b~i',$headings[0][0])) {
            $heading=$headings[0][0];
        } else return $html;
        if (preg_match_all('~<p\b[^>]*>.*?</p\s*>~isu',$html,$paras)===false) return $html;
        $matches=array_values(array_filter($paras[0],function($p){
            return self::normalized($p)===self::NOTE && !preg_match('~<(?:a|img|iframe|script|video|picture|object)\b|\b(?:href|src)\s*=~i',$p);
        }));
        if (count($matches)!==1 || substr_count($html,$matches[0])!==1 || substr_count($html,$heading)!==1) return $html;
        $h2=preg_replace(array('~^<h1\b~i','~</h1\s*>$~i'),array('<h2','</h2>'),$heading);
        // Exact public wrapper observed around the editor note; do not nest
        // a second panel in it or remove a div with unrelated contents.
        $wrap='<div style="background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 16px; padding: 18px 20px; margin: 0 0 28px 0;">';
        $pattern='~'.preg_quote($wrap,'~').'\s*'.preg_quote($matches[0],'~').'\s*</div>~u';
        if (preg_match_all($pattern,$html,$wrappers)!==1) return $html;
        $h2=str_replace('font-size: 36px;','font-size: 28px;',$h2);
        $candidate=str_replace(array($heading,$wrappers[0][0]),array($h2,self::block()),$html);
        if (substr_count($candidate,self::MARKER)!==1) return $html;
        return $candidate;
    }
    public static function render($html) { return self::eligible(true) ? self::candidate($html) : $html; }
    public static function enqueue() {
        if (self::eligible()) {
            wp_enqueue_style('nry-gear-archive-entry-v1',plugins_url('assets/nry-gear-archive-entry-v1.css',__FILE__),array(),'1.0.0');
            if(function_exists('wp_enqueue_script')) {
                wp_enqueue_script('nry-boat-load-v1',plugins_url('assets/nry-boat-load-v1.js',__FILE__),array(),'1.1.0',true);
                wp_enqueue_script('nry-legacy-buyer-handoff-v1',plugins_url('assets/nry-legacy-buyer-handoff-v1.js',__FILE__),array(),'1.1.0',true);
            }
        }
    }
    public static function boot() {
        if (!function_exists('add_filter') || !function_exists('add_action')
            || !function_exists('is_singular') || !function_exists('is_single')) return;
        add_filter('the_content',array(__CLASS__,'render'),80);
        add_action('wp_enqueue_scripts',array(__CLASS__,'enqueue'),27);
    }
}
NRY_Kayak_Buyer_Trust_119602_V1::boot();
