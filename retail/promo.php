<?php
declare(strict_types=1);
// Checks a promo code typed in the cart. Answers only "valid code X, discount N %, belt option on/off" — the list of
// codes and their spellings stays in the private settings. Same-site requests only.
require __DIR__.'/boot.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
function promo_reply(array $data,int $status=200): void {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST')promo_reply(['error'=>'Нужен POST-запрос.'],405);
$origin=parse_url($_SERVER['HTTP_ORIGIN']??'');$host=strtolower($_SERVER['HTTP_HOST']??'');$originHost=strtolower(($origin['host']??'').(isset($origin['port'])?':'.$origin['port']:''));
if(($_SERVER['HTTP_X_REQUESTED_WITH']??'')!=='LuckyRetail'||($_SERVER['HTTP_SEC_FETCH_SITE']??'')==='cross-site'||!$originHost||$originHost!==$host)promo_reply(['error'=>'Запрос отклонён.'],403);
$raw=(string)file_get_contents('php://input',false,null,0,1025);$input=json_decode($raw,true);
if(strlen($raw)>1024||!is_array($input)||!is_string($input['code']??null))promo_reply(['error'=>'Введите промокод.'],400);
$promo=retail_promo();
if(!$promo)promo_reply(['error'=>'Сейчас промокоды не действуют.'],400);
$c=retail_promo_match($input['code'],$promo);
if(!$c)promo_reply(['error'=>'Такого промокода нет. Проверьте написание — код есть в наших постах.'],400);
promo_reply(['ok'=>true,'code'=>$c['code'],'percent'=>$promo['discountPercent'],'belt'=>$promo['beltGift']]);
