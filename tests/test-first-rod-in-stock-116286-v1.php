<?php
define('ABSPATH', 'x');
$here = 116286; $loop = 116286; $single = true; $admin = false;
function add_filter() {}
function is_singular() { return $GLOBALS['single']; }
function get_queried_object_id() { return $GLOBALS['here']; }
function get_the_ID() { return $GLOBALS['loop']; }
function is_admin() { return $GLOBALS['admin']; }
function is_feed() { return false; }
function is_preview() { return false; }
function in_the_loop() { return true; }
function is_main_query() { return true; }
require __DIR__ . '/../first-rod-in-stock-116286-v1.php';
function ok($value, $name) { if (!$value) { fwrite(STDERR, "FAIL $name\n"); exit(1); } }
$c = 'NRY_First_Rod_In_Stock_116286_V1';
$shop = 'https://www.jdoqocy.com/click-8287231-12347575?url=https%3A%2F%2Fwww.chytapust.cz%2F';
$card = function ($name, $path) use ($shop) { return "<div style=\"border:1px solid #d9e3ea; padding:18px;\">\n<h3>$name</h3>\n<p><a href=\"$shop$path\">Zobrazit " . ($path === 'Teleskopicke-pruty-Shimano%2F' ? 'Shimano teleskopy' : 'prut') . " →</a></div>\n"; };
$old = '<p>Zůstává $1 \\1</p><p>Na Chyť a pusť jsou pro začátečníky zajímavé <strong>Mivardi Active TeleCarp II</strong> a <strong>Mikado Sasori Tele Ground</strong>.</p>' . "\n<div class=\"grid\">\n"
    . $card('Shimano Sienna', 'Teleskopicke-pruty-Shimano%2F') . $card('Mivardi Active TeleCarp II', 'a') . $card('Mikado Sasori Tele Ground', 'b') . "</div>\n<p>Konec</p>";
$new = $c::render($old);
ok(!preg_match('~Mivardi|Mikado|Shimano%2F"~', $new), 'unavailable rods gone');
ok(substr_count($new, $c::MARKER) === 1 && strpos($new, 'Zůstává $1 \\1') !== false && strpos($new, '<p>Konec</p>') !== false, 'rest kept');
foreach (array($c::SIENNA, $c::ZEBCO, $c::LYCAN) as $url) { ok(substr_count($new, 'href="' . $c::LINK . rawurlencode($url) . '"') === 1, "link $url"); }
ok(substr_count($new, '<div') === substr_count($new, '</div>') && substr_count($new, '<div style="border:1px') === 3, 'three balanced cards');
ok(!preg_match('~\d\s*Kč~u', $new), 'no price');
ok($c::render($new) === $new, 'only once');
foreach (array('Mivardi Active', 'Mikado Sasori', 'Teleskopicke-pruty-Shimano', 'Zobrazit Shimano') as $part) {
    $edited = str_replace($part, 'Jiný', $old); ok($c::render($edited) === $edited, "all or nothing: $part");
}
$t = $c::titles();
ok($c::post_title($t[116286][0], 116286) === $t[116286][1] && $c::post_title('Jiný', 116286) === 'Jiný' && $c::post_title($t[116286][0], 5) === $t[116286][0], 'post title');
ok($c::page_title($t[116286][0]) === $t[116286][1], 'page title');
foreach ($t as $pair) { ok(mb_strlen($pair[1]) <= 60 && strpos($pair[1], '20') === false, 'title length and no year'); }
$admin = true; ok($c::post_title($t[116286][0], 116286) === $t[116286][0] && $c::render($old) === $old, 'editor sees the stored text'); $admin = false;
$here = $loop = 118340;
$reel = '<h2>Shimano Ultegra vs. Daiwa Emblem: který kaprový naviják vyhraje souboj roku 2026?</h2><p>A</p><h2>Verdikt: který vyhraje v roce 2026</h2>';
ok($c::render($reel) === '<h2>Shimano Ultegra, nebo Daiwa Emblem?</h2><p>A</p><h2>Verdikt: který si vybrat</h2>', 'reel headings');
ok($c::render($old) === $old, 'rods only in their article');
$loop = 5; ok($c::render($reel) === $reel, 'other post in the page');
$here = $loop = 5; ok($c::render($reel) === $reel && $c::page_title($t[118340][0]) === $t[118340][0], 'other article');
$single = false; ok($c::page_title($t[118340][0]) === $t[118340][0], 'not an article');
ok(substr_count(file_get_contents(__DIR__ . '/../na-ryby-git-publisher.php'), "/first-rod-in-stock-116286-v1.php'") === 1, 'loaded once');
echo "PASS first rod in stock\n";
