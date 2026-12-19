<?php
declare(strict_types=1);

function noticeRecipient():string {
    if(function_exists('query') && defined('ROOT_DIR')){
        $custom=query("SELECT setting_value FROM new_settings WHERE setting_key='ops:recipient'")->fetchColumn();
        if($custom)return $custom;
    }
    return HGP_CONFIG['mail_to']??'';
}
function noticeEnabled():bool {
    if (!defined('HGP_HOSTED') || !HGP_HOSTED || !defined('HGP_CONFIG')) return false;
    foreach (['mail_from','mail_to'] as $field) {
        $address=$field==='mail_to'?noticeRecipient():(HGP_CONFIG[$field]??'');
        if ($address==='') return false;
        if (!is_string($address) || preg_match('/[\r\n]/',$address) || !filter_var($address,FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid notification configuration');
        }
    }
    return true;
}

function noticeDirectory():string {
    $dir=PRIVATE_DIR.'mail-queue/';
    if (!is_dir($dir) && !@mkdir($dir,0700) && !is_dir($dir)) throw new RuntimeException('Queue unavailable');
    return $dir;
}

function queueContactNotice():void {
    if (!noticeEnabled()) return;
    // Empty markers only. No customer details or request identifiers.
    $marker=fopen(noticeDirectory().bin2hex(random_bytes(16)).'.pending','xb');
    if (!$marker) throw new RuntimeException('Queue write failed');
    fclose($marker);
}

function flushContactNotices(callable $send):int {
    if (!noticeEnabled()) return 0;
    $dir=noticeDirectory();
    $lock=fopen($dir.'worker.lock','c');
    if (!$lock) throw new RuntimeException('Queue lock unavailable');
    try {
        if (!flock($lock,LOCK_EX|LOCK_NB)) return 0;
        $batch=glob($dir.'*.pending',GLOB_NOSORT);
        if ($batch===false) throw new RuntimeException('Cannot read queue');
        // Drain pre-upgrade files alongside the durable database counter.
        $pending=function_exists('query')&&defined('ROOT_DIR')?(int)query("SELECT setting_value FROM new_settings WHERE setting_key='ops:pending'")->fetchColumn():0;
        $count=count($batch)+$pending;
        if (!$count) return 0;
        $subject='=?UTF-8?B?'.base64_encode('Hoàng Gia Phát · Nhu cầu khách hàng mới').'?=';
        $body='Có '.$count." yêu cầu mới. Đăng nhập trang quản trị để xem chi tiết.\r\n".
            'https://web.noithathoanggiaphat.com/admin/?page=contacts';
        $headers=['From'=>HGP_CONFIG['mail_from'],'MIME-Version'=>'1.0','Content-Type'=>'text/plain; charset=UTF-8',
            'Content-Transfer-Encoding'=>'base64'];
        if (!$send(noticeRecipient(),$subject,chunk_split(base64_encode($body)),$headers)) {
            throw new RuntimeException('Notification delivery deferred');
        }
        if($pending)query("UPDATE new_settings SET setting_value=CAST(setting_value AS UNSIGNED)-? WHERE setting_key='ops:pending'",[$pending]);
        foreach ($batch as $file) {
            if (!unlink($file)) throw new RuntimeException('Queue acknowledgement failed');
        }
        return $count;
    } finally {
        fclose($lock);
    }
}

// Schedule this CLI entry every five minutes. Failed batches retry on the next run.
if (PHP_SAPI==='cli' && realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__) {
    try {
        require_once dirname(__DIR__).'/hosting/runtime.php';
        if (!noticeEnabled()) exit("Notifications disabled.\n");
        $sent=flushContactNotices('mail');
        query("INSERT INTO new_settings VALUES('ops:mail',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",['ok '.date('c')]);
        echo "Processed $sent notification(s).\n";
    } catch (Throwable) {
        try{query("INSERT INTO new_settings VALUES('ops:mail',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",['error '.date('c')]);}catch(Throwable){}
        fwrite(STDERR,"HGP: check notification configuration, queue permissions and PHP mail transport.\n");
        exit(1);
    }
}
