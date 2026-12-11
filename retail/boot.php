<?php
declare(strict_types=1);
// Shared setup and layout of the retail site. The catalog, base prices and settings are read through the wholesale
// site's server code (sibling folder opt.luckysport.kz in the same hosting account) — one catalog for both sites.
$GLOBALS['retailConfig']=require __DIR__.'/retail-config.php';
function retail_opt_root(): string {
 $env=getenv('LUCKY_OPT_ROOT');if(is_string($env)&&$env!=='')return $env;
 return dirname((string)realpath($_SERVER['DOCUMENT_ROOT']??__DIR__)).'/opt.luckysport.kz';
}
require_once retail_opt_root().'/retail-pricing.php';

function rc(): array {return $GLOBALS['retailConfig'];}
function re($s): string {return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function retail_json($v): string {return json_encode($v,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);}
function retail_data(): array {static $d=null;return $d??($d=retail_catalog(rc()['assetOrigin']));}
// Promo codes are on (private settings, until the end date): the code field shows in the cart.
function retail_promo_active(): bool {return retail_promo()!==null;}
const RETAIL_CURRENCIES=['KZT'=>'₸','RUB'=>'₽','USD'=>'$'];
function retail_currency(): string {$c=$_GET['currency']??$_COOKIE['lucky_retail_currency']??'KZT';return is_string($c)&&isset(RETAIL_CURRENCIES[$c])?$c:'KZT';}
function retail_price_text(?array $price,string $c): string {return $price&&is_int($price[$c]??null)?number_format($price[$c],0,',',' ').' '.RETAIL_CURRENCIES[$c]:'Цена по запросу';}
function retail_price_attrs(?array $price): string {$o='';foreach(['KZT'=>'kzt','RUB'=>'rub','USD'=>'usd'] as $c=>$k)$o.=' data-price-'.$k.'="'.re((string)($price[$c]??'')).'"';return $o;}
function retail_url(array $p): string {return '/product/'.rawurlencode($p['id']);}

// Minimal product map for the cart on every page: finished retail prices only.
function retail_bootstrap(string $currency): string {
 $items=[];foreach(retail_data()['products'] as $p)$items[$p['id']]=['t'=>$p['title'],'a'=>$p['article'],'p'=>$p['price'],'s'=>$p['sizes'],'c'=>$p['colors'],'i'=>$p['photos'][0]??'','k'=>$p['kimono'],'j'=>$p['ijf'],'o'=>$p['onOrder']];
 $c=rc();return '<script id="retailBootstrap" type="application/json">'.retail_json(['products'=>$items,'currency'=>$currency,'promo'=>($pr=retail_promo())?['until'=>retail_promo_until_text($pr['until']),'belt'=>$pr['beltGift']]:null,'whatsapp'=>$c['whatsapp'],'metrikaId'=>$c['metrikaId']]).'</script>';
}

function retail_head(string $title,string $description,string $path,string $image=''): string {
 $c=rc();$url=$c['origin'].$path;$image=$image?:$c['origin'].'/clover.svg';
 return '<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.re($title).'</title><meta name="description" content="'.re($description).'"><link rel="canonical" href="'.re($url).'"><meta property="og:type" content="website"><meta property="og:site_name" content="Lucky Sport"><meta property="og:title" content="'.re($title).'"><meta property="og:description" content="'.re($description).'"><meta property="og:url" content="'.re($url).'"><meta property="og:image" content="'.re($image).'"><meta name="theme-color" content="#f6f6f2"><link rel="icon" href="/clover.svg"><link rel="stylesheet" href="/retail.css?v=4">';
}

function retail_header(string $currency): string {
 $c=rc();$pr=retail_promo();
 $promo='<div class="promo-strip"><strong>Доставка по всему миру</strong>'.($pr?'<span>'.re($c['promoTitle']).' '.re(retail_promo_until_text($pr['until'])).': '.re($c['promoText']).'</span>':'').'</div>';
 $cur='';foreach(RETAIL_CURRENCIES as $code=>$sign)$cur.='<button type="button" data-currency="'.$code.'" aria-pressed="'.($code===$currency?'true':'false').'">'.$sign.'</button>';
 return $promo.'<header class="site-header"><a class="brand" href="/" aria-label="Lucky Sport — на главную"><img src="/lucky-logo.svg" alt="Lucky" width="88" height="67"></a><nav class="main-nav" aria-label="Разделы"><a href="/#catalog">Каталог</a><a href="/delivery.php">Оплата и доставка</a><a class="nav-opt" href="'.re($c['optUrl']).'">Оптом для клубов и магазинов →</a></nav><div class="header-actions"><div class="currency-switch" role="group" aria-label="Валюта">'.$cur.'</div><button id="cartButton" class="cart-button" type="button" aria-label="Корзина"><span>Корзина</span><b id="cartCount">0</b></button></div></header>';
}

function retail_terms(bool $compact=false): string {
 $t=rc()['terms'];
 if($compact){$o='<ul class="terms-compact">';foreach($t as $k=>$block)$o.='<li><b>'.re($block['title']).':</b> '.re(implode('; ',array_map(function($r){return $r[0].' — '.$r[1];},$block['rows']))).'</li>';return $o.'</ul>';}
 $cards='';foreach($t as $k=>$block){$cards.='<article class="term-card term-'.re($k).'"><h3>'.re($block['title']).'</h3><ul class="term-rows">';foreach($block['rows'] as $r)$cards.='<li><span>'.re($r[0]).'</span><b>'.re($r[1]).'</b></li>';$cards.='</ul></article>';}
 return '<section id="terms" class="terms"><div class="section-head"><p class="kicker">Покупка</p><h2>Оплата, доставка и обмен</h2></div><div class="terms-grid">'.$cards.'</div></section>';
}

function retail_wholesale_banner(): string {
 $c=rc();return '<section class="wholesale-banner"><div><p class="kicker">Для клубов, спортшкол и магазинов</p><h2>Нужно от 5 штук?</h2><p>Оптовые цены и условия — на отдельном сайте.</p></div><a class="button button-dark" href="'.re($c['optUrl']).'">Оптом для клубов и магазинов →</a></section>';
}

function retail_footer(): string {
 $c=rc();return '<footer class="site-footer"><div class="footer-brand"><img src="/lucky-logo.svg" alt="Lucky" width="70" height="53"><p>'.re($c['tagline']).'</p></div><div class="footer-links"><a href="https://wa.me/'.re($c['whatsapp']).'" target="_blank" rel="noopener">WhatsApp '.re($c['whatsappDisplay']).'</a><a href="https://t.me/'.re($c['telegram']).'" target="_blank" rel="noopener">Telegram @'.re($c['telegram']).'</a><a href="'.re($c['optUrl']).'">Оптом — opt.luckysport.kz</a><a href="/privacy.php">Обработка персональных данных</a></div></footer>';
}

function retail_cart_dialog(): string {
 return '<dialog id="cartDialog" class="cart-dialog" aria-labelledby="cartTitle"><div class="cart-head"><h2 id="cartTitle">Корзина</h2><button type="button" class="icon-button" id="cartClose" aria-label="Закрыть">×</button></div>
<div id="cartEmpty" class="cart-empty"><p>Корзина пока пустая.</p><a class="button" href="/#catalog" data-close-cart>Перейти в каталог</a></div>
<div id="cartBody" hidden><ul id="cartLines" class="cart-lines"></ul><div class="cart-total"><span>Итого</span><strong id="cartTotal">0 ₸</strong></div><div id="cartDiscount" class="cart-discount" hidden></div>
'.(retail_promo_active()?'<div id="promoBox" class="promo-box"><form id="promoForm" class="promo-form" novalidate><label for="promoCode">Промокод</label><div class="promo-row"><input id="promoCode" name="code" maxlength="40" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="Код из нашего поста"><button class="button button-small" type="submit">Применить</button></div></form><div id="promoChoice" class="promo-choice" hidden></div><p id="promoStatus" class="promo-status" role="status" aria-live="polite" hidden></p></div>':'').'
<a id="whatsappOrder" class="button button-whatsapp" href="#" target="_blank" rel="noopener">Оформить в WhatsApp</a><p class="cart-hint">Размер, город и оплату уточним в переписке — заполнять ничего не нужно.</p>
'.retail_terms(true).'
<details class="no-whatsapp"><summary>Нет WhatsApp? Оставьте контакт — напишем сами</summary><form id="retailLeadForm" class="lead-form" novalidate><label>Имя<input name="name" autocomplete="name" maxlength="100" placeholder="Как к вам обращаться"></label><label>Телефон или Telegram *<input name="contact" required maxlength="100" placeholder="+7 700 123 45 67 или @username" autocomplete="tel"></label><label class="lead-honeypot" aria-hidden="true">Сайт<input name="website" tabindex="-1" autocomplete="off"></label><label class="consent"><input type="checkbox" name="consent" required> <span>Согласен на <a href="/privacy.php" target="_blank" rel="noopener">обработку данных</a> для ответа на заказ</span></label><button class="button" type="submit">Отправить заказ</button><p id="leadStatus" class="lead-status" role="status" aria-live="polite" hidden></p></form></details></div></dialog>
<div id="toast" class="toast" role="status" aria-live="polite" hidden><span id="toastText"></span><button type="button" id="toastOpen">Оформить</button></div>';
}

function retail_page_end(string $currency): string {return retail_cart_dialog().retail_bootstrap($currency).'<script type="module" src="/retail.js?v=4"></script>';}
