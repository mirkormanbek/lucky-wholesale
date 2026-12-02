<?php
// A plain product must stay plain: presets that mention a logo side or a print must not make the model invent one
// (a plain black mouthguard came back with a made-up word). Mouthguards also cover the upper teeth completely.
require __DIR__.'/../public/warehouse/studio-domain.php';
function plain_expect($ok,string $why){if(!$ok)throw new Exception('Plain-product regression: '.$why);}
$cats=['combat-boxing-mma-mouthguards','mma-mouthguards','karate-mouthguards','combat-boxing-mma-gloves','kickboxing-gloves','combat-boxing-mma-mma-gloves','karate-gloves','bjj-rashguards','combat-boxing-mma-rashguards','judo-gi','combat-boxing-mma-wraps','boxing-shorts','sambo-uniforms','judo-belts','combat-boxing-mma-mitts','football-balls'];
$n=0;
foreach($cats as $c)foreach(['white','ghost','category','model'] as $m){
 $job=['categoryId'=>$c,'title'=>'Товар','options'=>['mode'=>$m,'view'=>'front','model'=>'man','instructions'=>''],'sourceIds'=>['a']];
 try{$p=studio_prompt($job);}catch(Throwable $e){continue;}
 if(studio_headguard_portrait($job))continue;
 plain_expect(strpos($p,'PLAIN STAYS PLAIN')!==false,"$c/$m plain rule");$n++;
}
$p=studio_prompt(['categoryId'=>'combat-boxing-mma-mouthguards','title'=>'Капа','options'=>['mode'=>'category','view'=>'front','model'=>'man','instructions'=>''],'sourceIds'=>['a']]);
plain_expect(strpos($p,'its actual front logo or print facing the camera')===false,'mouthguard presumes a logo');
plain_expect(strpos($p,'if the source front is plain, it stays plain')!==false&&strpos($p,'covers them completely; no upper tooth edges show')!==false,'mouthguard logo condition and fit');
echo "PASS plain products stay plain in $n category-mode prompts; mouthguard logo is conditional and covers the upper teeth\n";
