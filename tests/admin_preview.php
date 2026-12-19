<?php
// CLI-only HTML fixture. The transaction never creates a browser session.
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../backend/bootstrap.php';
require __DIR__.'/../backend/content.php';
[$query,$filter,$role]=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
parse_str($query,$_GET);
parse_str($filter,$_POST);
if (!in_array($role,['owner','sales','editor'],true) || ($_POST && ($_POST['action']??'')!=='search')) exit(1);
$method=$_POST?'POST':'GET';
db()->beginTransaction();
try {
    query('INSERT INTO new_admins(username,role,display_name,password_hash) VALUES(?,?,?,?)',['test_'.bin2hex(random_bytes(10)),$role,'Kiểm thử','!']);
    $actor=(int)db()->lastInsertId();
    $_SESSION=['admin'=>$actor,'version'=>1,'csrf'=>'fixture'];
    if (isset($_GET['fixture'])) {
        query("INSERT INTO new_contacts(request_key,name,phone,message,brief,category,context_code) VALUES(?,'Kiểm thử','','Thử nghiệm','','consult','item0')",[bin2hex(random_bytes(32))]);
        $_GET['id']=(string)db()->lastInsertId();
    }
    require __DIR__.'/../backend/admin.php';
} finally {db()->rollBack();}
