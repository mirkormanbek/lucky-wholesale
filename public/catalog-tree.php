<?php
declare(strict_types=1);
// Catalog tree for the "Каталог" pages and the retail filters (owner, 13.12.2026): sports (martial arts under
// "Единоборства" plus the other top-level groups) with their subcategories, product counts and a photo each.
// Subcategories with the same name under one sport (e.g. two "Щитки" under ММА) are merged into one entry.
// $products must already be the visible ones, sorted by popularity, each with its shown categoryIds;
// $photo(array $product): string gives the picture URL ('' when none).
function catalog_tree_name(string $name): string {return (string)preg_replace('~BJJ\s*/\s*~u','',$name);}
function catalog_tree(array $products,array $categories,callable $photo): array {
 $byId=[];foreach($categories as $c)if(is_string($c['id']??null))$byId[$c['id']]=$c;
 $count=[];$pic=[];
 foreach($products as $p){$seen=[];
  foreach($p['categoryIds']??[] as $id){$n=0;while(is_string($id)&&isset($byId[$id])&&$n++<10){$seen[$id]=true;$id=$byId[$id]['parentId']??null;}}
  $img=null;foreach(array_keys($seen) as $id){$count[$id]=($count[$id]??0)+1;if(!isset($pic[$id])){$img??=$photo($p);if($img!=='')$pic[$id]=$img;}}
 }
 $groups=[];
 foreach($byId as $c){$parent=$c['parentId']??null;if(($parent==='combat'||($parent===null&&$c['id']!=='combat'))&&!empty($count[$c['id']])){
  $subs=[];foreach($byId as $s)if(($s['parentId']??null)===$c['id']&&!empty($count[$s['id']])){$name=catalog_tree_name((string)$s['name']);
   if(!isset($subs[$name]))$subs[$name]=['key'=>$s['id'],'ids'=>[],'name'=>$name,'count'=>0,'photo'=>$pic[$s['id']]??''];
   $subs[$name]['ids'][]=$s['id'];$subs[$name]['count']+=$count[$s['id']];if($subs[$name]['photo']==='')$subs[$name]['photo']=$pic[$s['id']]??'';}
  usort($subs,fn($a,$b)=>$b['count']<=>$a['count']);
  $groups[]=['id'=>$c['id'],'name'=>catalog_tree_name((string)$c['name']),'count'=>$count[$c['id']],'photo'=>$pic[$c['id']]??'','subs'=>array_values($subs)];
 }}
 usort($groups,fn($a,$b)=>$b['count']<=>$a['count']);
 return ['total'=>count($products),'groups'=>$groups,'count'=>$count];
}
// Finds a sport or subcategory by any of its category ids (a merged subcategory answers to each of its ids).
function catalog_tree_find(array $tree,string $id): ?array {
 foreach($tree['groups'] as $g){if($g['id']===$id)return ['group'=>$g,'sub'=>null];foreach($g['subs'] as $s)if(in_array($id,$s['ids'],true))return ['group'=>$g,'sub'=>$s];}
 return null;
}
