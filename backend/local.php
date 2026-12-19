<?php
if (PHP_SAPI!=='cli-server' || $_SERVER['REMOTE_ADDR']!=='127.0.0.1' ||
    !in_array($_SERVER['HTTP_HOST']??'', ['127.0.0.1:8182','localhost:8182'],true)) {
    http_response_code(403);
    exit;
}
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
if (!is_file(__DIR__.'/router.php')) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Đang chuẩn bị giao diện quản trị trên máy này.');
}
return require __DIR__.'/router.php';
