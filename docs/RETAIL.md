# Розничный сайт luckysport.kz

Папка `retail/` выкладывается в `httpdocs` (основной домен luckysport.kz) того же хостинга, рядом с `opt.luckysport.kz`
и закрытой папкой `lucky-wholesale-private`. Каталог, фото, категории и базовые цены — те же, что у опта: розница
подключает серверный код опта (`../opt.luckysport.kz/retail-pricing.php` и далее). Новые товары появляются сами.

## Цены

Править удобнее на странице `https://opt.luckysport.kz/prices/` (только владелец, подробно — `docs/PRICING.md`).

Закрытый файл `lucky-wholesale-private/retail-settings.json` (права **600**, не в Git). Пример без цифр —
`config/retail-settings.example.json`.

| Ключ | Что значит |
| --- | --- |
| `categoryMarkupPercent` | Розничная наценка в % к базе по коду категории (наследуется подкатегориями), `default` — для остальных. |
| `productMarkupPercent` | Своя розничная наценка товара в %. Перекрывает наценку категории. |
| `manualPriceKzt` | Ручная розничная цена в тенге: `"код товара": 18900`. Перекрывает наценки. |
| `promo` | `true`/`false` — акция «Кимоно с именем — в подарок». Сама выключается после даты в `retail/retail-config.php`. |
| `availability.showInStock` | `false` — скрыть метку «В наличии» на всём сайте. |
| `availability.onOrder` | Список кодов товаров с меткой «Под заказ» вместо «В наличии». |

- Розница = база × (1 + наценка категории), до 100 ₸. Рубли — по курсу НБ РК (`data/fx.json`), до 10 ₽.
- Цена никогда не ниже клубной «от 5 шт.» опта: тогда показывается клубная. Список таких товаров, ручные цены и
  товары без цены — в кабинете: `https://opt.luckysport.kz/warehouse/retail-prices.php` (только владелец).
- Файла нет или он с ошибкой/неверными правами — у всех товаров «Цена по запросу» (база не показывается).
- Наружу уходят только готовые розничные цены; база, наценки и ручные цены — нет (`tests/retail-integration.cjs`).

## Заказ

- Корзина хранится в браузере. «Оформить в WhatsApp» открывает WhatsApp Business +7 706 628 22 03 с текстом заказа:
  товары, артикулы, выбранные размер/цвет, суммы, итог, строка акции, источник по UTM.
- Без WhatsApp: форма «имя + телефон или Telegram» → `retail-leads.php` → тот же Telegram-чат, что у опта, с пометкой
  «РОЗНИЦА». Названия и цены берутся с сервера, не из браузера; защита от повторов и спама — общая с оптом.
- Метрика розницы: `metrikaId` в `retail/retail-config.php`, цели `whatsapp_order` и `retail_lead_sent`.

## Тексты

Условия (оплата, доставка, СДЭК, обмен, нашивка — страница `delivery.php`), акция и её дата окончания, контакты — `retail/retail-config.php`.

## Выкладка

Шаг «Deploy retail site to Plesk (luckysport.kz)» в `.github/workflows/sync-wb.yml` включён (одобрено владельцем 08.12.2026).
Аварийная остановка — переменная репозитория `RETAIL_DEPLOY=stop` (Settings → Secrets and variables → Actions → Variables). Он идёт после выкладки опта,
потому что розница использует его серверный код. Перед первой выкладкой в Plesk нужны DNS-запись luckysport.kz,
SSL-сертификат и файл `retail-settings.json`.

Локально: `LUCKY_OPT_ROOT=$PWD/public php -S 127.0.0.1:4236 -t retail scripts/retail-dev-router.php`.
