<?php
declare(strict_types=1);
require __DIR__.'/boot.php';
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: private, no-cache');header('Vary: Cookie');
$c=rc();$data=retail_data();$currency=retail_currency();
$byId=[];foreach($data['categories'] as $cat)$byId[$cat['id']]=$cat;
$ancestors=function(array $ids)use($byId):array{$out=[];foreach($ids as $id){$seen=0;while(is_string($id)&&isset($byId[$id])&&$seen++<10){$out[$id]=true;$id=$byId[$id]['parentId']??null;}}return array_keys($out);};
// Sport chips: sports under martial arts plus the other top-level groups, only those with products.
$count=[];$cards='';
$products=$data['products'];usort($products,fn($a,$b)=>(($a['popularity']??PHP_INT_MAX)<=>($b['popularity']??PHP_INT_MAX))?:strcmp($a['title'],$b['title']));
foreach($products as $i=>$p){
 $cats=$ancestors($p['categoryIds']);foreach($cats as $id)$count[$id]=($count[$id]??0)+1;
 $badges=($data['showInStock']?($p['onOrder']?'<span class="badge badge-order">Под заказ</span>':'<span class="badge badge-stock">В наличии</span>'):'');
 $photo=$p['photos'][0]??'';$priceKzt=$p['price']['KZT']??'';
 $cards.='<article class="product-card" data-id="'.re($p['id']).'" data-cats="'.re(implode(' ',$cats)).'" data-search="'.re(mb_strtolower($p['title'].' '.$p['brand'].' '.$p['article'].' '.implode(' ',$p['colors']))).'" data-price="'.re((string)$priceKzt).'" data-rank="'.$i.'" data-brand="'.re(trim($p['brand'])).'" data-sizes="'.re(implode('|',$p['sizes'])).'">'
  .'<a class="product-photo" href="'.re(retail_url($p)).'">'.($photo?'<img src="'.re($photo).'" alt="'.re($p['title']).'" loading="'.($i<8?'eager':'lazy').'">':'<span class="no-photo">Фото скоро</span>').'</a>'
  .'<div class="product-info"><div class="badges">'.$badges.'</div><p class="product-brand">'.re($p['brand']).'</p><h3><a href="'.re(retail_url($p)).'">'.re($p['title']).'</a></h3>'
  .'<p class="product-price"'.retail_price_attrs($p['price']).'>'.re(retail_price_text($p['price'],$currency)).'</p>'
  .($p['price']?'<button class="button add-to-cart" type="button" data-add="'.re($p['id']).'">В корзину</button>':'<a class="button button-light" href="https://wa.me/'.re($c['whatsapp']).'?text='.rawurlencode('Здравствуйте! Подскажите цену: '.$p['title'].($p['article']!==''?' ('.$p['article'].')':'')).'" target="_blank" rel="noopener">Узнать цену</a>')
  .'</div></article>';
}
$chips='<button type="button" class="chip" data-filter="" aria-pressed="true">Все</button>';
$groups=[];foreach($data['categories'] as $cat){$parent=$cat['parentId']??null;if(($parent==='combat'||($parent===null&&$cat['id']!=='combat'))&&!empty($count[$cat['id']]))$groups[]=$cat;}
usort($groups,fn($a,$b)=>($count[$b['id']]<=>$count[$a['id']]));
// Sport cards with pictures (same images as the wholesale site) — a quick way into the catalog.
$images=['combat-boxing-mma'=>'boxing-mma','mma'=>'mma','judo'=>'judo','bjj'=>'bjj','karate'=>'karate','kickboxing'=>'kickboxing','muay-thai'=>'muay-thai','sambo'=>'sambo','wrestling'=>'wrestling','football'=>'football','basketball'=>'basketball','volleyball'=>'volleyball'];
$word=fn(int $n)=>$n%10===1&&$n%100!==11?'товар':($n%10>=2&&$n%10<=4&&($n%100<10||$n%100>=20)?'товара':'товаров');
$sports='';foreach($groups as $g){$img=rtrim($c['assetOrigin'],'/').'/images/sports/'.($images[$g['id']]??'other').'.png';$sports.='<a class="sport-card" href="/?sport='.re($g['id']).'#catalog" data-sport="'.re($g['id']).'"><span class="sport-name">'.re(preg_replace('~BJJ\s*/\s*~u','',$g['name'])).'</span><span class="sport-count">'.$count[$g['id']].' '.$word($count[$g['id']]).'</span><img src="'.re($img).'" alt="" loading="lazy"></a>';}
foreach($groups as $g)$chips.='<button type="button" class="chip" data-filter="'.re($g['id']).'" aria-pressed="false">'.re(preg_replace('~BJJ\s*/\s*~u','',$g['name'])).' <span>'.$count[$g['id']].'</span></button>';
// Second row: the chosen sport's subcategories (owner, 12.12.2026: "не хватает фильтрации"). Subcategories with the
// same name (e.g. two "Щитки" under ММА) share one chip; only subcategories with products are shown.
$subs='';foreach($groups as $g){$names=[];foreach($data['categories'] as $cat)if(($cat['parentId']??null)===$g['id']&&!empty($count[$cat['id']])){$n=preg_replace('~BJJ\s*/\s*~u','',$cat['name']);$names[$n]['ids'][]=$cat['id'];$names[$n]['count']=($names[$n]['count']??0)+$count[$cat['id']];}
 if(count($names)<2)continue;uasort($names,fn($a,$b)=>$b['count']<=>$a['count']);
 $row='<button type="button" class="chip" data-sub="" aria-pressed="true">Все</button>';foreach($names as $n=>$x)$row.='<button type="button" class="chip" data-sub="'.re(implode(' ',$x['ids'])).'" aria-pressed="false">'.re($n).' <span>'.$x['count'].'</span></button>';
 $subs.='<div class="chips chips-sub" role="group" aria-label="Подкатегория" data-parent="'.re($g['id']).'" hidden>'.$row.'</div>';}
$hidden=$data['settingsState']==='ok'?'':'<p class="notice">Цены уточняйте у менеджера в WhatsApp.</p>';
?><!doctype html><html lang="ru"><head><?=retail_head($c['title'],$c['description'],'/')?></head><body>
<?=retail_header($currency)?>
<main>
<section class="hero"><div class="hero-text"><h1>Экипировка для единоборств</h1><p class="hero-lead">Кимоно для дзюдо, BJJ и карате, перчатки, шлемы и защита. Закажите в пару кликов — оформим в WhatsApp.</p><div class="hero-actions"><a class="button" href="#catalog">Смотреть каталог</a><a class="button button-light" href="https://wa.me/<?=re($c['whatsapp'])?>" target="_blank" rel="noopener">Написать в WhatsApp</a></div></div>
</section>
<section class="sports" aria-labelledby="sportsTitle"><div class="section-head"><h2 id="sportsTitle">Виды спорта</h2><div class="sports-nav" hidden><button type="button" data-sports-scroll="-1" aria-label="Назад">‹</button><button type="button" data-sports-scroll="1" aria-label="Вперёд">›</button></div></div><div class="sports-grid"><?=$sports?></div></section>
<section id="catalog" class="catalog"><div class="section-head"><p class="kicker">Каталог</p><h2>Выберите экипировку</h2></div><?=$hidden?>
<div class="catalog-tools"><label class="search"><span class="visually-hidden">Поиск</span><input id="search" type="search" placeholder="Поиск: кимоно, перчатки, бренд, артикул…" autocomplete="off"></label><label class="sort"><span class="visually-hidden">Сортировка</span><select id="sort"><option value="rank">Популярные</option><option value="asc">Сначала дешевле</option><option value="desc">Сначала дороже</option></select></label></div>
<div class="chips" role="group" aria-label="Вид спорта"><?=$chips?></div>
<?=$subs?>
<div class="filters"><label><span>Бренд</span><select id="brandFilter"><option value="">Все бренды</option></select></label><label><span>Размер</span><select id="sizeFilter"><option value="">Все размеры</option></select></label><button id="resetFilters" class="button-ghost" type="button" hidden>Сбросить фильтры</button></div>
<p id="resultCount" class="result-count"><?=count($products)?> товаров</p>
<div id="grid" class="grid"><?=$cards?></div>
<p id="emptyResult" class="notice" hidden>Ничего не нашлось. Напишите нам в WhatsApp — подберём.</p>
<div class="more"><button id="showMore" class="button button-light" type="button" hidden>Показать ещё</button></div></section>
<section class="terms-teaser"><div><h2>Оплата, доставка и обмен</h2><p>Доставка по всему миру: Алматы — 1 день, Казахстан — 1–3 дня, Россия — около 2 недель. Kaspi Pay и рассрочка Kaspi. Обмен и возврат 30 дней.</p></div><a class="button button-light" href="/delivery.php">Подробнее</a></section>
<?=retail_wholesale_banner()?>
</main>
<?=retail_footer()?>
<?=retail_page_end($currency)?>
</body></html>
