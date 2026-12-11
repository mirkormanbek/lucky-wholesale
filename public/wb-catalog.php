<?php
declare(strict_types=1);
require __DIR__ . '/warehouse/wb-pricing.php';
require_once __DIR__ . '/storefront-data.php';
// Published catalog only; safe for the additional GitHub Pages preview.
header('Access-Control-Allow-Origin: *');
try { warehouse_json(['products' => storefront_public_articles(visibility_filter(wb_public_products(), 'opt'))]); }
catch (Throwable $e) { warehouse_json(['error' => 'Каталог временно недоступен.'], 503); }
