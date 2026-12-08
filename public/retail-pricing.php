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
 foreach(array_keys($data) as $key)if(!in_array($key,['categoryMarkupPercent','manualPriceKzt','promo','availability'],true)&&strpos((string)$key,'_')!==0)throw new RuntimeException('Unknown retail setting');
 $markups=$data['categoryMarkupPercent']??[];if(!is_array($markups))throw new RuntimeException('categoryMarkupPercent must be an object');
 $markup=[];$default=null;
 foreach($markups as $id=>$value){$pct=club_percent($value,0,1000);if($pct===null)continue;if($id==='default')$default=$pct;else $markup[(string)$id]=$pct;}
 $manual=[];$raw=$data['manualPriceKzt']??[];if(!is_array($raw))throw new RuntimeException('manualPriceKzt must be an object');
 foreach($raw as $id=>$value){if($value===null)continue;if(!is_string($id)||!preg_match('/^[A-Za-z0-9_-]{1,120}$/D',$id)||(!is_int($value)&&!is_float($value))||$value<=0||$value>100000000)throw new RuntimeException('Manual retail price invalid');$manual[$id]=(int)round($value);}
 $promo=$data['promo']??true;if(!is_bool($promo))throw new RuntimeException('promo must be true or false');
 $availability=$data['availability']??[];if(!is_array($availability))throw new RuntimeException('availability must be an object');
 $show=$availability['showInStock']??true;if(!is_bool($show))throw new RuntimeException('availability.showInStock must be true or false');
 $out=$availability['onOrder']??[];if(!is_array($out)||count($out)>2000)throw new RuntimeException('availability.onOrder must be a list');
 $onOrder=[];foreach($out as $id){if(!is_string($id)||!preg_match('/^[A-Za-z0-9_-]{1,120}$/D',$id))throw new RuntimeException('availability.onOrder entry invalid');$onOrder[$id]=true;}
 return ['state'=>'ok','markup'=>$markup,'default'=>$default,'manual'=>$manual,'promo'=>$promo,'showInStock'=>$show,'onOrder'=>$onOrder];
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
 * Manual price wins over the markup. The result never goes below the club "from 5 pcs" price: then the club price is
 * shown and 'floored' is set. Returns ['kzt'=>int,'source'=>'manual'|'markup','floored'=>bool] or null.
 */
function retail_price(?float $base,array $categoryIds,$clubKzt,string $id,array $settings,array $parents): ?array {
 if(($settings['state']??'')!=='ok')return null;
 if(isset($settings['manual'][$id])){$kzt=$settings['manual'][$id];$source='manual';}
 else{if($base===null||!is_finite($base)||$base<=0)return null;$m=club_markup($settings,$categoryIds,$parents);if($m===null)return null;$kzt=club_round($base*(1+$m/100),100);$source='markup';}
 $floored=false;if(is_numeric($clubKzt)&&$clubKzt>0&&$kzt<$clubKzt){$kzt=(int)round((float)$clubKzt);$floored=true;}
 return ['kzt'=>(int)$kzt,'source'=>$source,'floored'=>$floored];
}

function retail_kimono(array $categoryIds): bool {return (bool)array_intersect($categoryIds,['judo-gi','bjj-gi','karate-gi','sambo-gi','sambo-jackets','sambo-uniforms']);}

function retail_asset(string $url,string $origin): string {$u=storefront_image($url);return strpos($u,'https://')===0?$u:rtrim($origin,'/').$u;}

/**
 * Public retail catalog: finished prices in KZT and RUB, availability, display fields. No base price, no markup,
 * no club tiers. $withReport adds a server-only report for the owner's cabinet (club price, source, floored flag).
 */
function retail_catalog(string $assetOrigin,bool $withReport=false): array {
 $data=storefront_data();$settings=retail_settings();$bases=storefront_base_prices();$parents=club_category_parents();
 $rate=$data['fx']['kztPerUnit']['RUB']??null;$items=[];$report=[];
 foreach($data['products'] as $p){
  $id=(string)$p['id'];$cats=retail_categories($p);$club=$p['priceFrom']['KZT']??null;
  $price=retail_price($bases[$id]??null,$cats,$club,$id,$settings,$parents);
  $kzt=$price['kzt']??null;$rub=$kzt!==null&&is_numeric($rate)&&$rate>0?club_round($kzt/$rate,10):null;
  $items[]=['id'=>$id,'title'=>(string)($p['title']??'Товар'),'brand'=>(string)($p['brand']??'Lucky'),'article'=>(string)($p['article']??''),
   'categoryIds'=>$cats,'photos'=>array_values(array_map(fn($u)=>retail_asset((string)$u,$assetOrigin),sf_photos($p,8))),
   'sizes'=>sf_sizes($p),'colors'=>array_values(array_filter(array_map('strval',$p['colors']??[]))),'description'=>(string)($p['description']??''),
   'price'=>$kzt===null?null:['KZT'=>$kzt,'RUB'=>$rub],'onOrder'=>isset($settings['onOrder'][$id]),'kimono'=>retail_kimono($cats),'popularity'=>$p['popularityRank']??null];
  if($withReport)$report[]=['id'=>$id,'title'=>(string)($p['title']??''),'article'=>(string)($p['article']??''),'retailKzt'=>$kzt,'clubKzt'=>is_numeric($club)?(float)$club:null,'source'=>$price['source']??null,'floored'=>$price['floored']??false];
 }
 $out=['products'=>$items,'categories'=>$data['categories'],'settingsState'=>$settings['state'],'promo'=>($settings['promo']??true)===true,'showInStock'=>($settings['showInStock']??true)===true];
 if($withReport){$known=array_column($items,'id');$out['report']=$report;$out['unknownManual']=array_values(array_diff(array_keys($settings['manual']??[]),$known));}
 return $out;
}
