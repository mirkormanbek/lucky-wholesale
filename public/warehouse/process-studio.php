<?php
declare(strict_types=1);
require __DIR__.'/storage.php';
require __DIR__.'/studio-domain.php';
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
if(($_SERVER['REMOTE_USER']??'')!==WAREHOUSE_OWNER)warehouse_json(['error'=>'Фотостудия доступна только владельцу.'],403);
if(($_SERVER['REQUEST_METHOD']??'')!=='POST')warehouse_json(['error'=>'Нужен POST-запрос.'],405);
if(($_SERVER['HTTP_X_REQUESTED_WITH']??'')!=='LuckyWarehouse'||($_SERVER['HTTP_SEC_FETCH_SITE']??'')==='cross-site')warehouse_json(['error'=>'Недопустимый запрос.'],403);
$raw=isset($_POST['payload'])&&is_string($_POST['payload'])?$_POST['payload']:(string)file_get_contents('php://input');$input=strlen($raw)<=16384?json_decode($raw,true):null;
if(!is_array($input))warehouse_json(['error'=>'Неверные данные.'],400);
$reference=bin2hex(random_bytes(6));$stage='setup';$status=0;$curlError=0;$providerCode=null;$providerDetail=null;
$lock=null;$job=null;$copies=[];$savedFile=null;$committed=false;$body=null;
try{
 if(!function_exists('curl_init')||!function_exists('finfo_open'))throw new RuntimeException('На сервере нужны cURL и Fileinfo.');
 $stage='storage';$private=warehouse_private();$stage='key';$keyFile=$private.'/openai-key.php';$key=is_readable($keyFile)?(require $keyFile):null;
 if(!is_string($key)||strlen(trim($key))<20)throw new RuntimeException('Серверный ключ обработки фото не настроен.');
 $stage='storage';$lock=@fopen($private.'/photo-processing-limit.json','c+');if(!$lock)throw new RuntimeException('Processing lock unavailable');if(!flock($lock,LOCK_EX|LOCK_NB))throw new DomainException('Обработка уже идёт. Дождитесь её окончания.',429);
 $job=warehouse_state(function(&$s)use($input){return studio_reserve($s,$input);});
 $images=[];foreach($job['files'] as $i=>$name){$file=warehouse_photo_path($name);$mime=is_file($file)?(new finfo(FILEINFO_MIME_TYPE))->file($file):'';$dims=@getimagesize($file);
  if(!in_array($mime,['image/jpeg','image/png','image/webp'],true)||!$dims||filesize($file)>12*1024*1024||$dims[0]*$dims[1]>40000000)throw new DomainException('Один из исходников недоступен или превышает лимит фото.',400);
  $photoId=$job['sourceIds'][$i];$angle=$job['sourceRotations'][$photoId]??0;$fingerprint=['photoId'=>$photoId,'sha256'=>hash_file('sha256',$file)];
  if($angle){
   // The owner turned this source in the card; the browser sent the turned copy. Check it before it replaces the original.
   $up=['error'=>$_FILES['rotated']['error'][$photoId]??UPLOAD_ERR_NO_FILE,'tmp'=>$_FILES['rotated']['tmp_name'][$photoId]??'','size'=>$_FILES['rotated']['size'][$photoId]??0];
   if($up['error']!==UPLOAD_ERR_OK||!is_string($up['tmp'])||!is_uploaded_file($up['tmp'])||$up['size']>12*1024*1024)throw new DomainException('Повёрнутый исходник не дошёл до сервера. Обновите карточку и повторите поворот.',400);
   $rmime=(new finfo(FILEINFO_MIME_TYPE))->file($up['tmp']);$rdims=@getimagesize($up['tmp']);
   if(!in_array($rmime,['image/jpeg','image/png','image/webp'],true)||!$rdims||!studio_rotation_matches((int)$dims[0],(int)$dims[1],(int)$rdims[0],(int)$rdims[1],$angle))throw new DomainException('Повёрнутый исходник не совпадает с фото карточки. Обновите карточку и повторите поворот.',400);
   $file=$up['tmp'];$mime=$rmime;$fingerprint+=['rotation'=>$angle,'sentSha256'=>hash_file('sha256',$file)];
  }
  $images[]=['path'=>$file,'mime'=>$mime];$job['sourceFingerprints'][]=$fingerprint;
 }
 $fields=studio_image_fields($job);$job['imageModel']=$fields['model'];$job['imageQuality']=$fields['quality'];$job['promptSha256']=hash('sha256',$fields['prompt']);
 $stage='prepare';$requestFile=tempnam($private,'studio-request-');if(!$requestFile)throw new RuntimeException('Не удалось подготовить запрос.');$copies[]=$requestFile;@chmod($requestFile,0600);$body=fopen($requestFile,'w+b');if(!$body)throw new RuntimeException('Не удалось подготовить запрос.');$boundary='LuckyStudio'.bin2hex(random_bytes(16));studio_multipart($body,$fields,$images,$boundary);$length=fstat($body)['size'];
 $stage='provider';$curl=curl_init('https://api.openai.com/v1/images/edits');curl_setopt_array($curl,[CURLOPT_UPLOAD=>true,CURLOPT_CUSTOMREQUEST=>'POST',CURLOPT_INFILE=>$body,CURLOPT_INFILESIZE=>$length,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>15,CURLOPT_TIMEOUT=>100,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.trim($key),'Content-Type: multipart/form-data; boundary='.$boundary,'Expect:']]);
 $response=curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_HTTP_CODE);$curlError=curl_errno($curl);curl_close($curl);
 if($response===false||$status<200||$status>=300){
  $failure=is_string($response)?json_decode($response,true):null;
  $providerCode=$failure['error']['code']??null;$providerDetail=studio_provider_detail($response,$status);
  throw new RuntimeException('Images API call failed');
 }
 $stage='decode';
 $data=json_decode($response,true);$bytes=is_string($data['data'][0]['b64_json']??null)?base64_decode($data['data'][0]['b64_json'],true):false;
 if(!$bytes||strlen($bytes)>20*1024*1024||substr($bytes,0,8)!=="\x89PNG\r\n\x1a\n"||!@getimagesizefromstring($bytes))throw new RuntimeException('Сервис вернул неверное изображение. Исходники сохранены.');
 $stage='save';$folder=$private.'/warehouse-photos';if(!is_dir($folder)&&!mkdir($folder,0700))throw new RuntimeException('Не удалось сохранить результат.');
 $savedFile=bin2hex(random_bytes(16)).'.png';if(file_put_contents(warehouse_photo_path($savedFile),$bytes)!==strlen($bytes))throw new RuntimeException('Не удалось сохранить результат.');@chmod(warehouse_photo_path($savedFile),0600);
 $stage='save';
 $photoId=bin2hex(random_bytes(16));$usage=[];foreach(['input_tokens','output_tokens','total_tokens']as $name)if(is_numeric($data['usage'][$name]??null))$usage[$name]=(int)$data['usage'][$name];
 warehouse_state(function(&$s)use($job,$photoId,$savedFile,$usage){studio_store_result($s,$job,$photoId,$savedFile,$usage);});$committed=true;
 $result=['ok'=>true,'photoId'=>$photoId,'sourceCount'=>count($job['sourceIds'])];$code=200;
}catch(Throwable $e){
 if($job)try{warehouse_state(function(&$s)use($job){if(isset($s['products'][$job['id']]))$s['products'][$job['id']]['studioRequests'][$job['requestId']]['status']='failed';});}catch(Throwable $ignored){}
 $code=$e instanceof DomainException&&in_array($e->getCode(),[400,404,409,429],true)?$e->getCode():502;
 if($e instanceof DomainException){$result=['error'=>$e->getMessage()];}
 else{
  $failure=studio_failure($stage,$status,$curlError,$providerCode);
  $note=$providerDetail?studio_provider_note($providerDetail):'';
  $result=['error'=>$failure['message'].$note.' Исходники сохранены.','reason'=>$failure['reason'],'reference'=>$reference]+($providerDetail?['provider'=>$providerDetail]:[]);
  error_log(sprintf('Lucky Studio failure ref=%s stage=%s reason=%s http=%d curl=%d code=%s param=%s type=%s',$reference,$stage,$failure['reason'],$status,$curlError,$providerDetail['code']??'-',$providerDetail['param']??'-',$providerDetail['type']??'-'));
 }
}finally{
 unset($key);
 if(is_resource($body))fclose($body);foreach($copies as $copy)@unlink($copy);if($savedFile&&!$committed)@unlink($private.'/warehouse-photos/'.$savedFile);if(is_resource($lock)){flock($lock,LOCK_UN);fclose($lock);}
}
warehouse_json($result,$code);

