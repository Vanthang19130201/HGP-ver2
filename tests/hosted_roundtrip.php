<?php
declare(strict_types=1);
// Local disposable databases only. No remote credentials or email transport.
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../hosting/install-plan.php';
require __DIR__.'/../hosting/backup.php';
function verifyRound(bool $ok,string $stage):void {if(!$ok)throw new RuntimeException($stage);}
$base=dirname(__DIR__).'/.browser-check/';
if(isset($argv[1])){
    if(!preg_match('/^hgp_qa_[a-f0-9]{14}$/D',$argv[1]))exit(2);
    define('HGP_HOSTED',true);
    define('HGP_DOMAIN','web.noithathoanggiaphat.com');
    define('HGP_PRIVATE',$base.$argv[1].'/');
    define('HGP_CONFIG',['db_host'=>'127.0.0.1','db_port'=>33317,'db_name'=>$argv[1],
        'db_user'=>'root','db_password'=>trim(file_get_contents($base.'.env.root')),
        'mail_to'=>'qa@example.invalid','mail_from'=>'test@example.invalid','app_key'=>bin2hex(random_bytes(32))]);
    $_SERVER['REMOTE_ADDR']='127.0.0.1';
    $_SESSION=['csrf'=>bin2hex(random_bytes(32))];
    $_POST=['key'=>str_repeat('b',32),'name'=>'QA Test','phone'=>'0900000000','message'=>'QA hosted form',
        'consent'=>'yes','context'=>'item0','brief'=>'{}','preferred'=>'QA'];
    $method='POST';
    require __DIR__.'/../backend/bootstrap.php';
    if(($argv[2]??'')==='retry'){
        require __DIR__.'/../backend/notifications.php';
        try{flushContactNotices(fn()=>false);throw new LogicException('missing retry');}
        catch(RuntimeException $ex){verifyRound($ex->getMessage()==='Notification delivery deferred','failure');}
        verifyRound(flushContactNotices(function(){
            query("UPDATE new_settings SET setting_value=setting_value+1 WHERE setting_key='ops:pending'");
            return true;
        })===1,'retry');
        verifyRound(flushContactNotices(fn()=>true)===1,'pending during send');
        verifyRound(flushContactNotices(fn()=>true)===0,'empty');
        exit;
    }
    require __DIR__.'/../backend/contact.php';
    exit;
}
$pdo=new PDO('mysql:host=127.0.0.1;port=33317;charset=utf8mb4','root',trim(file_get_contents($base.'.env.root')));
$prefix='hgp_qa_'.bin2hex(random_bytes(7));
$dir=$base.$prefix;
$created=[];
try{
    foreach([$prefix,$prefix.'_restore'] as $db){
        $pdo->exec("CREATE DATABASE $db CHARACTER SET utf8mb4");
        $created[]=$db;
    }
    $pdo->exec("USE $prefix");
    $pdo->exec('CREATE TABLE legacy_fixture (id INT PRIMARY KEY)');
    $pdo->exec('INSERT INTO legacy_fixture VALUES (42)');
    hgpInstallNew($pdo,$prefix,'qa_owner',bin2hex(random_bytes(18)));
    verifyRound((int)$pdo->query('SELECT COUNT(*) FROM new_content')->fetchColumn()===60,'seed');
    try{hgpInstallNew($pdo,$prefix,'qa_owner',bin2hex(random_bytes(18)));throw new RuntimeException('collision');}
    catch(DomainException $e){}
    $pdo->exec("INSERT INTO new_contacts(request_key,name,phone,message,brief,category,context_code) VALUES(REPEAT('a',64),'QA','000','Bếp & phòng khách','QA','consult','item0')");
    $bytes=random_bytes(128);
    $pdo->prepare('INSERT INTO new_contact_files VALUES(1,?)')->execute([$bytes]);
    mkdir($dir,0700);
    for($i=0;$i<2;$i++){
        $child=proc_open([PHP_BINARY,__FILE__,$prefix],[1=>['pipe','w']],$pipes);
        $body=stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        verifyRound(proc_close($child)===0 && $body==='{"saved":true}','contact submit');
    }
    verifyRound((int)$pdo->query("SELECT setting_value FROM new_settings WHERE setting_key='ops:pending'")->fetchColumn()===1,'one email per contact');
    verifyRound((int)$pdo->query("SELECT COUNT(*) FROM new_contacts WHERE context_code='item0' AND status='new'")->fetchColumn()===2,'contact saved once');
    echo "Hosted contact, duplicate retry and transactional notification OK\n";
    mkdir($dir.'/input',0700);
    $child=proc_open([PHP_BINARY,__FILE__,$prefix,'retry'],[],$pipes);
    verifyRound(proc_close($child)===0,'notification retry and concurrency');
    mkdir($dir.'/output',0700);
    writeHgpBackup($pdo,$dir.'/output',$dir.'/input/');
    verifyHgpBackup($dir.'/output');
    $sql=file_get_contents($dir.'/output/database.sql');
    verifyRound(!str_contains($sql,'legacy_fixture')&&(int)$pdo->query('SELECT id FROM legacy_fixture')->fetchColumn()===42,'isolation');
    $pdo->exec("USE {$prefix}_restore");
    $pdo->exec($sql);
    verifyRound($pdo->query('SELECT image FROM new_contact_files')->fetchColumn()===$bytes,'private image');
    verifyRound($pdo->query('SELECT message FROM new_contacts')->fetchColumn()==='Bếp & phòng khách','text');
    foreach(array_keys(hgpInstallSchema()) as $table){
        verifyRound($pdo->query("SELECT * FROM $table")->fetchAll(PDO::FETCH_ASSOC)===$pdo->query("SELECT * FROM $prefix.$table")->fetchAll(PDO::FETCH_ASSOC),$table);
    }
    echo "Fresh install, collision guard, legacy isolation, backup and full restore of 9 tables OK\n";
}finally{
    foreach($created as $db)if(preg_match('/^hgp_qa_[a-f0-9]{14}(_restore)?$/D',$db))$pdo->exec("DROP DATABASE $db");
    foreach(['database.sql','manifest.json'] as $f)if(is_file("$dir/output/$f"))unlink("$dir/output/$f");
    if(is_file($dir.'/mail-queue/worker.lock'))unlink($dir.'/mail-queue/worker.lock');
    foreach(glob($dir.'/mail-queue/*.pending') as $file)unlink($file);
    foreach(['/mail-queue','/output/media','/output','/input',''] as $d)if(is_dir($dir.$d))rmdir($dir.$d);
}
