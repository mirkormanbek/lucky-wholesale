<?php
declare(strict_types=1);
// JSON API of the owner's price page. Access: Plesk password on /prices/ + login listed in price-admins.json.
// POST needs the X-Requested-With header (cross-site forms cannot send it) and, when present, a same-site Origin.
require dirname(__DIR__).'/price-admin-domain.php';
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('X-Robots-Tag: noindex');header('X-Frame-Options: DENY');
function price_api_json(array $data,int $status=200): void {http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PARTIAL_OUTPUT_ON_ERROR);exit;}
try{
 $user=price_admin_user();
 $action=(string)($_GET['action']??'');
 if(($_SERVER['REQUEST_METHOD']??'GET')==='GET'){
  if($action==='state')price_api_json(price_state()+['user'=>$user]);
  if($action==='history')price_api_json(['history'=>price_history()]);
  if($action==='version')price_api_json(['form'=>price_history_form((string)($_GET['id']??''))]);
  if($action==='export'){$csv=price_csv_export();header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="lucky-prices-'.gmdate('Y-m-d').'.csv"');echo $csv;exit;}
  throw new PriceAdminError('Неизвестное действие.',404);
 }
 if(($_SERVER['REQUEST_METHOD']??'')!=='POST')throw new PriceAdminError('Метод не поддерживается.',405);
 if(($_SERVER['HTTP_X_REQUESTED_WITH']??'')!=='LuckyPrices')throw new PriceAdminError('Запрос отклонён.',403);
 $origin=$_SERVER['HTTP_ORIGIN']??'';$host=$_SERVER['HTTP_HOST']??'';
 if($origin!==''&&(parse_url($origin,PHP_URL_HOST)??'').(parse_url($origin,PHP_URL_PORT)?':'.parse_url($origin,PHP_URL_PORT):'')!==$host)throw new PriceAdminError('Запрос отклонён.',403);
 $raw=file_get_contents('php://input',false,null,0,6000001);if(!is_string($raw)||strlen($raw)>6000000)throw new PriceAdminError('Слишком большой запрос.',413);
 $input=json_decode($raw,true);if(!is_array($input))throw new PriceAdminError('Неверный запрос.');
 if($action==='preview')price_api_json(price_submit($input,$user,false));
 if($action==='save')price_api_json(price_submit($input,$user,true));
 if($action==='import'){if(!is_string($input['csv']??null)||!is_array($input['form']??null))throw new PriceAdminError('Нет файла.');price_api_json(price_csv_import($input['csv'],$input['form']));}
 throw new PriceAdminError('Неизвестное действие.',404);
}catch(PriceAdminError $e){price_api_json(['error'=>$e->getMessage()]+$e->extra,$e->status);}
catch(Throwable $e){error_log('Lucky prices: '.$e->getMessage());price_api_json(['error'=>'Ошибка сервера. Попробуйте ещё раз.'],500);}
