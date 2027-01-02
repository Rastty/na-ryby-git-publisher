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
function get_post_field($name = '', $id = 0, $context = '') { global $slug; return $name === 'post_content' ? 'wrong source' : $slug; }
function get_post_status() { return 'publish'; }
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
    must(count($m) === 3, "$post three own affiliate links");
    must(substr_count($panel, '<a ') === ($post === 47222 ? 4 : 3), "$post exact total link count");
    must(substr_count($panel, $c::NET_VIDEO_MARKER) === ($post === 47222 ? 1 : 0), "$post exact video marker");
    must(substr_count($panel, 'href="' . $c::NET_VIDEO . '"') === ($post === 47222 ? 1 : 0), "$post exact video destination");
    if ($post === 47222) {
        must(strpos($panel, 'celková délka 190 cm (nejde o délku samotné rukojeti)') !== false, 'Delphin measurement correctly labelled');
    }
    foreach ($m as $x) { must((strpos(rawurldecode($x[2]), 'https://www.parys.cz/') === 0) === ($x[1] === '12923227'), "$post ad matches the shop"); }
    must(!preg_match('~\d\s*(?:Kč|CZK)~u', $panel), "$post no price");
}
$id = 47222; $loop = 47222; $slug = $c::sets()[47222]['slug'];
$net = $c::render($html);
must(substr_count($net, $c::NET_VIDEO_MARKER) === 1 && $c::render($net) === $net, 'landing-net video appears once');
must(preg_replace('~<section data-nry-gear-picks="v1".*?</section>~s', '', $net) === $html, 'landing-net source body unchanged');
$slug = 'jiny'; must($c::render($html) === $html, 'landing-net wrong slug untouched');
$slug = $c::sets()[47222]['slug'];
foreach (array(38064, 42671, 44102) as $frozen) { must($c::insert($html, $frozen) === $html, "$frozen untouched"); }
must(substr_count(file_get_contents(__DIR__ . '/../na-ryby-git-publisher.php'), "/gear-in-stock-picks-v1.php'") === 1, 'loaded once');
$hooks['wp'](); must(isset($hooks['the_content']), 'registered on an article');

$budget = '<p>Intro</p>' . $c::BUDGET_ANCHOR . '<a href="https://example.test/existing">Existing</a>';
$note = $c::budget_note($budget, $c::BUDGET_SOURCE_SHA);
must(substr_count($note, $c::BUDGET_MARKER) === 1, 'budget exact unique insert');
must(str_replace($c::BUDGET_INSERT, '', $note) === $budget, 'budget original body and all links preserved');
must($c::budget_note($note, $c::BUDGET_SOURCE_SHA) === $note, 'budget idempotence');
must($c::budget_note($budget, str_repeat('0',64)) === $budget, 'budget source drift fails closed');
must($c::budget_note($budget . $c::BUDGET_ANCHOR, $c::BUDGET_SOURCE_SHA) === $budget . $c::BUDGET_ANCHOR, 'budget ambiguous anchor fails closed');
must($c::budget_note('no anchor', $c::BUDGET_SOURCE_SHA) === 'no anchor', 'budget missing anchor fails closed');
$id = $loop = $c::BUDGET_POST; $slug = $c::BUDGET_SLUG;
must($c::render($budget) === $budget, 'budget render source drift fails closed');

foreach (array(array($c::REEL_POST, $c::REEL_SLUG, 'reel_note', $c::REEL_SOURCE_SHA, $c::REEL_ANCHOR, $c::REEL_INSERT, $c::REEL_MARKER),
    array($c::CAPACITY_POST, $c::CAPACITY_SLUG, 'capacity_note', $c::CAPACITY_SOURCE_SHA, $c::CAPACITY_ANCHOR, $c::CAPACITY_INSERT, $c::CAPACITY_MARKER),
    array($c::SIZE_POST, $c::SIZE_SLUG, 'size_note', $c::SIZE_SOURCE_SHA, $c::SIZE_ANCHOR, $c::SIZE_INSERT, $c::SIZE_MARKER)) as $row) {
    list($id, $slug, $fn, $hash, $anchor, $insert, $marker) = $row; $loop = $id;
    $original = '<p>Intro</p>' . $anchor . '<a href="https://example.test/old">old</a>';
    $new = call_user_func(array($c, $fn), $original, $hash);
    must(substr_count($new, $marker) === 1 && str_replace($insert, '', $new) === $original, "$id exact note and reversible body");
    must(call_user_func(array($c, $fn), $new, $hash) === $new, "$id idempotent");
    must(call_user_func(array($c, $fn), $original, str_repeat('0',64)) === $original, "$id wrong source");
    must(call_user_func(array($c, $fn), $original . $anchor, $hash) === $original . $anchor, "$id ambiguous anchor");
    must($c::render($original) === $original, "$id source drift fails closed in WP render");
}
must(substr_count($c::REEL_INSERT,'href="https://www.tkqlhce.com/click-8287231-12923227?sid=nr-118340&amp;url=https%3A%2F%2Fwww.parys.cz%2Fdaiwa-navijak-23-emblem-45-scw-qd-p190028%2F"') === 1, 'reel exact approved own Parys CTA');
must(substr_count($c::REEL_INSERT, 'rel="sponsored nofollow noopener noreferrer"') === 1, 'reel sponsored CTA');
must(strpos($c::REEL_INSERT, 'Partnerský odkaz') < strpos($c::REEL_INSERT,'href='), 'reel disclosure before affiliate');
must(strpos($c::CAPACITY_INSERT,'click-') === false, 'capacity no new affiliate destination');

must(substr_count($c::SIZE_INSERT, '<a href="https://na-ryby.eu/') === 2, 'size exactly two own internal links');
must(substr_count($c::SIZE_INSERT,'<a ') === 2 && strpos($c::SIZE_INSERT,'click-') === false, 'size no new affiliate or external links');
