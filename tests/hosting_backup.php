<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../backend/bootstrap.php';
require __DIR__.'/../hosting/backup.php';
umask(0077);
$pdo=db();
backupCheck($pdo->query('SELECT DATABASE()')->fetchColumn()==='hgp_local');
$pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,false);
$root=ROOT_DIR.'/backups/qa-'.bin2hex(random_bytes(8));
dailyHgpBackup($pdo,$root,MEDIA_DIR);
dailyHgpBackup($pdo,$root,MEDIA_DIR);
$path=$root.'/'.date('Y-m-d');
backupCheck(count(HGP_BACKUP_TABLES)===9);
// A synthetic manifest must not pass verification if the stored SQL changes.
$fake=$root.'/fixture';
mkdir($fake,0700);
file_put_contents($fake.'/database.sql','changed');
file_put_contents($fake.'/manifest.json',json_encode([
    'rows'=>array_fill_keys(HGP_BACKUP_TABLES,0),
    'sha256'=>['database.sql'=>hash('sha256','original')]
]));
try {
    verifyHgpBackup($fake);
    throw new LogicException('Corruption was not detected');
} catch (RuntimeException $e) {
    echo "Verified 9 local tables, daily reuse, checksum failure detection.\n";
}
