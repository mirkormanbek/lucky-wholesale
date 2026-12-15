<?php
declare(strict_types=1);
require __DIR__.'/boot.php';require_once retail_opt_root().'/catalog-tree.php';
header('Content-Type: application/xml; charset=utf-8');
$o=rc()['origin'];echo '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>'.re($o.'/').'</loc></url>';foreach(['/catalog','/delivery.php','/sizes','/faq','/coaches'] as $u)echo '<url><loc>'.re($o.$u).'</loc></url>';
// Every sport and subcategory page (/catalog/<id>), only those with products.
$tree=catalog_tree(retail_data()['products'],retail_data()['categories'],fn($p)=>'');foreach($tree['groups'] as $g){echo '<url><loc>'.re($o.'/catalog/'.$g['id']).'</loc></url>';if(count($g['subs'])>1)foreach($g['subs'] as $x)echo '<url><loc>'.re($o.'/catalog/'.$x['key']).'</loc></url>';}
foreach(retail_data()['products'] as $p)echo '<url><loc>'.re($o.retail_url($p)).'</loc></url>';
echo '</urlset>';
