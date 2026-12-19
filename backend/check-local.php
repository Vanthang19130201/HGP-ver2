<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/bootstrap.php';
foreach (['pdo_mysql','fileinfo','mbstring','gd'] as $ext) {
    if (!extension_loaded($ext)) throw new RuntimeException("Missing $ext");
}
$expected=array_merge(array_keys(require __DIR__.'/schema.php'),['new_settings','new_media']);
$tables=query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
if (array_diff($expected,$tables) || query('SELECT DATABASE()')->fetchColumn()!=='hgp_local') throw new RuntimeException('Unexpected local schema');
$login=file(PRIVATE_DIR.'.env.admin',FILE_IGNORE_NEW_LINES);
$hash=query('SELECT password_hash FROM new_admins WHERE username=? AND enabled=1',[$login[0]])->fetchColumn();
if (!$hash || !password_verify($login[1],$hash)) throw new RuntimeException('Local admin check failed');
echo 'PHP ',PHP_VERSION,', ',query('SELECT VERSION()')->fetchColumn(),', ',count($expected),' tables, ',query('SELECT COUNT(*) FROM new_content')->fetchColumn()," content records, admin verified.\n";
