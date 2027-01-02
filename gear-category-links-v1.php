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
    // WP118329 is already owned by this module; preserve its category panel.
    const SIZE_POST = 118329;
    const SIZE_SLUG = 'velikost-navijaku-4000-6000-10000-co-to-znamena';
    const SIZE_SOURCE_SHA = '8f1666928aca46fbaff65307c38b637252479a16a79cfffb882dce8015b232ff';
    const SIZE_MARKER = 'data-nry-reel-size-path="v1"';
    const SIZE_ANCHOR = '<p><a href="#prometheus-buyer-checklist-118329">Kontrolní seznam před koupí navijáku</a></p>';
    const SIZE_INSERT = '<div data-nry-reel-size-path="v1" class="signal-note"><h3>Dva konkrétní příklady: nejdřív technika, potom číslo</h3><ul><li><strong>Feeder:</strong> Mikado Bixlite Feeder 5006 FD je naviják o hmotnosti 390 g s kapacitou 160 m vlasce 0,28 mm podle katalogu výrobce. Jestli potřebuješ větší rezervu, porovnej kapacitu pro svůj průměr vlasce a hmotnost sestavy, ne jen označení 5006. <a href="https://na-ryby.eu/jak-vybrat-rybarsky-navijak-velikost-prevod-brzda-a-typy-navijaku/">Porovnat konkrétní feederové navijáky a dostupné nabídky</a>.</li><li><strong>Kaprařina s velkou cívkou:</strong> Daiwa 23 Emblem 45 SCW QD má podle údajů výrobce hmotnost 620 g a hlavní cívku na 300 m vlasce 0,35 mm; nejde o stejnou kategorii jako běžný feederový naviják. <a href="https://na-ryby.eu/shimano-ultegra-vs-daiwa-emblem-ktery-kaprovy-navijak-vyhraje-souboj-roku-2026/">Srovnat Daiwu Emblem se Shimano Ultegra a ověřit konkrétní nabídku</a>.</li></ul><p>Čísla se vztahují k přesným modelům a nominálním kapacitám výrobce, ne k univerzálnímu standardu velikostí. Na odkazovaných průvodcích najdeš také označené partnerské nabídky; aktuální cenu a dostupnost ověř v obchodě.</p></div>';

    // Source-bound update of the existing maintenance guide. Same approved Parys category only.
    const MAINT_POST = 118336;
    const MAINT_SLUG = 'pece-o-navijak-po-sezone-jak-ho-neznicit-spatnym-mazanim';
    const MAINT_SOURCE_SHA = '35950ca832c64abc7dc413e17a951c953c53323e9fa23df1ba9268a1fe4a4dfe';
    const MAINT_MARKER = 'data-nry-reel-maintenance="v1"';
    const MAINT_ANCHOR = '<div class="signal-hero-grid">';
    const MAINT_INSERT = '<div data-nry-reel-maintenance="v1" class="signal-note"><h3>Než koupíš mazivo: rozliš tři situace</h3><ul><li><strong>Běžná péče:</strong> Shimano doporučuje odstranit nečistoty měkkým hadříkem, neponořovat naviják a olej používat střídmě. Doporučení jedné kapky do servisního otvoru se vztahuje jen na modely, které jej skutečně mají, nikoli na každý naviják.</li><li><strong>Utěsněný naviják:</strong> Daiwa upozorňuje, že Magsealed není vodotěsnost. Roličku, ložisko ani těsnění proto nemaž bez návodu pro přesný model. Po úplném ponoření do vody se obrať na servis; po mořské vodě co nejdřív.</li><li><strong>Drhne i po očištění:</strong> před nákupem nového navijáku si nech nacenit servis a ověř dostupnost dílů podle modelu. Jestli oprava nedává smysl, pomůže <a href="https://na-ryby.eu/jak-vybrat-rybarsky-navijak-velikost-prevod-brzda-a-typy-navijaku/">průvodce výběrem náhrady a konkrétních modelů</a>.</li></ul><p>Při volbě oleje, vazelíny nebo sady se vždy řiď návodem konkrétního navijáku; univerzální kompatibilitu nelze předpokládat. Zdroje: <a href="https://fish.shimano.com/en-GB/service/c/Reel-Maintenance.html">Shimano – údržba</a>, <a href="https://www.daiwa.com/scandinavia/service/faq/">Daiwa – servisní FAQ</a>.</p><p><strong>Partnerské odkazy:</strong> pokud nakoupíš přes odkaz na obchod níže, můžeme získat provizi. Výběr doporučujeme podle potřeb servisu, nikoli podle výše provize.</p></div>';

    const DRAG_POST = 52057;
    const DRAG_SLUG = 'navod-na-spravne-nastaveni-brzdy-na-navijaku-na-ryby';
    const DRAG_SHA = '02719809baac6aff2659aecb52e2f7e982547cdae1fc2ec6aa3ec9018b964a85';
    const DRAG_MARKER = 'data-nry-drag-setting="v1"';

    public static function drag_pairs() {
        return array(
            array('<p><span style="font-weight:bold">Krok 1:</span> Zapněte naviják a nechte vlasec protéct skrz prsty. Měli byste pocítit jemné klepání při zpomalení proudu vlascem. </p>', '<section data-nry-drag-setting="v1" class="signal-note"><h3>Nejdřív nastavte brzdu podle sestavy, ne podle hmotnosti ryby</h3><p><strong>Krok 1:</strong> Zajistěte prut a odstraňte háček i zátěž z volného konce. Zkontrolujte uzly, návazec a návod navijáku. Nikdy nenavíjejte šňůru kolem prstů a netestujte ji prudkým škubáním.</p>'),
            array('<p><span style="font-weight:bold">Krok 2:</span> Nastavte brzdnou sílu podle velikosti ryby a typu nástrahy, kterou používáte. Pokud lovis menší ryby, snižte brzdnou sílu. Pro větší ryby nastavte brzdnou sílu silnější. </p>', '<p><strong>Krok 2:</strong> Dobře nastavená brzda dovolí kontrolované odvíjení. Shimano uvádí jako orientační výchozí hodnotu čtvrtinu až třetinu deklarované pevnosti vlasce. Pokud znáte jen údaj 6 kg, je to orientačně 1,5 až 2 kg síly, nikoli pevnost celé sestavy. Uzly, opotřebení, návazec, prut a podmínky mohou vyžadovat výrazně nižší nastavení. Nejde o univerzální hodnotu.</p>'),
            array('<p><span style="font-weight:bold">Krok 3:</span> Otočte kolečko nastavení brzdy podle potřeby, dokud necítíte žádný průchod vlascem, ani při menších klepáních. Tento krok zabrání prudkým rytmům ryby a zároveň zachová dostatečnou flexibilitu vlasci. </p>', '<p><strong>Krok 3:</strong> Plynule ověřte, kdy se cívka začne odvíjet, pomocí bezpečně připojeného siloměru a nízkého tahu podle pokynů výrobce. Držte osobu i předměty mimo směr napnuté šňůry. Je-li chod nepravidelný, brzdu nedotahujte nadoraz.</p>'),
            array('<p><span style="font-weight:bold">Krok 4:</span> Vyzkoušejte správné nastavení brzdy na suchu, než ji použijete na lovu ryb. Nalijte více vlasců na naviják a opět vyzkoušejte průchod vlascem. </p>', '<p><strong>Krok 4:</strong> Před lovem ověřte plynulý prokluz, ne maximální sílu. Když brzda cuká i po očištění, řešte <a href="https://na-ryby.eu/pece-o-navijak-po-sezone-jak-ho-neznicit-spatnym-mazanim/">údržbu podle výrobce nebo servis</a>. Nový naviják má smysl až po posouzení závady. Zdroje: <a href="https://fish.shimano.com/en-AU/content/c/Articles/how-to/playing-fish.html">Shimano – zdolávání ryb a nastavení brzdy</a>.</p><p><strong>Partnerské odkazy:</strong> pokud nakoupíte přes nabídku Parys níže, můžeme získat provizi.</p></section>'),
            array('Brzda na navijáku je významnou součástí každého rybářského navijáku. Slouží k regulování rychlosti navíjení vlasců.', 'Zdolávací brzda určuje odpor při odvíjení vlasce z cívky; není regulátorem rychlosti navíjení.'),
            array('<p><strong>Krok 1:</strong>    Nejprve se ujistěte, že prstenec lanka je dobře natáhnut a bez záhybů, jelikož záhyby by mohly znamenat, že brzda se snížila. </p>', '<p><strong>Krok 1:</strong> Zkontrolujte vodicí očko, rolničku, šňůru a uzly. Smyčky ve vlasci nemusí být závadou brzdy.</p>'),
            array('<p><strong>Krok 2:</strong>   Poté nad navijákem zatáhněte vlasec a otočte kličkou, jakoby jste s ní navíjeli rybu.</p>', '<p><strong>Krok 2:</strong> Při zkoušce prokluzu neotáčejte kličkou a netahejte za vlasec holou rukou. Dodržte návod výrobce pro konkrétní model.</p>'),
            array('<p><strong>Krok 3:</strong>   Nastavte brzdu tak, abychom nebyli schopni rychle stáhnout vlasec bez odporu až do konce, ale zároveň ne tak silnou, aby vlasec mohl přeskočit prstenec. </p>', '<p><strong>Krok 3:</strong> Upravujte odpor po malých krocích, aby cívka plynule vydávala vlasec dříve, než se přetíží nejslabší součást sestavy.</p>'),
            array('<p><strong>Krok 4:</strong>   Poté zvedněte prut a zkontrolujte, zda brzda je nastavena tak, aby se ryba během záběru nemohla naplno protáhnout, tedy zda brzda není nastavena příliš volně.</p>', '<p><strong>Krok 4:</strong> Při zdolávání neupravujte brzdu skokově. Únik ryby má brzda kontrolovat, nikoliv zcela blokovat.</p>'),
            array('Je důležité nastavit brzdu tak, aby vlasec netrhl, ani aby ryba mohla během záběru protáhnout.', 'Důležité je, aby při výpadu ryby brzda plynule vydávala vlasec a chránila sestavu před přetížením.'),
            array('Dále je důležité pravidelné mazání ložisek a dalších důležitých částí navijáku, aby se předešlo opotřebení a závadám.', 'Mazání provádějte jen v místech a mazivem povoleným návodem konkrétního navijáku.'),
            array('<p>H2: Jak správně nastavit brzdu na rybářském navijáku?<br />
1. Smažte staré mazivo a vyčistěte brzdu navijáku.<br />
2. Zahákněte naviják na pálku a nasypte na něj váhu, která odpovídá vahy vymáčknuté ryby.<br />
3. Uvolněte brzdné šrouby a ověřte, zda je brzda cítit. Pokud ne, přitáhněte šrouby.<br />
4. Pomalu navijte vlasec s těžkým lovkem na konci. Je důležité pozorovat, zda včas začne brzda brzdit rybu.<br />
5. Při prvním záběru ryby dejte potlačení brzdy, aby rybu mohli chytit. Poté rychlé klepání brzdného systému redukuje rychlost pohybu ryby a umožňuje ji postupně lovit.<br />
6. Pokud ryba stále prchá, postupně uvolňujte brzdu, ale pokud pocítíte, že ryba se přestává pohybovat, okamžitě přitáhněte brzdné šrouby.</p>', '<h3>Kdy brzdu nechat v servisu a kdy vybírat jiný naviják</h3><p>Pokud brzda neprokluzuje plynule, nečistěte ani nerozebírejte brzdové podložky naslepo a nezavěšujte těžká břemena na prut. Nechte naviják posoudit a teprve podle ceny opravy zvažte náhradu. Pro výběr podle techniky, velikosti a brzdy použijte <a href="https://na-ryby.eu/jak-vybrat-rybarsky-navijak-velikost-prevod-brzda-a-typy-navijaku/">praktické srovnání navijáků a dostupných modelů</a>.</p>'),
            array('Nepříliš uvolněné nastavení brzdy vede k přetržení vlasce, zatímco příliš uvolněná brzda navijáku neumožňuje snadno chytit ryby.', 'Příliš utažená brzda může přetížit vlasec nebo návazec; příliš volná snižuje kontrolu nad rybou.'),
        );
    }

    public static function drag_fix($html, $hash) {
        if (!is_string($html) || !is_string($hash) || !hash_equals(self::DRAG_SHA,$hash) || strpos($html,self::DRAG_MARKER)!==false) { return $html; }
        $pairs = self::drag_pairs();
        foreach ($pairs as $pair) { if (substr_count($html,$pair[0])!==1) { return $html; } }
        foreach ($pairs as $pair) { $html = str_replace($pair[0],$pair[1],$html); }
        return $html;
    }

    // Exact source-bound correction of previously verified WP89500. No new merchant links.
    const SONAR_POST = 89500;
    const SONAR_SLUG = 'jak-funguje-echolot-a-sonar-zakladni-rozdily-a-prakticke-vyuziti';
    const SONAR_SHA = 'af5f39989f050feec34b3e61cedbcb070086726971a8153751f02062d649cd36';
    const SONAR_MARKER = 'data-nry-sonar-basics="v1"';

    public static function sonar_pairs() {
        return array(
            array(' je většinou využíván v námořnictví k detekci ponorek nebo jiných podmořských objektů. Obě zařízení jsou však důležité pro bezpečnou navigaci a průzkum podmořského prostředí.', ' je širší označení zvukové technologie; v rybářství se názvy sonar a echolot často používají pro stejné zařízení. Sportovní echolot nenahrazuje bezpečnostní navigaci.'),
            array('<p>Echolot a sonar jsou technologie používané k odhalení překážek a nástrah ve vodě. Echolot využívá zvukové vlny k měření hloubky vody, zatímco sonar je systém, který vytváří obraz mořského dna a odhaluje pohybující se objekty.</p>', '<section data-nry-sonar-basics="v1" class="nry-editorial-decision"><h3>Co sonar opravdu změří a jak vybrat první přístroj</h3><p>Aktivní rybářský sonar vysílá zvukový impulz a z času návratu ozvěny odhaduje vzdálenost. Při modelové rychlosti zvuku 1 500 m/s odpovídá ozvěna po 10 ms dráze tam a zpět 15 m, tedy vzdálenosti 7,5 m. Skutečná rychlost zvuku závisí na podmínkách vody a přístroji; vzdálenost mimo osu sondy není automaticky svislá hloubka.</p><p>V idealizovaném svislém kuželu s vrcholovým úhlem 20° je v hloubce 5 m průměr přibližně 1,76 m (2 × 5 × tan 10°). Široký kužel prohledá větší plochu, ale jediná ozvěna neukáže přesný směr ani druh ryby. Šířka není zaručený dosah detekce.</p><ul><li><strong>Ze břehu:</strong> porovnejte nahazovací sonary podle kompatibility telefonu, spojení, výdrže a funkcí, které skutečně využijete. <a href="https://na-ryby.eu/deeper-pro-vs-pro-2-vs-chirp-2-ktery-se-vyplati/">Srovnat modely Deeper a aktuální nabídky</a>.</li><li><strong>Z člunu:</strong> zvažte celou sestavu, tedy sondu, displej, držák a napájení. <a href="https://na-ryby.eu/nejlepsi-echoloty-pro-lov-z-lodi-lowrance-vs-garmin-vs-humminbird/">Porovnat lodní echoloty Lowrance, Garmin a Humminbird</a>.</li><li><strong>Když už přístroj máte:</strong> začněte nastavením citlivosti, vhodného paprsku a druhým průjezdem; nový přístroj není automaticky nutný.</li></ul><p>Na odkazovaných nákupních průvodcích jsou označené partnerské nabídky; při nákupu můžeme získat provizi. Zdroje: <a href="https://oceanservice.noaa.gov/facts/sonar.html">NOAA – princip sonaru</a>, <a href="https://deepersonar.com/cs-cz/pages/how-sonars-work">Deeper – jak sonary fungují</a> a <a href="https://deepersonar.com/cs-cz/pages/how-to-read-fishfinder">Deeper – čtení obrazovky</a>.</p></section>'),
            array('Echolot se běžně používá při rybolovu k identifikaci ryb a stanovení jejich hloubky, což pomáhá rybářům zvýšit svou úspěšnost. Sonary jsou často nasazovány na lodích a ponorkách pro navigaci a bezpečnostní účely, například k detekci potenciálních překážek či útoku nepřítele.', 'Echolot pomáhá najít změny hloubky a struktury dna a zobrazit odrazy ve vodním sloupci. Ikona ryby je interpretace signálu, ne jistota přítomnosti, druhu ani budoucího záběru.'),
            array('Echolot a sonar jsou oba zařízení používané k detekci předmětů pod hladinou vody. Hlavní rozdíl mezi nimi spočívá v tom, jak pracují.', 'Rybářský echolot je jedním z druhů aktivního sonaru. Oba názvy proto v rybářských nabídkách mohou označovat stejnou technologii.'),
            array('Echolot na druhou stranu využívá ultrazvukové vlny k detekci předmětů. Zařízení vysílá ultrazvukové signály do vody, které se odrazí od předmětů zpět k echolotu. Stejně jako u sonaru, na základě času návratu signálu, lze určit vzdálenost předmětu.', 'Rozdělení podle zvuku a ultrazvuku neplatí: zvukové frekvence se liší podle konkrétní sondy a režimu. Čas návratu je jedním z údajů pro odhad vzdálenosti.'),
            array('Echolot a sonar jsou oba zařízení používaná k detekci podvodních objektů, avšak existují mezi nimi zásadní rozdíly. Echolot je zařízení, které využívá zvukové vlny k mapování dna vodní plochy, zatímco sonar využívá zvukové vlny k detekci podmořských objektů.', 'Sonar je zastřešující pojem; při výběru echolotu se zaměřte na režim snímání, kompatibilní sondu a způsob použití, nikoli na odlišný název.'),
            array('Sonar je často využíván ve vojenských i civilních aplikacích pro detekci potopených lodí nebo ryb.', 'Rybářský sonar poskytuje podklady k orientaci v hloubce a profilu dna; nenahrazuje bezpečné pozorování situace na vodě.'),
        );
    }

    public static function sonar_fix($html, $hash) {
        if (!is_string($html) || !is_string($hash) || !hash_equals(self::SONAR_SHA,$hash) || strpos($html,self::SONAR_MARKER)!==false) { return $html; }
        $pairs = self::sonar_pairs();
        foreach ($pairs as $pair) { if (substr_count($html,$pair[0])!==1) { return $html; } }
        foreach ($pairs as $pair) { $html = str_replace($pair[0],$pair[1],$html); }
        return $html;
    }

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
                array(51918, 52458)),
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
                array(38954, 43319, 49523, 118329, 52057)),
            array('Péče o naviják',
                'Olej a vazelínu volte podle návodu výrobce, náhradní cívku podle přesného modelu.',
                array('prislusenstvi-k-navijakum' => 'Příslušenství k navijákům', 'nahradni-civky' => 'Náhradní cívky'),
                array(35749, 55018, 117679)),
            array('Příslušenství pro údržbu navijáku',
                'Olej a vazelínu vybírejte pouze podle návodu přesného modelu.',
                array('prislusenstvi-k-navijakum' => 'Zobrazit oleje, maziva a servisní sady'),
                array(118336)),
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

    public static function size_note($html, $source_hash) {
        if (!is_string($html) || !is_string($source_hash) || !hash_equals(self::SIZE_SOURCE_SHA, $source_hash)
            || strpos($html, self::SIZE_MARKER) !== false || substr_count($html, self::SIZE_ANCHOR) !== 1) { return $html; }
        return str_replace(self::SIZE_ANCHOR, self::SIZE_ANCHOR . self::SIZE_INSERT, $html);
    }

    public static function maint_note($html, $source_hash) {
        if (!is_string($html) || !is_string($source_hash) || !hash_equals(self::MAINT_SOURCE_SHA, $source_hash)
            || strpos($html, self::MAINT_MARKER) !== false || substr_count($html, self::MAINT_ANCHOR) !== 1) { return $html; }
        return str_replace(self::MAINT_ANCHOR, self::MAINT_INSERT . self::MAINT_ANCHOR, $html);
    }

    public static function render($html) {
        if (is_admin() || is_feed() || is_preview() || !is_singular('post') || !in_the_loop() || !is_main_query()
            || rtrim(home_url('/'), '/') !== 'https://na-ryby.eu') { return $html; }
        $id = (int)get_queried_object_id();
        if ($id < 1 || (int)get_the_ID() !== $id) { return $html; }
        if ($id === self::SIZE_POST && get_post_status($id) === 'publish' && get_post_field('post_name', $id) === self::SIZE_SLUG) {
            $raw = get_post_field('post_content', $id, 'raw');
            if (is_string($raw)) { $html = self::size_note($html, hash('sha256', $raw)); }
        }
        if ($id === self::MAINT_POST) {
            if (get_post_status($id) !== 'publish' || get_post_field('post_name', $id) !== self::MAINT_SLUG) { return $html; }
            $raw = get_post_field('post_content', $id, 'raw');
            if (!is_string($raw) || !hash_equals(self::MAINT_SOURCE_SHA, hash('sha256', $raw))) { return $html; }
            $html = self::maint_note($html, self::MAINT_SOURCE_SHA);
            if (strpos($html, self::MAINT_MARKER) === false) { return $html; }
        }
        if ($id === self::DRAG_POST) {
            if (get_post_status($id)!=='publish' || get_post_field('post_name',$id)!==self::DRAG_SLUG) { return $html; }
            $raw = get_post_field('post_content',$id,'raw');
            if (!is_string($raw) || !hash_equals(self::DRAG_SHA,hash('sha256',$raw))) { return $html; }
            $html = self::drag_fix($html,self::DRAG_SHA);
            if (strpos($html,self::DRAG_MARKER)===false) { return $html; }
        }
        if ($id === self::SONAR_POST) {
            if (get_post_status($id)!=='publish' || get_post_field('post_name',$id)!==self::SONAR_SLUG) { return $html; }
            $raw = get_post_field('post_content',$id,'raw');
            if (!is_string($raw) || !hash_equals(self::SONAR_SHA,hash('sha256',$raw))) { return $html; }
            return self::sonar_fix($html,self::SONAR_SHA);
        }
        return self::insert($html, self::pick($id));
    }
}
NRY_Gear_Category_Links_V1::boot();
