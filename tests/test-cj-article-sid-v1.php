<?php
// Offline contract: no WordPress, network or merchant requests.
define('ABSPATH', __DIR__);
$GLOBALS['env'] = array('admin'=>false,'feed'=>false,'preview'=>false,'single'=>true,
    'home'=>'https://na-ryby.eu/','queried'=>119746,'loop'=>119746);
$GLOBALS['hooks'] = array();
function add_action($n,$c,$p=10){$GLOBALS['hooks'][$n]=array($c,$p);}
function add_filter($n,$c,$p=10){$GLOBALS['hooks'][$n]=array($c,$p);}
function is_admin(){return $GLOBALS['env']['admin'];}
function is_feed(){return $GLOBALS['env']['feed'];}
function is_preview(){return $GLOBALS['env']['preview'];}
function is_singular($t){return $t==='post' && $GLOBALS['env']['single'];}
function home_url($p='/'){return $GLOBALS['env']['home'];}
function get_queried_object_id(){return $GLOBALS['env']['queried'];}
function get_the_ID(){return $GLOBALS['env']['loop'];}
function must($ok,$label){if(!$ok)throw new RuntimeException($label);echo "PASS $label\n";}
require __DIR__.'/../cj-article-sid-v1.php';

must($GLOBALS['hooks']['wp'][1]===PHP_INT_MAX && !isset($GLOBALS['hooks']['the_content']),'late registration only');
NRY_CJ_Article_SID_V1::register();
must($GLOBALS['hooks']['the_content'][1]===PHP_INT_MAX,'filter runs after other modules');
foreach(array('admin'=>true,'feed'=>true,'preview'=>true,'single'=>false,'home'=>'https://example.test/') as $key=>$value){
    $saved=$GLOBALS['env'];unset($GLOBALS['hooks']['the_content']);$GLOBALS['env'][$key]=$value;
    NRY_CJ_Article_SID_V1::register();
    must(!isset($GLOBALS['hooks']['the_content']),"not registered: $key");
    $GLOBALS['env']=$saved;
}

$tag=function($html,$id=119746){return NRY_CJ_Article_SID_V1::tag($html,$id);};
$base='https://www.tkqlhce.com/click-8287231-12347575';
$target='url=https%3A%2F%2Fwww.chytapust.cz%2FPruty%2FZeck';
$link='<p>Text <a class="b" rel="nofollow sponsored" href="'.$base.'?'.$target.'">Zeck</a></p>';
$want='<p>Text <a class="b" rel="nofollow sponsored" href="'.$base.'?sid=nr-119746&amp;'.$target.'">Zeck</a></p>';
must($tag($link)===$want,'only the SID is added');
must($tag($want)===$want,'second pass changes nothing');
must(NRY_CJ_Article_SID_V1::render($link)===$want,'main article rendered');
$GLOBALS['env']['loop']=5;
must(NRY_CJ_Article_SID_V1::render($link)===$link,'other posts in the page untouched');
$GLOBALS['env']['loop']=119746;
must($tag("<a href='$base'>x</a>")==="<a href='$base?sid=nr-119746'>x</a>",'single quotes, no query');
must($tag('<a title="a > b" href="'.$base.'">x</a>')==='<a title="a > b" href="'.$base.'?sid=nr-119746">x</a>','quoted bracket in attribute');
must(substr_count($tag($link.$link),'sid=nr-119746')===2,'every link tagged');
foreach(array(
    'existing SID'=>'<a href="'.$base.'?sid=web_gifts_a&amp;'.$target.'">x</a>',
    'existing SID last'=>'<a href="'.$base.'?'.$target.'&#038;SID=abc">x</a>',
    'other property'=>'<a href="https://www.tkqlhce.com/click-100927011-12347575?'.$target.'">x</a>',
    'other host'=>'<a href="https://example.com/click-8287231-12347575">x</a>',
    'lookalike host'=>'<a href="https://www.tkqlhce.com.example.com/click-8287231-12347575">x</a>',
    'other path suffix'=>'<a href="'.$base.'-123456789">x</a>',
    'data attribute'=>'<a data-href="'.$base.'">x</a>',
    'plain text'=>'<code>'.$base.'?'.$target.'</code>',
    'script text'=>'<script>const u="'.$base.'?'.$target.'";</script>',
    'direct merchant'=>'<a href="https://www.chytapust.cz/Pruty">x</a>',
) as $label=>$html)must($tag($html)===$html,"untouched: $label");
foreach(NRY_CJ_Article_SID_V1::EXCLUDED as $id)must($tag($link,$id)===$link,"excluded post $id");
must($tag(null)===null,'non-string passes through');
$big=str_repeat('<p>Dlouhý článek o rybaření.</p>',20000).str_repeat($link,60);
$start=microtime(true);$out=$tag($big);
must(substr_count($out,'sid=nr-')===60 && microtime(true)-$start<1,'large article is fast');
must(substr_count(file_get_contents(__DIR__.'/../na-ryby-git-publisher.php'),"/cj-article-sid-v1.php'")===1,'loaded once');
