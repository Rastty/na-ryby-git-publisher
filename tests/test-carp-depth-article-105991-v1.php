<?php
define('ABSPATH', 'x');
$here = 105991; $loop = 105991; $admin = false; $feed = false;
function add_filter() {}
function is_single($id = 0) { return $GLOBALS['here'] === $id; }
function get_queried_object_id() { return $GLOBALS['here']; }
function get_the_ID() { return $GLOBALS['loop']; }
function is_admin() { return $GLOBALS['admin']; }
function is_feed() { return $GLOBALS['feed']; }
function is_preview() { return false; }
function in_the_loop() { return true; }
function is_main_query() { return true; }
require __DIR__ . '/../carp-depth-article-105991-v1.php';
function ok($value, $name) { if (!$value) { fwrite(STDERR, "FAIL $name\n"); exit(1); } }
$c = 'NRY_Carp_Depth_Article_105991_V1';
$button = function ($text) { return '<p style="text-align: center;"><a href="https://na-ryby.eu/lov-kapra" class="su-button"><span><i class="sui"></i> ' . $text . '</span></a>' . "\n"; };
$old = '<div>před</div>' . $button('Vše na KAPRY v AKCI') . '<h1>Starý</h1><p>můžete použít techniku deštníku $1</p><p><img src="a.jpg" alt="rybarina" /></p>'
    . '<p><img src="b.jpg" alt="kapr" /></p><li>Článek se zaměřuje na význam udržitelného rozvoje.</li>' . $button('Zobrazit kompletní výbavu na kapry') . '<aside>za</aside>';
$new = $c::render($old);
ok(substr_count($new, $c::MARKER) === 1 && !preg_match('~deštník|udržiteln|<h1|Starý~u', $new), 'old text gone');
ok(strpos($new, '<div>před</div>') === 0 && substr($new, -17) === '<aside>za</aside>', 'surroundings kept');
ok(substr_count($new, '<a rel="sponsored nofollow" href="https://na-ryby.eu/lov-kapra"') === 2 && substr_count($new, 'z nákupu můžeme mít provizi') === 2, 'both buttons disclosed');
ok(substr_count($new, 'Vše na KAPRY v AKCI') === 1 && substr_count($new, 'Zobrazit kompletní výbavu na kapry') === 1, 'button texts');
ok(substr_count($new, 'src="a.jpg"') === 1 && substr_count($new, 'src="b.jpg"') === 1, 'pictures kept');
$doc = new DOMDocument(); libxml_use_internal_errors(true);
ok($doc->loadXML('<r>' . preg_replace('~^.*?(<div data-nry.*</div>)<aside.*$~su', '$1', $new) . '</r>'), 'balanced markup');
ok($c::render($new) === $new, 'only once');
foreach (array('techniku deštníku', 'udržitelného rozvoje', 'na-ryby.eu/lov-kapra', '<img src="b.jpg"') as $part) {
    $edited = str_replace($part, 'jiné', $old); ok($c::render($edited) === $edited, "edited text stays: $part");
}
ok($c::post_title($c::OLD_TITLE, 105991) === $c::TITLE && $c::post_title('Jiný', 105991) === 'Jiný' && $c::post_title($c::OLD_TITLE, 5) === $c::OLD_TITLE, 'post title');
ok($c::page_title($c::OLD_TITLE) === $c::TITLE && mb_strlen($c::TITLE) <= 60 && mb_strlen($c::DESCRIPTION) <= 165, 'page title and lengths');
ok($c::description($c::OLD_DESCRIPTION . ', kde') === $c::DESCRIPTION && $c::description('Jiný') === 'Jiný', 'description');
$admin = true; ok($c::render($old) === $old && $c::post_title($c::OLD_TITLE, 105991) === $c::OLD_TITLE, 'editor sees the stored text'); $admin = false;
$feed = true; ok($c::render($old) === $old, 'feed'); $feed = false;
$loop = 5; ok($c::render($old) === $old, 'other post in the page'); $loop = 105991;
$here = 5; ok($c::render($old) === $old && $c::page_title($c::OLD_TITLE) === $c::OLD_TITLE, 'other page');
ok(substr_count(file_get_contents(__DIR__ . '/../na-ryby-git-publisher.php'), "/carp-depth-article-105991-v1.php'") === 1, 'loaded once');
echo "PASS carp depth article\n";
