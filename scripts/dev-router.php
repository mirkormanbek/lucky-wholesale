<?php
// Local PHP development only; production uses Apache .htaccess.
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if($path==='/'){require dirname(__DIR__).'/public/index.php';return true;}
if(preg_match('~^/product/([A-Za-z0-9_-]+)/?$~D',$path,$m)){$_GET['slug']=$m[1];require dirname(__DIR__).'/public/product.php';return true;}
if(preg_match('~^/club-uniform/?$~D',$path)){require dirname(__DIR__).'/public/club-uniform.php';return true;}
if(preg_match('~^/catalog/?$~D',$path)){require dirname(__DIR__).'/public/catalog.php';return true;}
if(preg_match('~^/catalog/([a-z0-9-]+)/?$~D',$path,$m)){$_GET['cat']=$m[1];require dirname(__DIR__).'/public/catalog.php';return true;}
if(preg_match('~^/wholesale/?$~D',$path)){require dirname(__DIR__).'/public/wholesale.php';return true;}
if(preg_match('~^/faq/?$~D',$path)){require dirname(__DIR__).'/public/faq.php';return true;}
if($path==='/sitemap.xml'){require dirname(__DIR__).'/public/sitemap.php';return true;}
if(preg_match('~^/(?:\.env|(?:site-config|lead-domain|storefront-data|storefront-views|price-admin-domain|visibility|wholesale-terms|catalog-seo|catalog-tree)\.php|data/catalog\.json)~',$path)){http_response_code(403);return true;}
return false;
