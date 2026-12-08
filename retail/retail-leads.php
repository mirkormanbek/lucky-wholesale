<?php
declare(strict_types=1);
// Retail order request (no WhatsApp): same Telegram chat, reservation and limits as wholesale leads.
require __DIR__.'/boot.php';
require_once retail_opt_root().'/retail-lead.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
function retail_reply(array $data,int $status=200): void {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST')retail_reply(['error'=>'Нужен POST-запрос.'],405);
$origin=parse_url($_SERVER['HTTP_ORIGIN']??'');$host=strtolower($_SERVER['HTTP_HOST']??'');$originHost=strtolower(($origin['host']??'').(isset($origin['port'])?':'.$origin['port']:''));
if(($_SERVER['HTTP_X_REQUESTED_WITH']??'')!=='LuckyRetail'||($_SERVER['HTTP_SEC_FETCH_SITE']??'')==='cross-site'||!$originHost||$originHost!==$host)retail_reply(['error'=>'Отправьте заказ с нашего сайта.'],403);
if(strpos($_SERVER['CONTENT_TYPE']??'','application/json')!==0)retail_reply(['error'=>'Неверный формат заказа.'],415);
if((int)($_SERVER['CONTENT_LENGTH']??0)>16384)retail_reply(['error'=>'Заказ слишком большой.'],413);
$raw=(string)file_get_contents('php://input',false,null,0,16385);if(strlen($raw)>16384)retail_reply(['error'=>'Заказ слишком большой.'],413);
$key=null;$reference=bin2hex(random_bytes(6));
try{
 $input=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_array($input))throw new InvalidArgumentException('Проверьте данные заказа.');
 if(!empty($input['website']))retail_reply(['ok'=>true]);
 $p=retail_lead_input($input,retail_data());$page=parse_url($p['page']);$pageHost=strtolower(($page['host']??'').(isset($page['port'])?':'.$page['port']:''));if($pageHost!==$host)throw new InvalidArgumentException('Неверная страница заказа.');
 $message=retail_lead_message($p,retail_promo_active());if(preg_match_all('/./us',$message)>4000)throw new InvalidArgumentException('Слишком большой заказ для одной заявки. Напишите нам в WhatsApp.');
 $token=lead_setting('TELEGRAM_BOT_TOKEN');$chat=lead_setting('TELEGRAM_CHAT_ID');
 if(!is_string($token)||!preg_match('/^[0-9]{5,}:[A-Za-z0-9_-]{20,}$/D',$token)||!is_string($chat)||!preg_match('/^-?[0-9]+$/D',$chat))throw new RuntimeException('Telegram environment not configured');
 $ip=$_SERVER['REMOTE_ADDR']??'';if(!filter_var($ip,FILTER_VALIDATE_IP))throw new RuntimeException('Client IP unavailable');
 $ipKey=hash_hmac('sha256',$ip,$token);$key=hash_hmac('sha256',$ip.'|retail|'.$p['requestId'],$token);
 $status=lead_store(fn(&$s)=>lead_reserve($s,$ipKey,$key,time()));
 if($status==='delivered')retail_reply(['ok'=>true,'duplicate'=>true]);
 if($status!=='reserved')retail_reply(['error'=>'Предыдущая отправка ещё обрабатывается. Напишите нам в WhatsApp или Telegram.'],409);
 $messageId=lead_telegram($token,$chat,$message);
 lead_store(function(&$s)use($key,$messageId){$s['requests'][$key]['status']='delivered';$s['requests'][$key]['messageId']=$messageId;});
 retail_reply(['ok'=>true]);
}catch(InvalidArgumentException|JsonException $e){retail_reply(['error'=>$e instanceof InvalidArgumentException?$e->getMessage():'Проверьте данные заказа.'],400);}
catch(OverflowException $e){header('Retry-After: 600');retail_reply(['error'=>$e->getMessage()],429);}
catch(Throwable $e){if($key)try{lead_store(function(&$s)use($key){if(isset($s['requests'][$key])&&$s['requests'][$key]['status']!=='delivered')$s['requests'][$key]['status']='unconfirmed';});}catch(Throwable $ignored){}
 error_log('Lucky retail lead unconfirmed ref='.$reference);retail_reply(['error'=>'Не удалось подтвердить отправку. Напишите нам в WhatsApp или Telegram.','reference'=>$reference],503);}
