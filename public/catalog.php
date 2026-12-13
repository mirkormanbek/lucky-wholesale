<?php
declare(strict_types=1);
// "Каталог" for the wholesale site (owner, 13.12.2026): sports with picture tiles of their subcategories; a tile opens
// the catalog with that category chosen (/?category=<id>#catalog, already supported by app.js). Only products shown
// on the wholesale site are counted (visibility rules apply), with the category a customer sees.
require __DIR__.'/storefront-views.php';require_once __DIR__.'/catalog-tree.php';
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: public, max-age=300');
$config=require __DIR__.'/site-config.php';$data=storefront_data('opt');
$products=array_map(fn($p)=>array_merge($p,['categoryIds'=>!empty($p['categoryFixed'])?$p['categoryIds']:storefront_refined_categories($p)]),$data['products']);
usort($products,fn($a,$b)=>(($a['popularityRank']??PHP_INT_MAX)<=>($b['popularityRank']??PHP_INT_MAX))?:strcmp((string)($a['title']??''),(string)($b['title']??'')));
$tree=catalog_tree($products,$data['categories'],fn($p)=>storefront_image((string)(sf_photos($p,1)[0]??'')));
$word=fn(int $n)=>$n%10===1&&$n%100!==11?'модель':($n%10>=2&&$n%10<=4&&($n%100<10||$n%100>=20)?'модели':'моделей');
$link=fn(string $id)=>'/?category='.rawurlencode($id).'#catalog';
$tile=fn(string $href,string $name,int $n,string $photo)=>'<a class="cat-tile" href="'.sf_e($href).'"><span class="cat-photo">'.($photo?'<img src="'.sf_e($photo).'" alt="" loading="lazy">':'').'</span><span class="cat-name">'.sf_e($name).'</span><span class="cat-count">'.$n.' '.$word($n).'</span></a>';
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><?=sf_meta('Каталог оптом — Lucky','Оптовый каталог Lucky для клубов, тренеров и магазинов: '.implode(', ',array_map(fn($g)=>$g['name'],array_slice($tree['groups'],0,8))).'. '.$tree['total'].' моделей, склады в Москве и Алматы.','/catalog')?><link rel="icon" href="/clover.svg"><link rel="stylesheet" href="/styles.css?v=leads-seo-v1"><link rel="stylesheet" href="/leads.css?v=8"></head><body>
<header class="site-header product-header"><a class="brand" href="/"><img class="brand-logo" src="/lucky-logo.svg" alt="Lucky"><span class="brand-mode">ОПТОМ</span></a><a class="product-back" href="/#catalog">Все товары →</a></header>
<main class="product-page catalog-page"><nav class="product-breadcrumbs" aria-label="Хлебные крошки"><a href="/">Главная</a><span aria-hidden="true">/</span><span>Каталог</span></nav>
<div class="cat-page-head"><h1>Каталог</h1><p><?=$tree['total']?> моделей · цены для клубов и тренеров от <?=(int)$config['minimumQuantity']?> шт. · склады в Москве и Алматы</p></div>
<nav class="cat-jump" aria-label="Разделы"><?php foreach($tree['groups'] as $g):?><a href="#cat-<?=sf_e($g['id'])?>"><?=sf_e($g['name'])?></a><?php endforeach;?></nav>
<?php foreach($tree['groups'] as $g):?>
<section class="cat-group" id="cat-<?=sf_e($g['id'])?>" aria-labelledby="cat-h-<?=sf_e($g['id'])?>">
<div class="cat-group-head"><h2 id="cat-h-<?=sf_e($g['id'])?>"><a href="<?=sf_e($link($g['id']))?>"><?=sf_e($g['name'])?></a></h2><a class="cat-all" href="<?=sf_e($link($g['id']))?>">Все <?=$g['count']?> →</a></div>
<div class="cat-tiles"><?php if(count($g['subs'])>1){foreach($g['subs'] as $x)echo $tile($link($x['key']),$x['name'],$x['count'],$x['photo']);}else echo $tile($link($g['id']),$g['subs'][0]['name']??$g['name'],$g['count'],$g['photo']);?></div>
</section>
<?php endforeach;?>
<p class="product-page-note">Нужна форма с логотипом клуба? <a href="/club-uniform">Форма для клуба</a> · Магазинам и дилерам — индивидуальный оптовый прайс: <a href="<?=sf_e($config['whatsapp'])?>" target="_blank" rel="noopener">WhatsApp</a></p>
</main>
<footer class="product-page-footer"><a href="/privacy.php">Обработка персональных данных</a> · <a href="<?=sf_e($config['whatsapp'])?>">WhatsApp</a> · <a href="<?=sf_e($config['telegram'])?>">Telegram</a></footer><script type="module" src="/metrika.js?v=2"></script></body></html>
