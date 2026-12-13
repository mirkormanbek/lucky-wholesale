<?php
declare(strict_types=1);
// "Каталог" (owner, 13.12.2026: "с каталогом легче сайт воспринимается и покупатель легче находит что ему нужно"):
// every sport with its subcategories as picture tiles; each tile opens /catalog/<id> — the catalog with that filter.
require __DIR__.'/boot.php';require_once retail_opt_root().'/catalog-tree.php';
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: private, no-cache');header('Vary: Cookie');
$c=rc();$data=retail_data();$currency=retail_currency();
$products=$data['products'];usort($products,fn($a,$b)=>(($a['popularity']??PHP_INT_MAX)<=>($b['popularity']??PHP_INT_MAX))?:strcmp($a['title'],$b['title']));
$tree=catalog_tree($products,$data['categories'],fn($p)=>(string)($p['photos'][0]??''));
$word=fn(int $n)=>$n%10===1&&$n%100!==11?'товар':($n%10>=2&&$n%10<=4&&($n%100<10||$n%100>=20)?'товара':'товаров');
$tile=function(string $href,string $name,int $n,string $photo,string $class='')use($word):string{
 return '<a class="cat-tile'.($class?' '.$class:'').'" href="'.re($href).'"><span class="cat-photo">'.($photo?'<img src="'.re($photo).'" alt="" loading="lazy">':'').'</span><span class="cat-name">'.re($name).'</span><span class="cat-count">'.$n.' '.$word($n).'</span></a>';
};
?><!doctype html><html lang="ru"><head><?=retail_head('Каталог экипировки — Lucky Sport','Каталог Lucky Sport: '.implode(', ',array_map(fn($g)=>$g['name'],array_slice($tree['groups'],0,8))).'. Перчатки, кимоно, шлемы, защита и другое — '.$tree['total'].' товаров.','/catalog')?></head><body>
<?=retail_header($currency)?>
<main class="catalog-index">
<nav class="breadcrumbs" aria-label="Хлебные крошки"><a href="/">Главная</a><span aria-hidden="true">/</span><span>Каталог</span></nav>
<div class="section-head"><h1>Каталог</h1><a class="button button-light" href="/#catalog">Все товары · <?=$tree['total']?></a></div>
<nav class="cat-jump" aria-label="Разделы"><?php foreach($tree['groups'] as $g):?><a href="#cat-<?=re($g['id'])?>"><?=re($g['name'])?></a><?php endforeach;?></nav>
<?php foreach($tree['groups'] as $g):?>
<section class="cat-group" id="cat-<?=re($g['id'])?>" aria-labelledby="cat-h-<?=re($g['id'])?>">
<div class="cat-group-head"><h2 id="cat-h-<?=re($g['id'])?>"><a href="/catalog/<?=re($g['id'])?>"><?=re($g['name'])?></a></h2><a class="cat-all" href="/catalog/<?=re($g['id'])?>">Все <?=$g['count']?> →</a></div>
<div class="cat-tiles"><?php if(count($g['subs'])>1){foreach($g['subs'] as $x)echo $tile('/catalog/'.$x['key'],$x['name'],$x['count'],$x['photo']);}else echo $tile('/catalog/'.$g['id'],$g['subs'][0]['name']??$g['name'],$g['count'],$g['photo']);?></div>
</section>
<?php endforeach;?>
</main>
<?=retail_footer()?>
<?=retail_page_end($currency)?>
</body></html>
