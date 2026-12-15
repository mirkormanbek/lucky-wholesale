<?php
// Local PHP development only for the retail site; production uses retail/.htaccess.
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);$root=$_SERVER['DOCUMENT_ROOT'];
if($path==='/'){require $root.'/index.php';return true;}
if(preg_match('~^/product/([A-Za-z0-9_-]+)/?$~D',$path,$m)){$_GET['slug']=$m[1];require $root.'/product.php';return true;}
if(preg_match('~^/(link|coaches|sizes|catalog|faq)/?$~D',$path,$m)){require $root.'/'.$m[1].'.php';return true;}
if(preg_match('~^/catalog/([a-z0-9-]+)/?$~D',$path,$m)){$_GET['cat']=$m[1];require $root.'/index.php';return true;}
if($path==='/sitemap.xml'){require $root.'/sitemap.php';return true;}
return false;
