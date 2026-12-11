<?php
declare(strict_types=1);
require __DIR__.'/boot.php';
header('Content-Type: application/xml; charset=utf-8');
$o=rc()['origin'];echo '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>'.re($o.'/').'</loc></url>';foreach(['/delivery.php','/sizes','/coaches'] as $u)echo '<url><loc>'.re($o.$u).'</loc></url>';
foreach(retail_data()['products'] as $p)echo '<url><loc>'.re($o.retail_url($p)).'</loc></url>';
echo '</urlset>';
