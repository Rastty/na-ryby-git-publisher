<?php
define('ABSPATH', __DIR__);
$id = 48584; $loop = 48584; $single = true; $slug = 'nejlepsi-rybarska-kresla-s-nosnosti-200-kg-porovnani-a-recenze';
$hooks = array();
function add_action($h, $cb) { global $hooks; $hooks[$h] = $cb; }
function add_filter($h, $cb) { global $hooks; $hooks[$h] = $cb; }
function is_admin() { return false; }
function is_feed() { return false; }
function is_preview() { return false; }
function is_singular() { global $single; return $single; }
function in_the_loop() { return true; }
function is_main_query() { return true; }
function home_url($p = '') { return 'https://na-ryby.eu' . $p; }
function get_queried_object_id() { global $id; return $id; }
function get_the_ID() { global $loop; return $loop; }
function get_post_field() { global $slug; return $slug; }
require __DIR__ . '/../gear-in-stock-picks-v1.php';
function must($ok, $name) { if (!$ok) { echo "FAIL $name\n"; exit(1); } echo "PASS $name\n"; }
$c = 'NRY_Gear_In_Stock_Picks_V1'; $html = '<p>První.</p><p>Druhý.</p>';
$out = $c::render($html);
must(strpos($out, '<p>První.</p><section') === 0 && strpos($out, '</section><p>Druhý.</p>') !== false, 'after the first paragraph');
must($c::render($out) === $out, 'only once');
must($c::insert('bez odstavce', 48584) === 'bez odstavce', 'no paragraph, no change');
$slug = 'jiny'; must($c::render($html) === $html, 'other address, no change'); $slug = $c::sets()[48584]['slug'];
$loop = 5; must($c::render($html) === $html, 'other post in the page'); $loop = 48584;
$single = false; must($c::render($html) === $html, 'not an article'); $single = true;
foreach ($c::sets() as $post => $set) {
    $panel = $c::panel($set);
    preg_match_all('~href="https://www\.tkqlhce\.com/click-8287231-(12347575|12923227)\?url=([^"]+)" rel="sponsored nofollow noopener"~', $panel, $m, PREG_SET_ORDER);
    must(count($m) === 3 && substr_count($panel, '<a ') === 3, "$post three own links");
    foreach ($m as $x) { must((strpos(rawurldecode($x[2]), 'https://www.parys.cz/') === 0) === ($x[1] === '12923227'), "$post ad matches the shop"); }
    must(!preg_match('~\d\s*(?:Kč|CZK)~u', $panel), "$post no price");
}
foreach (array(38064, 42671, 44102) as $frozen) { must($c::insert($html, $frozen) === $html, "$frozen untouched"); }
must(substr_count(file_get_contents(__DIR__ . '/../na-ryby-git-publisher.php'), "/gear-in-stock-picks-v1.php'") === 1, 'loaded once');
$hooks['wp'](); must(isset($hooks['the_content']), 'registered on an article');
