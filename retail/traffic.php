<?php
declare(strict_types=1);
// Visitor statistics for luckysport.kz (owner, 13.12.2026): the wholesale endpoint's code and checks, own private file.
const LUCKY_TRAFFIC_SITE='retail';
$optRoot=getenv('LUCKY_OPT_ROOT');if(!is_string($optRoot)||$optRoot==='')$optRoot=dirname((string)realpath($_SERVER['DOCUMENT_ROOT']??__DIR__)).'/opt.luckysport.kz';
require $optRoot.'/traffic.php';
