<?php
// Headguard portraits: no shouting (it pushed the model to remove face bars or erase the mouth), a complete face
// visible only through the helmet's real openings, and the bumper/face-protection rule kept.
require __DIR__.'/../public/warehouse/studio-domain.php';
function face_expect($ok,string $why){if(!$ok)throw new Exception('Headguard face regression: '.$why);}
foreach(['combat-boxing-mma-helmets','karate-helmets','kickboxing-helmets','muay-thai-helmets','mma-helmets'] as $c)foreach(['category','model'] as $m){
 $p=studio_prompt(['categoryId'=>$c,'title'=>'Шлем','options'=>['mode'=>$m,'view'=>'front','model'=>'man','instructions'=>''],'sourceIds'=>['a']]);
 face_expect(mb_stripos($p,'крик')===false,"$c/$m asks for shouting");
 foreach(['рот закрыт','губы','Не стирай, не сглаживай и не дорисовывай черты лица','не убирай защиту ради эмоции','бампер','только через реальные проёмы'] as $rule)face_expect(mb_strpos($p,$rule)!==false,"$c/$m missing: $rule");
}
echo "PASS headguard portraits: no shouting, complete face through real openings, bumper rule kept\n";
