<?php
declare(strict_types=1);
// «Частые вопросы» (owner, 15.12.2026). Answers come from the same settings as the rest of the site (delivery,
// payment and exchange rows of retail-config.php, the coach discount from the private settings); no new promises.
// FAQPage structured data for search engines.
require __DIR__.'/boot.php';
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: private, no-cache');header('Vary: Cookie');$currency=retail_currency();
$c=rc();$t=$c['terms'];$s=retail_settings();$pct=str_replace('.',',',(string)(($s['coachCodes']['discountPercent']??null)?:5));
$rows=fn(string $k)=>implode('; ',array_map(fn($r)=>$r[0].' — '.$r[1],$t[$k]['rows'])).'.';
$wa='https://wa.me/'.$c['whatsapp'];
// [question, answer text, optional link [text, href]]
$groups=[
 'Размеры'=>[
  ['Как выбрать размер кимоно?','Кимоно выбирают по росту. Измерьте рост без обуви и введите его в подборе размера на карточке кимоно или на странице «Размеры» — сайт покажет подходящий размер. Если сомневаетесь, напишите в WhatsApp, подскажем.',['Подобрать размер','/sizes']],
  ['Рост на границе двух размеров — какой брать?','Больший: после первых стирок кимоно может сесть на 3–5%.',null],
  ['Что делать, если размер не подошёл?','Поменяем: обмен и возврат — 30 дней, если на вещи нет следов носки. Напишите нам в WhatsApp.',null],
  ['Есть таблица размеров для печати?','Да, PDF «Измерь рост ребёнка» — можно распечатать или отправить в чат родителей.',['Открыть PDF',RETAIL_SIZE_PDF]],
 ],
 'Заказ и оплата'=>[
  ['Как оформить заказ?','Добавьте товары в корзину и нажмите «Оформить в WhatsApp» — откроется готовое сообщение с товарами и суммой. Размер, город и способ оплаты уточним в переписке. Нет WhatsApp — оставьте телефон или Telegram в корзине, мы напишем сами.',null],
  ['Как оплатить?',$rows('payment'),null],
  ['Можно купить в рассрочку?','Да, рассрочка Kaspi — оформляется в приложении Kaspi.',null],
  ['Как применить промокод или код тренера?','Введите код в корзине, в поле для кода, или назовите его при заказе в WhatsApp. В заказе действует один код, скидки не суммируются.',null],
 ],
 'Доставка'=>[
  ['Сколько идёт доставка?',$rows('delivery'),['Оплата и доставка','/delivery.php']],
  ['Доставляете в Россию и другие страны?','Да. В Россию — около 2 недель, в другие страны срок рассчитаем в WhatsApp.',null],
 ],
 'Обмен и возврат'=>[
  ['Можно вернуть или обменять товар?',$rows('exchange'),null],
  ['Что делать, если пришёл брак?','Напишите нам в WhatsApp с фото — заменим за свой счёт.',null],
 ],
 'Тренерам и клубам'=>[
  ['Есть скидки для учеников тренера?','Да. По личному коду тренера родители получают −'.$pct.'% на заказ, а тренер — вознаграждение.',['Программа для тренеров','/coaches']],
  ['Нужно больше 5 штук на клуб или магазин?','Для заказов от 5 штук — оптовые цены, скидка от суммы заказа и форма с логотипом клуба на оптовом сайте.',['Оптом для клубов и магазинов',$c['optUrl']]],
 ],
];
$ld=['@context'=>'https://schema.org','@type'=>'FAQPage','mainEntity'=>[]];
foreach($groups as $items)foreach($items as [$q,$a])$ld['mainEntity'][]=['@type'=>'Question','name'=>$q,'acceptedAnswer'=>['@type'=>'Answer','text'=>$a]];
?><!doctype html><html lang="ru"><head><?=retail_head('Частые вопросы — Lucky Sport','Ответы на частые вопросы: как выбрать размер кимоно, оплата Kaspi и рассрочка, сроки доставки по Казахстану и в Россию, обмен и возврат 30 дней.','/faq')?><script type="application/ld+json"><?=retail_json($ld)?></script><script type="application/ld+json"><?=retail_json(retail_breadcrumbs([['Главная','/'],['Частые вопросы','/faq']]))?></script></head><body>
<?=retail_header($currency)?>
<main class="info-page faq-page">
<section class="info-hero"><p class="kicker">Помощь</p><h1>Частые вопросы</h1><p class="info-lead">Не нашли ответ? Напишите нам — ответим и подберём размер.</p>
<a class="button button-whatsapp-inline" href="<?=re($wa.'?text='.rawurlencode('Здравствуйте! У меня вопрос: '))?>" target="_blank" rel="noopener" data-goal="faq_whatsapp">Спросить в WhatsApp</a></section>
<nav class="size-tabs" aria-label="Темы"><?php $i=0;foreach(array_keys($groups) as $g):?><a href="#faq-<?=++$i?>"><?=re($g)?></a><?php endforeach;?></nav>
<?php $i=0;foreach($groups as $g=>$items):?>
<section class="info-block faq-group" id="faq-<?=++$i?>"><h2><?=re($g)?></h2>
<?php foreach($items as [$q,$a,$link]):?><details class="faq-item"><summary><?=re($q)?></summary><div><p><?=re($a)?></p><?php if($link):?><p><a href="<?=re($link[1])?>"<?=strpos($link[1],'http')===0||substr($link[1],-4)==='.pdf'?' target="_blank" rel="noopener"':''?>><?=re($link[0])?> →</a></p><?php endif;?></div></details><?php endforeach;?>
</section>
<?php endforeach;?>
</main>
<?=retail_footer()?>
<?=retail_page_end($currency)?>
</body></html>
