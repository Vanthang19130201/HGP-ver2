<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
ini_set('display_errors','0');
require_once __DIR__.'/install-plan.php';
require_once __DIR__.'/../backend/notifications.php';
try {
    require_once __DIR__.'/runtime.php';
    $issues=[];
    foreach(['pdo_mysql','gd','fileinfo','mbstring','dom','session'] as $extension)
        if(!extension_loaded($extension))$issues[]="Missing $extension";
    if(!function_exists('imagewebp'))$issues[]='GD WebP';
    if(PHP_VERSION_ID<80200)$issues[]='PHP 8.2 required';
    foreach([PRIVATE_DIR,MEDIA_DIR] as $dir)
        if(!is_dir($dir)||!is_writable($dir))$issues[]='Check private storage or media permissions';
    foreach([SITE.'/index.html',ROOT_DIR.'/docs/frontend-routes.json',SITE.'/assets/data/design21.json'] as $f)
        if(!is_readable($f))$issues[]='Missing '.basename($f);
    if((int)query('SELECT @@max_allowed_packet')->fetchColumn()<16777216)$issues[]='max_allowed_packet below 16 MiB';
    if(!noticeEnabled()||!is_callable('mail'))$issues[]='Email not ready';
    $missing=array_diff(array_keys(hgpInstallSchema()),query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
    if($missing)$issues[]='Missing '.implode(', ',$missing);
    elseif(!query("SELECT 1 FROM new_admins WHERE role='owner' AND enabled=1 LIMIT 1")->fetchColumn())$issues[]='No active owner';
    echo "Host ".HGP_DOMAIN."\nWeb ".((HGP_CONFIG['web_enabled']??false)===true?'on':'off')."\nIndexing ".(indexingEnabled()?'on':'off')."\n";
    if($issues){fwrite(STDERR,implode("\n",$issues)."\n");exit(1);}
    echo "Read-only checks passed. Verify HTTPS, web PHP settings, cron and mail delivery separately.\n";
} catch(Throwable $e){
    fwrite(STDERR,"Check PHP, private configuration and database access. No changes made.\n");
    exit(1);
}
