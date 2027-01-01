<?php
define('ABSPATH', 'x');
$here = 5; $loop = 5; $single = true; $admin = false;
function is_singular() { return $GLOBALS['single']; }
function get_queried_object_id() { return $GLOBALS['here']; }
function get_the_ID() { return $GLOBALS['loop']; }
function is_admin() { return $GLOBALS['admin']; }
function is_feed() { return false; }
function is_preview() { return false; }
function in_the_loop() { return true; }
function is_main_query() { return true; }
function home_url() { return 'https://na-ryby.eu/'; }
require __DIR__ . '/../unavailable-product-notes-v1.php';
require __DIR__ . '/../cj-article-sid-v1.php';
function ok($value, $name) { if (!$value) { fwrite(STDERR, "FAIL $name\n"); exit(1); } }
$c = 'NRY_Unavailable_Product_Notes_V1';
$gone = 'https://www.chytapust.cz/Nahazovaci-echoloty-4723/Deeper-Nahazovaci-sonar-Fishfinder-CHIRP-2';
$cj = 'https://www.jdoqocy.com/click-8287231-12347575?sid=x&amp;url=' . rawurlencode($gone);
$count = function ($html) use ($c) { return substr_count($html, $c::MARKER); };
foreach (array($gone, $gone . '?utm_source=a', $cj) as $href) {
    $old = '<p>Před $1 \\1 <a class="b" href="' . $href . '" rel="nofollow">Deeper</a> po.</p>'; $new = $c::render($old);
    ok($count($new) === 1 && strpos($new, 'Nahazovaci-echoloty-4723%2F"') !== false, "note $href");
    ok(preg_replace('~<small.*?</small>~s', '', $new) === $old, "rest kept $href");
    ok($c::render($new) === $new, 'only once');
}
$link = '<a href="' . $gone . '">Deeper</a>';
ok($count($c::render("<p>$link a $link</p>")) === 1, 'one note per product');
$mix = $c::render('<a href="' . $gone . '"><img src="x"></a><h3><strong>' . $link . "</strong></h3><p>$link</p>");
ok($count($mix) === 1 && substr($mix, -12) === '</small></p>', 'text link before a picture, not in a heading');
$picture = '<p><a href="' . $gone . '"><img src="x"></a>';
ok($count($c::render($picture . '</p>' . $picture . '</p>')) === 1 && strpos($c::render($picture), $picture . '<small') === 0, 'picture button alone');
foreach (array('https://www.chytapust.cz/Nahazovaci-echoloty-4723/', $gone . '-3', 'https://example.com/?u=' . $gone, 'https://www.parys.cz/x') as $href) {
    $old = "<a href=\"$href\">chytapust.cz</a>"; ok($c::render($old) === $old, "other link $href");
}
ok(!preg_match('~\d\s*Kč~u', $c::render($link)), 'no price');
$sid = NRY_CJ_Article_SID_V1::tag(NRY_CJ_Article_SID_V1::track($c::render($link), 5), 5);
ok(substr_count($sid, 'sid=nr-5') === 2, 'both links carry the SID');
foreach ($c::EXCLUDED as $id) { $here = $loop = $id; ok($c::render($link) === $link, "excluded $id"); }
$here = 5; $loop = 6; ok($c::render($link) === $link, 'other post'); $loop = 5;
$admin = true; ok($c::render($link) === $link, 'editor'); $admin = false;
$single = false; ok($c::render($link) === $link, 'list');
$n = 0; foreach ($c::GONE as $category => $products) { foreach (explode(' ', $products) as $p) { $n++; ok(preg_match('~^[\w.-]+$~', $category . $p), "path $p"); } }
ok($n === 178, 'whole list');
$bed = 'https://www.chytapust.cz/Lehatka-232/Fox-Lehatko-Duralite-Bed';
foreach (array($bed . '?x=1', 'https://www.anrdoezrs.net/click-8287231-12347575?url=' . rawurlencode($bed . '?x=1')) as $href) {
    $old = '<p><a class="b" href="' . $href . '">Zjistit cenu</a></p>';
    ok($c::apply($old, 118619) === str_replace('Duralite-Bed', 'Duralite-Bed-116609', $old), 'new address in the guide, no note');
    ok($count($c::apply($old, 5)) === 1, 'old bed in its review keeps the note');
}
foreach ($c::SAME as $from => $to) {
    $old = '<a href="https://www.chytapust.cz/' . $from . '">x</a><p>www.chytapust.cz/' . $from . '</p>'; $new = $c::apply($old, 5);
    ok($new === '<a href="https://www.chytapust.cz/' . $to . '">x</a><p>www.chytapust.cz/' . $from . '</p>' && $c::apply($new, 5) === $new, "same goods $from");
}
echo "PASS\n";
