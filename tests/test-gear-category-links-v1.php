<?php
define('ABSPATH', __DIR__);
$id = 10; $loop = 10; $single = true; $slug = 'orientacni-tabulka-pro-delky-a-vahy-ryb';
$hooks = array();
function add_action($h, $cb) { global $hooks; $hooks[$h] = $cb; }
function add_filter($h, $cb, $p) { global $hooks; $hooks[$h] = $p; }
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
require __DIR__ . '/../gear-category-links-v1.php';
function must($ok, $name) { if (!$ok) { echo "FAIL $name\n"; exit(1); } echo "PASS $name\n"; }
$topic = ''; function has_category($c) { global $topic; return $c === $topic; }
$c = 'NRY_Gear_Category_Links_V1'; $html = '<p>A</p><h2>B</h2><p>C</p><h2>D</h2>';
$out = $c::render($html);
must(strpos($out, '<p>A</p><h2>B</h2><p>C</p><section') === 0 && substr($out, -20) === '</section><h2>D</h2>', 'in front of the second heading');
must($c::render($out) === $out, 'only once');
must(strpos($c::insert('<p>A</p>', $c::sets()[$slug]), '<p>A</p><section') === 0, 'at the end without headings');
$own = $html . '<a href="https://www.tkqlhce.com/click-8287231-12347575?url=x">x</a>'; must($c::render($own) === $own, 'an article with our link stays');
$slug = 'jiny'; must($c::render($html) === $html, 'other address');
foreach ($c::topics() as $topic => $set) { must(substr_count($c::render($html), '/click-8287231-') === count($set[2]), "topic $topic"); }
$slug = 'recept-na-kapra'; must($c::render($html) === $html, 'recipe in a gear topic'); $slug = 'jiny';
$topic = 'rybi-recepty'; must($c::render($html) === $html, 'recipe topic'); $topic = '';
$stay = $html . '<a href="https://go.dognet.com/?x">x</a>'; $topic = 'pruty'; must($c::render($stay) === $stay, 'another partner link stays alone'); $topic = ''; $slug = 'orientacni-tabulka-pro-delky-a-vahy-ryb';
$loop = 5; must($c::render($html) === $html, 'other post in the page');
foreach (array(38064, 42671, 44102) as $id) { $loop = $id; must($c::render($html) === $html, "$id untouched"); }
$single = false; must($c::render($html) === $html, 'not an article'); $single = true;
foreach ($c::sets() + $c::topics() as $name => $set) {
    $panel = $c::panel($set);
    must(preg_match_all('~href="https://www\.tkqlhce\.com/click-8287231-12923227\?url=https%3A%2F%2Fwww\.parys\.cz%2F[a-z0-9-]+%2F" rel="sponsored nofollow noopener"~', $panel) === count($set[2])
        && substr_count($panel, '<a ') === count($set[2]) && !preg_match('~\d\s*(?:Kč|CZK)~u', $panel), "$name own links, no price");
}
must(substr_count(file_get_contents(__DIR__ . '/../na-ryby-git-publisher.php'), "/gear-category-links-v1.php'") === 1, 'loaded once');
$hooks['wp'](); must($hooks['the_content'] === PHP_INT_MAX - 1, 'registered before the SID module');
