<?php
// CLI-only HTML fixture. The transaction never creates a browser session.
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../backend/bootstrap.php';
require __DIR__.'/../backend/content.php';
[$query,$filter,$role]=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
parse_str($query,$_GET);
parse_str($filter,$_POST);
$homeTest=($_GET['page']??'')==='homepage' && isset($_GET['test']) && $role==='editor';
if (!in_array($role,['owner','sales','editor'],true) || ($_POST && ($_POST['action']??'')!=='search' && !$homeTest)) exit(1);
$method=$_POST?'POST':'GET';
db()->beginTransaction();
try {
    query('INSERT INTO new_admins(username,role,display_name,password_hash) VALUES(?,?,?,?)',['test_'.bin2hex(random_bytes(10)),$role,'Kiểm thử','!']);
    $actor=(int)db()->lastInsertId();
    $_SESSION=['admin'=>$actor,'version'=>1,'csrf'=>'fixture'];
    if (isset($_GET['csvtest'])) {
        $marker=bin2hex(random_bytes(16));
        foreach ([$actor,null] as $assigned) {
            query("INSERT INTO new_contacts(request_key,name,phone,message,brief,category,context_code,assigned_to) VALUES(?,?,'0123',?,'','consult','',?)",
                [bin2hex(random_bytes(32)),'=1+1',$marker,$assigned]);
        }
        $_GET=['page'=>'contacts'];
        $_POST=['action'=>'search','export'=>'csv','q'=>$marker];
        $method='POST';
        register_shutdown_function(function(){if(db()->inTransaction())db()->rollBack();});
    }
    if ($homeTest) {
        require_once __DIR__.'/../backend/admin-model.php';
        require_once __DIR__.'/../backend/admin-home.php';
        require_once __DIR__.'/../backend/home.php';
        if ($_POST) {
            if (post('csrf')!=='fixture' || !in_array(post('action'),['home_draft','home_publish'],true)) throw new LogicException();
            adminHomeSave(post('action'));
            $_POST=[];
            $method='GET';
        }
        query("INSERT INTO new_media(filename,original_name,mime,bytes,alt) VALUES(?, 'hero-test.webp','image/webp',10,'QA banner')",[bin2hex(random_bytes(16)).'.webp']);
    }
    if (isset($_GET['fixture'])) {
        query("INSERT INTO new_contacts(request_key,name,phone,message,brief,category,context_code) VALUES(?,'Kiểm thử','','Thử nghiệm','','consult','item0')",[bin2hex(random_bytes(32))]);
        $_GET['id']=(string)db()->lastInsertId();
    }
    require __DIR__.'/../backend/admin.php';
} finally {db()->rollBack();}
