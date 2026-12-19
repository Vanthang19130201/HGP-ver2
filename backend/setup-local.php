<?php
if (PHP_SAPI !== 'cli') exit;
$dir = dirname(__DIR__).'/.browser-check/';
$schema = require __DIR__.'/schema.php';
$dsn = 'mysql:host=127.0.0.1;port=33317;charset=utf8mb4';
$root = new PDO($dsn,'root',trim(file_get_contents($dir.'.env.root')));
$root->exec("CREATE DATABASE IF NOT EXISTS hgp_local CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$root->exec("USE hgp_local");
$existing = $root->query("SELECT table_name FROM information_schema.tables WHERE table_schema=DATABASE() AND LEFT(table_name,4)='new_'")->fetchAll(PDO::FETCH_COLUMN);
if ($existing) {
    throw new RuntimeException('Existing new_ tables. Refusing to modify them.');
}
foreach ($schema as $table=>$columns) {
    if (!preg_match('/^new_[a-z_]+$/D',$table)) throw new LogicException();
    $root->exec("CREATE TABLE $table ($columns) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}
$secret = bin2hex(random_bytes(24));
$root->exec("CREATE USER 'hgp_app'@'localhost' IDENTIFIED BY '$secret'");
$rights = ['new_admins'=>'SELECT','new_contacts'=>'SELECT,INSERT,UPDATE','new_notes'=>'SELECT,INSERT',
    'new_content'=>'SELECT,UPDATE','new_activity'=>'SELECT,INSERT','new_limits'=>'SELECT,INSERT,UPDATE,DELETE'];
foreach ($rights as $table=>$privileges) {
    $root->exec("GRANT $privileges ON hgp_local.$table TO 'hgp_app'@'localhost'");
}
$root->beginTransaction();
$records=json_decode(file_get_contents(dirname(__DIR__).'/site/assets/data/design21.json'),true,512,JSON_THROW_ON_ERROR);
$seed=$root->prepare('INSERT INTO new_content(code,kind,title,body,metadata) VALUES (?,?,?,?,?)');
foreach($records as $record) {
    $seed->execute([$record['code'],$record['kind'],$record['title'],$record['body'],
        json_encode(array_diff_key($record,array_flip(['code','kind','title','body'])),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
}
$password=bin2hex(random_bytes(12));
$root->prepare('INSERT INTO new_admins(username,password_hash,role) VALUES (?,?,?)')
    ->execute(['admin',password_hash($password,PASSWORD_DEFAULT),'owner']);
$root->commit();
file_put_contents($dir.'.env.db',$secret,LOCK_EX);
file_put_contents($dir.'.env.admin',"admin\n$password\n",LOCK_EX);
echo count($schema)." new_ tables, ".count($records)." records imported.\n";
require __DIR__.'/upgrade-local.php';
