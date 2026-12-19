<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
try {
    require dirname(__DIR__).'/hgp-app/hosting/runtime.php';
    if((HGP_CONFIG['web_enabled']??false)!==true)throw new RuntimeException();
    require ROOT_DIR.'/backend/router.php';
} catch(Throwable $error) {
    if(!headers_sent())http_response_code(503);
    error_log('HGP web unavailable: '.get_class($error));
    exit('Website đang bảo trì. Vui lòng thử lại sau.');
}
