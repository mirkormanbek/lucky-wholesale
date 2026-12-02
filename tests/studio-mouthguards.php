<?php
declare(strict_types=1);
require __DIR__.'/../public/warehouse/studio-domain.php';
foreach(['mma-mouthguards','combat-boxing-mma-mouthguards','karate-mouthguards','kickboxing-mouthguards','muay-thai-mouthguards'] as $id){
 if((studio_category_preset($id)['id']??'')!=='mouthguard')throw new RuntimeException('Missing mouthguard category');
 $j=['title'=>'Actual guard','categoryId'=>$id,'options'=>['mode'=>'category','view'=>'front','model'=>'man','instructions'=>'Keep blue color']];
 $p=studio_prompt($j);if(strpos($p,'no aggressive grimace')!==false||strpos($p,'backdrop must be white')!==false)throw new RuntimeException('Old calm white style');foreach(['MOUTHGUARD IN USE','fictional adult','Do not convert an upper-only guard','do not copy UFC','Keep blue color','fighter\'s clench','dramatic directional side light','overrides the generic white studio background','covers them completely','if the source front is plain, it stays plain'] as $text)if(strpos($p,$text)===false)throw new RuntimeException('Missing '.$text);
 $j['options']['mode']='white';if(strpos(studio_prompt($j),'MOUTHGUARD IN USE')!==false)throw new RuntimeException('White mode must remain available');
}
echo "PASS five mouthguard categories, fictional adult crop, product construction/brand retained, owner wishes and white override. No paid calls.\n";
