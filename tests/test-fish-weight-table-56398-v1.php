<?php
define('ABSPATH', 'x');
$GLOBALS['here'] = 56398;
function add_filter() {}
function is_single($id) { return $GLOBALS['here'] === $id; }
function get_queried_object_id() { return $GLOBALS['here']; }
function is_admin() { return false; }
function is_preview() { return false; }
function in_the_loop() { return true; }
function is_main_query() { return true; }
require __DIR__ . '/../fish-weight-table-56398-v1.php';
$c = 'NRY_Fish_Weight_Table_56398_V1';
function ok($value, $name) { if (!$value) { fwrite(STDERR, "FAIL $name\n"); exit(1); } }

// Independent hand check of the published relations.
foreach (array(array('Kapr', 60, '3,1 kg'), array('Kapr', 80, '7,3 kg'), array('Sumec', 100, '6,0 kg'), array('Sumec', 200, '48 kg'),
    array('Štika', 80, '3,2 kg'), array('Candát', 80, '5,1 kg'), array('Okoun', 30, '360 g'), array('Hrouzek', 10, '10 g')) as $w) {
    ok($c::weight($w[0], $w[1]) === $w[2], "weight $w[0] $w[1] " . $c::weight($w[0], $w[1]));
}
$old = '<h1>N</h1><p><strong>Rychlá odpověď:</strong> Tady nejde o přesnou vědu, ale.</p><p>Zůstává $1 \\1</p><h2>Orientační tabulka: délka a váha ryb</h2><p>Úvod</p>'
    . "<figure class=\"wp-block-table\"><table><tr><td>Sumec</td>\n<td>100 cm</td>\n<td>20 kg</td></tr></table></figure><p>„kapr kolem 60 cm, odhad 3,5 až 4,5 kg“</p>";
$new = $c::render($old);
ok(substr_count($new, $c::MARKER) === 1 && strpos($new, '20 kg</td>') === false && strpos($new, 'Zůstává $1 \\1') !== false, 'replaced');
ok(substr_count($new, '<h3>') === 13 && substr_count($new, '<table') === 13 && substr_count($new, 'id="vaha-podle-delky"') === 1, 'tables');
ok(substr_count($new, '<div') === substr_count($new, '</div>'), 'balanced');
ok($c::render($new) === $new, 'only once');
$corrected = str_replace('20 kg', '6 kg', $old);
ok($c::render($corrected) === $corrected, 'corrected table is left alone');
$partial = str_replace('odhad 3,5', 'odhad 3', $old);
ok($c::render($partial) === $partial, 'all or nothing');
ok($c::title($c::OLD_TITLE) === $c::TITLE && $c::title('Jiný') === 'Jiný', 'title');
ok($c::description('') === $c::DESCRIPTION && $c::description('Jiný') === 'Jiný', 'description');
ok($c::og_description($c::OLD_TITLE . ' Rychlá odpověď: x') === $c::DESCRIPTION && $c::og_description('Jiný') === 'Jiný', 'og');
ok(mb_strlen($c::TITLE) <= 60 && mb_strlen($c::DESCRIPTION) <= 155, 'lengths');
$GLOBALS['here'] = 1;
ok($c::render($old) === $old && $c::title($c::OLD_TITLE) === $c::OLD_TITLE && $c::description('') === '', 'other posts');
echo "PASS fish weight table\n";
