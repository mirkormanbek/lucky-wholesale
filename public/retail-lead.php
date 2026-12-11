<?php
declare(strict_types=1);
// Retail order request from luckysport.kz for customers without WhatsApp: name + phone or Telegram and the cart.
// Titles and prices are taken from the server's retail catalog, never from the browser. Delivered to the same
// Telegram chat as wholesale leads, marked РОЗНИЦА, through the same reservation and rate limits.
require_once __DIR__.'/retail-pricing.php';
require_once __DIR__.'/lead-domain.php';

function retail_money(int $value,string $currency): string {return number_format($value,0,',',' ').' '.['KZT'=>'₸','RUB'=>'₽','USD'=>'$'][$currency];}

// Code chosen in the cart: checked against the private settings. One code per order: a promo code ("discount", or
// "belt" with an IJF kimono in the order) or a coach code ("coach", the coach program discount).
function retail_promo_input($raw,array $lines,?array $promo,?array $coaches=null): ?array {
 if($raw===null||$raw===[]||$raw==='')return null;
 if(!is_array($raw)||!is_string($raw['code']??null)||!in_array($raw['option']??'',['discount','belt','coach'],true))throw new InvalidArgumentException('Проверьте промокод.');
 if($raw['option']==='coach'){
  $c=retail_coach_match($raw['code'],$coaches);if(!$c)throw new InvalidArgumentException('Код тренера не найден или отключён. Уберите его из корзины.');
  return ['code'=>$c['code'],'option'=>'coach','percent'=>$coaches['discountPercent'],'coach'=>implode(', ',array_filter([$c['name'],$c['club'],$c['city']],fn($v)=>$v!==''))];
 }
 $c=retail_promo_match($raw['code'],$promo);if(!$c)throw new InvalidArgumentException('Промокод не найден или акция закончилась. Уберите его из корзины.');
 if($raw['option']==='belt'){$ijf=false;foreach($lines as $l)$ijf=$ijf||$l['ijf'];if(!$promo['beltGift']||!$ijf)throw new InvalidArgumentException('Пояс в подарок — только при заказе кимоно IJF. Выберите скидку.');}
 return ['code'=>$c['code'],'option'=>$raw['option'],'percent'=>$promo['discountPercent']];
}
function retail_promo_discount(int $sum,float $percent): int {return (int)round($sum*$percent/100);}

// Phone (8–15 digits) or Telegram username / t.me link.
function retail_contact(string $raw): string {
 $raw=trim($raw);
 if(preg_match('~^(?:https?://)?(?:t\.me|telegram\.me)/([A-Za-z0-9_]{5,32})/?$~iD',$raw,$m)||preg_match('/^@?([A-Za-z][A-Za-z0-9_]{4,31})$/D',$raw,$m))return 'Telegram @'.$m[1];
 if(preg_match('/^[+0-9\s().-]+$/D',$raw)){$digits=preg_replace('/\D/','',$raw);if(strlen($digits)===11&&$digits[0]==='8')$digits='7'.substr($digits,1);if(preg_match('/^[1-9][0-9]{7,14}$/D',$digits))return '+'.$digits;}
 throw new InvalidArgumentException('Укажите телефон (например, +7 700 123 45 67) или Telegram (@username).');
}

function retail_lead_input(array $input,array $catalog): array {
 $byId=[];foreach($catalog['products'] as $p)$byId[$p['id']]=$p;
 $name=lead_text($input['name']??'',100);$contact=retail_contact(lead_text($input['contact']??'',100));
 if(($input['consent']??false)!==true)throw new InvalidArgumentException('Отметьте согласие на обработку данных.');
 $currency=in_array($input['currency']??'',['KZT','RUB','USD'],true)?$input['currency']:'KZT';
 $lines=[];$raw=$input['items']??[];if(!is_array($raw)||count($raw)>30)throw new InvalidArgumentException('Проверьте корзину.');
 foreach($raw as $item){
  if(!is_array($item)||!is_string($item['id']??null)||!isset($byId[$item['id']]))throw new InvalidArgumentException('Товар из корзины больше не продаётся. Обновите страницу.');
  $qty=$item['qty']??1;if(!is_int($qty)||$qty<1||$qty>999)throw new InvalidArgumentException('Проверьте количество.');
  $p=$byId[$item['id']];$lines[]=['title'=>$p['title'],'article'=>$p['article'],'qty'=>$qty,'size'=>lead_text($item['size']??'',30),'color'=>lead_text($item['color']??'',40),'price'=>$p['price'][$currency]??null,'kimono'=>$p['kimono'],'ijf'=>!empty($p['ijf'])];
 }
 $page=lead_text($input['page']??'',300);$utm=[];
 foreach(is_array($input['utm']??null)?$input['utm']:[] as $k=>$v)if(in_array($k,['utm_source','utm_medium','utm_campaign','utm_term','utm_content','utm_id'],true))$utm[$k]=lead_text($v,80);
 $requestId=$input['requestId']??'';if(!is_string($requestId)||!preg_match('/^[a-f0-9-]{36}$/D',$requestId))throw new InvalidArgumentException('Обновите страницу и повторите отправку.');
 $promo=retail_promo_input($input['promo']??null,$lines,retail_promo(),retail_coaches());
 return ['name'=>$name,'contact'=>$contact,'currency'=>$currency,'lines'=>$lines,'promo'=>$promo,'page'=>$page,'utm'=>$utm,'requestId'=>$requestId];
}

function retail_lead_message(array $p): string {
 $out=['РОЗНИЦА — заказ с сайта luckysport.kz','Дата: '.lead_almaty_time()->format('d.m.Y H:i:s').' (Asia/Almaty, UTC+05:00)','Имя: '.($p['name']!==''?$p['name']:'Не указано'),'Контакт: '.$p['contact']];
 if($p['lines']){$out[]='Корзина:';$total=0;$complete=true;$kimono=false;
  foreach($p['lines'] as $i=>$l){$extra=array_filter([$l['size']!==''?'размер '.$l['size']:'',$l['color']!==''?'цвет '.$l['color']:'']);$sum=is_int($l['price'])?$l['price']*$l['qty']:null;if($sum===null)$complete=false;else $total+=$sum;$kimono=$kimono||$l['kimono'];
   $out[]=($i+1).'. '.$l['title'].($l['article']!==''?' ('.$l['article'].')':'').' — '.$l['qty'].' шт.'.($extra?', '.implode(', ',$extra):'').' — '.($sum===null?'цена по запросу':retail_money($sum,$p['currency']));}
  $promo=$p['promo']??null;
  if($promo&&$promo['option']==='coach'){$d=retail_promo_discount($total,(float)$promo['percent']);$out[]='Сумма: '.retail_money($total,$p['currency']);$out[]='Код тренера: '.$promo['code'].' — скидка '.str_replace('.',',',(string)$promo['percent']).'%: −'.retail_money($d,$p['currency']);if($promo['coach']!=='')$out[]='Тренер: '.$promo['coach'];$out[]='Итого со скидкой: '.retail_money($total-$d,$p['currency']).($complete?'':' + товары с ценой по запросу');}
  elseif($promo&&$promo['option']==='discount'){$d=retail_promo_discount($total,(float)$promo['percent']);$out[]='Сумма: '.retail_money($total,$p['currency']);$out[]='Промокод '.$promo['code'].' — скидка '.str_replace('.',',',(string)$promo['percent']).'%: −'.retail_money($d,$p['currency']);$out[]='Итого со скидкой: '.retail_money($total-$d,$p['currency']).($complete?'':' + товары с ценой по запросу');}
  else{$out[]='Итого: '.retail_money($total,$p['currency']).($complete?'':' + товары с ценой по запросу');if($promo)$out[]='Промокод '.$promo['code'].' — пояс в подарок к кимоно IJF';}
 }else $out[]='Корзина пустая — клиент просит связаться.';
 $out[]='Город, размер, оплату и доставку уточнить в переписке.';$out[]='Страница: '.$p['page'];
 foreach($p['utm'] as $k=>$v)$out[]=$k.': '.$v;
 return implode("\n",$out);
}
