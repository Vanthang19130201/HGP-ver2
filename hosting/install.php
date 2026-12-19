<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
ini_set('display_errors','0');
require_once __DIR__.'/install-plan.php';

try {
    $apply=$argc===5 && $argv[1]==='--apply' && $argv[4]==='--backup-verified';
    if(!$apply && $argc!==1 && !($argc===2 && $argv[1]==='--dry-run')){
        throw new DomainException('Usage: php hosting/install.php [--dry-run | --apply DB_NAME OWNER_LOGIN --backup-verified]');
    }
    if(!is_file(dirname(__DIR__).'/private/config.php')) throw new DomainException('Missing private/config.php. No connection attempted.');
    require_once __DIR__.'/runtime.php';
    $pdo=db();
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $name=HGP_CONFIG['db_name'];
    hgpCheckInstallTarget($name,$pdo->query('SELECT DATABASE()')->fetchColumn(),$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
    [$rows,$settings]=hgpInstallSeeds();
    printf("Plan: 9 new_ tables, %d records, %d settings, 1 owner.\n",count($rows),count($settings));
    if(!$apply){
        echo "Read-only preflight. No changes. Verify a full backup of the shared database before applying.\n";
        exit;
    }
    if($name!==$argv[2] || stream_isatty(STDIN)){
        throw new DomainException('Confirm the configured database name and pipe a new owner password through non-interactive stdin.');
    }
    $line=fgets(STDIN,76);
    if(!is_string($line)) throw new DomainException('Missing owner password.');
    hgpInstallNew($pdo,$name,$argv[3],rtrim($line,"\r\n"));
    echo "Fresh schema initialized. Switch to the restricted application account before enabling the site.\n";
} catch(DomainException $e) {
    fwrite(STDERR,$e->getMessage()."\n");
    exit(1);
} catch(Throwable $e) {
    fwrite(STDERR,"Installation stopped. Check configuration, permissions and any partially created new_ tables. No automatic cleanup.\n");
    exit(1);
}
