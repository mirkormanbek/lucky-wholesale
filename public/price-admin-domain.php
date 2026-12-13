<?php
declare(strict_types=1);
// Owner's price page (/prices/): wholesale and retail markups, per-product markups and exact prices, volume discounts,
// preview "before → after", change history with rollback, CSV export/import. Works on the same private files the
// sites read (pricing-settings.json, retail-settings.json); keys the page does not edit (Russia surcharge, promo,
// availability, "_" comments, template category codes) are kept as they are.
// Access: the /prices/ folder is password-protected in Plesk AND the login must be listed in the private
// price-admins.json; without that file nobody gets in. Must stay PHP 7.4 compatible (hosting).
require_once __DIR__.'/retail-pricing.php';
require_once __DIR__.'/visibility.php';
require_once __DIR__.'/wholesale-terms.php';

const PRICE_ADMINS_FILE='price-admins.json';
const PRICE_HISTORY_DIR='price-history';
const PRICE_HISTORY_KEEP=200;
const PRICE_FILES=['opt'=>CLUB_PRICING_FILE,'retail'=>RETAIL_SETTINGS_FILE,'vis'=>VISIBILITY_FILE];
const PRICE_TIER_KEYS=['10','30'];

class PriceAdminError extends RuntimeException {
 public $status;public $extra;
 public function __construct(string $message,int $status=400,array $extra=[]){parent::__construct($message);$this->status=$status;$this->extra=$extra;}
}

// The login Plesk checked, if it is one of the owner's logins in price-admins.json ({"users":["..."]}).
function price_admin_user(): string {
 $user=$_SERVER['REMOTE_USER']??'';
 if(!is_string($user)||$user==='')throw new PriceAdminError('Вход не настроен: закройте папку prices паролем в Plesk.',403);
 try{$data=lead_private_json(PRICE_ADMINS_FILE,4096);}catch(Throwable $e){throw new PriceAdminError('Файл price-admins.json недоступен или права не 600.',403);}
 $users=is_array($data)&&is_array($data['users']??null)?$data['users']:[];
 if(!in_array($user,array_values(array_filter($users,'is_string')),true))throw new PriceAdminError('Страница цен доступна только владельцу.',403);
 return $user;
}

function price_minimum(): int {$c=require __DIR__.'/site-config.php';return (int)$c['minimumQuantity'];}

// Raw private file: text (for versions and history), decoded data, and an error instead of data when unusable.
function price_read(string $which): array {
 $name=PRICE_FILES[$which];$file=lead_private().'/'.$name;
 if(!is_file($file))return ['raw'=>null,'data'=>null,'version'=>'missing','error'=>null];
 try{$data=lead_private_json($name,1048576);$raw=(string)file_get_contents($file);}
 catch(Throwable $e){return ['raw'=>null,'data'=>null,'version'=>'broken:'.@filemtime($file),'error'=>'Файл '.$name.' с ошибкой или права не 600 — '.price_broken_effect($which).'.'];}
 try{price_parsed($which,$data);}
 catch(Throwable $e){return ['raw'=>$raw,'data'=>null,'version'=>sha1($raw),'error'=>'Файл '.$name.' с ошибкой ('.$e->getMessage().') — '.price_broken_effect($which).'.'];}
 return ['raw'=>$raw,'data'=>$data,'version'=>sha1($raw),'error'=>null];
}

function price_broken_effect(string $which): string {return $which==='vis'?'сейчас на сайтах ничего не скрыто страницей цен':'на сайте сейчас «Цена по запросу»';}

function price_parsed(string $which,?array $data): array {
 if($which==='vis')return visibility_parse($data);
 return $which==='opt'?club_pricing_parse($data,price_minimum()):retail_settings_parse($data);
}

// Visibility part of the form: hidden ids per site, duplicate decisions, products no longer marked "new".
function price_vis_form(?array $vis): array {
 $v=visibility_parse($vis);$h=[];foreach(VISIBILITY_SITES as $site){$ids=array_map('strval',array_keys($v['hidden'][$site]));sort($ids);$h[$site]=$ids;}
 $seen=array_map('strval',array_keys($v['seenNew']));sort($seen);ksort($v['duplicates']);
 return ['hidden'=>$h,'duplicates'=>(object)$v['duplicates'],'seenNew'=>$seen];
}

// What the page edits, from the two files' data.
function price_form(?array $opt,?array $retail,?array $vis=null): array {
 $side=function(?array $d){
  $s=$d===null?['markup'=>[],'default'=>null,'product'=>[],'manual'=>[]]:['markup'=>price_markups($d['categoryMarkupPercent']??[],'c')[0],'default'=>price_markups($d['categoryMarkupPercent']??[],'c')[1],'product'=>price_product_markups($d['productMarkupPercent']??[]),'manual'=>price_manual($d['manualPriceKzt']??[])];
  $products=[];foreach($s['product'] as $id=>$v)$products[$id]=['markup'=>$v];foreach($s['manual'] as $id=>$v)$products[$id]=['price'=>$v];
  return ['default'=>$s['default'],'categories'=>(object)$s['markup'],'products'=>(object)$products];
 };
 $o=$side($opt);$tiers=[];$raw=is_array($opt['volumeDiscountPercent']??null)?$opt['volumeDiscountPercent']:[];
 foreach(array_unique(array_merge(PRICE_TIER_KEYS,array_map('strval',array_keys($raw)))) as $k)$tiers[$k]=is_int($raw[$k]??null)||is_float($raw[$k]??null)?(float)$raw[$k]:null;
 $o['tiers']=$tiers;
 return ['opt'=>$o,'retail'=>$side($retail),'visibility'=>price_vis_form($vis),'promo'=>price_promo_form($retail),'coaches'=>price_coach_form($retail)];
}

// Retail promo codes as the page edits them (end date as a day; codes with their other spellings), or null.
function price_promo_form(?array $retail): ?array {
 $p=retail_promo_parse($retail['promoCodes']??null);if(!$p)return null;
 $d=(new DateTimeImmutable($p['until']))->setTimezone(new DateTimeZone('Asia/Almaty'));
 return ['until'=>$d->format('Y-m-d'),'discountPercent'=>$p['discountPercent'],'beltGift'=>$p['beltGift'],'codes'=>array_map(function($c){return ['code'=>$c['code'],'aliases'=>$c['aliases']];},$p['codes'])];
}
// Coach program (owner, 11.12.2026): discount and personal codes as the «Тренеры» tab edits them, or null.
const PRICE_COACH_DEFAULT_PERCENT=5;
function price_coach_form(?array $retail): ?array {
 $c=retail_coach_parse($retail['coachCodes']??null);if(!$c)return null;
 return ['discountPercent'=>$c['discountPercent'],'codes'=>$c['codes']];
}
function price_coach_apply($f,?array $promoCodes): ?array {
 if($f===null)return null;if(!is_array($f))throw new PriceAdminError('Тренеры: неверные данные.');
 $pct=price_number($f['discountPercent']??null,1,30,'Тренеры: скидка родителям');if($pct===null)throw new PriceAdminError('Тренеры: укажите скидку родителям, %.');
 $promoKeys=[];foreach(($promoCodes?retail_promo_parse($promoCodes)['codes']:[]) as $p)foreach($p['keys'] as $k)$promoKeys[$k]=$p['code'];
 $codes=[];$seen=[];$list=is_array($f['codes']??null)?$f['codes']:[];if(count($list)>500)throw new PriceAdminError('Тренеры: не больше 500 кодов.');
 foreach($list as $c){
  if(!is_array($c))throw new PriceAdminError('Тренеры: неверные данные.');
  $code=retail_promo_key(trim((string)($c['code']??'')));if($code===''&&trim((string)($c['name']??''))==='')continue;
  if(!retail_coach_code_ok($code))throw new PriceAdminError('Код тренера «'.$code.'»: только буквы и цифры, 3–20 знаков.');
  if(isset($seen[$code]))throw new PriceAdminError('Код тренера «'.$code.'» указан дважды.');$seen[$code]=true;
  if(isset($promoKeys[$code]))throw new PriceAdminError('Код тренера «'.$code.'» совпадает с промокодом '.$promoKeys[$code].'.');
  $row=['code'=>$code];foreach(['name'=>80,'club'=>80,'city'=>60] as $k=>$max){$v=trim((string)($c[$k]??''));if(preg_match_all('/./us',$v)>$max)throw new PriceAdminError('Код тренера «'.$code.'»: слишком длинное поле.');$row[$k]=$v;}
  $row['active']=($c['active']??true)!==false;$codes[]=$row;
 }
 return ['discountPercent'=>price_int_or_float($pct),'codes'=>$codes];
}
// The New Year promo agreed with the owner (11.12.2026): prefill for the «Промокоды» tab.
const PRICE_PROMO_DEFAULTS=['until'=>'2027-01-07','discountPercent'=>10,'beltGift'=>true,'codes'=>[['code'=>'TIKTOK10','aliases'=>['ТИКТОК10']],['code'=>'INSTA10','aliases'=>['ИНСТА10']],['code'=>'THREADS10','aliases'=>['ТРЕДС10']]]];
function price_promo_apply($f): ?array {
 if($f===null)return null;if(!is_array($f))throw new PriceAdminError('Промокоды: неверные данные.');
 $day=$f['until']??'';if(!is_string($day)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day)||!checkdate((int)substr($day,5,2),(int)substr($day,8,2),(int)substr($day,0,4)))throw new PriceAdminError('Промокоды: укажите дату окончания.');
 $pct=price_number($f['discountPercent']??null,1,50,'Промокоды: скидка');if($pct===null)throw new PriceAdminError('Промокоды: укажите скидку, %.');
 $codes=[];foreach(is_array($f['codes']??null)?$f['codes']:[] as $c){
  $code=strtoupper(trim((string)($c['code']??'')));if($code==='')continue;
  if(!preg_match('/^[A-Z0-9]{3,20}$/D',$code))throw new PriceAdminError('Промокод «'.$code.'»: только латинские буквы и цифры, 3–20 знаков.');
  $al=[];foreach(is_array($c['aliases']??null)?$c['aliases']:[] as $a){$a=trim((string)$a);if($a!=='')$al[]=$a;}
  $codes[]=['code'=>$code,'aliases'=>$al];}
 if(!$codes)throw new PriceAdminError('Промокоды: добавьте хотя бы один код или выключите акцию.');
 $out=['until'=>$day.'T23:59:59+05:00','discountPercent'=>price_int_or_float($pct),'beltGift'=>!empty($f['beltGift']),'codes'=>$codes];
 try{retail_promo_parse($out);}catch(Throwable $e){throw new PriceAdminError(strpos($e->getMessage(),'repeated')!==false?'Промокоды: одно и то же написание указано дважды.':'Промокоды: проверьте коды и написания.');}
 return $out;
}

function price_number($v,float $min,float $max,string $what): ?float {
 if($v===null||$v==='')return null;
 if(is_string($v)){$t=str_replace([' ',"\u{00A0}",','],['','','.'],trim($v));if(!preg_match('/^[+-]?[0-9]+(\.[0-9]+)?$/D',$t))throw new PriceAdminError($what.': нужно число.');$v=(float)$t;}
 if(!is_int($v)&&!is_float($v))throw new PriceAdminError($what.': нужно число.');
 $v=round((float)$v,2);if($v<$min||$v>$max)throw new PriceAdminError($what.': от '.$min.' до '.$max.'.');
 return $v;
}
function price_int_or_float(float $v){return floor($v)===$v?(int)$v:$v;}

// New file contents from the current data and an edited form. Unknown categories/products are refused.
function price_apply(?array $opt,?array $retail,?array $vis,array $form,array $known): array {
 $out=['vis'=>price_apply_visibility($vis,is_array($form['visibility']??null)?$form['visibility']:price_vis_form($vis))];
 foreach(['opt'=>$opt,'retail'=>$retail] as $which=>$data){
  $f=$form[$which]??null;if(!is_array($f))throw new PriceAdminError('Нет данных формы.');
  $label=$which==='opt'?'Опт':'Розница';$data=$data??($which==='opt'?['categoryMarkupPercent'=>[],'volumeDiscountPercent'=>[]]:['categoryMarkupPercent'=>[],'manualPriceKzt'=>[],'promo'=>true,'availability'=>['showInStock'=>true,'onOrder'=>[]]]);
  // Category markups: template keys already in the file stay (as null when cleared).
  $cats=[];foreach(is_array($data['categoryMarkupPercent']??null)?$data['categoryMarkupPercent']:[] as $k=>$v)$cats[(string)$k]=null;
  $cats['default']=price_number($f['default']??null,PRICE_MARKUP_MIN,PRICE_MARKUP_MAX,$label.', по умолчанию');
  foreach((array)($f['categories']??[]) as $id=>$v){$id=(string)$id;if(!isset($known['categories'][$id]))throw new PriceAdminError('Неизвестная категория: '.$id);$cats[$id]=price_number($v,PRICE_MARKUP_MIN,PRICE_MARKUP_MAX,$label.', '.$known['categories'][$id]);}
  $data['categoryMarkupPercent']=array_map(function($v){return $v===null?null:price_int_or_float($v);},$cats);
  $markups=[];$manual=[];
  foreach((array)($f['products']??[]) as $id=>$v){
   $id=(string)$id;if(!preg_match('/^[A-Za-z0-9_-]{1,120}$/D',$id))throw new PriceAdminError('Неверный код товара.');
   if(!is_array($v))throw new PriceAdminError('Неверная настройка товара '.$id.'.');
   $what=$label.', '.($known['products'][$id]??$id);
   if(array_key_exists('price',$v)&&$v['price']!==null&&$v['price']!==''){$p=price_number($v['price'],1,PRICE_MANUAL_MAX,$what.', цена');$manual[$id]=(int)round($p);}
   elseif(array_key_exists('markup',$v)&&$v['markup']!==null&&$v['markup']!==''){$markups[$id]=price_int_or_float(price_number($v['markup'],PRICE_MARKUP_MIN,PRICE_MARKUP_MAX,$what.', наценка'));}
  }
  // Settings for products no longer in the catalog are kept (a product may come back); the page lists them.
  $data['productMarkupPercent']=$markups?:new stdClass();$data['manualPriceKzt']=$manual?:new stdClass();
  if($which==='retail'&&array_key_exists('promo',$form)){$pr=price_promo_apply($form['promo']);if($pr===null)unset($data['promoCodes']);else $data['promoCodes']=$pr;}
  if($which==='retail'&&array_key_exists('coaches',$form)){$co=price_coach_apply($form['coaches'],$data['promoCodes']??null);if($co===null)unset($data['coachCodes']);else $data['coachCodes']=$co;}
  if($which==='opt'){
   $tiers=[];foreach(is_array($data['volumeDiscountPercent']??null)?$data['volumeDiscountPercent']:[] as $k=>$v)$tiers[(string)$k]=$v;
   foreach((array)($f['tiers']??[]) as $k=>$v){$k=(string)$k;if(!preg_match('/^[1-9][0-9]{0,5}$/D',$k))throw new PriceAdminError('Неверная ступень скидки.');$p=price_number($v,0,99,'Скидка от '.$k.' шт.');$tiers[$k]=$p===null?null:price_int_or_float($p);}
   $data['volumeDiscountPercent']=(object)$tiers;
  }
  $plain=json_decode(json_encode($data),true);
  try{price_parsed($which,$plain);}catch(Throwable $e){throw new PriceAdminError($label.': настройки не прошли проверку ('.$e->getMessage().').');}
  $out[$which]=$plain;
 }
 return $out;
}

function price_apply_visibility(?array $vis,array $f): array {
 $data=$vis??[];$hidden=[];
 $list=function($ids,string $what){if(!is_array($ids)||count($ids)>20000)throw new PriceAdminError($what.': неверный список.');$out=[];foreach($ids as $id){if(!visibility_id($id))throw new PriceAdminError($what.': неверный код товара.');$out[$id]=true;}$out=array_keys($out);sort($out);return array_map('strval',$out);};
 $raw=is_array($f['hidden']??null)?$f['hidden']:[];foreach(VISIBILITY_SITES as $site)$hidden[$site]=$list($raw[$site]??[],'Скрытые товары');
 $dups=[];foreach((array)($f['duplicates']??[]) as $key=>$d){$d=(array)$d;$parts=explode('|',(string)$key);
  if(count($parts)!==2||!visibility_id($parts[0])||!visibility_id($parts[1])||!in_array($d['keep']??'',['wb','warehouse','both'],true))throw new PriceAdminError('Неверное решение по дублю.');
  $hid=$d['keep']==='both'?null:($d['keep']==='wb'?$parts[1]:$parts[0]);$dups[(string)$key]=['keep'=>$d['keep'],'hid'=>$hid,'at'=>is_string($d['at']??null)&&strlen($d['at'])<40?$d['at']:gmdate('c')];}
 ksort($dups);
 $data['hidden']=$hidden;$data['duplicates']=$dups;$data['seenNew']=$list($f['seenNew']??[],'Пометка «новое»');
 $plain=json_decode(json_encode($data),true);
 try{visibility_parse($plain);}catch(Throwable $e){throw new PriceAdminError('Видимость: настройки не прошли проверку ('.$e->getMessage().').');}
 return $plain;
}

function price_encode(array $data): string {
 foreach(['categoryMarkupPercent','productMarkupPercent','manualPriceKzt','volumeDiscountPercent','duplicates'] as $k)if(($data[$k]??null)===[])$data[$k]=new stdClass();
 return json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";}

// Catalog facts the page needs, server side only: base price, categories as the customer sees them, names.
function price_catalog(): array {
 static $c=null;if($c!==null)return $c;
 $data=storefront_data('all');$bases=storefront_base_prices();$names=[];$parents=club_category_parents();
 foreach($data['categories'] as $cat)if(isset($cat['id']))$names[(string)$cat['id']]=(string)($cat['name']??$cat['id']);
 $products=[];foreach($data['products'] as $p){$id=(string)$p['id'];$products[$id]=['id'=>$id,'title'=>(string)($p['title']??'Товар'),'article'=>(string)($p['article']??''),'cats'=>array_values(array_map('strval',retail_categories($p))),'base'=>isset($bases[$id])?round((float)$bases[$id],2):null,
  'source'=>price_source($id),'brand'=>(string)($p['brand']??''),'colors'=>array_values(array_filter(array_map('strval',(array)($p['colors']??[])))),'photo'=>price_photo($p),'pop'=>is_numeric($p['popularityRank']??null)?(int)$p['popularityRank']:null];}
 $rates=$data['fx']['kztPerUnit']??[];$rates['KZT']=1;
 return $c=['products'=>$products,'names'=>$names,'parents'=>$parents,'rates'=>$rates,'categories'=>$data['categories']];
}

function price_source(string $id): string {return strpos($id,'wb-')===0?'wb':(strpos($id,'warehouse-')===0?'warehouse':'manual');}
// First photo as a URL the page (on the wholesale host) can show.
function price_photo(array $p): string {foreach((array)($p['photos']??[]) as $u){if(!is_string($u)||$u==='')continue;if(strpos($u,'./')===0)return substr($u,1);if(strpos($u,'/')===0||strpos($u,'https://')===0)return $u;}return '';}
function price_existing(): array {static $e=null;if($e===null){try{$e=wb_existing();}catch(Throwable $x){$e=[];}}return $e;}
// "New" = WB card that was not in the original published list and whose mark the owner has not removed.
function price_is_new(string $id,array $vis): bool {return strpos($id,'wb-')===0&&!isset(price_existing()[$id])&&!in_array($id,$vis['seenNew']??[],true);}

// Where a markup comes from: product, a category (id) or default.
function price_origin(array $s,array $cats,array $parents,string $id): ?array {
 if(isset($s['manual'][$id]))return ['price'];
 if(isset($s['product'][$id]))return ['product',$s['product'][$id]];
 foreach($cats as $c){$seen=[];while(is_string($c)&&$c!==''&&!isset($seen[$c])){$seen[$c]=true;if(isset($s['markup'][$c]))return ['category',$s['markup'][$c],$c];$c=$parents[$c]??null;}}
 return $s['default']!==null?['default',$s['default']]:null;
}

// Prices of every product for the given file data (null = file missing).
function price_rows(?array $opt,?array $retail): array {
 $cat=price_catalog();$os=price_parsed('opt',$opt);$rs=price_parsed('retail',$retail);$rows=[];
 foreach($cat['products'] as $id=>$p){
  $club=club_prices($p['base'],$p['cats'],$cat['rates'],$os,$cat['parents'],$id);
  $clubKzt=is_numeric($club['priceFrom']['KZT']??null)?(int)round((float)$club['priceFrom']['KZT']):null;
  $tiers=[];foreach($club['priceTiers'] as $t)$tiers[(string)$t['min']]=(int)$t['KZT'];
  $shown=retail_price($p['base'],$p['cats'],$clubKzt,$id,$rs,$cat['parents']);$own=retail_price($p['base'],$p['cats'],null,$id,$rs,$cat['parents']);
  $rows[$id]=['opt'=>$clubKzt,'tiers'=>$tiers,'retail'=>$shown['kzt']??null,'retailOwn'=>$own['kzt']??null,'floored'=>!empty($shown['floored']),
   'optFrom'=>$os['state']==='ok'?price_origin($os,$p['cats'],$cat['parents'],$id):null,'retailFrom'=>$rs['state']==='ok'?price_origin($rs,$p['cats'],$cat['parents'],$id):null];
 }
 return $rows;
}

function price_money(?int $v): string {return $v===null?'нет цены':number_format($v,0,',',' ').' ₸';}
function price_pct($v): string {return $v===null?'не задано':str_replace('.',',',(string)price_int_or_float((float)$v)).'%';}

function price_same($a,$b): bool {return $a===null||$b===null?$a===$b:(float)$a===(float)$b;}

// Human-readable list of setting changes between two forms (history and preview).
function price_summary(array $before,array $after): array {
 $cat=price_catalog();$lines=[];
 $prod=function($id)use($cat){$p=$cat['products'][$id]??null;return $p?'«'.$p['title'].'»'.($p['article']!==''?' ('.$p['article'].')':''):$id;};
 $mode=function($v){if(!$v)return 'как у категории';if(isset($v['price']))return price_money((int)$v['price']);return 'наценка '.price_pct($v['markup']);};
 foreach(['opt'=>'Опт','retail'=>'Розница'] as $w=>$label){
  $a=json_decode(json_encode($before[$w]),true);$b=json_decode(json_encode($after[$w]),true);
  if(!price_same($a['default']??null,$b['default']??null))$lines[]=$label.' · по умолчанию: '.price_pct($a['default']??null).' → '.price_pct($b['default']??null);
  foreach(array_unique(array_merge(array_keys($a['categories']??[]),array_keys($b['categories']??[]))) as $id){$x=$a['categories'][$id]??null;$y=$b['categories'][$id]??null;if(!price_same($x,$y))$lines[]=$label.' · категория «'.($cat['names'][$id]??$id).'»: '.($x===null?'как у родительской':price_pct($x)).' → '.($y===null?'как у родительской':price_pct($y));}
  foreach(array_unique(array_merge(array_keys($a['products']??[]),array_keys($b['products']??[]))) as $id){$x=$a['products'][$id]??null;$y=$b['products'][$id]??null;if($x!=$y)$lines[]=$label.' · товар '.$prod((string)$id).': '.$mode($x).' → '.$mode($y);}
  if($w==='opt')foreach(array_unique(array_merge(array_keys($a['tiers']??[]),array_keys($b['tiers']??[]))) as $k){$x=$a['tiers'][$k]??null;$y=$b['tiers'][$k]??null;if(!price_same($x,$y))$lines[]='Опт · скидка от '.$k.' шт.: '.price_pct($x).' → '.price_pct($y);}
 }
 $pa=json_decode(json_encode($before['promo']??null),true);$pb=json_decode(json_encode($after['promo']??null),true);
 if($pa!=$pb){
  $desc=function($p){return 'до '.implode('.',array_reverse(explode('-',$p['until']))).', скидка '.price_pct($p['discountPercent']).', пояс к IJF '.($p['beltGift']?'да':'нет').', коды: '.implode(', ',array_map(function($c){return $c['code'].($c['aliases']?' ('.implode(', ',$c['aliases']).')':'');},$p['codes']));};
  $lines[]=!$pa?'Розница · промокоды включены: '.$desc($pb):(!$pb?'Розница · промокоды выключены':'Розница · промокоды: '.$desc($pb));
 }
 $ca=json_decode(json_encode($before['coaches']??null),true);$cb=json_decode(json_encode($after['coaches']??null),true);
 if($ca!=$cb){
  if(!$cb)$lines[]='Розница · программа тренеров выключена';
  else{
   if(!$ca||!price_same($ca['discountPercent']??null,$cb['discountPercent']))$lines[]='Розница · скидка по коду тренера: '.price_pct($cb['discountPercent']);
   $old=[];foreach($ca['codes']??[] as $c)$old[$c['code']]=$c;$new=[];foreach($cb['codes'] as $c)$new[$c['code']]=$c;
   $who=function($c){return $c['code'].(($n=implode(', ',array_filter([$c['name'],$c['club'],$c['city']],'strlen')))!==''?' ('.$n.')':'');};
   foreach($new as $k=>$c){if(!isset($old[$k]))$lines[]='Тренеры · добавлен код '.$who($c).($c['active']?'':' — выключен');elseif($old[$k]!=$c)$lines[]='Тренеры · код '.$who($c).': '.($old[$k]['active']!==$c['active']?($c['active']?'включён':'выключен'):'изменены данные');}
   foreach($old as $k=>$c)if(!isset($new[$k]))$lines[]='Тренеры · удалён код '.$who($c);
  }
 }
 $lines=array_merge($lines,price_vis_summary(json_decode(json_encode($before['visibility']??price_vis_form(null)),true),json_decode(json_encode($after['visibility']??price_vis_form(null)),true)));
 return $lines;
}

function price_product_name(string $id): string {$p=price_catalog()['products'][$id]??null;if(!$p){$x=price_pending_all()[$id]??null;if($x)$p=$x;}return $p?'«'.$p['title'].'»'.($p['article']!==''?' ('.$p['article'].')':''):$id;}

function price_vis_summary(array $a,array $b): array {
 $lines=[];$labels=['opt'=>'Опт','retail'=>'Розница'];
 foreach(VISIBILITY_SITES as $site){$x=$a['hidden'][$site]??[];$y=$b['hidden'][$site]??[];
  $hide=array_values(array_diff($y,$x));$show=array_values(array_diff($x,$y));
  foreach([['скрыт',$hide],['снова показан',$show]] as $pair){[$word,$ids]=$pair;if(!$ids)continue;
   if(count($ids)<=15)foreach($ids as $id)$lines[]=$labels[$site].' · '.$word.' товар '.price_product_name($id);
   else $lines[]=$labels[$site].' · '.$word.' товаров: '.count($ids).' (например, '.implode(', ',array_map('price_product_name',array_slice($ids,0,3))).')';}
 }
 $da=$a['duplicates']??[];$db=$b['duplicates']??[];
 foreach(array_unique(array_merge(array_keys($da),array_keys($db))) as $key){$x=$da[$key]['keep']??null;$y=$db[$key]['keep']??null;if($x===$y)continue;[$w,$h]=explode('|',$key);
  if($y===null)$lines[]='Дубль '.price_product_name($w).' / '.price_product_name($h).': решение отменено';
  elseif($y==='both')$lines[]='Дубль '.price_product_name($w).' / '.price_product_name($h).': разные товары';
  else $lines[]='Дубль: оставлен '.price_product_name($y==='wb'?$w:$h).', скрыт '.price_product_name($y==='wb'?$h:$w);}
 $sn=array_diff($b['seenNew']??[],$a['seenNew']??[]);if($sn)$lines[]='Снята пометка «новое» у '.count($sn).' товар(ов)';
 $sb=array_diff($a['seenNew']??[],$b['seenNew']??[]);if($sb)$lines[]='Пометка «новое» возвращена у '.count($sb).' товар(ов)';
 return $lines;
}

// Preview: changed products, warnings that need a confirmation, and the setting changes in words.
function price_preview(array $cur,array $new): array {
 $cat=price_catalog();$before=price_rows($cur['opt']['data'],$cur['retail']['data']);$after=price_rows($new['opt'],$new['retail']);
 $changed=[];$warnings=[];$fix=[];
 foreach($after as $id=>$r){
  $b=$before[$id];$p=$cat['products'][$id];
  if($b['opt']!==$r['opt']||$b['tiers']!==$r['tiers']||$b['retail']!==$r['retail']||$b['floored']!==$r['floored'])$changed[]=['id'=>$id,'title'=>$p['title'],'article'=>$p['article'],'optBefore'=>$b['opt'],'optAfter'=>$r['opt'],'tiersBefore'=>$b['tiers'],'tiersAfter'=>$r['tiers'],'retailBefore'=>$b['retail'],'retailAfter'=>$r['retail'],'floored'=>$r['floored'],'retailOwn'=>$r['retailOwn']];
  if($r['floored']&&(!$b['floored']||$b['retailOwn']!==$r['retailOwn']||$b['opt']!==$r['opt']))$fix[]=['id'=>$id,'title'=>$p['title'],'article'=>$p['article'],'retailOwn'=>$r['retailOwn'],'opt'=>$r['opt']];
 }
 if($fix)$warnings[]=['type'=>'below-club','text'=>'Розница ниже клубной «от '.price_minimum().' шт.» у '.count($fix).' товар(ов). На сайте будет показана клубная цена, пока вы не поправите их вручную.','items'=>array_slice($fix,0,100)];
 $form=price_form($new['opt'],$new['retail']);
 // Sales below base: warn only about lines this save adds (already confirmed ones are not asked again).
 $negLines=function(array $form)use($cat){$neg=[];
 foreach(['opt'=>'Опт','retail'=>'Розница'] as $w=>$label){$f=json_decode(json_encode($form[$w]),true);
  if(($f['default']??0)<0)$neg[]=$label.' · по умолчанию '.price_pct($f['default']);
  foreach($f['categories'] as $id=>$v)if($v<0)$neg[]=$label.' · «'.($cat['names'][$id]??$id).'» '.price_pct($v);
  foreach($f['products'] as $id=>$v){if(isset($v['markup'])&&$v['markup']<0)$neg[]=$label.' · «'.($cat['products'][$id]['title']??$id).'» '.price_pct($v['markup']);
   $base=$cat['products'][$id]['base']??null;if(isset($v['price'])&&$base!==null&&$v['price']<$base)$neg[]=$label.' · «'.($cat['products'][$id]['title']??$id).'»: цена '.price_money((int)$v['price']).' ниже базовой '.price_money((int)round($base));}
 }
 return $neg;};
 $neg=array_values(array_diff($negLines($form),$negLines(price_form($cur['opt']['data'],$cur['retail']['data']))));
 if($neg)$warnings[]=['type'=>'negative','text'=>'Продажа ниже базовой цены (отрицательная наценка или точная цена ниже базы).','lines'=>$neg];
 $va=price_vis_form($cur['vis']['data']);$vb=price_vis_form($new['vis']);$visChanged=[];$newlyHidden=[];
 $ids=array_unique(array_merge($va['hidden']['opt'],$va['hidden']['retail'],$vb['hidden']['opt'],$vb['hidden']['retail']));
 foreach($ids as $id){$o1=!in_array($id,$va['hidden']['opt'],true);$o2=!in_array($id,$vb['hidden']['opt'],true);$r1=!in_array($id,$va['hidden']['retail'],true);$r2=!in_array($id,$vb['hidden']['retail'],true);
  if($o1===$o2&&$r1===$r2)continue;if(($o1&&!$o2)||($r1&&!$r2))$newlyHidden[]=$id;
  $p=$cat['products'][$id]??['title'=>$id,'article'=>''];$visChanged[]=['id'=>$id,'title'=>$p['title'],'article'=>$p['article'],'optBefore'=>$o1,'optAfter'=>$o2,'retailBefore'=>$r1,'retailAfter'=>$r2];}
 if(count($newlyHidden)>20)$warnings[]=['type'=>'mass-hide','text'=>'Скрываются сразу '.count($newlyHidden).' товаров. Проверьте список ниже.','lines'=>[]];
 $form['visibility']=$vb;
 return ['summary'=>price_summary(price_form($cur['opt']['data'],$cur['retail']['data'],$cur['vis']['data']),$form),'changed'=>$changed,'changedCount'=>count($changed),'visChanged'=>$visChanged,'warnings'=>$warnings];
}

// Everything the page shows on load. Owner only: includes base prices.
function price_state(): array {
 $cur=price_read_all();$cat=price_catalog();
 $rows=price_rows($cur['opt']['data'],$cur['retail']['data']);$vis=visibility_parse($cur['vis']['data']);$seen=array_keys($vis['seenNew']);
 $products=[];foreach($cat['products'] as $id=>$p){$r=$rows[$id];$products[]=$p+['opt'=>$r['opt'],'tiers'=>$r['tiers'],'retail'=>$r['retail'],'retailOwn'=>$r['retailOwn'],'floored'=>$r['floored'],'isNew'=>price_is_new($id,['seenNew'=>$seen])];}
 $form=price_form($cur['opt']['data'],$cur['retail']['data'],$cur['vis']['data']);
 $pending=[];foreach(price_pending_all() as $x)$pending[]=$x+['isNew'=>price_is_new($x['id'],['seenNew'=>$seen])];
 $missing=[];foreach(['opt','retail'] as $w)foreach(array_keys((array)$form[$w]['products']) as $id)if(!isset($cat['products'][$id]))$missing[]=$id;
 $categories=[];foreach($cat['categories'] as $c)if(isset($c['id']))$categories[]=['id'=>(string)$c['id'],'name'=>(string)($c['name']??$c['id']),'parentId'=>isset($c['parentId'])?(string)$c['parentId']:null,'sort'=>(int)($c['sort']??0)];
 $files=[];$versions=[];foreach(PRICE_FILES as $w=>$n){$versions[$w]=$cur[$w]['version'];$files[$w]=$cur[$w]['raw']===null&&!$cur[$w]['error']?'missing':($cur[$w]['error']?'broken':'ok');}
 return ['form'=>$form,'versions'=>$versions,'errors'=>array_values(array_filter([$cur['opt']['error'],$cur['retail']['error'],$cur['vis']['error']])),'files'=>$files,
  'categories'=>$categories,'products'=>$products,'pending'=>$pending,'duplicates'=>price_duplicates($vis),'unknownProducts'=>array_values(array_unique($missing)),'minimumQuantity'=>price_minimum(),'orderDiscounts'=>wholesale_discounts(),'promoDefaults'=>PRICE_PROMO_DEFAULTS,'coachDefaultPercent'=>PRICE_COACH_DEFAULT_PERCENT,
  // For the live estimates on this owner-only page: NBK rates and the Russia surcharge (never sent to the public sites).
  'rates'=>['RUB'=>is_numeric($cat['rates']['RUB']??null)?(float)$cat['rates']['RUB']:null,'USD'=>is_numeric($cat['rates']['USD']??null)?(float)$cat['rates']['USD']:null],
  'surcharge'=>(function()use($cur){try{$o=price_parsed('opt',$cur['opt']['data']);return $o['state']==='ok'?(float)$o['surcharge']:0.0;}catch(Throwable $e){return 0.0;}})()];
}

function price_read_all(): array {$out=[];foreach(array_keys(PRICE_FILES) as $w)$out[$w]=price_read($w);return $out;}

/**
 * WB cards that are not on the sites for a reason the owner should check: category not recognised (hidden until the
 * category mapping is fixed) or a new card without a base price (hidden until it is entered in the cabinet).
 * Cabinet drafts, cards taken off or deleted in the cabinet are not listed.
 */
function price_pending_all(): array {
 static $out=null;if($out!==null)return $out;$out=[];
 try{$source=wb_source();$existing=price_existing();$state=warehouse_state(function(&$s){return ['prices'=>$s['wbPrices']??[],'deleted'=>$s['wbDeleted']??[]];});}
 catch(Throwable $e){error_log('Lucky prices: pending list unavailable');return $out;}
 $names=price_catalog()['names'];
 foreach($source as $id=>$p){
  if(!empty($state['deleted'][$id]))continue;$own=$state['prices'][$id]??null;if(in_array($own['status']??'',['trashed','hidden','draft'],true))continue;
  $cats=storefront_refined_categories($p);$reason=null;
  if(in_array('sports-unclassified',$cats,true))$reason='unclassified';elseif($own===null&&!isset($existing[$id]))$reason='noBase';
  if($reason===null)continue;
  $out[$id]=['id'=>$id,'title'=>(string)($p['title']??'Товар'),'article'=>(string)($p['article']??''),'photo'=>price_photo($p),'reason'=>$reason,'category'=>$names[$cats[0]??'']??'','brand'=>(string)($p['brand']??'')];
 }
 return $out;
}

// Duplicate candidates: a WB card and a warehouse product that look like the same item. Nothing is hidden until the
// owner decides; decided pairs stay listed so a decision can be undone.
function price_words(string $t): array {
 $t=function_exists('mb_strtolower')?mb_strtolower($t,'UTF-8'):strtolower($t);$t=str_replace('ё','е',$t);
 $t=preg_replace('/[^\p{L}\p{N}]+/u',' ',$t);$stop=['для','и','с','в','на','из','по','от','до','детское','детские','детский','взрослое','взрослые','мужские','женские','спортивная','спортивные','спортивный','lucky'];
 $w=[];foreach(preg_split('/\s+/',trim((string)$t)) as $x)if($x!==''&&(function_exists('mb_strlen')?mb_strlen($x,'UTF-8'):strlen($x))>=2&&!in_array($x,$stop,true))$w[$x]=true;return $w;
}
function price_code(string $a): string {$a=function_exists('mb_strtolower')?mb_strtolower($a,'UTF-8'):strtolower($a);return (string)preg_replace('/[^\p{L}\p{N}]+/u','',$a);}
function price_duplicates(array $vis): array {
 $cat=price_catalog();$parents=$cat['parents'];$wb=[];$wh=[];
 foreach($cat['products'] as $id=>$p){$p['words']=price_words($p['title']);$p['code']=price_code($p['article']);$p['colorSet']=array_fill_keys(array_map(function($c){return function_exists('mb_strtolower')?mb_strtolower($c,'UTF-8'):strtolower($c);},$p['colors']),true);
  $leaf=$p['cats'][0]??'';$p['leaf']=$leaf;$p['parent']=$parents[$leaf]??'';if($p['source']==='wb')$wb[$id]=$p;elseif($p['source']==='warehouse')$wh[$id]=$p;}
 $pairs=[];
 foreach($wh as $hid=>$h){$best=[];
  foreach($wb as $wid=>$w){
   $sameLeaf=$h['leaf']!==''&&$h['leaf']===$w['leaf'];$sameParent=$h['parent']!==''&&$h['parent']===$w['parent'];
   $codeMatch=$h['code']!==''&&$w['code']!==''&&(strlen($h['code'])>=4&&strlen($w['code'])>=4)&&($h['code']===$w['code']||strpos($h['code'],$w['code'])!==false||strpos($w['code'],$h['code'])!==false);
   if(!$sameLeaf&&!$sameParent&&!$codeMatch)continue;
   $inter=count(array_intersect_key($h['words'],$w['words']));$union=count($h['words']+$w['words']);$title=$union?$inter/$union:0;
   $color=$h['colorSet']&&$w['colorSet']&&array_intersect_key($h['colorSet'],$w['colorSet']);$brand=$h['brand']!==''&&strcasecmp($h['brand'],$w['brand'])===0;
   $score=0.5*$title+($sameLeaf?0.2:0.1)+($color?0.15:0)+($brand?0.1:0)+($codeMatch?0.4:0);$score=min(1,$score);
   if($score<0.5)continue;
   $why=['название '.round($title*100).'%'];if($sameLeaf)$why[]='та же категория';elseif($sameParent)$why[]='тот же вид спорта';if($color)$why[]='цвет совпадает';if($brand)$why[]='бренд совпадает';if($codeMatch)$why[]='артикул похож';
   $best[]=['key'=>$wid.'|'.$hid,'score'=>(int)round($score*100),'why'=>$why];
  }
  usort($best,function($a,$b){return $b['score']<=>$a['score'];});foreach(array_slice($best,0,2) as $x)$pairs[$x['key']]=$x;
 }
 foreach(array_keys($vis['duplicates']) as $key)if(!isset($pairs[$key]))$pairs[$key]=['key'=>$key,'score'=>null,'why'=>['решение принято ранее']];
 uasort($pairs,function($a,$b){return ($b['score']??101)<=>($a['score']??101);});
 return array_values(array_slice($pairs,0,400));
}

function price_lock(callable $fn){
 $lock=fopen(lead_private().'/prices.lock','c+');if(!$lock||!flock($lock,LOCK_EX))throw new PriceAdminError('Хранилище занято, попробуйте ещё раз.',503);
 try{return $fn();}finally{flock($lock,LOCK_UN);fclose($lock);}
}

function price_history_dir(): string {
 $dir=lead_private().'/'.PRICE_HISTORY_DIR;if(!is_dir($dir)&&!@mkdir($dir,0700)&&!is_dir($dir))throw new PriceAdminError('Не удалось создать папку истории.',500);
 return $dir;
}

function price_write(string $file,string $text): void {
 $dir=dirname($file);$tmp=tempnam($dir,'price-');
 if(!$tmp||file_put_contents($tmp,$text)!==strlen($text)){if($tmp)@unlink($tmp);throw new PriceAdminError('Не удалось записать файл.',500);}
 @chmod($tmp,0600);if(!rename($tmp,$file)){@unlink($tmp);throw new PriceAdminError('Не удалось записать файл.',500);}@chmod($file,0600);
}

function price_known(): array {$cat=price_catalog();$p=[];foreach($cat['products'] as $id=>$x)$p[$id]=$x['title'];return ['categories'=>$cat['names'],'products'=>$p];}

/**
 * Preview or save an edited form. Saving checks that neither file changed since the page loaded it (versions), asks
 * for confirmation when there are warnings, keeps a history entry with both old files, then writes the files.
 */
function price_submit(array $input,string $user,bool $save): array {
 return price_lock(function()use($input,$user,$save){
  $cur=price_read_all();
  foreach($cur as $w=>$c)if($c['error'])throw new PriceAdminError($c['error'].' Сначала исправьте файл или верните версию из истории в Plesk.',409);
  $versions=is_array($input['versions']??null)?$input['versions']:[];
  foreach(PRICE_FILES as $w=>$n)if(($versions[$w]??'')!==$cur[$w]['version'])throw new PriceAdminError('Цены изменились с другого устройства. Обновите страницу — ваши правки нужно будет внести заново.',409,['stale'=>true]);
  $new=price_apply($cur['opt']['data'],$cur['retail']['data'],$cur['vis']['data'],is_array($input['form']??null)?$input['form']:[],price_known());
  $preview=price_preview($cur,$new);
  if(!$save)return $preview;
  if(!$preview['summary'])throw new PriceAdminError('Нет изменений.');
  if($preview['warnings']&&($input['confirm']??false)!==true)throw new PriceAdminError('Подтвердите сохранение с предупреждениями.',409,['preview'=>$preview]);
  $text=['opt'=>price_encode($new['opt']),'retail'=>price_encode($new['retail']),'vis'=>price_encode($new['vis'])];
  // Areas this save changed: a later rollback of this entry only touches them.
  $areas=[];if($text['opt']!==$cur['opt']['raw']||$text['retail']!==$cur['retail']['raw'])$areas[]='prices';if(price_vis_form($new['vis'])!=price_vis_form($cur['vis']['data']))$areas[]='visibility';
  if(!in_array('visibility',$areas,true)&&$cur['vis']['raw']===null)$text['vis']=null;// no visibility file until the owner hides something
  $kind=in_array($input['kind']??'',['rollback','import'],true)?$input['kind']:'save';
  // Ids sort in save order (microseconds), so history and pruning follow it even for saves in the same second.
  $dir=price_history_dir();$t=microtime(true);do{$id=gmdate('Ymd-His',(int)$t).'-'.sprintf('%06d',(int)(($t-floor($t))*1000000));$t+=0.000001;}while(is_file($dir.'/'.$id.'.json'));
  $entry=['id'=>$id,'at'=>gmdate('c'),'user'=>$user,'kind'=>$kind,'summary'=>$preview['summary'],'changedProducts'=>$preview['changedCount'],'areas'=>$areas,'before'=>['opt'=>$cur['opt']['raw'],'retail'=>$cur['retail']['raw'],'vis'=>$cur['vis']['raw']],'after'=>$text];
  price_write($dir.'/'.$id.'.json',json_encode($entry,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
  $written=[];
  try{foreach(PRICE_FILES as $w=>$name)if($text[$w]!==$cur[$w]['raw']){price_write(lead_private().'/'.$name,$text[$w]);$written[]=$w;}}
  catch(Throwable $e){foreach($written as $w){if($cur[$w]['raw']===null)@unlink(lead_private().'/'.PRICE_FILES[$w]);else price_write(lead_private().'/'.PRICE_FILES[$w],$cur[$w]['raw']);}@unlink($dir.'/'.$id.'.json');throw $e;}
  $files=glob($dir.'/*.json')?:[];sort($files);foreach(array_slice($files,0,max(0,count($files)-PRICE_HISTORY_KEEP)) as $old)@unlink($old);
  return ['saved'=>$id,'summary'=>$preview['summary'],'changedCount'=>$preview['changedCount'],'visChanged'=>$preview['visChanged']];
 });
}

function price_history_entry(string $id): array {
 if(!preg_match('/^[0-9]{8}-[0-9]{6}-[0-9]{6}$/D',$id))throw new PriceAdminError('Неверная запись истории.');
 $file=price_history_dir().'/'.$id.'.json';$e=is_file($file)?json_decode((string)file_get_contents($file),true):null;
 if(!is_array($e))throw new PriceAdminError('Запись истории не найдена.',404);
 return $e;
}

function price_history(): array {
 $files=glob(price_history_dir().'/*.json')?:[];rsort($files);$out=[];
 foreach(array_slice($files,0,PRICE_HISTORY_KEEP) as $f){$e=json_decode((string)file_get_contents($f),true);if(is_array($e))$out[]=['id'=>$e['id'],'at'=>$e['at'],'user'=>$e['user'],'kind'=>$e['kind'],'summary'=>$e['summary'],'changedProducts'=>$e['changedProducts']??null,'areas'=>is_array($e['areas']??null)?$e['areas']:['prices']];}
 return $out;
}

// Form as it was before a history entry: the page loads it as a draft, previews it and saves it like any change.
// Only the areas that entry changed (prices and/or visibility) are taken from it; the rest is today's state.
// Promo, availability and comments are never rolled back.
function price_history_form(string $id): array {
 $e=price_history_entry($id);$cur=price_read_all();$data=[];$areas=is_array($e['areas']??null)?$e['areas']:['prices'];
 foreach(PRICE_FILES as $w=>$n){
  $useOld=($w==='vis')?in_array('visibility',$areas,true):in_array('prices',$areas,true);
  if(!$useOld){$data[$w]=$cur[$w]['data'];continue;}
  $raw=$e['before'][$w]??null;$d=is_string($raw)?json_decode($raw,true):null;if(is_string($raw)&&!is_array($d))throw new PriceAdminError('Эта версия была повреждена, вернуть её нельзя.');$data[$w]=$d;}
 try{return price_form($data['opt'],$data['retail'],$data['vis']);}catch(Throwable $x){throw new PriceAdminError('Эта версия была повреждена, вернуть её нельзя.');}
}

// CSV for Excel: ";" separated, UTF-8 with BOM. Modes: «категория», «наценка», «цена».
const PRICE_CSV_HEAD=['Код товара','Артикул','Название','Категория','База ₸','Опт: режим','Опт: значение','Опт: цена от 5 шт. ₸','Розница: режим','Розница: значение','Розница: цена ₸'];
function price_csv_export(): string {
 $s=price_state();$cat=price_catalog();$form=json_decode(json_encode($s['form']),true);
 $num=function($v){return $v===null?'':str_replace('.',',',(string)price_int_or_float((float)$v));};
 $mode=function($v)use($num){if(!$v)return ['категория',''];if(isset($v['price']))return ['цена',$num($v['price'])];return ['наценка',$num($v['markup'])];};
 $out=fopen('php://temp','r+');fwrite($out,"\xEF\xBB\xBF");$head=PRICE_CSV_HEAD;$head[7]='Опт: цена от '.$s['minimumQuantity'].' шт. ₸';fputcsv($out,$head,';');
 foreach($s['products'] as $p){$o=$mode($form['opt']['products'][$p['id']]??null);$r=$mode($form['retail']['products'][$p['id']]??null);
  fputcsv($out,[$p['id'],$p['article'],$p['title'],$cat['names'][$p['cats'][0]??'']??'',$num($p['base']),$o[0],$o[1],$num($p['opt']),$r[0],$r[1],$num($p['retail'])],';');}
 rewind($out);return (string)stream_get_contents($out);
}

// Reads an edited CSV into the form. Only the mode/value columns are used; prices and names are ignored.
function price_csv_import(string $csv,array $form): array {
 if(strlen($csv)>4194304)throw new PriceAdminError('Файл слишком большой.');
 if(strncmp($csv,"\xEF\xBB\xBF",3)===0)$csv=substr($csv,3);
 if(!preg_match('//u',$csv)){$conv=function_exists('iconv')?@iconv('Windows-1251','UTF-8',$csv):false;if(!is_string($conv))throw new PriceAdminError('Сохраните файл как «CSV UTF-8».');$csv=$conv;}
 $lines=preg_split('/\r\n|\n|\r/',$csv);$first=(string)($lines[0]??'');$sep=substr_count($first,';')>=substr_count($first,',')?';':(substr_count($first,"\t")>substr_count($first,',')?"\t":',');
 $fh=fopen('php://temp','r+');fwrite($fh,$csv);rewind($fh);$head=fgetcsv($fh,0,$sep,'"','');
 if(!is_array($head))throw new PriceAdminError('Пустой файл.');$head=array_map(function($h){return trim((string)$h);},$head);
 $col=function(string $name)use($head){$i=array_search($name,$head,true);return $i===false?null:$i;};
 $ic=$col('Код товара');$cols=['opt'=>[$col('Опт: режим'),$col('Опт: значение')],'retail'=>[$col('Розница: режим'),$col('Розница: значение')]];
 if($ic===null||$cols['opt'][0]===null||$cols['opt'][1]===null||$cols['retail'][0]===null||$cols['retail'][1]===null)throw new PriceAdminError('Не найдены столбцы «Код товара», «Опт: режим», «Опт: значение», «Розница: режим», «Розница: значение». Скачайте файл заново и меняйте только эти столбцы.');
 $known=price_known()['products'];$errors=[];$n=0;$line=1;
 foreach(['opt','retail'] as $w){$form[$w]['products']=(array)($form[$w]['products']??[]);}
 while(($row=fgetcsv($fh,0,$sep,'"',''))!==false){$line++;if($row===[null]||count(array_filter($row,function($v){return trim((string)$v)!=='';}))===0)continue;
  $id=trim((string)($row[$ic]??''));if(!isset($known[$id])){$errors[]='Строка '.$line.': товар «'.$id.'» не найден.';continue;}
  foreach(['opt'=>'Опт','retail'=>'Розница'] as $w=>$label){[$mi,$vi]=$cols[$w];$mode=trim((string)($row[$mi]??''));$mode=function_exists('mb_strtolower')?mb_strtolower($mode,'UTF-8'):strtr($mode,['К'=>'к','Н'=>'н','Ц'=>'ц']);$val=trim((string)($row[$vi]??''));
   try{
    if($mode===''||$mode==='категория')unset($form[$w]['products'][$id]);
    elseif($mode==='наценка')$form[$w]['products'][$id]=['markup'=>price_number($val,PRICE_MARKUP_MIN,PRICE_MARKUP_MAX,'наценка')];
    elseif($mode==='цена')$form[$w]['products'][$id]=['price'=>(int)round((float)price_number($val,1,PRICE_MANUAL_MAX,'цена'))];
    else throw new PriceAdminError('режим «'.$mode.'» — нужно «категория», «наценка» или «цена»');
   }catch(PriceAdminError $e){$errors[]='Строка '.$line.', '.$label.': '.$e->getMessage();}
  }
  $n++;
 }
 fclose($fh);
 foreach(['opt','retail'] as $w)$form[$w]['products']=(object)$form[$w]['products'];
 return ['form'=>$form,'errors'=>array_slice($errors,0,50),'errorCount'=>count($errors),'rows'=>$n];
}
