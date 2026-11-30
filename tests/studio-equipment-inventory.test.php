<?php
// Equipment must not be "completed" with clothing: a helmet once came back with invented shorts because the shared
// prompt told the model never to drop the shorts. Equipment prompts now carry an inventory rule and no set/shorts words;
// garment prompts keep their set rules unchanged. Every prompt forbids new lettering.
require __DIR__.'/../public/warehouse/studio-domain.php';
function equipment_expect($ok,string $why){if(!$ok)throw new Exception('Equipment inventory regression: '.$why);}
$job=fn(string $c,string $m)=>['categoryId'=>$c,'title'=>'Товар','options'=>['mode'=>$m,'view'=>'front','model'=>'man','instructions'=>'','notes'=>''],'sourceIds'=>['a']];
$equipment=['combat-boxing-mma-helmets','karate-helmets','kickboxing-helmets','muay-thai-helmets','mma-helmets','combat-boxing-mma-gloves','combat-boxing-mma-mma-gloves','combat-boxing-mma-mitts','combat-boxing-mma-shinguards','mma-shinguards','combat-boxing-mma-protection','combat-boxing-mma-groin','combat-boxing-mma-mouthguards','combat-boxing-mma-wraps','karate-gloves','football-balls','other-bags','other-resistance-bands'];
$checked=0;
foreach($equipment as $c){
 equipment_expect(!studio_is_garment_category($c),$c.' is equipment');
 foreach(['white','ghost','category','model'] as $m){
  try{$p=studio_prompt($job($c,$m));}catch(DomainException $e){continue;}
  equipment_expect(!preg_match('/\bshorts\b|multi-piece set|set component|singlet|waistband|leg hem/i',$p),"$c/$m mentions garments or sets");
  if(strpos($p,'Create ONE photorealistic')===0||strpos($p,'CATEGORY COMPOSITION')!==false||strpos($p,'Create ONE')!==false){
   equipment_expect(strpos($p,'PRODUCT INVENTORY — EQUIPMENT')!==false,"$c/$m inventory rule");
   equipment_expect(strpos($p,'NO NEW TEXT')!==false,"$c/$m no new text");
  }
  $checked++;
 }
}
foreach(['judo-gi','bjj-gi','karate-gi','sambo-jackets','sambo-uniforms','boxing-shorts','bjj-rashguards','kickboxing-shorts','kickboxing-pants','wrestling-singlets','football-uniform'] as $c){
 equipment_expect(studio_is_garment_category($c),$c.' is a garment');
 $p=studio_prompt($job($c,'category'));
 equipment_expect(strpos($p,'Preserve every evidenced set component')!==false&&strpos($p,'NO NEW TEXT')!==false&&strpos($p,'PRODUCT INVENTORY — EQUIPMENT')===false,$c.' keeps garment set rules');
}
echo "PASS equipment prompts: inventory rule, no shorts/set wording in $checked category-mode prompts; garment set rules kept; no new lettering\n";
