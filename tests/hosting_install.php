<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') exit;
require dirname(__DIR__).'/hosting/install-plan.php';

function expectInstallStop(callable $call): void {
    try { $call(); } catch(DomainException) {return;}
    throw new LogicException('Expected refusal');
}

[$rows,$settings]=hgpInstallSeeds();
if(count($rows)!==60||count($settings)!==10) throw new LogicException('Seed count');
hgpCheckInstallTarget('shared','shared',['old_posts','new_other']);
expectInstallStop(fn()=>hgpCheckInstallTarget('shared','different',[]));
expectInstallStop(fn()=>hgpCheckInstallTarget('hgp_local','hgp_local',[]));
$offline=new class extends PDO { public function __construct() {} };
expectInstallStop(fn()=>hgpInstallNew($offline,'shared','admin','short'));
expectInstallStop(fn()=>hgpInstallNew($offline,'shared','?invalid',str_repeat('x',20)));
foreach(hgpInstallSchema() as $table=>$columns){
    expectInstallStop(fn()=>hgpCheckInstallTarget('shared','shared',['existing',strtoupper($table)]));
}
echo "Seed, collision, database and owner checks OK.\n";

if(($argv[1]??'')!=='--compare-local') exit;
require dirname(__DIR__).'/backend/bootstrap.php';
if(query('SELECT DATABASE()')->fetchColumn()!=='hgp_local') throw new LogicException('Local database required');
foreach(hgpInstallSchema() as $table=>$columns){
    $actual=query("SHOW COLUMNS FROM $table")->fetchAll(PDO::FETCH_COLUMN);
    preg_match_all('/(?:^|,)\s*([a-z_]+)\s+(?:int|bigint|tinyint|varchar|enum|char|datetime|mediumblob|mediumtext|text)\b/i',$columns,$fields);
    if($fields[1]!==$actual) throw new LogicException("Local column mismatch: $table");
}
echo "All nine tables match local column names and order.\n";
