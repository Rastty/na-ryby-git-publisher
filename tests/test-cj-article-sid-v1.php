<?php
// Offline contract: no WordPress, network or merchant requests.
define('ABSPATH', __DIR__);
$GLOBALS['env'] = array('admin'=>false,'feed'=>false,'preview'=>false,'single'=>'post',
    'home'=>'https://na-ryby.eu/','queried'=>119746,'loop'=>119746);
$GLOBALS['hooks'] = array();
function add_action($n,$c,$p=10){$GLOBALS['hooks'][$n]=array($c,$p);}
function add_filter($n,$c,$p=10){$GLOBALS['hooks'][$n]=array($c,$p);}
function is_admin(){return $GLOBALS['env']['admin'];}
function is_feed(){return $GLOBALS['env']['feed'];}
function is_preview(){return $GLOBALS['env']['preview'];}
function is_singular($t){return $t===$GLOBALS['env']['single'];}
function home_url($p='/'){return $GLOBALS['env']['home'];}
function get_queried_object_id(){return $GLOBALS['env']['queried'];}
function get_the_ID(){return $GLOBALS['env']['loop'];}
function must($ok,$label){if(!$ok)throw new RuntimeException($label);echo "PASS $label\n";}
require __DIR__.'/../cj-article-sid-v1.php';

must($GLOBALS['hooks']['wp'][1]===PHP_INT_MAX && !isset($GLOBALS['hooks']['the_content']),'late registration only');
NRY_CJ_Article_SID_V1::register();
must($GLOBALS['hooks']['the_content'][1]===PHP_INT_MAX,'filter runs after other modules');
foreach(array('admin'=>true,'feed'=>true,'preview'=>true,'single'=>'page','home'=>'https://example.test/') as $key=>$value){
    $saved=$GLOBALS['env'];unset($GLOBALS['hooks']['the_content']);$GLOBALS['env'][$key]=$value;
    NRY_CJ_Article_SID_V1::register();
    must(!isset($GLOBALS['hooks']['the_content']),"not registered: $key");
    $GLOBALS['env']=$saved;
}

foreach(array('post'=>array(true,false,false),'product'=>array(true,true,true),'page'=>array(false,true,false)) as $type=>$want){
    $saved=$GLOBALS['env'];$GLOBALS['hooks']=array();$GLOBALS['env']['single']=$type;
    NRY_CJ_Article_SID_V1::register();
    $got=array();foreach(array('the_content','woocommerce_product_add_to_cart_url','woocommerce_short_description') as $n)$got[]=isset($GLOBALS['hooks'][$n]);
    must($got===$want,"filters on $type");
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
// Shop products: known import defects are repaired, then the product is named.
final class Fake_Product{private $id;function __construct($id){$this->id=$id;}function get_id(){return $this->id;}}
$cj='https://www.dpbolvw.net/click-';$shop='https://www.chytapust.cz/Bivaky/A';
$a=function($u){return '<p><a href="'.$u.'">x</a></p>';};
$product=function($html){return NRY_CJ_Article_SID_V1::product($html);};
$fixed=$a($cj.'8287231-12347575?sid=nr-119746&amp;url='.$shop);
must($product($a($cj.'8287231-12923227?url='.$shop))===$fixed,'wrong merchant ad repaired');
must($product($a($cj.'7745769-12347575?url='.$shop))===$fixed,'other own property repaired');
must($product($a('http://www.dpbolvw.net/click-7745769-12347575-1442911256000?url='.$shop))===$a('http://www.dpbolvw.net/click-8287231-12347575?sid=nr-119746&amp;url='.$shop),'old import with a feed item number repaired');
must($product($fixed)===$fixed,'repair is stable');
must($product($a($cj.'7745769-12347575?url=https%3A%2F%2Fwww.chytapust.cz%2FA'))===$a($cj.'8287231-12347575?sid=nr-119746&amp;url=https%3A%2F%2Fwww.chytapust.cz%2FA'),'encoded destination repaired');
must($product($a($cj.'8287231-12923227?url=https://www.parys.cz/a/?cid=5'))===$a($cj.'8287231-12923227?sid=nr-119746&amp;url=https://www.parys.cz/a/?cid=5'),'Parys link keeps its ad');
foreach(array($cj.'7745769-12347575?url=https://www.parys.cz/a',$cj.'100927011-12347575?url='.$shop,$cj.'7745769-12347575?url=https://www.chytapust.cz.evil.tld/a','https://example.com/click-7745769-12347575?url='.$shop) as $u)
    must($product($a($u))===$a($u),"product link untouched: $u");
must(NRY_CJ_Article_SID_V1::render($a($cj.'7745769-12347575?url='.$shop))===$a($cj.'7745769-12347575?url='.$shop),'articles are not repaired');
$GLOBALS['env']['loop']=5;must($product($fixed)===$fixed && $product($a($cj.'8287231-12923227?url='.$shop))===$a($cj.'8287231-12923227?url='.$shop),'other products in the page untouched');$GLOBALS['env']['loop']=119746;
$button=function($u,$p=null){return NRY_CJ_Article_SID_V1::button($u,$p?:new Fake_Product(77));};
must($button($cj.'7745769-12347575?url='.$shop)===$cj.'8287231-12347575?sid=nr-77&url='.$shop,'button repaired and named');
must($button($cj.'8287231-12347575')===$cj.'8287231-12347575?sid=nr-77','button without query');
foreach(array($cj.'8287231-12347575?sid=x&url='.$shop,'https://chata.cz/a','?add-to-cart=5','') as $u)must($button($u)===$u,"button untouched: $u");
must(NRY_CJ_Article_SID_V1::button('https://chata.cz/a')==='https://chata.cz/a' && $button(null)===null,'unexpected button input passes through');

$big=str_repeat('<p>Dlouhý článek o rybaření.</p>',20000).str_repeat($link,60);
$start=microtime(true);$out=$tag($big);
must(substr_count($out,'sid=nr-')===60 && microtime(true)-$start<1,'large article is fast');
must(substr_count(file_get_contents(__DIR__.'/../na-ryby-git-publisher.php'),"/cj-article-sid-v1.php'")===1,'loaded once');
