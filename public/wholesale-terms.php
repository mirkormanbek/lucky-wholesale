<?php
declare(strict_types=1);
// Discount from the order sum for wholesale buyers (site-config.php 'orderDiscounts'): % off the retail price, never
// below the base price. Used by the /wholesale page (percents and thresholds only) and the owner's price page.

/** Valid steps from the config, sorted by threshold: [['fromRub'=>int,'percent'=>float], ...]. Bad entries are skipped. */
function wholesale_discounts(?array $config=null): array {
 $config=$config??require __DIR__.'/site-config.php';$out=[];
 foreach((array)($config['orderDiscounts']??[]) as $s){
  $from=$s['fromRub']??null;$pct=$s['percent']??null;
  if(is_int($from)&&$from>0&&is_numeric($pct)&&$pct>0&&$pct<90)$out[]=['fromRub'=>$from,'percent'=>(float)$pct];
 }
 usort($out,fn($a,$b)=>$a['fromRub']<=>$b['fromRub']);return $out;
}

/** Price of one item at a step: retail minus the percent, rounded to 100 ₸, never below the base (rounded up to 100 ₸). */
function wholesale_step_price(?int $retailKzt,?float $baseKzt,float $percent): ?int {
 if($retailKzt===null||$retailKzt<=0)return null;
 $kzt=(int)(round($retailKzt*(1-$percent/100)/100)*100);
 if($baseKzt!==null&&is_finite($baseKzt)&&$baseKzt>0)$kzt=max($kzt,(int)(ceil($baseKzt/100)*100));
 return $kzt;
}

/** A ruble threshold in tenge at the NBK rate, rounded to 10 000 ₸ (for buyers in Kazakhstan). */
function wholesale_kzt_threshold(int $rub,$kztPerRub): ?int {return is_numeric($kztPerRub)&&$kztPerRub>0?(int)(round($rub*$kztPerRub/10000)*10000):null;}
