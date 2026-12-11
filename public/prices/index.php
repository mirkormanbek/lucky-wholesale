<?php
declare(strict_types=1);
// Owner's price page shell; data comes from api.php. Same access check as the API.
require dirname(__DIR__).'/price-admin-domain.php';
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('X-Robots-Tag: noindex');header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self'; script-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
try{price_admin_user();}catch(PriceAdminError $e){http_response_code($e->status);exit('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Цены</title><p style="font:16px system-ui;margin:24px">'.htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8').'</p>');}
$v=(string)@filemtime(__DIR__.'/prices.js').@filemtime(__DIR__.'/prices.css');
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Цены Lucky</title><link rel="stylesheet" href="prices.css?v=<?=htmlspecialchars($v)?>"></head>
<body><header class="top"><div><b>Цены Lucky</b><span id="who"></span></div><nav class="tabs" role="tablist">
<button data-tab="cats" class="on">Категории</button><button data-tab="products">Товары</button><button data-tab="dups">Возможные дубли</button><button data-tab="tiers">Скидки опта</button><button data-tab="promo">Промокоды</button><button data-tab="coaches">Тренеры</button><button data-tab="history">История</button><button data-tab="excel">Excel</button></nav></header>
<main id="app"><p class="muted">Загрузка…</p></main>
<div class="bar" id="bar" hidden><span id="barText"></span><button class="ghost" id="discard">Отменить</button><button class="primary" id="check">Проверить</button></div>
<dialog id="preview"><div class="dlg" id="previewBody"></div></dialog>
<script src="prices.js?v=<?=htmlspecialchars($v)?>"></script></body></html>
