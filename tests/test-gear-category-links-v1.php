<?php
define('ABSPATH', __DIR__);
$id = 56398; $loop = 56398; $single = true; $slug = 'orientacni-tabulka-pro-delky-a-vahy-ryb';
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
function get_post_field($name = '', $id = 0, $context = '') { global $slug; return $name === 'post_content' ? 'wrong source' : $slug; }
function get_post_status() { return 'publish'; }
require __DIR__ . '/../gear-category-links-v1.php';
function must($ok, $name) { if (!$ok) { echo "FAIL $name\n"; exit(1); } echo "PASS $name\n"; }
$c = 'NRY_Gear_Category_Links_V1'; $html = '<p>A</p><h2>B</h2><p>C</p><h2>D</h2>';
$out = $c::render($html);
must(strpos($out, '<p>A</p><h2>B</h2><p>C</p><section') === 0 && substr($out, -20) === '</section><h2>D</h2>', 'in front of the second heading');
must($c::render($out) === $out, 'only once');
must(strpos($c::insert('<p>A</p>', $c::pick(56398)), '<p>A</p><section') === 0, 'at the end without headings');
must(strpos($c::insert('<h2>A</h2><div style="x"> <p><h2>B</h2></p></div>', $c::pick(56398)), '<h2>A</h2><section') === 0, 'in front of the frame of the heading');
foreach (array('https://www.tkqlhce.com/click-8287231-12347575?url=x', 'https://go.dognet.com/?x', 'https://ehub.cz/x') as $partner) {
    $own = $html . '<a href="' . $partner . '">x</a>'; must($c::render($own) === $own, "stays with $partner");
}
$loop = 5; must($c::render($html) === $html, 'other post in the page');
$id = 5; must($c::render($html) === $html, 'article that is not listed');
$id = $loop = 56398; $single = false; must($c::render($html) === $html, 'not an article'); $single = true;
$ids = array();
$modules = ''; foreach (glob(__DIR__ . '/../*.php') as $file) { if (!in_array(basename($file), array('gear-category-links-v1.php', 'fish-weight-table-56398-v1.php'), true)) { $modules .= str_replace('fish-weight-table-56398-v1.php', '', file_get_contents($file)); } }
foreach ($c::sets() as $set) {
    $panel = $c::panel($set); $ids = array_merge($ids, $set[3]);
    must(preg_match_all('~href="https://www\.tkqlhce\.com/click-8287231-12923227\?url=https%3A%2F%2Fwww\.parys\.cz%2F[a-z0-9-]+%2F" rel="sponsored nofollow noopener"~', $panel) === count($set[2])
        && substr_count($panel, '<a ') === count($set[2]) && !preg_match('~\d\s*(?:Kč|CZK)~u', $panel), "{$set[0]}: own links, no price");
}
must(count($ids) === count(array_unique($ids)) && !array_intersect($ids, array(38064, 42671, 44102)), 'every article once, frozen ones never');
foreach ($ids as $post) { if (preg_match("~(?<!\d)$post(?!\d)~", $modules)) { must(false, "$post belongs to another module"); } }
// The one reviewed overlap: post 56398 gets both the corrected table (earlier filter) and the shop box.
require __DIR__ . '/../fish-weight-table-56398-v1.php';
$w = 'NRY_Fish_Weight_Table_56398_V1';
$article = '<p><strong>Rychlá odpověď:</strong> Tady nejde o přesnou vědu.</p><h2>A</h2><h2>B</h2><p>odhad 3,5 až 4,5 kg</p><h2>Orientační tabulka: délka a váha ryb</h2>'
    . '<figure class="wp-block-table"><table><tr><td>Sumec</td><td>100 cm</td><td>20 kg</td></tr></table></figure>';
$both = $c::insert($w::apply($article), $c::pick(56398));
must(substr_count($both, $c::MARKER) === 1 && substr_count($both, $w::MARKER) === 1
    && strpos($both, $c::MARKER) < strpos($both, '<h2>B</h2>') && strpos($both, '20 kg</td>') === false, 'box and corrected weight table together');
must(substr_count(file_get_contents(__DIR__ . '/../na-ryby-git-publisher.php'), "/gear-category-links-v1.php'") === 1, 'loaded once');
$hooks['wp'](); must($hooks['the_content'] === PHP_INT_MAX - 1, 'registered before the SID module');

$size = '<p>Intro</p>' . $c::SIZE_ANCHOR . '<h2>A</h2><p>Content</p><h2>B</h2>';
$note = $c::size_note($size, $c::SIZE_SOURCE_SHA);
must(substr_count($note, $c::SIZE_MARKER) === 1 && str_replace($c::SIZE_INSERT, '', $note) === $size, 'size exact insert reversible');
must($c::size_note($note, $c::SIZE_SOURCE_SHA) === $note, 'size idempotent');
must($c::size_note($size, str_repeat('0',64)) === $size, 'size source drift fails closed');
must($c::size_note($size . $c::SIZE_ANCHOR, $c::SIZE_SOURCE_SHA) === $size . $c::SIZE_ANCHOR, 'size ambiguous anchor fails closed');
must(substr_count($c::SIZE_INSERT, '<a href="https://na-ryby.eu/') === 2 && substr_count($c::SIZE_INSERT, '<a ') === 2, 'size only two own links');
$full = $c::insert($note, $c::pick($c::SIZE_POST));
must(substr_count($full, $c::SIZE_MARKER) === 1 && substr_count($full, $c::MARKER) === 1, 'same-module category and model note together');
must(str_replace($c::SIZE_INSERT, '', $full) === $c::insert($size, $c::pick($c::SIZE_POST)), 'existing category and body unchanged');
$id = $loop = $c::SIZE_POST; $slug = $c::SIZE_SLUG;
must($c::render($size) === $c::insert($size, $c::pick($id)), 'render drift leaves original category behavior');

$maint = '<h2>A</h2><p>Intro</p>' . $c::MAINT_ANCHOR . '</div><h2>B</h2>';
$mnote = $c::maint_note($maint, $c::MAINT_SOURCE_SHA);
must(substr_count($mnote, $c::MAINT_MARKER) === 1 && str_replace($c::MAINT_INSERT, '', $mnote) === $maint, 'maintenance exact reversible insert');
must($c::maint_note($mnote, $c::MAINT_SOURCE_SHA) === $mnote, 'maintenance idempotent');
must($c::maint_note($maint, str_repeat('0',64)) === $maint, 'maintenance source drift fails closed');
must($c::maint_note($maint . $c::MAINT_ANCHOR, $c::MAINT_SOURCE_SHA) === $maint . $c::MAINT_ANCHOR, 'maintenance ambiguous anchor fails closed');
$mall = $c::insert($mnote, $c::pick($c::MAINT_POST));
must(substr_count($mall, $c::MAINT_MARKER) === 1 && substr_count($mall, $c::MARKER) === 1 && strpos($mall, 'Partnerské odkazy:') < strpos($mall, $c::LINK), 'maintenance disclosure before same approved category CTA');
must(str_replace($c::MAINT_INSERT, '', $mall) === $c::insert($maint, $c::pick($c::MAINT_POST)), 'maintenance exact original body preserved');
$id = $loop = $c::MAINT_POST; $slug = $c::MAINT_SLUG;
must($c::render($maint) === $maint, 'maintenance entire new placement guarded on actual source drift');

$dp = $c::drag_pairs(); $drag = '<h2>A</h2>' . implode("\n",array_column($dp,0)) . '<h2>B</h2>';
$fix = $c::drag_fix($drag,$c::DRAG_SHA);
must(substr_count($fix,$c::DRAG_MARKER)===1,'drag source-bound correction');
$restore = $fix;
foreach (array_reverse($dp) as $pair) { must(strpos($fix,$pair[0])===false,'old fragment gone'); $restore=str_replace($pair[1],$pair[0],$restore); }
must($restore===$drag,'drag exact reversible correction');
must($c::drag_fix($fix,$c::DRAG_SHA)===$fix,'drag idempotent');
must($c::drag_fix($drag,str_repeat('0',64))===$drag,'drag hash drift fails closed');
must($c::drag_fix($drag.$dp[0][0],$c::DRAG_SHA)===$drag.$dp[0][0],'drag ambiguous anchor fails closed');
$dfull=$c::insert($fix,$c::pick($c::DRAG_POST));
must(substr_count($dfull,$c::MARKER)===1 && strpos($dfull,'Partnerské odkazy:')<strpos($dfull,$c::LINK),'drag original category pattern and earlier disclosure');
$id=$loop=$c::DRAG_POST; $slug=$c::DRAG_SLUG;
must($c::render($drag)===$drag,'drag entire new placement stops on source drift');

$sp=$c::sonar_pairs(); $sonar='<h2>A</h2>'.implode("\n",array_column($sp,0)).'<h2>B</h2>';
$sfix=$c::sonar_fix($sonar,$c::SONAR_SHA);
must(substr_count($sfix,$c::SONAR_MARKER)===1,'sonar unique source-bound correction');
$srestore=$sfix;
foreach (array_reverse($sp) as $pair) { must(substr_count($srestore,$pair[1])===1 && strpos($sfix,$pair[0])===false,'sonar exact old fragment replaced'); $srestore=str_replace($pair[1],$pair[0],$srestore); }
must($srestore===$sonar,'sonar exact reversible correction');
must($c::sonar_fix($sfix,$c::SONAR_SHA)===$sfix,'sonar idempotent');
must($c::sonar_fix($sonar,str_repeat('0',64))===$sonar,'sonar wrong hash unchanged');
must($c::sonar_fix($sonar.$sp[0][0],$c::SONAR_SHA)===$sonar.$sp[0][0],'sonar ambiguous source unchanged');
must(substr_count($sfix,'<a href="https://na-ryby.eu/')===2 && substr_count($sfix,'<a ')===5 && strpos($sfix,'/click-')===false,'sonar two internal paths and three primary sources only');
must($c::pick($c::SONAR_POST)===null,'sonar no new category or affiliate placement');
$id=$loop=$c::SONAR_POST; $slug=$c::SONAR_SLUG;
must($c::render($sonar)===$sonar,'sonar wrong source fails closed');
