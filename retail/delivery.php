<?php
declare(strict_types=1);
require __DIR__.'/boot.php';
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: private, no-cache');header('Vary: Cookie');$currency=retail_currency();
?><!doctype html><html lang="ru"><head><?=retail_head('Оплата, доставка и обмен — Lucky Sport','Доставка по Казахстану и в Россию (СДЭК), оплата любым удобным способом, обмен размера 14 дней, именная нашивка.','/delivery.php')?></head><body>
<?=retail_header($currency)?>
<main><?=retail_terms()?><section class="terms-teaser"><div><h2>Остались вопросы?</h2><p>Напишите нам — ответим и подберём размер.</p></div><a class="button button-whatsapp-inline" href="https://wa.me/<?=re(rc()['whatsapp'])?>" target="_blank" rel="noopener">Написать в WhatsApp</a></section><?=retail_wholesale_banner()?></main>
<?=retail_footer()?>
<?=retail_page_end($currency)?>
</body></html>
