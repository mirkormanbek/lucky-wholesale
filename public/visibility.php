<?php
declare(strict_types=1);
// Which products each site shows: owner's private visibility-settings.json (next to the price files, never in Git),
// edited on the owner's price page (/prices/). Only hides on top of the cabinet's own rules (published warehouse
// products, published WB cards). Format:
//   {"hidden":{"opt":["id",...],"retail":["id",...]},
//    "duplicates":{"wb-1|warehouse-x":{"keep":"wb"|"warehouse"|"both","hid":"warehouse-x"|null,"at":"..."}},
//    "seenNew":["wb-…"]}
// A missing file hides nothing. A broken file also hides nothing (the site keeps working) and is logged; the price page
// shows the error and refuses to save until it is fixed or restored from history.
require_once __DIR__.'/lead-domain.php';

const VISIBILITY_FILE='visibility-settings.json';
const VISIBILITY_SITES=['opt','retail'];

function visibility_id($id): bool {return is_string($id)&&preg_match('/^[A-Za-z0-9_-]{1,120}$/D',$id)===1;}

function visibility_parse(?array $data): array {
 if($data===null)return ['state'=>'missing','hidden'=>['opt'=>[],'retail'=>[]],'duplicates'=>[],'seenNew'=>[]];
 foreach(array_keys($data) as $key)if(!in_array($key,['hidden','duplicates','seenNew'],true)&&strpos((string)$key,'_')!==0)throw new RuntimeException('Unknown visibility setting');
 $hidden=['opt'=>[],'retail'=>[]];$raw=$data['hidden']??[];if(!is_array($raw))throw new RuntimeException('hidden must be an object');
 foreach($raw as $site=>$ids){if(!in_array($site,VISIBILITY_SITES,true)||!is_array($ids)||count($ids)>20000)throw new RuntimeException('hidden list invalid');foreach($ids as $id){if(!visibility_id($id))throw new RuntimeException('hidden id invalid');$hidden[$site][$id]=true;}}
 $dups=[];$raw=$data['duplicates']??[];if(!is_array($raw)||count($raw)>20000)throw new RuntimeException('duplicates must be an object');
 foreach($raw as $key=>$d){$parts=explode('|',(string)$key);if(count($parts)!==2||!visibility_id($parts[0])||!visibility_id($parts[1])||!is_array($d)||!in_array($d['keep']??'',['wb','warehouse','both'],true))throw new RuntimeException('duplicate decision invalid');
  $hid=$d['hid']??null;if($hid!==null&&!in_array($hid,$parts,true))throw new RuntimeException('duplicate decision invalid');$dups[(string)$key]=['keep'=>$d['keep'],'hid'=>$hid,'at'=>is_string($d['at']??null)?$d['at']:null];}
 $seen=[];$raw=$data['seenNew']??[];if(!is_array($raw)||count($raw)>20000)throw new RuntimeException('seenNew must be a list');foreach($raw as $id){if(!visibility_id($id))throw new RuntimeException('seenNew id invalid');$seen[$id]=true;}
 return ['state'=>'ok','hidden'=>$hidden,'duplicates'=>$dups,'seenNew'=>$seen];
}

function visibility_settings(): array {
 static $v=null;if($v!==null)return $v;
 try{$v=visibility_parse(lead_private_json(VISIBILITY_FILE,2097152));}
 catch(Throwable $e){error_log('Lucky visibility: private visibility settings rejected: '.$e->getMessage());$v=visibility_parse(null);$v['state']='broken';}
 return $v;
}

function visibility_shown(string $id,string $site,?array $v=null): bool {$v=$v??visibility_settings();return empty($v['hidden'][$site][$id]);}

function visibility_filter(array $products,string $site): array {
 if($site==='all')return $products;$v=visibility_settings();
 return array_values(array_filter($products,function($p)use($site,$v){return visibility_shown((string)($p['id']??''),$site,$v);}));
}
