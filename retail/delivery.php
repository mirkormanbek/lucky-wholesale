<?php
declare(strict_types=1);
require __DIR__.'/boot.php';
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: private, no-cache');header('Vary: Cookie');$currency=retail_currency();
?><!doctype html><html lang="ru"><head><?=retail_head('Доставка и оплата — Lucky Sport','Алматы — 1 день, Казахстан — 1–3 дня, Россия — около 2 недель. Kaspi Pay и рассрочка Kaspi. Обмен и возврат 30 дней.','/delivery.php')?></head><body>
<?=retail_header($currency)?>
<main><h1 class="visually-hidden">Доставка и оплата</h1><?=retail_terms()?><section class="terms-teaser"><div><h2>Остались вопросы?</h2><p>Напишите нам — ответим и подберём размер.</p></div><a class="button button-whatsapp-inline" href="https://wa.me/<?=re(rc()['whatsapp'])?>" target="_blank" rel="noopener">Написать в WhatsApp</a></section><?=retail_wholesale_banner()?></main>
<?=retail_footer()?>
<?=retail_page_end($currency)?>
</body></html>
