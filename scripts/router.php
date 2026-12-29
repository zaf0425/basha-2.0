<?php
// Router for PHP's local development server. Apache uses .htaccess instead.
$path=rawurldecode(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)?:'/');
if(preg_match('#(^|/)\.#',$path)||preg_match('#(^|/)(config|controllers|models|services|scripts|database|storage|tests)(/|$)#',$path)||str_contains($path,'..')){
 http_response_code(403);exit('Forbidden');
}
$file=realpath(__DIR__.'/..'.$path);
$root=realpath(__DIR__.'/..');
if($path!=='/' && $file && str_starts_with($file,$root.DIRECTORY_SEPARATOR) && is_file($file))return false;
require $root.'/index.php';
