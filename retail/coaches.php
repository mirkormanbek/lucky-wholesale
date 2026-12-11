<?php
declare(strict_types=1);
// «Программа для тренеров» (owner, 11.12.2026). The parents' discount follows the private settings (/prices/,
// tab «Тренеры»); coach names and codes are never shown here. Payouts are tracked by the manager, not on the site.
require __DIR__.'/boot.php';
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: private, no-cache');header('Vary: Cookie');$currency=retail_currency();
$c=rc();$s=retail_settings();$pct=($s['coachCodes']['discountPercent']??null)?:5;$pctText=str_replace('.',',',(string)$pct);
$wa='https://wa.me/'.$c['whatsapp'].'?text='.rawurlencode("Здравствуйте! Хочу участвовать в программе для тренеров Lucky Sport.\nКлуб:\nГород:\nСтраница клуба или фото с тренировки:");
?><!doctype html><html lang="ru"><head><?=retail_head('Программа для тренеров — Lucky Sport','Личный код тренера: родителям −'.$pctText.'% на заказ, тренеру 10% от оплаченной суммы. Выплаты 2 раза в месяц.','/coaches')?></head><body>
<?=retail_header($currency)?>
<main class="info-page coaches-page">
<section class="info-hero"><p class="kicker">Программа для тренеров</p><h1>Ваш личный код — скидка ученикам и вознаграждение вам</h1>
<p class="info-lead"><b>Тренеры-партнёры Lucky Sport получают вознаграждение за рекомендации.</b> Родители ваших учеников заказывают экипировку по вашему коду со скидкой, а вы получаете процент от оплаченных заказов.</p>
<a class="button button-whatsapp-inline" href="<?=re($wa)?>" target="_blank" rel="noopener" data-goal="coach_apply">Подать заявку в WhatsApp</a></section>
<ul class="info-cards">
<li><b>−<?=re($pctText)?>%</b><span>родителям на заказ по коду тренера</span></li>
<li><b>10%</b><span>тренеру от оплаченной суммы заказов по его коду</span></li>
<li><b>2 раза в месяц</b><span>выплаты 1-го и 16-го числа, отчёт приходит в WhatsApp</span></li>
</ul>
<section class="info-block"><h2>Как это работает</h2><ol class="info-steps">
<li>Вы отправляете заявку в WhatsApp: клуб, город, страница клуба или фото с тренировки.</li>
<li>Мы проверяем данные и присылаем ваш личный код.</li>
<li>Родители вводят код в корзине на luckysport.kz или называют его при заказе в WhatsApp — и получают −<?=re($pctText)?>% на заказ.</li>
<li>Вы получаете 10% от оплаченной суммы. Выплаты — 1-го и 16-го числа, отчёт — в WhatsApp.</li>
</ol></section>
<section class="info-block"><h2>Где действует код</h2><ul class="info-list">
<li>На сайте luckysport.kz и в заказах через WhatsApp.</li>
<li>Не действует на Wildberries, Ozon и Kaspi.</li>
<li>Не суммируется с другими акциями и промокодами: в заказе действует что-то одно.</li>
</ul></section>
<section class="info-block"><h2>Правила</h2><ul class="info-list">
<li>Собственные заказы тренера не учитываются.</li>
<li>Код нельзя публиковать на купонных сайтах и в открытой рекламе.</li>
<li>При нарушении правил код отключается.</li>
</ul></section>
<section class="terms-teaser"><div><h2>Собираете заказ на клуб от 5 шт.?</h2><p>Оптовые цены — на opt.luckysport.kz.</p></div><a class="button" href="<?=re($c['optUrl'])?>" data-goal="coach_opt">Оптовый каталог →</a></section>
</main>
<?=retail_footer()?>
<?=retail_page_end($currency)?>
</body></html>
