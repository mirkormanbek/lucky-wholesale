<?php
// Footwear gets a catalog pair composition: upright, side profile + three-quarter, folded soft parts restored only from
// visible construction, markings kept where they are, plain stays plain. White mode keeps the photographed layout.
require __DIR__.'/../public/warehouse/studio-domain.php';
function shoe_expect($ok,string $why){if(!$ok)throw new Exception('Footwear regression: '.$why);}
foreach(['wrestling-shoes','combat-boxing-mma-shoes','sambo-shoes','football-boots','football-futsal-shoes','basketball-shoes','volleyball-shoes'] as $c){
 shoe_expect((studio_category_preset($c)['id']??'')==='footwear',"$c preset");shoe_expect(!studio_is_garment_category($c),"$c is equipment");
 $job=['categoryId'=>$c,'title'=>'Обувь','options'=>['mode'=>'category','view'=>'front','model'=>'man','instructions'=>''],'sourceIds'=>['a']];$p=studio_prompt($job);
 foreach(['FOOTWEAR PAIR','overrides the generic instruction to keep the photographed orientation','upright on their soles','side profile','using only the construction visible in the photos','PLAIN STAYS PLAIN','NO NEW TEXT','PRODUCT INVENTORY — EQUIPMENT'] as $rule)shoe_expect(strpos($p,$rule)!==false,"$c missing $rule");
 shoe_expect(!preg_match('/\bshorts\b/i',$p),"$c mentions shorts");
 $job['options']['mode']='white';shoe_expect(strpos(studio_prompt($job),'FOOTWEAR PAIR')===false,"$c white mode");
}
echo "PASS footwear catalog pair for seven shoe categories; white mode unchanged\n";
