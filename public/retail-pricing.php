<?php
declare(strict_types=1);
// Retail prices for luckysport.kz. Same catalog and base prices as the wholesale site; retail markups, manual prices,
// the promo switch and availability come from the private retail-settings.json next to lead-settings.json (never in
// Git). Only finished retail prices leave this file: base prices and percentages must not reach HTML, JSON or an API.
require_once __DIR__.'/storefront-views.php';

const RETAIL_SETTINGS_FILE='retail-settings.json';

// Parsed retail settings. state: missing (no file), ok, broken. Without a usable file retail prices are hidden.
function retail_settings_parse(?array $data): array {
 if($data===null)return ['state'=>'missing'];
 foreach(array_keys($data) as $key)if(!in_array($key,['categoryMarkupPercent','productMarkupPercent','manualPriceKzt','promo','promoCodes','coachCodes','availability'],true)&&strpos((string)$key,'_')!==0)throw new RuntimeException('Unknown retail setting');
 [$markup,$default]=price_markups($data['categoryMarkupPercent']??[],'categoryMarkupPercent');
 $product=price_product_markups($data['productMarkupPercent']??[]);$manual=price_manual($data['manualPriceKzt']??[]);
 $promo=$data['promo']??true;if(!is_bool($promo))throw new RuntimeException('promo must be true or false');
 $availability=$data['availability']??[];if(!is_array($availability))throw new RuntimeException('availability must be an object');
 $show=$availability['showInStock']??true;if(!is_bool($show))throw new RuntimeException('availability.showInStock must be true or false');
 $out=$availability['onOrder']??[];if(!is_array($out)||count($out)>2000)throw new RuntimeException('availability.onOrder must be a list');
 $onOrder=[];foreach($out as $id){if(!is_string($id)||!preg_match('/^[A-Za-z0-9_-]{1,120}$/D',$id))throw new RuntimeException('availability.onOrder entry invalid');$onOrder[$id]=true;}
 return ['state'=>'ok','markup'=>$markup,'default'=>$default,'product'=>$product,'manual'=>$manual,'promo'=>$promo,'promoCodes'=>retail_promo_parse($data['promoCodes']??null),'coachCodes'=>retail_coach_parse($data['coachCodes']??null),'showInStock'=>$show,'onOrder'=>$onOrder];
}

// Promo codes (owner's page /prices/, tab «Промокоды»):
//   {"until":"2027-01-07T23:59:59+05:00","discountPercent":10,"beltGift":true,
//    "codes":[{"code":"TIKTOK10","aliases":["ТИКТОК10"]},...]}
// A customer may type a code in any letter case, with spaces, in Latin or as one of its Cyrillic spellings (aliases).
function retail_promo_parse($raw): ?array {
 if($raw===null)return null;if(!is_array($raw))throw new RuntimeException('promoCodes must be an object');
 foreach(array_keys($raw) as $k)if(!in_array($k,['until','discountPercent','beltGift','codes'],true)&&strpos((string)$k,'_')!==0)throw new RuntimeException('Unknown promoCodes setting');
 $until=$raw['until']??null;if(!is_string($until)||strtotime($until)===false||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?([+-]\d{2}:\d{2}|Z)$/D',$until))throw new RuntimeException('promoCodes.until must be a date');
 $pct=$raw['discountPercent']??null;if(!is_int($pct)&&!is_float($pct)||$pct<1||$pct>50)throw new RuntimeException('promoCodes.discountPercent must be 1..50');
 $belt=$raw['beltGift']??false;if(!is_bool($belt))throw new RuntimeException('promoCodes.beltGift must be true or false');
 $codes=$raw['codes']??[];if(!is_array($codes)||count($codes)>20)throw new RuntimeException('promoCodes.codes must be a list');
 $out=[];$seen=[];
 foreach($codes as $c){
  if(!is_array($c)||!is_string($c['code']??null)||!preg_match('/^[A-Z0-9]{3,20}$/D',$c['code']))throw new RuntimeException('promo code must be 3-20 Latin capitals/digits');
  $aliases=$c['aliases']??[];if(!is_array($aliases)||count($aliases)>10)throw new RuntimeException('promo aliases must be a list');
  $keys=[retail_promo_key($c['code'])];foreach($aliases as $a){if(!is_string($a)||($k=retail_promo_key($a))===''||strlen($k)>60)throw new RuntimeException('promo alias invalid');$keys[]=$k;}
  foreach($keys as $k){if(isset($seen[$k]))throw new RuntimeException('promo code repeated');$seen[$k]=true;}
  $out[]=['code'=>$c['code'],'aliases'=>array_values(array_map('strval',$aliases)),'keys'=>$keys];
 }
 return ['until'=>$until,'discountPercent'=>$pct+0,'beltGift'=>$belt,'codes'=>$out];
}
// What a typed code is compared by: capitals, no spaces or dashes, Ё = Е.
function retail_promo_key(string $s): string {
 // Without mbstring on the host, Cyrillic letters are capitalised by a fixed table.
 static $cyr=null;if($cyr===null){$cyr=array_combine(preg_split('//u','абвгдеёжзийклмнопрстуфхцчшщъыьэюя',-1,PREG_SPLIT_NO_EMPTY),preg_split('//u','АБВГДЕЁЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯ',-1,PREG_SPLIT_NO_EMPTY));}
 $s=function_exists('mb_strtoupper')?mb_strtoupper($s,'UTF-8'):strtr(strtoupper($s),$cyr);
 return str_replace('Ё','Е',(string)preg_replace('/[\s\-_.]+/u','',$s));
}
// Active promo (settings ok, promo switch on, codes present, end date not passed) or null.
function retail_promo(?int $now=null): ?array {
 $s=retail_settings();$p=$s['promoCodes']??null;
 if(($s['state']??'')!=='ok'||!($s['promo']??true)||!$p||!$p['codes']||($now??time())>strtotime($p['until']))return null;
 return $p;
}
// The code entry a customer's input matches, or null.
function retail_promo_match(string $input,?array $promo=null): ?array {
 $promo=$promo??retail_promo();if(!$promo||strlen($input)>100)return null;$k=retail_promo_key($input);
 foreach($promo['codes'] as $c)if(in_array($k,$c['keys'],true))return $c;
 return null;
}
// Coach codes (owner, 11.12.2026; page /prices/, tab «Тренеры»): a parent types the coach's personal code in the cart
// and gets a discount on the order. Never combined with a promo code: the cart holds one code. Names, clubs and cities
// stay in the private file and reach only the manager's Telegram message, never the page.
//   {"discountPercent":5,"codes":[{"code":"IVANOV","name":"…","club":"…","city":"…","active":true}]}
function retail_coach_parse($raw): ?array {
 if($raw===null)return null;if(!is_array($raw))throw new RuntimeException('coachCodes must be an object');
 foreach(array_keys($raw) as $k)if(!in_array($k,['discountPercent','codes'],true)&&strpos((string)$k,'_')!==0)throw new RuntimeException('Unknown coachCodes setting');
 $pct=$raw['discountPercent']??null;if(!is_int($pct)&&!is_float($pct)||$pct<1||$pct>30)throw new RuntimeException('coachCodes.discountPercent must be 1..30');
 $codes=$raw['codes']??[];if(!is_array($codes)||count($codes)>500)throw new RuntimeException('coachCodes.codes must be a list');
 $out=[];$seen=[];
 foreach($codes as $c){
  if(!is_array($c)||!is_string($c['code']??null)||!retail_coach_code_ok($c['code']))throw new RuntimeException('coach code must be 3-20 capitals/digits');
  if(isset($seen[$c['code']]))throw new RuntimeException('coach code repeated');$seen[$c['code']]=true;
  $row=['code'=>$c['code']];foreach(['name'=>80,'club'=>80,'city'=>60] as $f=>$max){$v=$c[$f]??'';if(!is_string($v)||!preg_match('//u',$v)||preg_match_all('/./us',$v)>$max)throw new RuntimeException('coach '.$f.' invalid');$row[$f]=$v;}
  $active=$c['active']??true;if(!is_bool($active))throw new RuntimeException('coach active must be true or false');$row['active']=$active;
  $out[]=$row;
 }
 return ['discountPercent'=>$pct+0,'codes'=>$out];
}
// A coach code as stored: the typed form (retail_promo_key) of 3-20 Latin or Cyrillic capitals and digits.
function retail_coach_code_ok(string $code): bool {return retail_promo_key($code)===$code&&preg_match('/^[A-Z0-9А-Я]{3,20}$/uD',$code)===1;}
// Coach program with at least one active code (settings ok), or null. Does not depend on the promo switch or dates.
function retail_coaches(): ?array {
 $s=retail_settings();$c=$s['coachCodes']??null;
 if(($s['state']??'')!=='ok'||!$c)return null;$active=array_values(array_filter($c['codes'],fn($x)=>$x['active']));
 return $active?['discountPercent'=>$c['discountPercent'],'codes'=>$active]:null;
}
function retail_coach_match(string $input,?array $coaches=null): ?array {
 $coaches=$coaches??retail_coaches();if(!$coaches||strlen($input)>100)return null;$k=retail_promo_key($input);
 foreach($coaches['codes'] as $c)if($c['code']===$k)return $c;
 return null;
}
// "до 7 января" for the end date (Almaty time).
function retail_promo_until_text(string $until): string {
 $m=['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'];
 $d=(new DateTimeImmutable($until))->setTimezone(new DateTimeZone('Asia/Almaty'));return 'до '.$d->format('j').' '.$m[(int)$d->format('n')-1];
}

function retail_settings(): array {
 static $settings=null;if($settings!==null)return $settings;
 try{$settings=retail_settings_parse(lead_private_json(RETAIL_SETTINGS_FILE,262144));}
 catch(Throwable $e){error_log('Lucky retail: private retail settings rejected: '.$e->getMessage());$settings=['state'=>'broken'];}
 return $settings;
}

// Base price in tenge for every published product, server-side only (same sources as the wholesale catalog).
function storefront_base_prices(): array {
 static $bases=null;if($bases!==null)return $bases;$bases=[];
 $raw=storefront_json(__DIR__.'/data/catalog.json');$fx=storefront_json(__DIR__.'/data/fx.json');$rates=$fx['kztPerUnit']??[];$rates['KZT']=1;
 $catalog=[];foreach($raw['products']??[] as $p)if(is_string($p['id']??null))$catalog[$p['id']]=$p;
 foreach($catalog as $id=>$p)if(!preg_match('/^wb-[1-9][0-9]*$/D',$id)){
  $base=is_numeric($p['priceFromKzt']??null)?(float)$p['priceFromKzt']:null;
  if($base===null)foreach(['KZT','RUB','USD'] as $c)if(is_numeric($p['priceFrom'][$c]??null)&&$p['priceFrom'][$c]>0&&is_numeric($rates[$c]??null)&&$rates[$c]>0){$base=(float)$p['priceFrom'][$c]*$rates[$c];break;}
  if($base!==null)$bases[$id]=$base;
 }
 try{warehouse_state(function(&$s)use(&$bases,$catalog,$rates){
  foreach($catalog as $id=>$p)if(preg_match('/^wb-[1-9][0-9]*$/D',$id)){$own=$s['wbPrices'][$id]['price']??null;if(is_numeric($own))$bases[$id]=(float)$own;elseif(is_numeric($p['priceFromKzt']??null))$bases[$id]=(float)$p['priceFromKzt'];}
  foreach($s['products'] as $p){$rate=$rates[$p['currency']??'']??null;if(is_numeric($p['price']??null)&&is_numeric($rate)&&$rate>0)$bases['warehouse-'.$p['id']]=(float)$p['price']*$rate;}
 });}catch(Throwable $e){error_log('Lucky retail: base prices unavailable');}
 return $bases;
}

// Category used for the markup: the one a customer sees (title-based refinement for WB cards).
function retail_categories(array $p): array {return preg_match('/^wb-[1-9][0-9]*$/D',(string)($p['id']??''))?storefront_refined_categories($p):array_values($p['categoryIds']??[]);}

/**
 * Retail price in tenge for one product, or null (no settings, no base, no markup for the category).
 * Manual price wins over the product markup, which wins over the category markup. The result never goes below the club "from 5 pcs" price: then the club price is
 * shown and 'floored' is set. Returns ['kzt'=>int,'source'=>'manual'|'markup','floored'=>bool] or null.
 */
function retail_price(?float $base,array $categoryIds,$clubKzt,string $id,array $settings,array $parents): ?array {
 if(($settings['state']??'')!=='ok')return null;
 if(isset($settings['manual'][$id])){$kzt=$settings['manual'][$id];$source='manual';}
 else{if($base===null||!is_finite($base)||$base<=0)return null;$m=club_markup($settings,$categoryIds,$parents,$id);if($m===null)return null;$kzt=club_round($base*(1+$m/100),100);$source='markup';}
 $floored=false;if(is_numeric($clubKzt)&&$clubKzt>0&&$kzt<$clubKzt){$kzt=(int)round((float)$clubKzt);$floored=true;}
 return ['kzt'=>(int)$kzt,'source'=>$source,'floored'=>$floored];
}

function retail_kimono(array $categoryIds): bool {return (bool)array_intersect($categoryIds,['judo-gi','bjj-gi','karate-gi','sambo-gi','sambo-jackets','sambo-uniforms']);}
// IJF kimono (for the "belt as a gift" promo option): a kimono with "IJF" in its title.
function retail_ijf(array $categoryIds,string $title): bool {return retail_kimono($categoryIds)&&stripos($title,'IJF')!==false;}

function retail_asset(string $url,string $origin): string {$u=storefront_image($url);return strpos($u,'https://')===0?$u:rtrim($origin,'/').$u;}

/**
 * Public retail catalog: finished prices in KZT and RUB, availability, display fields. No base price, no markup,
 * no club tiers. $withReport adds a server-only report for the owner's cabinet (club price, source, floored flag).
 */
function retail_catalog(string $assetOrigin,bool $withReport=false): array {
 $data=storefront_data('retail');$settings=retail_settings();$bases=storefront_base_prices();$parents=club_category_parents();
 $rate=$data['fx']['kztPerUnit']['RUB']??null;$usd=$data['fx']['kztPerUnit']['USD']??null;$items=[];$report=[];
 foreach($data['products'] as $p){
  $id=(string)$p['id'];$cats=retail_categories($p);$club=$p['priceFrom']['KZT']??null;
  $price=retail_price($bases[$id]??null,$cats,$club,$id,$settings,$parents);
  $kzt=$price['kzt']??null;$rub=$kzt!==null&&is_numeric($rate)&&$rate>0?club_round($kzt/$rate,10):null;$dollars=$kzt!==null&&is_numeric($usd)&&$usd>0?club_round($kzt/$usd,1):null;
  $items[]=['id'=>$id,'title'=>(string)($p['title']??'Товар'),'brand'=>(string)($p['brand']??'Lucky'),'article'=>(string)($p['article']??''),
   'categoryIds'=>$cats,'photos'=>array_values(array_map(fn($u)=>retail_asset((string)$u,$assetOrigin),sf_photos($p,8))),
   'sizes'=>sf_sizes($p),'colors'=>array_values(array_filter(array_map('strval',$p['colors']??[]))),'description'=>(string)($p['description']??''),
   'price'=>$kzt===null?null:['KZT'=>$kzt,'RUB'=>$rub,'USD'=>$dollars],'onOrder'=>isset($settings['onOrder'][$id]),'kimono'=>retail_kimono($cats),'ijf'=>retail_ijf($cats,(string)($p['title']??'')),'popularity'=>$p['popularityRank']??null];
  if($withReport)$report[]=['id'=>$id,'title'=>(string)($p['title']??''),'article'=>(string)($p['article']??''),'retailKzt'=>$kzt,'clubKzt'=>is_numeric($club)?(float)$club:null,'source'=>$price['source']??null,'floored'=>$price['floored']??false];
 }
 $out=['products'=>$items,'categories'=>$data['categories'],'settingsState'=>$settings['state'],'promo'=>($settings['promo']??true)===true,'showInStock'=>($settings['showInStock']??true)===true];
 if($withReport){$known=array_column($items,'id');$out['report']=$report;$out['unknownManual']=array_values(array_diff(array_keys($settings['manual']??[]),$known));}
 return $out;
}
