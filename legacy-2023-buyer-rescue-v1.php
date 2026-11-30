<?php
/**
 * Six reviewed 2023 historical buyer posts -> conspicuous first-party
 * current decision guides. Frontend only, no stored WP/merchant URL changes.
 * Reuses existing green equipment cards, scoped only to exact post slugs.
 */
if (!defined('ABSPATH')) { exit; }
final class NRY_Legacy_2023_Buyer_Rescue_V1 {
    const MARKER = 'data-nry-legacy-2023="v1"';
    private static $rendered = false;
    public static function routes() {
        return array(
            'nejlepsi-rybarske-lehatko-jak-vybrat-nejlepsi-lehatko-pro-rybare' => array(
                'title' => 'Nejlepší rybářské lehátko',
                'headline' => 'Nevybírejte lehátko podle starého žebříčku',
                'intro' => 'Článek vznikl v roce 2023. Než se rozhodnete, porovnejte rozměry, nosnost a pohodlí podle způsobu nocování; historická cena a pořadí nejsou aktuální nabídkou.',
                'links' => array(
                    array('bedchair_guide','Jak vybrat rybářské lehátko','Délka, šířka, nosnost, skladnost','https://na-ryby.eu/rybarska-lehatka-kompletni-pruvodce-vyberem-pro-rybare/'),
                    array('bedchair_5000','Lehátka do 5 000 Kč','Co nabízí běžný rozpočet','https://na-ryby.eu/nejlepsi-rybarska-lehatka-do-5000-kc/'),
                    array('bedchair_weight','Lehátko pro těžší postavu','Stabilita a rezerva nosnosti','https://na-ryby.eu/nejlepsi-rybarska-lehatka-pro-tezsi-postavy-jak-vybrat-spravne/'),
                ),
            ),
            'vysoce-hodnocena-rybarska-lehatka-podrobna-recenze-a-porovnani-popularnich-modelu' => array(
                'title' => 'Vysoce hodnocená rybářská lehátka',
                'headline' => 'Porovnejte lehátka podle účelu, ne hvězdiček',
                'intro' => 'Hodnocení starších modelů není nezávislým testem současné nabídky. Vyberte další krok podle počtu nocí, potřebného prostoru a rozpočtu.',
                'links' => array(
                    array('bedchair_comparison','Aktuálnější přehled lehátek','Vlastnosti a rozdíly konstrukcí','https://na-ryby.eu/nejlepsi-rybarska-lehatka-na-trhu-recenze-a-porovnani/'),
                    array('bedchair_trip','Lehátko na delší výpravy','Pohodlí při vícedenní kaprařině','https://na-ryby.eu/nejlepsi-rybarska-lehatka-pro-delsi-vypravy-top-vyber-a-srovnani/'),
                    array('bedchair_fit','Ověřit rozměry lehátka a bivaku','Kalkulačka prostoru a praktická kontrola před nákupem','https://na-ryby.eu/rybarska-lehatka-kompletni-pruvodce-vyberem-pro-rybare/'),
                    array('bedchair_5000','Lehátka do 5 000 Kč','Kdy stačí základní rám a matrace','https://na-ryby.eu/nejlepsi-rybarska-lehatka-do-5000-kc/'),
                ),
            ),
            'nejlepsi-rybarske-pruty-s-navijakem-podle-zkusenych-rybaru' => array(
                'title' => 'Nejlepší rybářské pruty s navijákem',
                'headline' => 'Prut a naviják musí tvořit vhodnou sestavu',
                'intro' => 'Staré doporučení konkrétního setu není důkazem jeho současné dostupnosti. Začněte podle typu lovu, délky prutu, vrhací zátěže a velikosti navijáku.',
                'links' => array(
                    array('starter_set','První sestava do 3 000 Kč','Kolik vyčlenit na prut a naviják','https://na-ryby.eu/prvni-rybarska-sestava-do-3000-kc-co-ma-smysl-a-co-ne/'),
                    array('rod_choice','Jak vybrat kaprový prut','Délka, akce a testovací křivka','https://na-ryby.eu/jak-vybrat-kaprovy-prut-kompletni-pruvodce-od-zacatecnika-po-profika/'),
                    array('reel_choice','Jak vybrat naviják','Cívka, brzda, převod a kompatibilita','https://na-ryby.eu/jak-vybrat-rybarsky-navijak-velikost-prevod-brzda-a-typy-navijaku/'),
                    array('setup_advisor','Sestavit prut a naviják','Šest scénářů nebo vlastní výběr podle vody a rozpočtu','https://na-ryby.eu/poradce-vybavy/'),
                ),
            ),
            'nejlepsi-rybarske-hlasice-a-signalizatory' => array(
                'title' => 'Nejlepší rybářské hlásiče a signalizátory',
                'headline' => 'Hlásiče vybírejte podle vody a příposlechu',
                'intro' => 'Názvy a stará doporučení v článku nemusí odpovídat dnešním sadám. Rozhoduje spolehlivost, citlivost, dosah přijímače a počasí, ne počet reklamních hvězdiček.',
                'links' => array(
                    array('alarm_choice','Výběr signalizátorů','Funkce hlásičů a jednotlivých sad','https://na-ryby.eu/nejlepsi-signalizatory-zaberu-jak-vybrat-spravny-hlasic-nebo-sadu/'),
                    array('alarm_3000','Sada 3+1 do 3 000 Kč','Co při nákupu příposlechu nepřehlédnout','https://na-ryby.eu/kompletni-sada-31-s-priposlechem-do-3-000-kc-co-opravdu-koupit/'),
                    array('alarm_troubleshoot','Hlásič pípá bez záběru','Nejdřív vyloučte nastavení a vítr','https://na-ryby.eu/proc-mi-signalizator-pipa-bez-zaberu-5-nejcastejsich-pricin-a-jak-je-vyresit/'),
                    array('alarm_range','Hlásiče na velké vody','Dosah v terénu, příposlech a napájení','https://na-ryby.eu/jak-vybrat-signalizator-pro-lov-na-velkych-prehradach-a-rekach/'),
                ),
            ),
            'recenze-nejlevnejsich-rybarskych-prutu-pro-zacatecniky-i-pokrocile' => array(
                'title' => 'Recenze nejlevnějších rybářských prutů',
                'headline' => 'Levný prut vybírejte podle rybolovu, ne jen ceny',
                'intro' => 'Historické modely v recenzi nemusí být dostupné a označení „nejlevnější“ nevypovídá o dnešní ceně. Pro začátečníka jsou důležitější ovladatelnost a správná sestava.',
                'links' => array(
                    array('beginner_fishing','Rybaření pro začátečníky','Co koupit a co zatím vynechat','https://na-ryby.eu/rybareni-pro-zacatecniky-jak-zacit-co-koupit-a-prvni-kroky/'),
                    array('starter_set','První sestava do 3 000 Kč','Prut, naviják a základní výbava','https://na-ryby.eu/prvni-rybarska-sestava-do-3000-kc-co-ma-smysl-a-co-ne/'),
                    array('carp_3000','Kaprové pruty do 3 000 Kč','Výběr podle délky a použití','https://na-ryby.eu/nejlepsi-kaprove-pruty-do-3-000-kc-srovnani-a-vyber/'),
                    array('setup_advisor','Vybrat první sestavu','Zadejte způsob lovu a rozpočet, nejen cenu samotného prutu','https://na-ryby.eu/poradce-vybavy/'),
                ),
            ),
            'detske-rybarske-pruty-s-nejlepsi-cenu-a-kvalitou' => array(
                'title' => 'Dětské rybářské pruty s nejlepší cenu a kvalitou',
                'headline' => 'Dětský prut vybírejte hlavně podle dítěte',
                'intro' => 'Starý článek uvádí historické modely a cenové sliby. U dítěte je podstatná délka a hmotnost prutu, jednoduchý naviják, dohled dospělého a vhodný typ lovu.',
                'links' => array(
                    array('junior_rod','Kaprový prut pro dítě','Velikost a ergonomie pro mladého rybáře','https://na-ryby.eu/kaprove-pruty-pro-deti-a-mladez-jak-vybrat-spravne/'),
                    array('beginner_fishing','První rybaření s výbavou','Základní postupy pro nováčky','https://na-ryby.eu/rybareni-pro-zacatecniky-jak-zacit-co-koupit-a-prvni-kroky/'),
                    array('starter_set','Co pořídit do 3 000 Kč','Rozumná sestava bez zbytečných doplňků','https://na-ryby.eu/prvni-rybarska-sestava-do-3000-kc-co-ma-smysl-a-co-ne/'),
                ),
            ),
        );
    }
    private static function config($in_loop = false) {
        foreach (array('is_singular','is_single','is_admin','get_queried_object_id',
            'get_post','get_permalink','home_url') as $fn) {
            if (!function_exists($fn)) return null;
        }
        if (!is_singular('post') || is_admin()
            || (function_exists('is_preview') && is_preview())
            || (function_exists('is_feed') && is_feed())
            || (function_exists('is_customize_preview') && is_customize_preview())
            || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET'
            || rtrim(home_url('/'),'/') !== 'https://na-ryby.eu') return null;
        if ($in_loop && ((!function_exists('in_the_loop') || !in_the_loop())
            || (!function_exists('is_main_query') || !is_main_query()))) return null;
        $id = (int)get_queried_object_id();
        if ($id <= 0 || !is_single($id) || in_array($id,array(38064,42671),true)) return null;
        $post = get_post($id);
        if (!is_object($post) || (int)($post->ID ?? 0) !== $id
            || ($post->post_type ?? '') !== 'post'
            || ($post->post_status ?? '') !== 'publish'
            || !is_string($post->post_name ?? null)
            || !is_string($post->post_title ?? null)
            || !is_string($post->post_content ?? null)
            || strlen($post->post_content) < 1500
            || !is_string($post->post_date_gmt ?? null)
            || substr($post->post_date_gmt,0,4) !== '2023') return null;
        $all = self::routes();
        $slug = $post->post_name;
        if (!isset($all[$slug]) || get_permalink($id) !== 'https://na-ryby.eu/'.$slug.'/') return null;
        $actual = html_entity_decode(strip_tags($post->post_title), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (strpos($actual, $all[$slug]['title']) !== 0) return null;
        return array('slug'=>$slug) + $all[$slug];
    }
    public static function block($cfg) {
        if (!is_array($cfg) || !isset($cfg['slug'],$cfg['headline'],$cfg['intro'],$cfg['links'])) return '';
        $out = '<section class="nry-gear-archive-entry nry-legacy-2023-buyer" '
            .self::MARKER.' data-nry-legacy-slug="'.$cfg['slug'].'"'
            .' aria-label="Rychlá pomoc s výběrem rybářského vybavení">'
            .'<p class="nry-gear-archive-entry__eyebrow">Aktuálnější rozhodovací návody</p>'
            .'<h2>'.$cfg['headline'].'</h2><p>'.$cfg['intro'].'</p>'
            .'<nav aria-label="Pokračovat podle potřeby">';
        foreach ($cfg['links'] as $link) {
            $out .= '<a class="nry-gear-archive-entry__choice" data-nry-legacy-guide="'.$link[0].'"'
                .' href="'.$link[3].'"><strong>'.$link[1].'</strong><span>'.$link[2].'</span></a>';
        }
        $out.='</nav>';
        if ($cfg['slug']==='nejlepsi-rybarske-pruty-s-navijakem-podle-zkusenych-rybaru') {
            $out.='<div data-nry-legacy-setup-check="v1" style="padding:14px;border:1px solid #a9cdb5;border-radius:10px;background:#fff;margin:14px 0">'
                .'<h3 style="margin:0 0 8px;font-size:18px">Co sladit u celé sestavy</h3>'
                .'<ul><li>Na přívlač: ověřte hmotnost používaných nástrah, vyvážení sestavy a pohodlné ovládání.</li>'
                .'<li>Na feeder: zohledněte hmotnost naplněného krmítka, proud a vhodnou špičku.</li>'
                .'<li>Na kapry: vybírejte délku a akci podle vody, způsobu odhozu a přepravy.</li></ul>'
                .'<p>U všech technik zkontrolujte uchycení navijáku, doporučený návin, brzdu a pohodlné držení. Zkouška sestavy v ruce je užitečnější než samotná velikostní označení.</p></div>';
        } elseif ($cfg['slug']==='recenze-nejlevnejsich-rybarskych-prutu-pro-zacatecniky-i-pokrocile') {
            $out.='<div data-nry-legacy-setup-check="v1" style="padding:14px;border:1px solid #a9cdb5;border-radius:10px;background:#fff;margin:14px 0">'
                .'<h3 style="margin:0 0 8px;font-size:18px">Jak nepřekročit rozpočet první výbavy</h3>'
                .'<ol><li>Nejdřív vyberte jednu techniku a typ vody.</li><li>Rozdělte rozpočet mezi prut, naviják, návin a nezbytnou koncovou montáž. Započítejte také podběrák a povinnou výbavu podle revíru.</li>'
                .'<li>U sady porovnejte přesný obsah balení a záruku. Pokud už naviják vlastníte, neplaťte zbytečně za druhý.</li></ol>'
                .'<p>Rozpočet v poradci se vztahuje na prut a naviják, další výbavu počítejte zvlášť. Nejde o aktuální cenovou nabídku.</p></div>';
        }
        // Concrete, compact decision checks on the other four historic posts.
        $checks=array(
            'nejlepsi-rybarske-lehatko-jak-vybrat-nejlepsi-lehatko-pro-rybare'=>array(
                'Čtyři údaje, které si zapište před nákupem',
                array('Vaše výška a vnější délka lehátka včetně rámu.','Vnější šířka s rozloženými opěrkami a průchod v bivaku.','Nosnost deklarovaná výrobcem, poloha nohou a stabilita v nerovném terénu.','Složené rozměry, hmotnost a způsob přenášení od auta.')),
            'vysoce-hodnocena-rybarska-lehatka-podrobna-recenze-a-porovnani-popularnich-modelu'=>array(
                'Porovnejte dvě lehátka ve stejné situaci',
                array('Na jednu noc řešte především skladnost, hmotnost a jednoduché rozložení.','Na více nocí porovnejte oporu matrace, prostor pro spacák a možnost nastavení nohou.','U obou variant ověřte konkrétní rozměry a nosnost v návodu. Počet nohou sám nosnost nezaručuje.','Spočítejte cenu včetně spacáku nebo přepravního obalu, pokud nejsou součástí.')),
            'nejlepsi-rybarske-hlasice-a-signalizatory'=>array(
                'Co ověřit u sady hlásičů před zaplacením',
                array('Kolik prutů skutečně používáte a kolik hlásičů sada obsahuje.','Zda je přijímač součástí a zda je kompatibilní s přesnou verzí hlásičů.','Nastavení citlivosti, hlasitosti a tónu; možnost rozlišit jednotlivé pruty.','Typ napájení, deklarovaná odolnost proti vodě a dosah v podmínkách lovu. Údaj na volném prostranství není zárukou dosahu za překážkami.')),
            'detske-rybarske-pruty-s-nejlepsi-cenu-a-kvalitou'=>array(
                'První prut pro dítě: praktická zkouška v obchodě',
                array('Dítě zvládne prut držet a ovládat bez přetěžování rukou.','Naviják je dosažitelný a dítě s pomocí dospělého zvládne ovládání brzdy a navíjení.','Výbava odpovídá jednoduchému způsobu lovu a bezpečnému místu u vody.','Před první výpravou zajistěte dohled, bezpečné zacházení s háčky a ověřte pravidla konkrétního revíru.')),
        );
        if(isset($checks[$cfg['slug']])){
            $check=$checks[$cfg['slug']];
            $out.='<div data-nry-legacy-setup-check="v1" style="padding:14px;border:1px solid #a9cdb5;border-radius:10px;background:#fff;margin:14px 0">'
                .'<h3 style="margin:0 0 8px;font-size:18px">'.$check[0].'</h3><ul>';
            foreach($check[1] as $item)$out.='<li>'.$item.'</li>';
            $out.='</ul></div>';
        }
        return $out.'<p class="nry-gear-archive-entry__note">'
            .'Modely, ceny a bonusy ve starším článku mohou být neaktuální.'
            .' Před nákupem ověřte konkrétní variantu a podmínky přímo u prodejce.</p></section>';
    }
    public static function render($html) {
        $cfg = self::config(true);
        if (self::$rendered || !$cfg || !is_string($html)
            || strlen($html) < 1500 || strpos($html,self::MARKER)!==false) return $html;
        $block = self::block($cfg);
        if (!$block || substr_count($block,'data-nry-legacy-guide=')!==count($cfg['links'])) return $html;
        self::$rendered=true;
        return $block.$html;
    }
    public static function enqueue() {
        if (!self::config() || !function_exists('wp_enqueue_style')
            || !function_exists('wp_enqueue_script') || !function_exists('plugins_url')) return;
        wp_enqueue_style('nry-gear-archive-entry-v1',
            plugins_url('assets/nry-gear-archive-entry-v1.css',__FILE__),array(),'1.0.0');
        wp_enqueue_script('nry-legacy-2023-buyer-click-v1',
            plugins_url('assets/nry-legacy-2023-buyer-click-v1.js',__FILE__),array(),'1.1.0',true);
    }
    public static function boot() {
        if (!function_exists('add_filter') || !function_exists('add_action')
            || !function_exists('is_single') || !function_exists('is_singular')) return;
        add_filter('the_content',array(__CLASS__,'render'),PHP_INT_MAX);
        add_action('wp_enqueue_scripts',array(__CLASS__,'enqueue'),27);
    }
}
NRY_Legacy_2023_Buyer_Rescue_V1::boot();


/** Exact historical carp-net buying page: correct unsupported rules, preserve links and stored body. */
final class NRY_Carp_Net_Legacy_Decision_V1 {
    const SLUG='jak-vybrat-ten-nejlepsi-rybarsky-podberak-na-kapry';
    const TITLE='Jak vybrat ten nejlepší rybářský podběrák na kapry?';
    const MARKER='data-nry-carp-net-decision="v1"';
    private static function plain($s){return trim(preg_replace('~\s+~u',' ',html_entity_decode(strip_tags($s),ENT_QUOTES|ENT_HTML5,'UTF-8')));}
    public static function corrections(){return array(
        'Rozměry by měly být minimálně 60×80 cm.'=>'Univerzální minimální rozměr nelze doporučit bez znalosti velikosti ryb a pravidel revíru.',
        'Doporučuje se volit podběrák minimálně o 20 cm větší než je'=>'Samotný rozdíl 20 cm nezaručuje vhodnou velikost pro rybu, jako je',
        'Nejčastěji se používá materiál sítě ze skelných vláken.'=>'U sítě ověřte jemnost a konstrukci ok; laminát se může používat u nosných částí, nikoli jako obecné označení vhodné sítě.',
        'Existují dva typy podběráků – plavoucí a potápivé. Potápivé podběráky jsou určené pro hlubší vody. Pokud se chystáte lovit spíše v mělkých vodách, volte plavoucí podběrák.'=>'Plovák může pomoci s manipulací, ale hloubka vody sama neurčuje vhodný typ podběráku. Důležitější je bezpečný dosah, dostatečná hlava a ovladatelnost.',
    );}
    public static function panel(){return <<<'HTML'
<section data-nry-carp-net-decision="v1" aria-labelledby="nry-carp-net-title" style="border:1px solid #c5d6d1;border-radius:12px;padding:clamp(12px,3vw,20px);margin:18px 0;background:#f3f8f6;color:#203a32;line-height:1.55">
<h2 id="nry-carp-net-title" style="margin-top:0">Jaký podběrák potřebujete? Tři situace u vody</h2>
<p>Nejdřív posuďte velikost očekávaných ryb, přístup k hladině a způsob lovu. Neexistuje jedna univerzální velikost hlavy ani ideální násada pro každého kapraře. Před nákupem zkontrolujte také podmínky konkrétního revíru.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px">
<div data-nry-carp-net-card="bank" style="padding:14px;background:white;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Běžný lov ze břehu</h3><p>Prostor pro celou rybu, jemná síť bez uzlů a násada, s níž pohodlně dosáhnete na vodu. Ověřte vnitřní rozměry otvoru i hloubku sítě, ne jen číslo v názvu.</p></div>
<div data-nry-carp-net-card="reach" style="padding:14px;background:white;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Vyšší břeh a překážky</h3><p>Porovnejte skutečnou délku sestavené násady a její ovladatelnost. Pokud na vodu bezpečně nedosáhnete ze stabilního místa, změňte místo podebrání; neřešte problém nebezpečným natahováním.</p></div>
<div data-nry-carp-net-card="mobile" style="padding:14px;background:white;border:1px solid #c5d6d1;border-radius:9px"><h3 style="margin-top:0">Mobilní kaprařina</h3><p>Kontrolujte složenou délku, hmotnost mokré sítě, snadné sestavení a dostupnost náhradní sítě. Skladnost nesmí být na úkor prostoru pro očekávanou rybu.</p></div>
</div>
<h3>Porovnejte skutečné rozměry, ne jen palce</h3>
<p>Označení 42 palců odpovídá přibližně 107 cm, 50 palců 127 cm. U trojúhelníkového podběráku může tento údaj označovat délku ramene, nikoli šířku vstupního otvoru. Z údajů různých výrobců proto bez výkresu neodvozujte, do které sítě se konkrétní ryba vejde. Před nákupem si nechte potvrdit rozměry hlavy, hloubku, transport a obsah balení.</p>
<h3>Kolik zaplatíte za použitelný komplet?</h3>
<p>Ilustrační rozpočet: hlava se sítí 750 Kč + kompatibilní násada 450 Kč + přepravní obal 150 Kč + doprava 100 Kč = 1 450 Kč. Kompletní sada za 1 300 Kč s dopravou 100 Kč by vyšla na 1 400 Kč, pokud obsahuje vše potřebné. Jde o výpočet, ne nabídky obchodů. Ověřte spoj a kompatibilitu; nepředpokládejte, že každý závit nebo rozpěrný blok pasuje.</p>
<h3>Podběrák a podložka patří k sobě</h3>
<p>Připravte je ještě před nahozením. Velkou rybu nepřenášejte zavěšenou pouze v síti ani na dlouhé násadě. Použijte vhodnou mokrou oporu těla při přenosu, navlhčete podložku, manipulujte nízko nad ní a dobu mimo vodu omezte na minimum. Při pouštění nechte rybu odplavat vlastní silou.</p>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0">
<a data-nry-carp-net-next="guide" href="https://na-ryby.eu/jak-vybrat-nejlepsi-rybarsky-podberak-na-kapry/" style="display:inline-block;padding:12px 14px;background:#176a57;color:white;border-radius:7px;font-weight:700;text-decoration:underline">Podrobný průvodce podběráky →</a>
<a data-nry-carp-net-next="kit" href="https://na-ryby.eu/povinna-vybava-rybare-co-musis-mit-u-vody-pri-kontrole/" style="display:inline-block;padding:12px 14px;border:1px solid #8da49b;color:#203a32;border-radius:7px;font-weight:700;text-decoration:underline">Zkontrolovat další výbavu →</a>
</div>
<p style="font-size:.9em">Metodika manipulace: <a href="https://www.carpanglersgroup.com/main/carp-welfare/">Carp Anglers Group – Carp Welfare</a> a <a href="https://kordatackle.com/knowledge/carp-care-a-step-by-step-guide-to-landing-weighing-using-carp-care-kits-and-returning-your-catch">Korda – Carp Care</a> (výrobce). Nejde o vlastní produktový test ani potvrzení současných cen či dostupnosti historických nabídek níže.</p>
</section>
HTML;
    }
    public static function transform($html){
        if(!is_string($html)||strlen($html)<1500||strlen($html)>300000||strpos($html,self::MARKER)!==false)return $html;
        foreach(array('Kapři a podběráky','Rybářský podběrák na kapry: jak ho správně používat','Rybářské podběráky v AKCI') as $n)
            if(strpos(self::plain($html),$n)===false)return $html;
        // Exact text-only replacements; skip ambiguous or changed text, never touch hrefs.
        foreach(self::corrections() as $old=>$new){
            if(substr_count($html,$old)!==1)return $html;
        }
        // Refuse to modify any exact phrase occurring inside a tag or attribute.
        $parts=preg_split('~(<[^>]+>)~s',$html,-1,PREG_SPLIT_DELIM_CAPTURE);
        if(!is_array($parts))return $html;
        foreach(self::corrections() as $old=>$new){
            $hits=0;
            foreach($parts as $i=>$part)if($i%2===0)$hits+=substr_count($part,$old);
            if($hits!==1)return $html;
        }
        foreach($parts as $i=>$part)if($i%2===0)$parts[$i]=strtr($part,self::corrections());
        return self::panel().implode('',$parts);
    }
    public static function render($html){
        if(!is_singular('post')||is_admin()||is_preview()||!is_main_query()||!in_the_loop()||(function_exists('is_feed')&&is_feed())||(function_exists('is_customize_preview')&&is_customize_preview())||($_SERVER['REQUEST_METHOD']??'GET')!=='GET'||rtrim(home_url('/'),'/')!=='https://na-ryby.eu')return $html;
        $id=(int)get_queried_object_id();
        if($id<=0||in_array($id,array(38064,42671),true)||!is_single($id))return $html;
        $p=get_post($id);
        if(!$p||(int)$p->ID!==$id||$p->post_type!=='post'||$p->post_status!=='publish'||$p->post_name!==self::SLUG||get_permalink($id)!=='https://na-ryby.eu/'.self::SLUG.'/'||substr($p->post_date_gmt,0,10)!=='2023-04-29'||self::plain($p->post_title)!==self::TITLE||!is_string($p->post_content))return $html;
        foreach(array('Kapři a podběráky','Rybářský podběrák na kapry: jak ho správně používat') as $n)
            if(strpos(self::plain($p->post_content),$n)===false)return $html;
        return self::transform($html);
    }
    public static function boot(){if(function_exists('is_single')&&function_exists('is_singular')&&function_exists('add_filter'))add_filter('the_content',array(__CLASS__,'render'),PHP_INT_MAX);}
}
NRY_Carp_Net_Legacy_Decision_V1::boot();
