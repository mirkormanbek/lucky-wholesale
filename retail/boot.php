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
// The code field shows while promo codes are on or at least one coach code is active.
function retail_code_field(): bool {return retail_promo_active()||retail_coaches()!==null;}
const RETAIL_CURRENCIES=['KZT'=>'₸','RUB'=>'₽','USD'=>'$'];
function retail_currency(): string {$c=$_GET['currency']??$_COOKIE['lucky_retail_currency']??'KZT';return is_string($c)&&isset(RETAIL_CURRENCIES[$c])?$c:'KZT';}
function retail_price_text(?array $price,string $c): string {return $price&&is_int($price[$c]??null)?number_format($price[$c],0,',',' ').' '.RETAIL_CURRENCIES[$c]:'Цена по запросу';}
function retail_price_attrs(?array $price): string {$o='';foreach(['KZT'=>'kzt','RUB'=>'rub','USD'=>'usd'] as $c=>$k)$o.=' data-price-'.$k.'="'.re((string)($price[$c]??'')).'"';return $o;}
function retail_url(array $p): string {return '/product/'.rawurlencode($p['id']);}

// Minimal product map for the cart on every page: finished retail prices only.
function retail_bootstrap(string $currency): string {
 $items=[];foreach(retail_data()['products'] as $p)$items[$p['id']]=['t'=>$p['title'],'a'=>$p['article'],'p'=>$p['price'],'s'=>$p['sizes'],'c'=>$p['colors'],'i'=>$p['photos'][0]??'','k'=>$p['kimono'],'j'=>$p['ijf'],'o'=>$p['onOrder']];
 $c=rc();return '<script id="retailBootstrap" type="application/json">'.retail_json(['products'=>$items,'currency'=>$currency,'promo'=>($pr=retail_promo())?['until'=>retail_promo_until_text($pr['until']),'belt'=>$pr['beltGift']]:null,'coach'=>retail_coaches()!==null,'whatsapp'=>$c['whatsapp'],'metrikaId'=>$c['metrikaId']]).'</script>';
}

function retail_head(string $title,string $description,string $path,string $image=''): string {
 $c=rc();$url=$c['origin'].$path;$image=$image?:$c['origin'].'/clover.svg';
 return '<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.re($title).'</title><meta name="description" content="'.re($description).'"><link rel="canonical" href="'.re($url).'"><meta property="og:type" content="website"><meta property="og:site_name" content="Lucky Sport"><meta property="og:title" content="'.re($title).'"><meta property="og:description" content="'.re($description).'"><meta property="og:url" content="'.re($url).'"><meta property="og:image" content="'.re($image).'"><meta name="theme-color" content="#f6f6f2"><link rel="icon" href="/clover.svg"><link rel="stylesheet" href="/retail.css?v=11">'.retail_search_verification();
}

// Google Search Console / Yandex Webmaster ownership meta tags (retail-config.php, only safe code characters).
function retail_search_verification(): string {
 $o='';foreach(['google'=>'google-site-verification','yandex'=>'yandex-verification'] as $k=>$name){$v=(string)(rc()['searchVerification'][$k]??'');if(preg_match('/^[A-Za-z0-9_-]{6,100}$/D',$v))$o.='<meta name="'.$name.'" content="'.$v.'">';}
 return $o;
}

// Structured data for search engines (SEO, 15.12.2026): the shop and site on the home page, breadcrumbs on catalog
// and product pages. $crumbs: [[name, path], ...].
function retail_org_schema(): array {
 $c=rc();return ['@context'=>'https://schema.org','@graph'=>[
  ['@type'=>'Organization','@id'=>$c['origin'].'/#org','name'=>'Lucky Sport','url'=>$c['origin'].'/','logo'=>$c['origin'].'/lucky-logo.svg',
   'sameAs'=>['https://www.instagram.com/luckysportkz','https://www.tiktok.com/@zoneoflucky','https://t.me/zoneoflucky','https://www.wildberries.ru/seller/1270260','https://kaspi.kz/shop/m/30057071/products/'],
   'contactPoint'=>['@type'=>'ContactPoint','telephone'=>'+'.$c['whatsapp'],'contactType'=>'customer service','availableLanguage'=>['ru'],'areaServed'=>['KZ','RU']]],
  ['@type'=>'WebSite','@id'=>$c['origin'].'/#site','url'=>$c['origin'].'/','name'=>'Lucky Sport','inLanguage'=>'ru','publisher'=>['@id'=>$c['origin'].'/#org']],
 ]];
}
function retail_breadcrumbs(array $crumbs): array {
 $o=rc()['origin'];$items=[];foreach(array_values($crumbs) as $i=>[$name,$path])$items[]=['@type'=>'ListItem','position'=>$i+1,'name'=>$name,'item'=>$o.$path];
 return ['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$items];
}
// The catalog tree (sports and subcategories) of the visible retail products, for breadcrumbs.
function retail_tree(): array {static $t=null;if($t===null){require_once retail_opt_root().'/catalog-tree.php';$t=catalog_tree(retail_data()['products'],retail_data()['categories'],fn($p)=>'');}return $t;}
// Product name for titles: the WB title plus the brand when the title does not name it (search "кимоно adidas").
function retail_product_name(array $p): string {$t=trim((string)$p['title']);$b=trim((string)($p['brand']??''));return $b!==''&&mb_stripos($t,$b)===false?$t.' '.$b:$t;}

function retail_header(string $currency): string {
 $c=rc();$pr=retail_promo();
 // The black strip shows only a running promo; "Доставка по всему миру" was removed (owner, 12.12.2026).
 $promo=$pr?'<div class="promo-strip"><strong>'.re($c['promoTitle']).' '.re(retail_promo_until_text($pr['until'])).'</strong><span>'.re($c['promoText']).'</span></div>':'';
 $cur='';foreach(RETAIL_CURRENCIES as $code=>$sign)$cur.='<button type="button" data-currency="'.$code.'" aria-pressed="'.($code===$currency?'true':'false').'">'.$sign.'</button>';
 return $promo.'<header class="site-header"><a class="brand" href="/" aria-label="Lucky Sport — на главную"><img src="/lucky-logo.svg" alt="Lucky" width="88" height="67"></a><nav class="main-nav" aria-label="Разделы"><a href="/catalog">Каталог</a><a href="/delivery.php">Оплата и доставка</a><a href="/sizes">Размеры</a><a class="nav-opt" href="'.re($c['optUrl']).'">Оптом для клубов и магазинов →</a></nav><div class="header-actions"><a class="header-catalog" href="/catalog">Каталог</a><div class="currency-switch" role="group" aria-label="Валюта">'.$cur.'</div><button id="cartButton" class="cart-button" type="button" aria-label="Корзина"><span>Корзина</span><b id="cartCount">0</b></button></div></header>';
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
 $c=rc();return '<footer class="site-footer"><div class="footer-brand"><img src="/lucky-logo.svg" alt="Lucky" width="70" height="53"><p>'.re($c['tagline']).'</p></div><div class="footer-links"><a href="https://wa.me/'.re($c['whatsapp']).'" target="_blank" rel="noopener">WhatsApp '.re($c['whatsappDisplay']).'</a><a href="https://t.me/'.re($c['telegram']).'" target="_blank" rel="noopener">Telegram @'.re($c['telegram']).'</a><a href="/sizes">Таблица размеров кимоно</a><a href="/faq">Частые вопросы</a><a href="/coaches">Программа для тренеров</a><a href="'.re($c['optUrl']).'">Оптом — opt.luckysport.kz</a><a href="/privacy.php">Обработка персональных данных</a></div></footer>';
}

function retail_cart_dialog(): string {
 return '<dialog id="cartDialog" class="cart-dialog" aria-labelledby="cartTitle"><div class="cart-head"><h2 id="cartTitle">Корзина</h2><button type="button" class="icon-button" id="cartClose" aria-label="Закрыть">×</button></div>
<div id="cartEmpty" class="cart-empty"><p>Корзина пока пустая.</p><a class="button" href="/#catalog" data-close-cart>Перейти в каталог</a></div>
<div id="cartBody" hidden><ul id="cartLines" class="cart-lines"></ul><div class="cart-total"><span>Итого</span><strong id="cartTotal">0 ₸</strong></div><div id="cartDiscount" class="cart-discount" hidden></div>
'.(retail_code_field()?'<div id="promoBox" class="promo-box"><form id="promoForm" class="promo-form" novalidate><label for="promoCode">'.(retail_promo_active()&&retail_coaches()?'Промокод или код тренера':(retail_promo_active()?'Промокод':'Код тренера')).'</label><div class="promo-row"><input id="promoCode" name="code" maxlength="40" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="'.(retail_promo_active()?'Код из нашего поста':'Код от вашего тренера').'"><button class="button button-small" type="submit">Применить</button></div></form><div id="promoChoice" class="promo-choice" hidden></div><p id="promoStatus" class="promo-status" role="status" aria-live="polite" hidden></p></div>':'').'
<a id="whatsappOrder" class="button button-whatsapp" href="#" target="_blank" rel="noopener">Оформить в WhatsApp</a><p class="cart-hint">Размер, город и оплату уточним в переписке — заполнять ничего не нужно.</p>
'.retail_terms(true).'
<details class="no-whatsapp"><summary>Нет WhatsApp? Оставьте контакт — напишем сами</summary><form id="retailLeadForm" class="lead-form" novalidate><label>Имя<input name="name" autocomplete="name" maxlength="100" placeholder="Как к вам обращаться"></label><label>Телефон или Telegram *<input name="contact" required maxlength="100" placeholder="+7 700 123 45 67 или @username" autocomplete="tel"></label><label class="lead-honeypot" aria-hidden="true">Сайт<input name="website" tabindex="-1" autocomplete="off"></label><label class="consent"><input type="checkbox" name="consent" required> <span>Согласен на <a href="/privacy.php" target="_blank" rel="noopener">обработку данных</a> для ответа на заказ</span></label><button class="button" type="submit">Отправить заказ</button><p id="leadStatus" class="lead-status" role="status" aria-live="polite" hidden></p></form></details></div></dialog>
<div id="toast" class="toast" role="status" aria-live="polite" hidden><span id="toastText"></span><button type="button" id="toastOpen">Оформить</button></div>';
}

// Floating "Помощь" button on every page: short answers (size, delivery, payment, returns, wholesale) and WhatsApp.
function retail_help(): string {
 $c=rc();$t=$c['terms'];$rows=function(array $block): string {$o='<ul class="term-rows">';foreach($block['rows'] as $r)$o.='<li><span>'.re($r[0]).'</span><b>'.re($r[1]).'</b></li>';return $o.'</ul>';};
 $items=[
  ['Как выбрать размер','<p>Кимоно выбирают по росту: измерьте рост без обуви и введите его в подборе размера — покажем подходящий. Если рост на границе двух размеров, берите больший: после стирки кимоно садится на 3–5%.</p><p><a href="/sizes" data-goal="help_sizes">Подобрать размер и таблицы →</a></p>'],
  [$t['delivery']['title'],$rows($t['delivery'])],
  [$t['payment']['title'],$rows($t['payment'])],
  [$t['exchange']['title'],$rows($t['exchange']).'<p>Если размер не подошёл — напишите нам, поменяем.</p>'],
  ['Заказ для клуба или магазина','<p>От 5 штук — оптовые цены, форма с логотипом клуба и счёт для организации.</p><p><a href="'.re($c['optUrl']).'" data-goal="help_opt">Оптовый сайт →</a></p>'],
 ];
 $list='';foreach($items as $i)$list.='<details class="help-item"><summary>'.re($i[0]).'</summary><div>'.$i[1].'</div></details>';
 return '<button type="button" id="helpButton" class="help-fab" aria-expanded="false" aria-controls="helpPanel"><span aria-hidden="true">?</span>Помощь</button>'
  .'<section id="helpPanel" class="help-panel" aria-labelledby="helpTitle" hidden><div class="help-head"><h2 id="helpTitle">Чем помочь?</h2><button type="button" class="icon-button" id="helpClose" aria-label="Закрыть">×</button></div>'.$list
  .'<p class="help-more"><a href="/faq" data-goal="help_faq">Все частые вопросы →</a></p><a class="button button-whatsapp" href="https://wa.me/'.re($c['whatsapp']).'?text='.rawurlencode('Здравствуйте! У меня вопрос: ').'" target="_blank" rel="noopener" data-goal="help_whatsapp">Спросить в WhatsApp</a><p class="help-alt">или в Telegram: <a href="https://t.me/'.re($c['telegram']).'" target="_blank" rel="noopener">@'.re($c['telegram']).'</a></p></section>';
}
function retail_page_end(string $currency): string {return retail_cart_dialog().retail_help().retail_bootstrap($currency).'<script type="module" src="/retail.js?v=11"></script>';}
// Kimono size charts (retail/sizes-data.php, sent by the owner): judo, BJJ and karate kimono by category.
function retail_sizes(): array {static $s=null;return $s??($s=require __DIR__.'/sizes-data.php');}
function retail_size_kind(array $categoryIds): ?string {foreach(retail_sizes() as $k=>$chart)if(in_array($chart['category'],$categoryIds,true))return $k;return null;}
function retail_size_num($v): string {return $v===null?'—':str_replace('.',',',(string)$v);}
// "Рост → размер" table; rows for the product's own sizes are highlighted.
function retail_size_fit_table(string $kind,array $own=[]): string {
 $chart=retail_sizes()[$kind];$own=array_flip(array_map('strval',$own));
 $h='<div class="size-table-wrap"><table class="size-table"><thead><tr><th>Рост, см</th><th>Размер</th><th>Вес, кг</th></tr></thead><tbody>';
 foreach($chart['fit'] as $size=>$r){$size=(string)$size;$h.='<tr'.(isset($own[$size])?' class="size-has"':'').'><td>'.$r[0].'–'.$r[1].'</td><th>'.re($size).(isset($r[4])?'<small>'.re($r[4]).'</small>':'').'</th><td>~'.$r[2].'–'.$r[3].'</td></tr>';}
 return $h.'</tbody></table></div>';
}
function retail_size_measure_table(string $kind): string {
 $chart=retail_sizes()[$kind];$h='<div class="size-table-wrap"><table class="size-table"><thead><tr><th>Размер</th>';
 foreach($chart['columns'] as $c)$h.='<th>'.re($c).', см</th>';$h.='</tr></thead><tbody>';
 foreach($chart['measure'] as $size=>$row){$h.='<tr><th>'.re((string)$size).'</th>';foreach($row as $v)$h.='<td>'.retail_size_num($v).'</td>';$h.='</tr>';}
 return $h.'</tbody></table></div>';
}
function retail_size_notes(string $kind): string {$h='';foreach(retail_sizes()[$kind]['notes'] as $n)$h.='<p class="size-note">'.re($n).'</p>';return $h;}
// "Подобрать размер по росту": height (and optional weight) → size, computed in the browser from the same chart.
// $own — the product's sizes (a size the model lacks is flagged); empty on the size guide page.
function retail_size_picker(string $kind,array $own=[]): string {
 $rows=[];foreach(retail_sizes()[$kind]['fit'] as $size=>$r)$rows[]=[(string)$size,$r[0],$r[1],$r[2],$r[3],$r[4]??''];
 $id='sp-'.$kind;
 return '<div class="size-picker" data-size-picker="'.re(retail_json(['rows'=>$rows,'own'=>array_map('strval',$own)])).'"><p class="size-picker-title">Подобрать размер по росту</p><div class="sp-fields"><label for="'.$id.'-h">Рост, см<input id="'.$id.'-h" type="number" inputmode="numeric" min="80" max="230" placeholder="например, 142" data-sp="height"></label><label for="'.$id.'-w">Вес, кг<input id="'.$id.'-w" type="number" inputmode="numeric" min="10" max="200" placeholder="необязательно" data-sp="weight"></label></div><div class="sp-result" role="status" aria-live="polite" hidden></div></div>';
}
// The printable "Измерь рост ребёнка" sheet and a ready WhatsApp message with its link.
const RETAIL_SIZE_PDF='/media/measure-height.pdf';
function retail_size_pdf_share(): string {return 'https://wa.me/?text='.rawurlencode('Как измерить рост ребёнка и выбрать размер кимоно: '.rc()['origin'].RETAIL_SIZE_PDF);}
// Size block on a kimono card: the chart for its sport, sizes the chart does not cover, links to the guide and PDF.
function retail_size_block(array $p): string {
 $kind=retail_size_kind($p['categoryIds']??[]);if($kind===null)return '';
 $missing=array_values(array_filter($p['sizes'],fn($s)=>!isset(retail_sizes()[$kind]['fit'][(string)$s])));
 return '<section class="size-guide" id="sizes"><h2>Рост → размер</h2>'.retail_size_picker($kind,$p['sizes']).retail_size_fit_table($kind,$p['sizes'])
  .($missing?'<p class="size-note">Размер '.re(implode(', ',$missing)).' — подскажем в WhatsApp.</p>':'')
  .retail_size_notes($kind)
  .'<div class="size-links"><a class="button button-small" href="/sizes#'.re($kind).'" data-goal="size_table_open">Все размеры и мерки</a><a class="button button-small button-ghost" href="'.RETAIL_SIZE_PDF.'" target="_blank" rel="noopener" data-goal="size_pdf_open">PDF: как измерить рост</a><a class="button button-small button-ghost" href="'.re(retail_size_pdf_share()).'" target="_blank" rel="noopener" data-goal="size_pdf_share">Отправить PDF в WhatsApp</a></div></section>';
}
