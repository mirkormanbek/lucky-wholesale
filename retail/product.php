<?php
declare(strict_types=1);
require __DIR__.'/boot.php';
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: private, no-cache');header('Vary: Cookie');
$c=rc();$data=retail_data();$currency=retail_currency();
$slug=$_GET['slug']??'';$p=null;if(is_string($slug)&&strlen($slug)<200)foreach($data['products'] as $item)if($item['id']===$slug){$p=$item;break;}
if(!$p){http_response_code(404);?><!doctype html><html lang="ru"><head><?=retail_head('Товар не найден — Lucky Sport','Товар не найден.','/')?><meta name="robots" content="noindex"></head><body><?=retail_header($currency)?><main class="page-narrow"><h1>Товар не найден</h1><p>Возможно, он закончился. Посмотрите <a href="/#catalog">каталог</a> или напишите нам в WhatsApp.</p></main><?=retail_footer()?><?=retail_page_end($currency)?></body></html><?php exit;}
$description=trim(strip_tags($p['description']))?:$p['title'].' — купить в Lucky Sport.';
$meta=preg_replace('/\s+/u',' ',mb_substr($description,0,170));
$photos='';foreach($p['photos'] as $i=>$src)$photos.='<img src="'.re($src).'" alt="'.re($p['title']).'" loading="'.($i?'lazy':'eager').'">';
if($photos==='')$photos='<span class="no-photo">Фото скоро</span>';
$sizes='';foreach($p['sizes'] as $s)$sizes.='<button type="button" class="chip" data-size="'.re($s).'" aria-pressed="false">'.re($s).'</button>';
$colors='';foreach($p['colors'] as $s)$colors.='<button type="button" class="chip" data-color="'.re($s).'" aria-pressed="false">'.re($s).'</button>';
$schema=['@context'=>'https://schema.org','@type'=>'Product','name'=>$p['title'],'sku'=>$p['article']?:$p['id'],'brand'=>['@type'=>'Brand','name'=>$p['brand']],'description'=>$meta,'image'=>$p['photos'][0]??($c['origin'].'/clover.svg')];
if($p['price'])$schema['offers']=['@type'=>'Offer','priceCurrency'=>'KZT','price'=>$p['price']['KZT'],'availability'=>$p['onOrder']?'https://schema.org/PreOrder':'https://schema.org/InStock','url'=>$c['origin'].retail_url($p)];
$badges=($data['showInStock']?($p['onOrder']?'<span class="badge badge-order">Под заказ</span>':'<span class="badge badge-stock">В наличии</span>'):'');
require_once retail_opt_root().'/catalog-tree.php';$seo=require retail_opt_root().'/catalog-seo.php';$crumbs=[['Главная','/'],['Каталог','/catalog']];
foreach($p['categoryIds'] as $cid){$f=catalog_tree_find(retail_tree(),(string)$cid);if(!$f)continue;$crumbs[]=[$seo[$f['group']['id']]['name']??$f['group']['name'],'/catalog/'.$f['group']['id']];if($f['sub']&&count($f['group']['subs'])>1)$crumbs[]=[$seo[$f['sub']['key']]['name']??$f['sub']['name'],'/catalog/'.$f['sub']['key']];break;}
$crumbs[]=[$p['title'],retail_url($p)];$name=retail_product_name($p);$schema['name']=$name;
?><!doctype html><html lang="ru"><head><?=retail_head($name.' — купить в Алматы, цена | Lucky Sport',$meta,retail_url($p),$p['photos'][0]??'')?><script type="application/ld+json"><?=retail_json($schema)?></script><script type="application/ld+json"><?=retail_json(retail_breadcrumbs($crumbs))?></script></head><body>
<?=retail_header($currency)?>
<main class="product-page" data-product="<?=re($p['id'])?>">
<nav class="breadcrumbs" aria-label="Навигация"><?php foreach($crumbs as $i=>[$cn,$cp]):?><?php if($i):?><span>/</span><?php endif;?><?php if($i<count($crumbs)-1):?><a href="<?=re($cp)?>"><?=re($cn)?></a><?php else:?><span><?=re($cn)?></span><?php endif;?><?php endforeach;?></nav>
<div class="product-layout"><div class="product-gallery"><?=$photos?></div>
<section class="product-buy"><div class="badges"><?=$badges?></div><p class="product-brand"><?=re($p['brand'])?></p><h1><?=re($name)?></h1><?php if($p['article']!==''):?><p class="muted">Артикул: <?=re($p['article'])?></p><?php endif;?>
<p class="product-price big"<?=retail_price_attrs($p['price'])?>><?=re(retail_price_text($p['price'],$currency))?></p>

<?php if($sizes):?><div class="option"><p>Размер <span class="muted">— можно выбрать позже</span><?php if(retail_size_kind($p['categoryIds'])!==null):?> · <a href="#sizes">рост → размер</a><?php endif;?></p><div class="chips" data-option="size"><?=$sizes?></div></div><?php endif;?>
<?php if($colors):?><div class="option"><p>Цвет <span class="muted">— по желанию</span></p><div class="chips" data-option="color"><?=$colors?></div></div><?php endif;?>
<?php if($p['price']):?><div class="buy-row"><div class="qty" aria-label="Количество"><button type="button" data-qty="-1" aria-label="Меньше">−</button><input id="qty" type="number" min="1" max="999" value="1" inputmode="numeric" aria-label="Количество"><button type="button" data-qty="1" aria-label="Больше">+</button></div><button class="button add-to-cart" type="button" data-add="<?=re($p['id'])?>" data-with-options>В корзину</button></div>
<a id="buyWhatsapp" class="button button-whatsapp" href="https://wa.me/<?=re($c['whatsapp'])?>" target="_blank" rel="noopener" data-buy="<?=re($p['id'])?>">Купить в WhatsApp</a>
<?php else:?><a class="button button-whatsapp" href="https://wa.me/<?=re($c['whatsapp'])?>?text=<?=rawurlencode('Здравствуйте! Подскажите цену: '.$p['title'].($p['article']!==''?' ('.$p['article'].')':''))?>" target="_blank" rel="noopener">Узнать цену в WhatsApp</a><?php endif;?>
<?=retail_terms(true)?>
<h2>Описание</h2><p class="description"><?=nl2br(re($description))?></p>
<?php if(($sizeBlock=retail_size_block($p))!==''):?><?=$sizeBlock?><?php elseif($p['sizes']):?><h2>Размеры</h2><p class="muted"><?=re(implode(', ',$p['sizes']))?></p><?php endif;?>
</section></div>
<?=retail_wholesale_banner()?>
</main>
<?=retail_footer()?>
<?=retail_page_end($currency)?>
</body></html>
