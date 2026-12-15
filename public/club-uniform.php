<?php
declare(strict_types=1);
// "Форма для клуба": individual design with the club logo for any equipment, not only judo (owner, 11.12 and 13.12.2026). The lead form is the shared one; leads sent
// from this page get the "ФОРМА ДЛЯ КЛУБА" mark in Telegram (lead-domain.php, by the page path).
require __DIR__.'/storefront-views.php';header('Content-Type: text/html; charset=utf-8');header('Cache-Control: public, max-age=300');
$config=require __DIR__.'/site-config.php';
$steps=[
 ['Дизайн','Пришлите логотип и расскажите, что нужно клубу — разработаем индивидуальный дизайн и покажем макет.'],
 ['Согласование','Утверждаем дизайн, модели, размеры и количество. Менеджер подскажет минимальный тираж.'],
 ['Производство','Шьём экипировку в цветах и с логотипом вашего клуба.'],
 ['Доставка','Отгружаем со складов в Москве или Алматы, доставка СДЭК или карго.'],
];
$facts=[['около 1,5 месяца','срок от согласования макета до отгрузки'],['уточнит менеджер','минимальный тираж — зависит от модели'],['за 2 дня','именные нашивки']];
$wa=$config['whatsapp'].'?text='.rawurlencode('Здравствуйте! Интересует форма с логотипом клуба.');
// Equipment groups from the catalog; the exact list for a club is agreed with the manager.
$kinds=['Кимоно для дзюдо, BJJ, карате и самбо','Рашгарды и шорты','Форма для бокса и кикбоксинга','Перчатки, шлемы и защита','Пояса, сумки и аксессуары'];
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><?=sf_meta('Форма и экипировка с логотипом клуба — Lucky оптом','Индивидуальный дизайн формы и экипировки с логотипом клуба: кимоно, рашгарды, шорты, форма для бокса, защита. Срок около 1,5 месяца, именные нашивки за 2 дня.','/club-uniform')?><link rel="icon" href="/clover.svg"><link rel="stylesheet" href="/styles.css?v=leads-seo-v1"><link rel="stylesheet" href="/leads.css?v=10"></head><body>
<header class="site-header product-header"><a class="brand" href="/"><img class="brand-logo" src="/lucky-logo.svg" alt="Lucky"><span class="brand-mode">ОПТОМ</span></a><a class="product-back" href="/#catalog">← Весь каталог</a></header>
<main class="product-page uniform-page"><nav class="product-breadcrumbs" aria-label="Хлебные крошки"><a href="/">Главная</a><span aria-hidden="true">/</span><span>Форма для клуба</span></nav>
<section class="uniform-hero"><p class="section-kicker">ФОРМА ДЛЯ КЛУБА</p><h1>Форма и экипировка с логотипом клуба</h1><p class="uniform-lead">Для клубов, спортшкол и федераций: индивидуальный дизайн под любую экипировку — в цветах и с логотипом вашего клуба, плюс именные нашивки для спортсменов.</p>
<div class="uniform-actions"><button class="dialog-primary" type="button" data-request-product="club-uniform" data-request-title="Форма для клуба: экипировка с логотипом" data-goal="club_uniform_form">Оставить заявку</button><a class="product-page-chat" href="<?=sf_e($wa)?>" target="_blank" rel="noopener" data-goal="club_uniform_whatsapp">WhatsApp</a><a class="product-page-chat" href="<?=sf_e($config['telegram'])?>" target="_blank" rel="noopener" data-goal="club_uniform_telegram">Telegram</a></div></section>
<ul class="uniform-facts"><?php foreach($facts as [$big,$small]):?><li><b><?=sf_e($big)?></b><span><?=sf_e($small)?></span></li><?php endforeach;?></ul>
<h2>Что можно заказать</h2><ul class="uniform-kinds"><?php foreach($kinds as $k):?><li><?=sf_e($k)?></li><?php endforeach;?></ul><p class="uniform-kinds-note">Нужно что-то другое из каталога — спросите менеджера.</p>
<h2>Как это работает</h2><ol class="uniform-steps"><?php foreach($steps as $i=>[$title,$text]):?><li><span class="uniform-step-n"><?=$i+1?></span><div><h3><?=sf_e($title)?></h3><p><?=sf_e($text)?></p></div></li><?php endforeach;?></ol>
<p class="product-page-note">Нужна экипировка без логотипа? Смотрите <a href="/#catalog">оптовый каталог</a> — цены для клубов и тренеров при заказе от <?=(int)$config['minimumQuantity']?> шт.</p>
</main><?=sf_form()?>
<footer class="product-page-footer"><a href="/privacy.php">Обработка персональных данных</a> · <a href="<?=sf_e($config['whatsapp'])?>">WhatsApp</a> · <a href="<?=sf_e($config['telegram'])?>">Telegram</a></footer><script type="module" src="/leads.js?v=4"></script><script type="module" src="/metrika.js?v=2"></script></body></html>
