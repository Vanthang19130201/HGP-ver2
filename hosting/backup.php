<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;

// Cron: php /private/path/hosting/backup.php. Only restore into an empty schema.
const HGP_BACKUP_TABLES = [
    'new_admins','new_contacts','new_notes','new_contact_files','new_content',
    'new_media','new_settings','new_activity','new_limits',
];

function backupCheck(bool $ok): void {
    if (!$ok) throw new RuntimeException('Backup integrity check failed');
}

function verifyHgpBackup(string $path): void {
    $info=json_decode(file_get_contents($path.'/manifest.json'),true,512,JSON_THROW_ON_ERROR);
    backupCheck(array_keys($info['rows'])===HGP_BACKUP_TABLES);
    backupCheck(isset($info['sha256']['database.sql']) &&
        count($info['sha256'])===$info['rows']['new_media']+1);
    foreach ($info['sha256'] as $file=>$hash) {
        backupCheck($file==='database.sql' || preg_match('~^media/[a-zA-Z0-9_-]+\.[a-z0-9]+$~D',$file)===1);
        backupCheck(hash_equals($hash,hash_file('sha256',$path.'/'.$file)));
    }
}

function writeHgpBackup(PDO $pdo,string $dir,string $media): void {
    $sql=fopen($dir.'/database.sql','xb');
    $digest=hash_init('sha256');
    $write=static function(string $line) use ($sql,$digest) {
        backupCheck(fwrite($sql,$line)===strlen($line));
        hash_update($digest,$line);
    };
    $counts=$hashes=$files=[];
    // The same quoting rules and TIMESTAMP timezone must apply during restore.
    $pdo->exec("SET SESSION sql_mode='STRICT_ALL_TABLES', time_zone='+00:00'");
    $pdo->exec("SET TRANSACTION ISOLATION LEVEL REPEATABLE READ");
    $pdo->beginTransaction();
    try {
        $write("SET NAMES utf8mb4;\nSET SESSION sql_mode='STRICT_ALL_TABLES', time_zone='+00:00';\n");
        foreach (HGP_BACKUP_TABLES as $table) {
            $ddl=$pdo->query("SHOW CREATE TABLE $table")->fetchColumn(1);
            backupCheck(str_starts_with($ddl,'CREATE TABLE ') && str_contains($ddl,'ENGINE=InnoDB'));
            $write($ddl.";\n");
            $counts[$table]=0;
            $rows=$pdo->query("SELECT * FROM $table");
            while ($row=$rows->fetch(PDO::FETCH_ASSOC)) {
                if ($table==='new_media') $files[$row['filename']]=(int)$row['bytes'];
                $values=[];
                foreach ($row as $field=>$value) {
                    $values[]=$value===null ? 'NULL' :
                        ($table==='new_contact_files' && $field==='image'
                            ? "X'".bin2hex($value)."'" : $pdo->quote((string)$value));
                }
                $write("INSERT INTO $table VALUES (".implode(',',$values).");\n");
                ++$counts[$table];
            }
            $rows->closeCursor();
            backupCheck((int)$pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn()===$counts[$table]);
        }
        $pdo->commit();
    } finally {
        if ($pdo->inTransaction()) $pdo->rollBack();
        backupCheck(fclose($sql));
    }
    $hashes['database.sql']=hash_final($digest);
    backupCheck(mkdir($dir.'/media',0700));
    foreach ($files as $name=>$size) {
        backupCheck(preg_match('~^[a-zA-Z0-9_-]+\.[a-z0-9]+$~D',$name)===1);
        $source=$media.'/'.$name;
        backupCheck(!is_link($source) && is_file($source) && filesize($source)===$size);
        $hashes['media/'.$name]=hash_file('sha256',$source);
        backupCheck(copy($source,$dir.'/media/'.$name));
    }
    $json=json_encode(['created'=>date(DATE_ATOM),'rows'=>$counts,'sha256'=>$hashes],JSON_THROW_ON_ERROR);
    backupCheck(file_put_contents($dir.'/manifest.json',$json)===strlen($json));
    verifyHgpBackup($dir);
}

function dailyHgpBackup(PDO $pdo,string $root,string $media): void {
    backupCheck(is_dir($root) || mkdir($root,0700,true));
    $lock=fopen($root.'/.lock','c');
    backupCheck(flock($lock,LOCK_EX|LOCK_NB));
    try {
        $final=$root.'/'.date('Y-m-d');
        if (is_dir($final)) {
            verifyHgpBackup($final);
            return;
        }
        $temp=$root.'/.partial-'.bin2hex(random_bytes(10));
        backupCheck(mkdir($temp,0700));
        writeHgpBackup($pdo,$temp,$media);
        backupCheck(rename($temp,$final));
    } finally {
        fclose($lock);
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'])===__FILE__) {
    umask(0077);
    ini_set('display_errors','0');
    try {
        require_once __DIR__.'/runtime.php';
        $pdo=db();
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,false);
        dailyHgpBackup($pdo,PRIVATE_DIR.'backups',MEDIA_DIR);
        query("INSERT INTO new_settings VALUES('ops:backup',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",['ok '.date('c')]);
        echo "Daily backup verified.\n";
    } catch (Throwable $e) {
        try{query("INSERT INTO new_settings VALUES('ops:backup',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",['error '.date('c')]);}catch(Throwable){}
        fwrite(STDERR,"Backup failed. Check database access, media and available storage.\n");
        exit(1);
    }
}
