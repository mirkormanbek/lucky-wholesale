<?php
declare(strict_types=1);
// Public settings of the retail site luckysport.kz: contacts, texts, promo dates. Prices, markups, manual prices,
// the promo on/off switch and availability live in the private retail-settings.json (never here, never in Git).
return [
 'origin'=>'https://luckysport.kz',
 'optUrl'=>'https://opt.luckysport.kz',
 // Product photos are served by the wholesale site (same catalog).
 'assetOrigin'=>'https://opt.luckysport.kz',
 'whatsapp'=>'77066282203','whatsappDisplay'=>'+7 706 628 22 03','telegram'=>'kushkop',
 // Retail Yandex Metrika counter (numeric ID). Empty: Metrika is off. Goals: whatsapp_order, retail_lead_sent, promo_applied,
 // promo_<code> per promo code, link_* on /link (see docs/RETAIL.md).
 'metrikaId'=>'115048436',
 // Search engine ownership codes (Google Search Console, Yandex Webmaster; public meta tags). Empty: no tag.
 'searchVerification'=>['google'=>'8c7WL9USsA_l06XsOJ3-XoEyRExwWuNTCt1KreUpME8','yandex'=>'ba5909abe9ff121e'],
 'title'=>'Lucky Sport — экипировка для единоборств',
 'description'=>'Кимоно для дзюдо, BJJ и карате, перчатки, шлемы и защита. Доставка по Казахстану, России и в другие страны. Kaspi Pay и рассрочка Kaspi. Обмен и возврат 30 дней.',
 'tagline'=>'Экипировка для единоборств.',
 // Promo codes, discount and end date are private (retail-settings.json, edited on /prices/). Public texts only:
 'promoTitle'=>'Новогодняя акция',
 'promoText'=>'промокод из наших постов — скидка или пояс в подарок к кимоно IJF',
 'terms'=>[
  // Delivery: where — how long (no prices, no free-delivery threshold).
  'delivery'=>['title'=>'Доставка','rows'=>[
   ['Алматы','1 день'],
   ['Города Казахстана','1–3 дня'],
   ['Отдалённые регионы Казахстана','7–10 дней'],
   ['Россия','около 2 недель'],
   ['СНГ и другие страны','срок рассчитаем в WhatsApp'],
  ]],
  'payment'=>['title'=>'Оплата','rows'=>[
   ['Kaspi Pay','после оформления счёт придёт в приложение Kaspi'],
   ['Рассрочка Kaspi','оформляется в приложении Kaspi'],
   ['Другие способы','подберём при оформлении в WhatsApp'],
  ]],
  'exchange'=>['title'=>'Обмен и возврат','rows'=>[
   ['30 дней','обмен и возврат — без следов носки'],
   ['Брак','заменим за свой счёт'],
  ]],
 ],
];
