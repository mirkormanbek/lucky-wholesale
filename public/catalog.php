<?php
declare(strict_types=1);
// "Каталог" for the wholesale site (owner, 13.12.2026): sports with picture tiles of their subcategories.
// SEO (15.12.2026): every sport and subcategory has its own page /catalog/<id> with its products, a search name
// ("Кимоно для дзюдо оптом", catalog-seo.php), breadcrumbs and structured data. Only products shown on the wholesale
// site are counted (visibility rules apply), with the category a customer sees.
require __DIR__.'/storefront-views.php';require_once __DIR__.'/catalog-tree.php';
header('Content-Type: text/html; charset=utf-8');
$config=require __DIR__.'/site-config.php';$data=storefront_data('opt');$seo=require __DIR__.'/catalog-seo.php';
$products=array_map(fn($p)=>array_merge($p,['categoryIds'=>!empty($p['categoryFixed'])?$p['categoryIds']:storefront_refined_categories($p)]),$data['products']);
usort($products,fn($a,$b)=>(($a['popularityRank']??PHP_INT_MAX)<=>($b['popularityRank']??PHP_INT_MAX))?:strcmp((string)($a['title']??''),(string)($b['title']??'')));
$tree=catalog_tree($products,$data['categories'],fn($p)=>storefront_image((string)(sf_photos($p,1)[0]??'')));
$word=fn(int $n)=>$n%10===1&&$n%100!==11?'модель':($n%10>=2&&$n%10<=4&&($n%100<10||$n%100>=20)?'модели':'моделей');
$link=fn(string $id)=>'/catalog/'.rawurlencode($id);
$tile=fn(string $href,string $name,int $n,string $photo)=>'<a class="cat-tile" href="'.sf_e($href).'"><span class="cat-photo">'.($photo?'<img src="'.sf_e($photo).'" alt="'.sf_e($name).'" loading="lazy">':'').'</span><span class="cat-name">'.sf_e($name).'</span><span class="cat-count">'.$n.' '.$word($n).'</span></a>';
$o=$config['origin'];$min=(int)$config['minimumQuantity'];
$crumbsLd=function(array $crumbs)use($o){$i=0;return ['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>array_map(function($c)use(&$i,$o){return ['@type'=>'ListItem','position'=>++$i,'name'=>$c[0],'item'=>$o.$c[1]];},$crumbs)];};
$crumbsHtml=function(array $crumbs){$h='<nav class="product-breadcrumbs" aria-label="Хлебные крошки">';foreach($crumbs as $i=>[$n,$p])$h.=($i?'<span aria-hidden="true">/</span>':'').($i<count($crumbs)-1?'<a href="'.sf_e($p).'">'.sf_e($n).'</a>':'<span>'.sf_e($n).'</span>');return $h.'</nav>';};
$head=fn(string $title,string $desc,string $path,array $ld)=>'<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'.sf_meta($title,$desc,$path).implode('',array_map(fn($x)=>'<script type="application/ld+json">'.sf_json($x).'</script>',$ld)).'<link rel="icon" href="/clover.svg"><link rel="stylesheet" href="/styles.css?v=leads-seo-v1"><link rel="stylesheet" href="/leads.css?v=10"></head><body>'
 .'<header class="site-header product-header"><a class="brand" href="/"><img class="brand-logo" src="/lucky-logo.svg" alt="Lucky"><span class="brand-mode">ОПТОМ</span></a><a class="product-back" href="/wholesale">Оптовикам →</a></header>';
$foot='<footer class="product-page-footer"><a href="/privacy.php">Обработка персональных данных</a> · <a href="'.sf_e($config['whatsapp']).'">WhatsApp</a> · <a href="'.sf_e($config['telegram']).'">Telegram</a></footer>';

$cat=is_string($_GET['cat']??null)?$_GET['cat']:'';
if($cat!==''){
 $found=catalog_tree_find($tree,$cat);
 if(!$found){http_response_code(404);header('Cache-Control: no-cache');echo $head('Раздел не найден — Lucky оптом','Раздел не найден.','/catalog/',[]),'<main class="product-page catalog-page"><h1>Раздел не найден</h1><p><a href="/catalog/">Весь каталог</a></p></main>',$foot,'</body></html>';exit;}
 // Prices depend on the chosen currency (cookie), as on product pages.
 header('Cache-Control: private, no-cache');header('Vary: Cookie');$currency=storefront_currency();
 $g=$found['group'];$x=$found['sub'];$key=$x?$x['key']:$g['id'];$ids=$x?$x['ids']:[$g['id']];
 $byId=[];foreach($data['categories'] as $c)$byId[$c['id']]=$c;
 $in=function(array $p)use($ids,$byId){foreach($p['categoryIds']??[] as $id){$n=0;while(is_string($id)&&isset($byId[$id])&&$n++<10){if(in_array($id,$ids,true))return true;$id=$byId[$id]['parentId']??null;}}return false;};
 $list=array_values(array_filter($products,$in));$n=count($list);
 $name=$seo[$key]['name']??($x?$x['name'].' · '.$g['name']:$g['name']);$intro=$seo[$key]['intro']??'';
 $crumbs=[['Главная','/'],['Каталог','/catalog/']];if($x&&count($g['subs'])>1)$crumbs[]=[$seo[$g['id']]['name']??$g['name'],$link($g['id'])];$crumbs[]=[$name,$link($key)];
 $items=[];foreach(array_slice($list,0,30) as $i=>$p)$items[]=['@type'=>'ListItem','position'=>$i+1,'url'=>$o.storefront_product_url($p),'name'=>(string)($p['title']??'')];
 $cards='';foreach($list as $p)$cards.=sf_card($p,$data['categories'],$currency);
 $subs='';if(!$x&&count($g['subs'])>1)foreach($g['subs'] as $s)$subs.=$tile($link($s['key']),$seo[$s['key']]['name']??$s['name'],$s['count'],$s['photo']);
 echo $head($name.' оптом — цены для клубов и магазинов | Lucky',$name.' оптом от '.$min.' шт.: '.$n.' '.$word($n).', склады в Москве и Алматы, доставка СДЭК и карго. Цены в ₽ и ₸ для клубов, спортшкол и магазинов.',$link($key),[$crumbsLd($crumbs),['@context'=>'https://schema.org','@type'=>'ItemList','name'=>$name.' оптом','numberOfItems'=>$n,'itemListElement'=>$items]]);
 echo '<main class="product-page catalog-page cat-landing">',$crumbsHtml($crumbs),'<div class="cat-page-head"><h1>',sf_e($name),' оптом</h1><p>',$intro!==''?sf_e($intro).' ':'','Цены для клубов и тренеров от ',$min,' шт., склады в Москве и Алматы. ',$n,' ',$word($n),'.</p>',
  '<div class="uniform-actions"><button class="dialog-primary" type="button" data-request-product="category-',sf_e($key),'" data-request-title="',sf_e($name.' оптом'),'" data-goal="category_price_request">Получить прайс</button><a class="product-page-chat" href="/wholesale">Скидки от суммы заказа</a></div></div>';
 if($subs!=='')echo '<div class="cat-tiles">',$subs,'</div>';
 echo '<div class="product-grid cat-products">',$cards,'</div>';
 echo '<p class="product-page-note">Нужна форма с логотипом клуба? <a href="/club-uniform">Форма для клуба</a> · Магазинам и селлерам — <a href="/wholesale">условия для оптовиков</a></p></main>',sf_form(),$foot,'<script type="module" src="/leads.js?v=4"></script><script type="module" src="/metrika.js?v=2"></script></body></html>';
 exit;
}

header('Cache-Control: public, max-age=300');
echo $head('Каталог оптом — Lucky','Оптовый каталог Lucky для клубов, тренеров и магазинов: '.implode(', ',array_map(fn($g)=>$g['name'],array_slice($tree['groups'],0,8))).'. '.$tree['total'].' моделей, склады в Москве и Алматы.','/catalog/',[$crumbsLd([['Главная','/'],['Каталог','/catalog/']])]);
?>
<main class="product-page catalog-page"><nav class="product-breadcrumbs" aria-label="Хлебные крошки"><a href="/">Главная</a><span aria-hidden="true">/</span><span>Каталог</span></nav>
<div class="cat-page-head"><h1>Каталог</h1><p><?=$tree['total']?> моделей · цены для клубов и тренеров от <?=$min?> шт. · склады в Москве и Алматы</p></div>
<nav class="cat-jump" aria-label="Разделы"><?php foreach($tree['groups'] as $g):?><a href="#cat-<?=sf_e($g['id'])?>"><?=sf_e($g['name'])?></a><?php endforeach;?></nav>
<?php foreach($tree['groups'] as $g):?>
<section class="cat-group" id="cat-<?=sf_e($g['id'])?>" aria-labelledby="cat-h-<?=sf_e($g['id'])?>">
<div class="cat-group-head"><h2 id="cat-h-<?=sf_e($g['id'])?>"><a href="<?=sf_e($link($g['id']))?>"><?=sf_e($g['name'])?></a></h2><a class="cat-all" href="<?=sf_e($link($g['id']))?>">Все <?=$g['count']?> →</a></div>
<div class="cat-tiles"><?php if(count($g['subs'])>1){foreach($g['subs'] as $x)echo $tile($link($x['key']),$x['name'],$x['count'],$x['photo']);}else echo $tile($link($g['id']),$g['subs'][0]['name']??$g['name'],$g['count'],$g['photo']);?></div>
</section>
<?php endforeach;?>
<p class="product-page-note">Нужна форма с логотипом клуба? <a href="/club-uniform">Форма для клуба</a> · Магазинам и селлерам — <a href="/wholesale">условия для оптовиков</a></p>
</main>
<?=$foot?><script type="module" src="/metrika.js?v=2"></script></body></html>
