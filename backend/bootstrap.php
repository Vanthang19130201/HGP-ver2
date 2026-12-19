<?php
declare(strict_types=1);
require_once __DIR__.'/publication.php';
const ROOT_DIR=__DIR__.'/..';
const PRIVATE_DIR=ROOT_DIR.'/.browser-check/';
const SITE=ROOT_DIR.'/site';
const MEDIA_DIR=PRIVATE_DIR.'hgp-media/';
date_default_timezone_set('Asia/Ho_Chi_Minh');
function db():PDO {
    static $db;
    return $db ??= new PDO('mysql:host=127.0.0.1;port=33317;dbname=hgp_local;charset=utf8mb4',
        'hgp_app',trim(file_get_contents(PRIVATE_DIR.'.env.db')),
        [PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
}
function query(string $sql,array $args=[]):PDOStatement {
    $stmt=db()->prepare($sql);
    $stmt->execute($args);
    return $stmt;
}
function h(string $s):string { return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function post(string $key):string {return is_string($_POST[$key]??null)?trim($_POST[$key]):'';}
function fail(int $status,string $message='Yêu cầu không hợp lệ.'):never {
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    exit($message);
}
function startSession():void {
    session_name('HGPLOCAL');
    session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict','use_strict_mode'=>true,'use_only_cookies'=>true]);
    if (time()-($_SESSION['last']??time())>1800) {
        $_SESSION=[];
        session_regenerate_id(true);
    }
    $_SESSION['last']=time();
    $_SESSION['csrf']??=bin2hex(random_bytes(32));
    if ($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf'],post('csrf'))) fail(403,'Phiên đã hết hạn. Hãy tải lại trang.');
}
function limitAttempts(string $scope,int $max):void {
    $key=hash_hmac('sha256',$scope.$_SERVER['REMOTE_ADDR'].intdiv(time(),300),file_get_contents(PRIVATE_DIR.'.env.db'));
    query('DELETE FROM new_limits WHERE expires < ?',[time()]);
    query('INSERT INTO new_limits VALUES (?,1,?) ON DUPLICATE KEY UPDATE hits=hits+1',[$key,time()+300]);
    if(query('SELECT hits FROM new_limits WHERE bucket=?',[$key])->fetchColumn()>$max) fail(429,'Vui lòng thử lại sau 5 phút.');
}
function redirect(string $path):never { header('Location: '.$path,true,303); exit; }
function logAction(string $action,string $target):void {
    query('INSERT INTO new_activity(admin_id,action,target) VALUES (?,?,?)',[$_SESSION['admin'],$action,$target]);
}
