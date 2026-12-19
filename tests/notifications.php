<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require dirname(__DIR__).'/backend/notifications.php';
function checkNotice(bool $ok):void {
    if (!$ok) throw new RuntimeException('Notice check failed');
}
checkNotice(!noticeEnabled());
define('HGP_HOSTED',true);
checkNotice(!noticeEnabled());
define('HGP_CONFIG',['mail_from'=>'robot@example.invalid','mail_to'=>'owner@example.invalid']);
define('PRIVATE_DIR',__DIR__.'/../.browser-check/notice-'.bin2hex(random_bytes(6)).'/');
checkNotice(mkdir(PRIVATE_DIR,0700));
$queue=noticeDirectory();
try {
    queueContactNotice();
    queueContactNotice();
    $batch=glob($queue.'*.pending');
    checkNotice(count($batch)===2 && filesize($batch[0])===0 && filesize($batch[1])===0);
    try {
        flushContactNotices(fn()=>false);
        throw new LogicException('Missing failure signal');
    } catch (RuntimeException $e) {
        checkNotice($e->getMessage()==='Notification delivery deferred');
    }
    checkNotice(flushContactNotices(function($to,$subject,$body,$headers){
        checkNotice($to==='owner@example.invalid' && $headers['From']==='robot@example.invalid');
        checkNotice(str_contains(base64_decode($body,true),'2 yêu cầu mới'));
        queueContactNotice(); // Arrived after the batch was selected.
        return true;
    })===2);
    checkNotice(flushContactNotices(fn()=>true)===1);
    checkNotice(flushContactNotices(fn()=>throw new LogicException('Duplicate'))===0);
    echo "Notification defaults, empty markers, batch retry and cleanup OK\n";
} finally {
    foreach(glob($queue.'*') as $file) unlink($file);
    rmdir($queue);
    rmdir(PRIVATE_DIR);
}
