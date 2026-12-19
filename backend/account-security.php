<?php
declare(strict_types=1);

// All writers lock the account row before reading and replacing its private state.
function accountState(int $id,bool $lock=false):array {
    $json=query('SELECT setting_value FROM new_settings WHERE setting_key=?'.($lock?' FOR UPDATE':''),['auth:'.$id])->fetchColumn();
    return $json===false?['sessions'=>[]]:json_decode($json,true,16,JSON_THROW_ON_ERROR);
}
function storeState(int $id,array $s):void {
    query('INSERT INTO new_settings VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',
        ['auth:'.$id,json_encode($s,JSON_THROW_ON_ERROR)]);
}
function accountSeed(int $id,string $nonce):string {
    return hash_hmac('sha256',"HGP/TOTP/$id/$nonce",applicationKey(),true);
}
function base32Seed(string $bytes):string {
    $bits='';
    foreach(str_split($bytes) as $b)$bits.=sprintf('%08b',ord($b));
    $out='';
    foreach(str_split($bits,5) as $chunk)$out.='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[bindec(str_pad($chunk,5,'0'))];
    return $out;
}
// RFC 6238, 30 seconds, 6 digits, SHA-1 profile for authenticator apps.
function accountOtp(string $seed,int $step):string {
    $h=hash_hmac('sha1',pack('N2',0,$step),$seed,true);
    $n=unpack('N',substr($h,ord($h[19])&15,4))[1]&0x7fffffff;
    return sprintf('%06d',$n%1000000);
}
function acceptOtp(int $id,array &$s,string $code):bool {
    $now=intdiv(time(),30);
    foreach([$now,$now-1,$now+1] as $step){
        if($step>($s['used']??0)&&hash_equals(accountOtp(accountSeed($id,$s['nonce']),$step),$code)){
            $s['used']=$step;
            return true;
        }
    }
    return false;
}
function currentGrant():string {
    return hash('sha256',$_SESSION['grant']??'');
}
function grantActive(array $s,int $version):bool {
    $grant=$s['sessions'][currentGrant()]??null;
    return $grant && $grant['version']===$version && $grant['seen']>=time()-1800;
}
function touchGrant(int $id,int $version,bool $logout=false):bool {
    db()->beginTransaction();
    try {
        $actual=query('SELECT session_version FROM new_admins WHERE id=? AND enabled=1 FOR UPDATE',[$id])->fetchColumn();
        $s=accountState($id,true);
        $valid=$actual===$version && grantActive($s,$version);
        if($valid){
            if($logout)unset($s['sessions'][currentGrant()]);
            else $s['sessions'][currentGrant()]['seen']=time();
            storeState($id,$s);
        }
        db()->commit();
        return $valid;
    }catch(Throwable $e){db()->rollBack();throw $e;}
}
function accountAccess(bool $recover):bool {
    db()->beginTransaction();
    try {
        $account=query('SELECT id,password_hash,session_version FROM new_admins WHERE username=? AND enabled=1 FOR UPDATE',[post('username')])->fetch();
        if(!$account)return false;
        $id=(int)$account['id'];
        $s=accountState($id,true);
        if($recover){
            if(empty($s['recovery'])||!hash_equals($s['recovery'],hash('sha256',$account['password_hash'].str_replace(' ','',post('recovery')))))return false;
            // Recovery requires the second factor if it was enabled.
            if(isset($s['nonce'])&&!acceptOtp($id,$s,post('otp')))return false;
            query('UPDATE new_admins SET password_hash=?,session_version=session_version+1 WHERE id=?',[adminPasswordHash(),$id]);
            unset($s['recovery']);
            $s['sessions']=[];
            query('INSERT INTO new_activity(admin_id,action,target) VALUES (?,?,?)',[$id,'recover','admin']);
        }else{
            if(!password_verify(post('password'),$account['password_hash']))return false;
            if(isset($s['nonce'])&&!acceptOtp($id,$s,post('otp'))){
                // Lost device requires both current password and a one-time recovery code.
                if(empty($s['recovery'])||!hash_equals($s['recovery'],hash('sha256',$account['password_hash'].str_replace(' ','',post('recovery')))))return false;
                $s=['sessions'=>[]];
                query('INSERT INTO new_activity(admin_id,action,target) VALUES (?,?,?)',[$id,'lost_device','admin']);
            }
            session_regenerate_id(true);
            $v=$account['session_version'];
            $_SESSION=['admin'=>$id,'version'=>$v,'csrf'=>bin2hex(random_bytes(32)),'grant'=>bin2hex(random_bytes(32)),'last'=>time()];
            $s['sessions']=array_filter($s['sessions'],fn($g)=>$g['version']===$v&&$g['seen']>=time()-1800);
            $s['sessions']=array_slice($s['sessions'],-9,null,true);
            $s['sessions'][currentGrant()]=['version'=>$v,'seen'=>time(),'start'=>time(),'device'=>preg_match('/Mobile|Android/i',$_SERVER['HTTP_USER_AGENT']??'')?'Di động':'Máy tính'];
            logAction('login','admin');
        }
        storeState($id,$s);
        db()->commit();
        return true;
    }finally{if(db()->inTransaction())db()->rollBack();}
}
function securityAction(int $id,string $action):array {
    $s=accountState($id,true);
    $key=currentGrant();
    ensureAdmin(grantActive($s,$_SESSION['version']));
    if($action==='revoke'){
        $target=post('session');
        ensureAdmin($target!==$key&&isset($s['sessions'][$target]));
        unset($s['sessions'][$target]);
    } else {
        $hash=query('SELECT password_hash FROM new_admins WHERE id=?',[$id])->fetchColumn();
        ensureAdmin(password_verify(post('current_password'),$hash),'Mật khẩu hiện tại chưa đúng.');
        if(isset($s['nonce']))ensureAdmin(acceptOtp($id,$s,post('otp')),'Mã xác thực sai hoặc đã dùng. Chờ mã mới.');
        if($action==='enroll'){
            ensureAdmin(!isset($s['nonce']));
            $_SESSION['enroll']=['nonce'=>bin2hex(random_bytes(24)),'until'=>time()+600];
        }elseif($action==='disable'){
            unset($s['nonce'],$s['used'],$_SESSION['enroll']);
        }elseif($action==='enable'){
            ensureAdmin(!isset($s['nonce'])&&($_SESSION['enroll']['until']??0)>time(),'Hãy bắt đầu lại việc kết nối.');
            $s['nonce']=$_SESSION['enroll']['nonce'];
            ensureAdmin(acceptOtp($id,$s,post('otp')),'Kiểm tra mã và giờ trên thiết bị.');
            unset($_SESSION['enroll']);
        }
        if($action!=='enroll'){
            $code=bin2hex(random_bytes(16));
            $s['recovery']=hash('sha256',$hash.$code);
            $_SESSION['new_recovery']=$code;
            $s['sessions']=[$key=>$s['sessions'][$key]];
        }
    }
    storeState($id,$s);
    return [(string)$id,'/admin/?page=password'];
}
