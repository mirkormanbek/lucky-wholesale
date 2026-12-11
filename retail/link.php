<?php
declare(strict_types=1);
// luckysport.kz/link — one column of large buttons for social bios. Buttons come from link-config.php.
$c=require __DIR__.'/retail-config.php';$l=require __DIR__.'/link-config.php';
function le($s): string {return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: no-cache');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: strict-origin-when-cross-origin');
// The visitor's utm_* tags (e.g. /link?utm_source=instagram) go on to our own sites.
$utm=[];foreach(['utm_source','utm_medium','utm_campaign','utm_term','utm_content','utm_id'] as $k){$v=$_GET[$k]??null;if(is_string($v)&&$v!==''&&preg_match('/^[\p{L}\p{N}_.\-+ ]{1,80}$/uD',$v))$utm[$k]=$v;}
if($utm&&!isset($utm['utm_medium']))$utm['utm_medium']='link';
function link_url(string $url,array $utm,array $hosts): string {
 $host=strtolower((string)parse_url($url,PHP_URL_HOST));if(!$utm||!in_array($host,$hosts,true))return $url;
 return $url.(strpos($url,'?')===false?'?':'&').http_build_query($utm,'','&',PHP_QUERY_RFC3986);
}
$icons=[
 'telegram'=>'<path d="M21.5 4.2 2.9 11.4c-1.3.5-1.2 1.2-.2 1.5l4.8 1.5 1.8 5.6c.2.7.4.9.9.9.4 0 .6-.2.9-.5l2.3-2.2 4.8 3.5c.9.5 1.5.2 1.7-.8l3.1-14.7c.3-1.3-.5-1.9-1.5-1.5ZM8.4 14l9.4-5.9c.5-.3.9-.1.5.2l-7.6 6.9-.3 3.3L8.4 14Z"/>',
 'tiktok'=>'<path d="M16.6 3h-3.3v12.4a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .9.1V9.2a6.3 6.3 0 1 0 5.3 6.2V9.1a8 8 0 0 0 4.4 1.3V7.1A4.4 4.4 0 0 1 16.6 3Z"/>',
 'instagram'=>'<path d="M12 7.3a4.7 4.7 0 1 0 0 9.4 4.7 4.7 0 0 0 0-9.4Zm0 7.7a3 3 0 1 1 0-6 3 3 0 0 1 0 6Zm4.9-8.9a1.1 1.1 0 1 0 0 2.2 1.1 1.1 0 0 0 0-2.2ZM12 2c-2.7 0-3.1 0-4.1.1-3.7.2-5.6 2.1-5.8 5.8C2 8.9 2 9.3 2 12s0 3.1.1 4.1c.2 3.7 2.1 5.6 5.8 5.8 1 .1 1.4.1 4.1.1s3.1 0 4.1-.1c3.7-.2 5.6-2.1 5.8-5.8.1-1 .1-1.4.1-4.1s0-3.1-.1-4.1c-.2-3.7-2.1-5.6-5.8-5.8C15.1 2 14.7 2 12 2Zm0 1.8c2.7 0 3 0 4 .1 2.7.1 3.9 1.4 4.1 4.1.1 1 .1 1.3.1 4s0 3-.1 4c-.1 2.7-1.4 3.9-4.1 4.1-1 .1-1.3.1-4 .1s-3 0-4-.1c-2.7-.1-3.9-1.4-4.1-4.1-.1-1-.1-1.3-.1-4s0-3 .1-4c.1-2.7 1.4-3.9 4.1-4.1 1-.1 1.3-.1 4-.1Z"/>',
 'threads'=>'<path d="M16.9 11.1c-.1 0-.2-.1-.3-.1-.2-3-1.8-4.7-4.6-4.7-1.7 0-3.1.7-3.9 2l1.5 1c.6-.9 1.5-1.1 2.4-1.1 1 0 1.8.3 2.2.9.3.4.5 1 .6 1.7-.8-.1-1.6-.2-2.5-.1-2.5.1-4.1 1.6-4 3.6.1 1 .6 1.9 1.4 2.4.7.5 1.6.7 2.6.7 1.3-.1 2.3-.6 3-1.5.5-.7.9-1.6 1-2.7.6.4 1.1.9 1.3 1.5.5 1.1.5 2.9-1 4.4-1.3 1.3-2.9 1.9-5.3 1.9-2.6 0-4.6-.9-5.9-2.5C4.5 17 3.9 15 3.8 12.4c.1-2.6.7-4.6 1.9-6.1 1.3-1.6 3.3-2.4 5.9-2.5 2.6 0 4.6.9 6 2.5.7.8 1.2 1.8 1.5 3l1.8-.5c-.4-1.4-1-2.7-1.9-3.7-1.7-2.1-4.3-3.1-7.4-3.2-3.2 0-5.6 1.1-7.3 3.2C2.8 7.1 2 9.4 2 12.4c0 3 .8 5.3 2.3 7.2 1.7 2.1 4.1 3.2 7.3 3.2 2.9 0 4.9-.8 6.6-2.4 2.2-2.2 2.1-4.9 1.4-6.6-.5-1.2-1.5-2.2-2.7-2.7Zm-4.9 4.9c-1.1.1-2.2-.4-2.3-1.4 0-.8.5-1.6 2.3-1.7h.6c.6 0 1.2.1 1.8.2-.2 2.4-1.3 2.8-2.4 2.9Z"/>',
];
$now=time();$active=array_values(array_filter($l['buttons'],function($b)use($now){return empty($b['until'])||$now<=strtotime($b['until']);}));
$a=function(array $b,string $class)use($utm,$l){$url=link_url($b['url'],$utm,$l['utmHosts']);$own=in_array(strtolower((string)parse_url($b['url'],PHP_URL_HOST)),$l['utmHosts'],true);
 return '<a class="'.$class.'" href="'.le($url).'" data-goal="'.le($b['goal']).'"'.($own?'':' target="_blank" rel="noopener"').'>';};
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=le($l['title'])?></title>
<meta name="description" content="<?=le($l['title'].'. '.$l['subtitle'].'.')?>"><link rel="canonical" href="<?=le($c['origin'].'/link')?>"><meta property="og:title" content="<?=le($l['title'])?>"><meta property="og:description" content="<?=le($l['subtitle'])?>"><meta property="og:url" content="<?=le($c['origin'].'/link')?>"><meta name="theme-color" content="#f6f6f2"><link rel="icon" href="/clover.svg"><link rel="stylesheet" href="/retail.css?v=4"></head>
<body class="linkpage"><main class="links">
<img class="links-logo" src="/lucky-logo.svg" alt="Lucky Sport" width="120" height="92">
<h1><?=le($l['title'])?></h1><p class="links-sub"><?=le($l['subtitle'])?></p>
<nav class="links-list" aria-label="Ссылки"><?php foreach($active as $b):?><?=$a($b,'link-button link-'.le($b['style']??'plain'))?><?=le($b['text'])?></a><?php endforeach;?></nav>
<h2><?=le($l['marketplacesTitle'])?></h2><nav class="links-market" aria-label="<?=le($l['marketplacesTitle'])?>"><?php foreach($l['marketplaces'] as $b):?><?=$a($b,'link-button link-market')?><?=le($b['text'])?></a><?php endforeach;?></nav>
<nav class="links-social" aria-label="Соцсети"><?php foreach($l['social'] as $b):?><?=$a($b,'link-icon')?><svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true" fill="currentColor"><?=$icons[$b['icon']]??''?></svg><span class="visually-hidden"><?=le($b['text'])?></span></a><?php endforeach;?></nav>
</main>
<script id="linkBoot" type="application/json"><?=json_encode(['metrikaId'=>$c['metrikaId']],JSON_HEX_TAG|JSON_HEX_AMP)?></script><script src="/link.js?v=1" defer></script></body></html>
