<?php
declare(strict_types=1);
// "Оптовикам" (owner, 13.12.2026): why buy wholesale from Lucky — facts, discount from the order sum (% off retail,
// never below the base price; wholesale-terms.php), who we work with, three steps and the lead form. Facts come from
// the owner; the number of models is counted from the catalog. No base prices, markups or partner terms here.
require __DIR__.'/storefront-views.php';require_once __DIR__.'/wholesale-terms.php';
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: public, max-age=300');
$config=require __DIR__.'/site-config.php';$data=storefront_data('opt');
$models=count($data['products']);$rate=$data['fx']['kztPerUnit']['RUB']??null;
$steps=wholesale_discounts($config);$individual=(int)($config['orderDiscountIndividualFromRub']??0);
$min=(int)$config['minimumQuantity'];
$num=fn(int $v)=>number_format($v,0,',',' ');
$pct=fn(float $v)=>str_replace('.',',',(string)(floor($v)===$v?(int)$v:$v));
$wa=$config['whatsapp'].'?text='.rawurlencode('Здравствуйте! Пришлите, пожалуйста, оптовый прайс.');
$facts=[['с 2013','года на рынке экипировки для единоборств'],['20 000+','кимоно в год продаём на маркетплейсах'],[$num($models),'моделей в каталоге'],['каждую неделю','новые поставки'],['2 склада','в Москве и Алматы']];
$who=[
 ['Магазинам','Весь ассортимент одним поставщиком: кимоно, форма, перчатки, шлемы, защита, аксессуары. Прайс и наличие — в день обращения.'],
 ['Клубам и спортшколам','Цены для клубов от '.$min.' шт., таблицы размеров для родителей, форма с логотипом клуба.'],
 ['Селлерам Wildberries и Ozon','Фото для карточек маркетплейсов и документы на товар, склад в Москве, отгрузки каждую неделю.'],
 ['Федерациям','Счёт и документы для организации, комплекты для сборных и турниров.'],
];
$how=[['Заявка','Оставьте телефон или напишите в WhatsApp / Telegram — что нужно и в каком количестве.'],['Прайс и консультация','Менеджер пришлёт прайс и наличие, поможет с размерами и подготовит счёт: юрлицо в России или в Казахстане.'],['Отгрузка','Со склада в Москве или Алматы, доставка СДЭК или карго. Дальше — повторные заказы по тем же условиям.']];
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><?=sf_meta('Оптовикам: скидка до '.$pct($steps?end($steps)['percent']:0).'% — Lucky оптом','Экипировка для единоборств оптом для магазинов, клубов и селлеров: '.$num($models).' моделей, новые поставки каждую неделю, склады в Москве и Алматы. Скидка от суммы заказа до '.$pct($steps?end($steps)['percent']:0).'%.','/wholesale')?><link rel="icon" href="/clover.svg"><link rel="stylesheet" href="/styles.css?v=leads-seo-v1"><link rel="stylesheet" href="/leads.css?v=10"></head><body>
<header class="site-header product-header"><a class="brand" href="/"><img class="brand-logo" src="/lucky-logo.svg" alt="Lucky"><span class="brand-mode">ОПТОМ</span></a><a class="product-back" href="/catalog/">Каталог →</a></header>
<main class="product-page uniform-page wholesale-page"><nav class="product-breadcrumbs" aria-label="Хлебные крошки"><a href="/">Главная</a><span aria-hidden="true">/</span><span>Оптовикам</span></nav>
<section class="uniform-hero"><p class="section-kicker">ОПТОВИКАМ</p><h1>Экипировка для единоборств оптом</h1><p class="uniform-lead">Для магазинов, клубов, спортшкол и селлеров маркетплейсов. Большой ассортимент в наличии, новые поставки каждую неделю, отгрузка со складов в Москве и Алматы.</p>
<div class="uniform-actions"><button class="dialog-primary" type="button" data-request-product="wholesale-price" data-request-title="Оптовый прайс" data-goal="wholesale_form">Получить прайс</button><a class="product-page-chat" href="<?=sf_e($wa)?>" target="_blank" rel="noopener" data-goal="wholesale_whatsapp">WhatsApp</a><a class="product-page-chat" href="<?=sf_e($config['partnerTelegram'])?>" target="_blank" rel="noopener" data-goal="wholesale_telegram">Telegram</a></div></section>
<ul class="wholesale-facts"><?php foreach($facts as [$big,$small]):?><li><b><?=sf_e($big)?></b><span><?=sf_e($small)?></span></li><?php endforeach;?></ul>
<?php if($steps):?>
<section class="wholesale-scale" aria-labelledby="scale-h"><h2 id="scale-h">Скидка от суммы заказа</h2>
<p class="wholesale-note">Чем больше заказ, тем ниже цена. Скидка считается от розничной цены <a href="https://luckysport.kz" target="_blank" rel="noopener">luckysport.kz</a>.</p>
<div class="wholesale-table"><table><thead><tr><th>Сумма заказа</th><th>Скидка</th></tr></thead><tbody>
<tr><td>от <?=$min?> шт.</td><td>цена для клубов — как в каталоге</td></tr>
<?php foreach($steps as $s):$kzt=wholesale_kzt_threshold($s['fromRub'],$rate);?><tr><td>от <?=$num($s['fromRub'])?> ₽<?php if($kzt):?> <small>≈ <?=$num($kzt)?> ₸</small><?php endif;?></td><td><b><?=$pct($s['percent'])?>%</b></td></tr><?php endforeach;?>
<?php if($individual>0):$kzt=wholesale_kzt_threshold($individual,$rate);?><tr><td>от <?=$num($individual)?> ₽<?php if($kzt):?> <small>≈ <?=$num($kzt)?> ₸</small><?php endif;?></td><td><b>индивидуально</b></td></tr><?php endif;?>
</tbody></table></div>
<p class="wholesale-small">Сумма — по розничным ценам до скидки. Скидка не суммируется с акциями и промокодами. Точную цену каждой позиции менеджер пришлёт в прайсе.</p></section>
<?php endif;?>
<h2>С кем работаем</h2><div class="wholesale-who"><?php foreach($who as [$t,$x]):?><article><h3><?=sf_e($t)?></h3><p><?=sf_e($x)?></p></article><?php endforeach;?></div>
<p class="uniform-kinds-note">Клубам: <a href="/club-uniform">форма с логотипом клуба</a> · Тренерам: <a href="https://luckysport.kz/coaches" target="_blank" rel="noopener">программа для тренеров</a> · <a href="/faq">Частые вопросы</a></p>
<h2>Как начать</h2><ol class="uniform-steps"><?php foreach($how as $i=>[$t,$x]):?><li><span class="uniform-step-n"><?=$i+1?></span><div><h3><?=sf_e($t)?></h3><p><?=sf_e($x)?></p></div></li><?php endforeach;?></ol>
<h2>Условия</h2><ul class="uniform-kinds"><?php foreach($config['terms'] as $t):?><li><?=sf_e($t)?></li><?php endforeach;?></ul>
<section class="wholesale-cta"><div><h2>Пришлём прайс в течение часа</h2><p>В рабочее время. Напишите, что нужно — подберём по наличию на складах.</p></div><div class="uniform-actions"><button class="dialog-primary" type="button" data-request-product="wholesale-price" data-request-title="Оптовый прайс" data-goal="wholesale_form">Получить прайс</button><a class="product-page-chat" href="<?=sf_e($wa)?>" target="_blank" rel="noopener" data-goal="wholesale_whatsapp">WhatsApp</a></div></section>
</main><?=sf_form()?>
<footer class="product-page-footer"><a href="/privacy.php">Обработка персональных данных</a> · <a href="<?=sf_e($config['whatsapp'])?>">WhatsApp</a> · <a href="<?=sf_e($config['telegram'])?>">Telegram</a></footer><script type="module" src="/leads.js?v=4"></script><script type="module" src="/metrika.js?v=2"></script></body></html>
