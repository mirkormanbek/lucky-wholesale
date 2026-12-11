<?php
declare(strict_types=1);
require __DIR__.'/../public/retail-pricing.php';
function retail_expect(bool $ok,string $why){if(!$ok)throw new Exception('Retail pricing regression: '.$why);}
$parents=['judo-gi'=>'judo','judo-belts'=>'judo','judo'=>'combat','combat'=>null,'combat-boxing-mma-gloves'=>'combat-boxing-mma','combat-boxing-mma'=>'combat'];
$s=retail_settings_parse(['_note'=>'x','categoryMarkupPercent'=>['default'=>50,'judo'=>60],'manualPriceKzt'=>['wb-1'=>18900,'wb-2'=>1000],'promo'=>true,'availability'=>['showInStock'=>true,'onOrder'=>['wb-3']]]);
// 22 000 ₸ judo kimono: +60% → 35 200 ₸; club 31 900 ₸ below it.
$r=retail_price(22000.0,['judo-gi'],31900,'wb-9',$s,$parents);retail_expect($r===['kzt'=>35200,'source'=>'markup','floored'=>false],'judo 60% '.json_encode($r));
// 2 400 ₸ gloves: +50% → 3 600 ₸.
retail_expect(retail_price(2400.0,['combat-boxing-mma-gloves'],3100,'wb-8',$s,$parents)['kzt']===3600,'default 50%');
// Manual price wins over the markup.
retail_expect(retail_price(22000.0,['judo-gi'],31900,'wb-1',$s,$parents)===['kzt'=>31900,'source'=>'manual','floored'=>true],'manual below club is floored to club');
$s2=retail_settings_parse(['categoryMarkupPercent'=>['default'=>50],'manualPriceKzt'=>['wb-1'=>40000]]);
retail_expect(retail_price(22000.0,['judo-gi'],31900,'wb-1',$s2,$parents)===['kzt'=>40000,'source'=>'manual','floored'=>false],'manual above club');
// Retail never below the club "from 5 pcs" price.
retail_expect(retail_price(1000.0,['combat-boxing-mma-gloves'],1600,'wb-7',$s,$parents)===['kzt'=>1600,'source'=>'markup','floored'=>true],'floor');
// Own product markup beats the category; manual still beats both; negative markup down to −50% accepted.
$s3=retail_settings_parse(['categoryMarkupPercent'=>['default'=>50,'judo'=>60],'productMarkupPercent'=>['wb-5'=>70,'wb-1'=>10],'manualPriceKzt'=>['wb-1'=>50000]]);
retail_expect(retail_price(20000.0,['judo-gi'],29000,'wb-5',$s3,$parents)['kzt']===34000,'product markup');
retail_expect(retail_price(20000.0,['judo-gi'],29000,'wb-1',$s3,$parents)['kzt']===50000,'manual beats product markup');
retail_expect(retail_price(20000.0,['judo-gi'],null,'wb-4',retail_settings_parse(['categoryMarkupPercent'=>['judo'=>-20]]),$parents)['kzt']===16000,'negative markup');
// No markup and no default: no retail price. Missing/broken settings: no retail price (never the base).
retail_expect(retail_price(1000.0,['x'],null,'wb-6',retail_settings_parse(['categoryMarkupPercent'=>['judo'=>60]]),$parents)===null,'no markup');
retail_expect(retail_price(1000.0,['judo-gi'],null,'wb-6',['state'=>'missing'],$parents)===null&&retail_price(1000.0,['judo-gi'],null,'wb-6',['state'=>'broken'],$parents)===null,'missing/broken');
foreach([['categoryMarkupPercent'=>['default'=>'50']],['manualPriceKzt'=>['wb-1'=>-5]],['categoryMarkupPercent'=>['judo'=>-60]],['productMarkupPercent'=>['wb-1'=>'7']],['promo'=>'yes'],['availability'=>['onOrder'=>'wb-1']],['unknown'=>1]] as $bad){try{retail_settings_parse($bad);throw new Exception('Invalid retail settings accepted: '.json_encode($bad));}catch(RuntimeException $e){}}
retail_expect(retail_kimono(['judo-gi'])&&retail_kimono(['sambo-jackets'])&&!retail_kimono(['judo-belts']),'kimono detection');
echo "PASS retail prices: category markup with default, manual price wins, never below club price, hidden without settings\n";
