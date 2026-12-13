<?php
declare(strict_types=1);
// Size guide: "рост → размер" and garment measurements for judo, BJJ and karate kimono (retail/sizes-data.php).
require __DIR__.'/boot.php';
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: private, no-cache');header('Vary: Cookie');$currency=retail_currency();
$c=rc();$charts=retail_sizes();
?><!doctype html><html lang="ru"><head><?=retail_head('Таблица размеров кимоно — Lucky Sport','Размер кимоно по росту и весу: дзюдо, BJJ (джиу-джитсу) и карате. Мерки куртки и штанов, PDF «Измерь рост ребёнка».','/sizes')?></head><body>
<?=retail_header($currency)?>
<main class="info-page sizes-page">
<section class="info-hero"><p class="kicker">Размеры</p><h1>Таблица размеров кимоно</h1>
<p class="info-lead">Размер выбирают по росту. Измерьте рост ребёнка без обуви и найдите его в таблице. Если рост на границе двух размеров или сомневаетесь — напишите в WhatsApp, подскажем.</p>
<div class="size-links"><a class="button" href="<?=RETAIL_SIZE_PDF?>" target="_blank" rel="noopener" data-goal="size_pdf_open">PDF «Измерь рост ребёнка»</a><a class="button button-ghost" href="<?=re(retail_size_pdf_share())?>" target="_blank" rel="noopener" data-goal="size_pdf_share">Отправить PDF в WhatsApp</a><a class="button button-whatsapp-inline" href="https://wa.me/<?=re($c['whatsapp'])?>?text=<?=rawurlencode('Здравствуйте! Помогите подобрать размер кимоно. Рост:')?>" target="_blank" rel="noopener" data-goal="size_whatsapp">Подобрать размер в WhatsApp</a></div></section>
<nav class="size-tabs" aria-label="Виды кимоно"><?php foreach($charts as $k=>$chart):?><a href="#<?=re($k)?>"><?=re($chart['title'])?></a><?php endforeach;?></nav>
<?php foreach($charts as $k=>$chart):?>
<section class="info-block size-section" id="<?=re($k)?>"><h2><?=re($chart['title'])?></h2>
<?=retail_size_picker($k)?><h3>Размер по росту и весу</h3><?=retail_size_fit_table($k)?><?=retail_size_notes($k)?>
<h3>Мерки кимоно</h3><?=retail_size_measure_table($k)?>
</section>
<?php endforeach;?>
</main>
<?=retail_footer()?>
<?=retail_page_end($currency)?>
</body></html>
