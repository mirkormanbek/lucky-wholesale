<?php
declare(strict_types=1);
// Checks a promo code or a coach code typed in the cart. Answers only "valid code X, kind, discount N %, belt option
// on/off" — the lists of codes, spellings and coaches stay in the private settings. Same-site requests only.
require __DIR__.'/boot.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
function promo_reply(array $data,int $status=200): void {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST')promo_reply(['error'=>'Нужен POST-запрос.'],405);
$origin=parse_url($_SERVER['HTTP_ORIGIN']??'');$host=strtolower($_SERVER['HTTP_HOST']??'');$originHost=strtolower(($origin['host']??'').(isset($origin['port'])?':'.$origin['port']:''));
if(($_SERVER['HTTP_X_REQUESTED_WITH']??'')!=='LuckyRetail'||($_SERVER['HTTP_SEC_FETCH_SITE']??'')==='cross-site'||!$originHost||$originHost!==$host)promo_reply(['error'=>'Запрос отклонён.'],403);
$raw=(string)file_get_contents('php://input',false,null,0,1025);$input=json_decode($raw,true);
if(strlen($raw)>1024||!is_array($input)||!is_string($input['code']??null))promo_reply(['error'=>'Введите промокод.'],400);
// Promo codes (TIKTOK10 …) and coach codes share the field; an order carries one of them.
$promo=retail_promo();$coaches=retail_coaches();
if(!$promo&&!$coaches)promo_reply(['error'=>'Сейчас промокоды не действуют.'],400);
$c=$promo?retail_promo_match($input['code'],$promo):null;
if($c)promo_reply(['ok'=>true,'kind'=>'promo','code'=>$c['code'],'percent'=>$promo['discountPercent'],'belt'=>$promo['beltGift']]);
$t=$coaches?retail_coach_match($input['code'],$coaches):null;
if($t)promo_reply(['ok'=>true,'kind'=>'coach','code'=>$t['code'],'percent'=>$coaches['discountPercent'],'belt'=>false]);
promo_reply(['error'=>'Такого кода нет. Проверьте написание.'],400);
