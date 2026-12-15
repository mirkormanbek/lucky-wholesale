<?php
declare(strict_types=1);
// Sitemap of the wholesale site: main pages, catalog sections (/catalog/<id>) and product pages of visible products.
require __DIR__.'/storefront-views.php';require_once __DIR__.'/catalog-tree.php';
header('Content-Type: application/xml; charset=utf-8');$c=require __DIR__.'/site-config.php';
$data=storefront_data('opt');
$products=array_map(fn($p)=>array_merge($p,['categoryIds'=>!empty($p['categoryFixed'])?$p['categoryIds']:storefront_refined_categories($p)]),$data['products']);
$tree=catalog_tree($products,$data['categories'],fn($p)=>'');
$urls=['/','/catalog/','/wholesale','/faq','/club-uniform'];
foreach($tree['groups'] as $g){$urls[]='/catalog/'.$g['id'];if(count($g['subs'])>1)foreach($g['subs'] as $s)$urls[]='/catalog/'.$s['key'];}
foreach($data['products'] as $p)$urls[]=storefront_product_url($p);
echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach(array_unique($urls) as $u)echo '<url><loc>'.sf_e($c['origin'].$u).'</loc></url>';
echo '</urlset>';
