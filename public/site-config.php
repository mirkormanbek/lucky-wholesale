<?php
declare(strict_types=1);
return [
 'origin'=>'https://opt.luckysport.kz',
 'title'=>'Спортивные товары оптом — Lucky | Казахстан и Россия',
 'description'=>'Спортивная экипировка оптом для клубов, спортшкол, магазинов и тренеров. Заказ от 5 штук, склады в Алматы и Москве, доставка СДЭК и карго.',
 'whatsapp'=>'https://wa.me/77066282203',
 'telegram'=>'https://t.me/kushkop',
 // Shops, dealers and marketplace sellers ask for the individual price list here (owner, 11.12.2026).
 'partnerTelegram'=>'https://t.me/zoneoflucky',
 'terms'=>['Минимальный заказ — от 5 шт.','100% предоплата.','Отгрузка со складов в Алматы и Москве.','Доставка СДЭК / карго.'],
 'minimumQuantity'=>5,
 // From this quantity (and for shops) the lead is marked for the individual price list.
 'dealerQuantity'=>50,
 // Discount from the order sum for wholesale buyers (owner, 13.12.2026; page /wholesale): % off the retail price of
 // luckysport.kz, by the order sum in rubles. Never below the base price: the price page /prices/ shows each product's
 // price per step with that floor. These percents are public; base prices and markups are not.
 'orderDiscounts'=>[['fromRub'=>30000,'percent'=>20],['fromRub'=>50000,'percent'=>25],['fromRub'=>100000,'percent'=>30]],
 'orderDiscountIndividualFromRub'=>200000,
 // Search engine ownership codes (Google Search Console, Yandex Webmaster; public meta tags, not secrets). Empty: no tag.
 'searchVerification'=>['google'=>'8c7WL9USsA_l06XsOJ3-XoEyRExwWuNTCt1KreUpME8','yandex'=>'33b9b3c2edbbaf9b'],
 // Public Yandex Metrika counter ID (visible in every page anyway). YANDEX_METRIKA_ID from the environment or private settings overrides it.
 'metrikaId'=>'114719944',
];
