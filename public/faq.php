<?php
declare(strict_types=1);
// «Частые вопросы» for wholesale buyers (owner, 15.12.2026). Answers use the site's own settings (site-config.php:
// minimum order, terms, discount steps) and facts the owner confirmed; no new promises. FAQPage structured data.
require __DIR__.'/storefront-views.php';require_once __DIR__.'/wholesale-terms.php';
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: public, max-age=300');
$config=require __DIR__.'/site-config.php';$min=(int)$config['minimumQuantity'];$dealer=(int)$config['dealerQuantity'];
$num=fn(int $v)=>number_format($v,0,',',' ');$pct=fn(float $v)=>str_replace('.',',',(string)(floor($v)===$v?(int)$v:$v));
$steps=wholesale_discounts($config);$ind=(int)($config['orderDiscountIndividualFromRub']??0);
$scale=implode('; ',array_map(fn($s)=>'от '.$num($s['fromRub']).' ₽ — '.$pct($s['percent']).'%',$steps)).($ind?'; от '.$num($ind).' ₽ — индивидуально':'').'.';
// [question, answer, optional link [text, href]]
$groups=[
 'Условия'=>[
  ['Какой минимальный заказ?','От '.$min.' штук. Наличие моделей и размеров подскажет менеджер.',null],
  ['Кто может покупать оптом?','Клубы, спортшколы, федерации, тренеры, магазины и селлеры маркетплейсов.',['Оптовикам','/wholesale']],
  ['Как получить прайс?','Оставьте заявку на сайте или напишите в WhatsApp / Telegram. В рабочее время менеджер пришлёт прайс и наличие, обычно в течение часа.',null],
 ],
 'Цены и скидки'=>[
  ['Какие цены указаны на сайте?','Цена для клубов и тренеров при заказе от '.$min.' шт., в рублях, тенге или долларах — валюту можно переключить.',null],
  ['Есть скидки за объём?',$steps?'Да, скидка от суммы заказа от розничной цены: '.$scale.' Скидка не суммируется с акциями и промокодами.':'Да, точную цену для вашего объёма пришлёт менеджер.',['Скидки от суммы заказа','/wholesale']],
  ['Магазинам и дилерам — особые условия?','Да. Магазинам, дилерам и при заказе от '.$dealer.' шт. — индивидуальный оптовый прайс по запросу.',null],
 ],
 'Кимоно и размеры'=>[
  ['Как подобрать размеры на команду?','По росту каждого спортсмена; если ребёнок крупнее или худее сверстников — учитываем и вес. Пришлите список «рост — вес», менеджер подберёт размеры по таблице замеров.',null],
  ['Пояс входит в комплект с кимоно?','Нет, пояса продаются отдельно — разных цветов и длины, их можно добавить в тот же заказ.',null],
  ['Кимоно садится после стирки?','Хлопок после первых стирок может сесть на 3–5%. Стирать при 30 °C, без сушильной машины. Поэтому на границе двух размеров лучше брать больший.',null],
 ],
 'Оплата и документы'=>[
  ['Как оплатить заказ?','100% предоплата по счёту.',null],
  ['Выставляете счёт организации?','Да. Клиентам из России счёт выставляет юрлицо в России, клиентам из Казахстана — в Казахстане.',null],
  ['Даёте фото и документы для маркетплейсов?','Да, селлерам — фото для карточек и документы на товар по запросу.',null],
 ],
 'Доставка'=>[
  ['Откуда отгружаете?','Со складов в Москве и Алматы.',null],
  ['Как доставляете?','СДЭК или карго. Срок и стоимость зависят от склада и города — менеджер рассчитает при заказе.',null],
  ['Как часто бывают новые поставки?','Каждую неделю.',['Каталог','/catalog/']],
 ],
 'Форма с логотипом клуба'=>[
  ['Можно заказать форму с логотипом клуба?','Да: индивидуальный дизайн для кимоно, рашгардов, шорт, формы для бокса, защиты и аксессуаров — в цветах и с логотипом клуба.',['Форма для клуба','/club-uniform']],
  ['Сколько делается форма с логотипом?','Около 1,5 месяца от согласования макета до отгрузки. Именные нашивки — за 2 дня. Минимальный тираж зависит от модели — уточнит менеджер.',null],
 ],
];
$ld=['@context'=>'https://schema.org','@type'=>'FAQPage','mainEntity'=>[]];
foreach($groups as $items)foreach($items as [$q,$a])$ld['mainEntity'][]=['@type'=>'Question','name'=>$q,'acceptedAnswer'=>['@type'=>'Answer','text'=>$a]];
$wa=$config['whatsapp'].'?text='.rawurlencode('Здравствуйте! У меня вопрос по оптовому заказу: ');
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><?=sf_meta('Частые вопросы об оптовых заказах — Lucky','Минимальный заказ от '.$min.' шт., скидки от суммы заказа, счёт для организаций в России и Казахстане, склады в Москве и Алматы, доставка СДЭК и карго, форма с логотипом клуба.','/faq')?><script type="application/ld+json"><?=sf_json($ld)?></script><link rel="icon" href="/clover.svg"><link rel="stylesheet" href="/styles.css?v=leads-seo-v1"><link rel="stylesheet" href="/leads.css?v=10"></head><body>
<header class="site-header product-header"><a class="brand" href="/"><img class="brand-logo" src="/lucky-logo.svg" alt="Lucky"><span class="brand-mode">ОПТОМ</span></a><a class="product-back" href="/catalog/">Каталог →</a></header>
<main class="product-page uniform-page faq-page"><nav class="product-breadcrumbs" aria-label="Хлебные крошки"><a href="/">Главная</a><span aria-hidden="true">/</span><span>Частые вопросы</span></nav>
<section class="uniform-hero"><p class="section-kicker">ВОПРОСЫ</p><h1>Частые вопросы об оптовых заказах</h1><p class="uniform-lead">Не нашли ответ — напишите менеджеру, ответим в рабочее время.</p>
<div class="uniform-actions"><button class="dialog-primary" type="button" data-request-product="faq-question" data-request-title="Вопрос по оптовому заказу" data-goal="faq_form">Задать вопрос</button><a class="product-page-chat" href="<?=sf_e($wa)?>" target="_blank" rel="noopener" data-goal="faq_whatsapp">WhatsApp</a><a class="product-page-chat" href="<?=sf_e($config['partnerTelegram'])?>" target="_blank" rel="noopener">Telegram</a></div></section>
<?php foreach($groups as $g=>$items):?>
<section class="faq-group"><h2><?=sf_e($g)?></h2>
<?php foreach($items as [$q,$a,$link]):?><details class="faq-item"><summary><?=sf_e($q)?></summary><div><p><?=sf_e($a)?></p><?php if($link):?><p><a href="<?=sf_e($link[1])?>"><?=sf_e($link[0])?> →</a></p><?php endif;?></div></details><?php endforeach;?>
</section>
<?php endforeach;?>
</main><?=sf_form()?>
<footer class="product-page-footer"><a href="/privacy.php">Обработка персональных данных</a> · <a href="<?=sf_e($config['whatsapp'])?>">WhatsApp</a> · <a href="<?=sf_e($config['telegram'])?>">Telegram</a></footer><script type="module" src="/leads.js?v=4"></script><script type="module" src="/metrika.js?v=2"></script></body></html>
