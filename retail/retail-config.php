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
 // Retail Yandex Metrika counter (numeric ID). Empty: Metrika is off. Goals: whatsapp_order, retail_lead_sent.
 'metrikaId'=>'',
 'title'=>'Lucky Sport — экипировка для единоборств',
 'description'=>'Кимоно для дзюдо, BJJ и карате, перчатки, шлемы и защита. Доставка по Казахстану и России (СДЭК). Обмен размера 14 дней.',
 // Free delivery threshold in Kazakhstan (tenge); null — not offered for now (owner, 09.12.2026).
 'freeDeliveryKzt'=>null,
 // Shown until the date below; switch off earlier with "promo": false in retail-settings.json.
 'promo'=>['until'=>'2026-12-27T23:59:59+05:00','title'=>'Кимоно с именем — в подарок','text'=>'До 27 декабря именная нашивка на кимоно бесплатно при заказе кимоно.','short'=>'Нашивка с именем в подарок'],
 'terms'=>[
  'delivery'=>['title'=>'Доставка','items'=>['По Казахстану — стоимость и срок уточним в переписке','В Россию — СДЭК, около 2 недель']],
  'payment'=>['title'=>'Оплата','items'=>['Любым удобным способом — уточним в переписке']],
  'exchange'=>['title'=>'Обмен и гарантия','items'=>['Обмен размера в течение 14 дней — без следов носки','Брак заменим за свой счёт']],
  'service'=>['title'=>'Именная нашивка','items'=>['Нашьём имя на кимоно и пояс — уточните в заказе']],
 ],
];
