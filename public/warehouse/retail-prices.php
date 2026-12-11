<?php
declare(strict_types=1);
// Owner-only check of retail prices (luckysport.kz): products raised to the club "from 5 pcs" price, manual prices,
// products without a retail price, manual prices for unknown products. Behind the cabinet's protected folder.
require __DIR__.'/storage.php';
require_once dirname(__DIR__).'/retail-pricing.php';
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('X-Robots-Tag: noindex');
if(($_SERVER['REMOTE_USER']??'')!==WAREHOUSE_OWNER){http_response_code(403);exit('Страница доступна только владельцу.');}
$h=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$m=fn($v)=>$v===null?'—':number_format((float)$v,0,',',' ').' ₸';
$data=retail_catalog('https://opt.luckysport.kz',true);$rows=$data['report'];
$floored=array_filter($rows,fn($r)=>$r['floored']);$manual=array_filter($rows,fn($r)=>$r['source']==='manual');$none=array_filter($rows,fn($r)=>$r['retailKzt']===null);
$state=['ok'=>'прочитан','missing'=>'не найден — розничные цены скрыты','broken'=>'ошибка в файле или права не 600 — розничные цены скрыты'][$data['settingsState']]??$data['settingsState'];
$table=function(array $list,string $empty)use($h,$m){if(!$list)return '<p class="muted">'.$h($empty).'</p>';$o='<table><tr><th>Товар</th><th>Артикул</th><th>Розница</th><th>Клубная «от 5 шт.»</th><th>Источник</th></tr>';foreach($list as $r)$o.='<tr><td><a href="https://luckysport.kz/product/'.$h(rawurlencode($r['id'])).'" target="_blank" rel="noopener">'.$h($r['title']).'</a><br><small>'.$h($r['id']).'</small></td><td>'.$h($r['article']).'</td><td>'.$m($r['retailKzt']).'</td><td>'.$m($r['clubKzt']).'</td><td>'.($r['source']==='manual'?'ручная':($r['source']==='markup'?'наценка':'—')).($r['floored']?' → поднята до клубной':'').'</td></tr>';return $o.'</table>';};
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Розница: проверка цен</title><style>body{font-family:system-ui,sans-serif;margin:24px;color:#14171b;background:#f6f6f2}main{max-width:1100px;margin:auto}table{width:100%;border-collapse:collapse;background:#fff;margin:8px 0 28px}th,td{padding:8px 10px;border-bottom:1px solid #e3e4de;text-align:left;font-size:14px;vertical-align:top}th{background:#eceee6}small,.muted{color:#6a7177}.state{padding:12px 16px;border-radius:12px;background:#fff;border:1px solid #e3e4de}</style></head><body><main>
<h1>Розница: проверка цен</h1>
<p>Изменить наценки и цены опта и розницы: <a href="/prices/">страница цен</a> (отдельный вход владельца).</p>
<p class="state">Файл <code>retail-settings.json</code>: <b><?=$h($state)?></b>. Товаров в каталоге: <?=count($rows)?>. Акция: <?=$data['promo']?'включена':'выключена'?>. Метка «В наличии»: <?=$data['showInStock']?'показывается':'скрыта'?>.</p>
<h2>Розничная цена ниже клубной — показана клубная (<?=count($floored)?>)</h2><?=$table(array_values($floored),'Таких товаров нет.')?>
<h2>Ручные розничные цены (<?=count($manual)?>)</h2><?=$table(array_values($manual),'Ручных цен нет.')?>
<?php if($data['unknownManual']):?><h2>Ручные цены для неизвестных товаров</h2><p>Эти коды есть в <code>manualPriceKzt</code>, но таких товаров нет в каталоге: <?=$h(implode(', ',$data['unknownManual']))?>.</p><?php endif;?>
<h2>Без розничной цены — «Цена по запросу» (<?=count($none)?>)</h2><?=$table(array_values($none),'Таких товаров нет.')?>
</main></body></html>
