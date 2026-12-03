<?php
define('ABSPATH',__DIR__);
require __DIR__.'/../gift-guide-45602-v1.php';
function ensure($ok,$msg){if(!$ok){fwrite(STDERR,$msg."\n");exit(1);}}
$src='<p>changed source</p>';ensure(NRY_Gift_Guide_45602_V1::transform($src)===$src,'source mismatch must preserve content');
$h=file_get_contents(__DIR__.'/../editorial/gift-guide-45602-20261203.html');
ensure(substr_count($h,NRY_Gift_Guide_45602_V1::MARKER)===1,'marker');
ensure(substr_count($h,'data-price=')===21,'21 cards');
ensure(substr_count($h,'click-8287231-15734253')===20,'20 website affiliate links');
ensure(strpos($h,'click-101949383-')===false,'wrong property');
ensure(stripos($h,'<script')===false&&stripos($h,'<h1')===false,'scoping');
preg_match_all('~href="([^"]*click-8287231-15734253[^"]*)"~',$h,$m);
foreach($m[1] as $u){$u=html_entity_decode($u,ENT_QUOTES|ENT_HTML5,'UTF-8');$p=parse_url($u);parse_str($p['query'],$q);ensure($p['scheme']==='https'&&$p['host']==='www.kqzyfj.com'&&$p['path']==='/click-8287231-15734253','click base');ensure(parse_url($q['url'],PHP_URL_HOST)==='www.chytapust.cz'&&preg_match('~^web_gifts_[a-z]+$~',$q['sid']),'destination and sid');}
ensure(NRY_Gift_Guide_45602_V1::FRONT_SHA==='76bbbf1ddb715caeeb368fd12d2f174e02aa04f7e16c2d7b40b06577136b9eb1','reviewed frontend source binding');
ensure(NRY_Gift_Guide_45602_V1::source_length(str_repeat('x',9640))===0,'reject same-length unrelated content');
ensure(NRY_Gift_Guide_45602_V1::source_length($h)===0,'reject already transformed content');
ensure(substr_count($h,'https://i00.eu/img/202/')===20,'20 merchant images');
ensure(substr_count($h,'loading="lazy"')===20,'lazy photos');
ensure(strpos($h,'data-gift-edition="illustrated-v3"')!==false,'edition');
ensure(count(array_unique($m[1]))===20,'unique links');
echo "Gift guide contract PASS\n";
