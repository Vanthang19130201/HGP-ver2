<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../backend/bootstrap.php';
function check(bool $ok, string $name):void {
    if(!$ok) throw new LogicException($name);
}
check(query("SELECT DATABASE()")->fetchColumn()==='hgp_local','local only');
foreach(query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
    check(str_starts_with($table,'new_'),'unexpected table access');
}
$rows=query('SELECT code,metadata FROM new_content')->fetchAll();
foreach($rows as $row) json_decode($row['metadata'],true,512,JSON_THROW_ON_ERROR);
check(count($rows)>=60,'seed incomplete');
$nonce=bin2hex(random_bytes(32));
$admin=query("SELECT id FROM new_admins WHERE username='admin'")->fetchColumn();
db()->beginTransaction();
try {
    $args=[$nonce,'Kiểm thử nội bộ','TEST','Nội dung thử nghiệm','Tủ bếp','estimate','item0'];
    $sql='INSERT INTO new_contacts(request_key,name,phone,message,brief,category,context_code) VALUES(?,?,?,?,?,?,?)';
    query($sql,$args);
    $id=db()->lastInsertId();
    try {
        query($sql,$args);
        throw new LogicException('Duplicate request accepted');
    } catch(PDOException $e) {check($e->errorInfo[1]===1062,'wrong duplicate error');}
    query('UPDATE new_contacts SET status=? WHERE id=?',['contacted',$id]);
    query('INSERT INTO new_notes(contact_id,admin_id,body) VALUES(?,?,?)',[$id,$admin,'Ghi chú kiểm thử']);
    check(query('SELECT brief FROM new_contacts JOIN new_notes ON new_contacts.id=new_notes.contact_id WHERE new_contacts.id=? AND status=?',[$id,'contacted'])->fetchColumn()==='Tủ bếp','round trip');
    try {
        query('UPDATE new_admins SET username=username WHERE 1=0');
        throw new LogicException('Web account can rename admin logins');
    } catch(PDOException $e) {check(in_array($e->errorInfo[1],[1142,1143],true),'wrong privilege error');}
} finally { db()->rollBack(); }
check(!query('SELECT id FROM new_contacts WHERE request_key=?',[$nonce])->fetchColumn(),'rollback failed');
echo "PASS: local schema, UTF-8, duplicate guard, grants, notes, rollback.\n";
