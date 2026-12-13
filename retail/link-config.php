<?php
declare(strict_types=1);
// Links page luckysport.kz/link (for bios in Instagram, TikTok, Threads, Telegram). Change texts and addresses here.
// "goal" — Yandex Metrika goal on click (retail counter, retail-config.php metrikaId). "until" — the button hides itself
// after this moment. Links to luckysport.kz and opt.luckysport.kz get the visitor's utm_* parameters added.
return [
 'title'=>'Lucky Sport — экипировка для единоборств',
 'subtitle'=>'Розница и опт для клубов и магазинов',
 'buttons'=>[
  ['text'=>'Заказать в WhatsApp','url'=>'https://wa.me/77066282203','goal'=>'link_whatsapp','style'=>'whatsapp'],
  ['text'=>'Каталог и цены','url'=>'https://luckysport.kz','goal'=>'link_catalog','style'=>'main'],
  ['text'=>'Новогодняя акция — промокод в наших постах','url'=>'https://luckysport.kz','goal'=>'link_promo','style'=>'promo','until'=>'2027-01-07T23:59:59+05:00'],
  ['text'=>'Оптом для клубов и магазинов','url'=>'https://opt.luckysport.kz','goal'=>'link_opt','style'=>'plain'],
 ],
 'marketplacesTitle'=>'Мы на маркетплейсах',
 'marketplaces'=>[
  ['text'=>'Wildberries','url'=>'https://www.wildberries.ru/seller/1270260','goal'=>'link_wildberries'],
  ['text'=>'Ozon','url'=>'https://ozon.kz/seller/lucky-sport/','goal'=>'link_ozon'],
  ['text'=>'Kaspi','url'=>'https://kaspi.kz/shop/m/30057071/products/','goal'=>'link_kaspi'],
 ],
 'social'=>[
  ['icon'=>'telegram','text'=>'Telegram','url'=>'https://t.me/zoneoflucky','goal'=>'link_telegram'],
  ['icon'=>'tiktok','text'=>'TikTok','url'=>'https://www.tiktok.com/@zoneoflucky','goal'=>'link_tiktok'],
  ['icon'=>'instagram','text'=>'Instagram','url'=>'https://www.instagram.com/luckysportkz','goal'=>'link_instagram'],
  ['icon'=>'threads','text'=>'Threads','url'=>'https://www.threads.com/@luckysportkz','goal'=>'link_threads'],
 ],
 // Our sites: visitor's UTM tags are carried over to these hosts.
 'utmHosts'=>['luckysport.kz','opt.luckysport.kz'],
];
