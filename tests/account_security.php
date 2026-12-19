<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../hosting/install-plan.php';
$base=dirname(__DIR__).'/.browser-check/';
$dbname='hgp_security_'.bin2hex(random_bytes(7));
$secret=trim(file_get_contents($base.'.env.root'));
$control=new PDO('mysql:host=127.0.0.1;port=33317;charset=utf8mb4','root',$secret);
define('HGP_HOSTED',true);
define('HGP_PRIVATE',$base);
define('HGP_CONFIG',['db_host'=>'127.0.0.1','db_port'=>33317,'db_name'=>$dbname,'db_user'=>'root','db_password'=>$secret,'app_key'=>bin2hex(random_bytes(32))]);
require __DIR__.'/../backend/bootstrap.php';
require __DIR__.'/../backend/admin-model.php';
require __DIR__.'/../backend/admin-operations.php';
require __DIR__.'/../backend/account-security.php';
function authCheck(bool $ok,string $step):void {if(!$ok)throw new RuntimeException($step);}
function applySecurity(string $action):void {
    db()->beginTransaction();
    query('SELECT id FROM new_admins WHERE id=1 FOR UPDATE');
    securityAction(1,$action);
    db()->commit();
}
authCheck(accountOtp('12345678901234567890',1)==='287082','RFC6238');
authCheck(base32Seed('foobar')==='MZXW6YTBOI','base32');
$control->exec("CREATE DATABASE $dbname");
try {
    $pass=bin2hex(random_bytes(18));
    hgpInstallNew(db(),$dbname,'qa_owner',$pass);
    session_start();
    $_POST=['username'=>'qa_owner','password'=>$pass,'current_password'=>$pass];
    authCheck(accountAccess(false),'login');
    $old=currentGrant();
    authCheck(accountAccess(false),'second login');
    $_POST['session']=$old;
    applySecurity('revoke');
    authCheck(!isset(accountState(1)['sessions'][$old]),'revoke');
    applySecurity('enroll');
    $seed=accountSeed(1,$_SESSION['enroll']['nonce']);
    $_POST['otp']=accountOtp($seed,intdiv(time(),30)-1);
    applySecurity('enable');
    $code=$_SESSION['new_recovery'];
    authCheck(!accountAccess(false),'OTP replay');
    $_POST['otp']=accountOtp($seed,intdiv(time(),30));
    authCheck(accountAccess(false),'OTP login');
    $_POST['recovery']=implode(' ',str_split($code,8));
    $_POST['new_password']=$_POST['confirm_password']=bin2hex(random_bytes(18));
    $_POST['otp']=accountOtp($seed,intdiv(time(),30)+1);
    authCheck(accountAccess(true),'recover');
    authCheck(!accountAccess(true)&&!accountAccess(false),'single use and old password invalid');
    authCheck(!accountState(1)['sessions'],'no sessions');
    session_destroy();
    echo "OTP verification, replay, sessions and recovery OK\n";
} finally {
    if(db()->inTransaction())db()->rollBack();
    if(preg_match('/^hgp_security_[0-9a-f]{14}$/D',$dbname))$control->exec("DROP DATABASE $dbname");
}
