<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../backend/bootstrap.php';
require __DIR__.'/../backend/admin-model.php';
require __DIR__.'/../backend/content.php';
require __DIR__.'/../backend/storefront.php';
require __DIR__.'/../backend/notifications.php';
function testOps(bool $ok,string $msg):void{if(!$ok)throw new RuntimeException($msg);}
function formValue($key,$v){return h((string)$v);}
function renderPolicy():string{return storefront('/bao-hanh/',file_get_contents(SITE.'/bao-hanh/index.html'),false);}
testOps(query('SELECT DATABASE()')->fetchColumn()==='hgp_local','local only');
db()->beginTransaction();
try{
    $rev=query("SELECT revision FROM new_content WHERE code='warranty'")->fetchColumn();
    $_SESSION=['admin'=>query("SELECT id FROM new_admins WHERE role='owner' AND enabled=1 LIMIT 1")->fetchColumn()];
    $_POST=['revision'=>(string)$rev,'title'=>'QA','body'=>"QA\nChỉ kiểm tra thay đổi trạng thái phê duyệt trong giao dịch thử.",'approve_policy'=>'yes'];
    adminContent('policy','warranty','edit');
    $html=renderPolicy();
    testOps(!str_contains($html,'data-policy-draft')&&str_contains($html,'Chỉ kiểm tra'),'approved policy');
    $_POST['revision']=(string)($rev+1);
    unset($_POST['approve_policy']);
    adminContent('policy','warranty','edit');
    testOps(str_contains(renderPolicy(),'data-policy-draft'),'approval reset');
    $user=['role'=>'owner'];
    query("INSERT INTO new_settings VALUES ('ops:review','6') ON DUPLICATE KEY UPDATE setting_value='6'");
    ob_start();require __DIR__.'/../backend/operations-panel.php';$panel=ob_get_clean();
    testOps(str_contains($panel,'hồ sơ đến hạn'),'retention');
    define('HGP_HOSTED',true);
    define('HGP_CONFIG',['mail_from'=>'qa@example.invalid','mail_to'=>'admin@example.invalid','metrics'=>true,'app_key'=>bin2hex(random_bytes(32))]);
    define('HGP_DOMAIN','web.noithathoanggiaphat.com');
    $_SERVER['REMOTE_ADDR']='127.0.0.1';
    $method='POST';
    $_POST=['event'=>'zalo'];
    require __DIR__.'/../backend/metrics.php';
    testOps((int)query('SELECT setting_value FROM new_settings WHERE setting_key=?',['ops:metric:'.date('Y-m-d').':zalo'])->fetchColumn()>0,'metric');
    $html=renderPolicy();
    testOps(str_contains($html,'/assets/js/metrics.js')&&str_contains($html,'https://web.noithathoanggiaphat.com/'),'hosted metadata');
    echo "Policy approval, review schedule and anonymous counter OK\n";
}finally{db()->rollBack();}
