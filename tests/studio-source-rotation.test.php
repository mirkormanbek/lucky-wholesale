<?php
// A source photo turned in the card (90° steps) is sent to the studio turned; the server accepts only the original
// turned by the stated angle and records the rotation with the result.
define('WAREHOUSE_OWNER','test-owner');
require __DIR__.'/../public/warehouse/studio-domain.php';
function rotation_expect($ok,string $why){if(!$ok)throw new Exception('Studio rotation regression: '.$why);}
// Size check: 4000×3000 original.
rotation_expect(studio_rotation_matches(4000,3000,3000,4000,90),'90° full size');
rotation_expect(studio_rotation_matches(4000,3000,2400,3200,270),'270° downscaled');
rotation_expect(studio_rotation_matches(4000,3000,3200,2400,180),'180° downscaled');
rotation_expect(!studio_rotation_matches(4000,3000,4000,3000,90),'90° must swap sides');
rotation_expect(!studio_rotation_matches(4000,3000,3000,4000,180),'180° keeps sides');
rotation_expect(!studio_rotation_matches(4000,3000,3000,3000,90),'other picture');
rotation_expect(!studio_rotation_matches(4000,3000,6000,8000,90),'larger than original');
rotation_expect(!studio_rotation_matches(4000,3000,3000,4000,45),'only 90° steps');
$state=['products'=>['p'=>['title'=>'Шлем','status'=>'review','revision'=>1,'categoryId'=>'combat-boxing-mma-helmets','photos'=>['a','b'],'studioResults'=>[]]],'photos'=>['a'=>['original'=>'a.jpg','processed'=>null],'b'=>['original'=>'b.jpg','processed'=>null]]];
$input=['id'=>'p','revision'=>1,'requestId'=>'rotation-request-123456789','confirmed'=>true,'mode'=>'white','view'=>'front','model'=>'man','instructions'=>'','sourceIds'=>['a','b']];
$s=$state;$job=studio_reserve($s,$input);rotation_expect($job['sourceRotations']===[],'no rotation by default');
$s=$state;$job=studio_reserve($s,$input+['sourceRotations'=>['a'=>180,'b'=>0]]);rotation_expect($job['sourceRotations']===['a'=>180],'rotation kept, zero dropped');
foreach([['a'=>45],['c'=>90],['a'=>'180'],'180'] as $bad){$s=$state;$before=$s;try{studio_reserve($s,array_replace($input,['requestId'=>'rotation-bad-request-1234567','sourceRotations'=>$bad]));throw new Exception('Invalid rotation accepted: '.json_encode($bad));}catch(DomainException $e){rotation_expect($e->getCode()===400,'400 for '.json_encode($bad));}rotation_expect($before===$s,'atomic rejection');}
$s=$state;$job=studio_reserve($s,$input+['sourceRotations'=>['a'=>180]]);$job['sourceFingerprints']=[['photoId'=>'a','sha256'=>str_repeat('a',64),'rotation'=>180,'sentSha256'=>str_repeat('b',64)]];
studio_store_result($s,$job,'result','result.png');rotation_expect($s['photos']['result']['studio']['sourceRotations']===['a'=>180],'rotation recorded with the result');
echo "PASS studio source rotation: 90° steps only, sources of this card only, turned copy must match the original, rotation recorded\n";
