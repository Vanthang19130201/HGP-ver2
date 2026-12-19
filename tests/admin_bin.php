<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../backend/bootstrap.php';
require __DIR__.'/../backend/content.php';
require __DIR__.'/../backend/admin-model.php';
require __DIR__.'/../backend/admin-contacts.php';
function binCheck(bool $result):void{if(!$result)throw new LogicException('Bin test failed');}
function binReject(callable $call):void{
    try{$call();}catch(DomainException){return;}
    throw new LogicException('Operation not rejected');
}
db()->beginTransaction();
try {
    foreach(['owner','sales'] as $role){
        query("INSERT INTO new_admins(username,display_name,role,password_hash) VALUES(?,'Kiểm thử',?,'!')",['qa_'.bin2hex(random_bytes(12)),$role]);
        $actors[$role]=(int)db()->lastInsertId();
    }
    foreach(['new','contacted','working','quoted','won','lost'] as $state){
        query("INSERT INTO new_contacts(request_key,name,phone,message,brief,category,context_code,status,assigned_to) VALUES(?,'Hồ sơ kiểm thử','0000','QA','','consult','item0',?,?)",[bin2hex(random_bytes(32)),$state,$actors['sales']]);
        $cid=(int)db()->lastInsertId();
        $row=query('SELECT * FROM new_contacts WHERE id=?',[$cid])->fetch();
        $_POST=['contact_id'=>(string)$cid,'previous'=>contactStamp($row)];
        $owner=$actors['owner'];
        binReject(fn()=>moveContact($actors['sales'],false));
        if(in_array($state,['new','contacted'],true)){
            binReject(fn()=>moveContact($owner,false));continue;
        }
        query("INSERT INTO new_notes(contact_id,admin_id,body) VALUES(?,?,'QA')",[$cid,$owner]);
        query("INSERT INTO new_contact_files VALUES(?,'QA')",[$cid]);
        moveContact($owner,false);
        binReject(fn()=>moveContact($owner,false));
        binReject(fn()=>adminContact($cid,'consult',$owner));
        binReject(fn()=>moveContact($actors['sales'],true));
        binCheck(!query('SELECT id FROM new_contacts WHERE id=? AND '.contactVisibility(),[$cid])->fetchColumn());
        binCheck((int)query('SELECT id FROM new_contacts WHERE id=? AND '.contactVisibility(true),[$cid])->fetchColumn()===$cid);
        if(($argv[1]??'')==='bin'&&$state==='won')continue;
        moveContact($owner,true);
        binReject(fn()=>moveContact($owner,true));
        binCheck(query('SELECT * FROM new_contacts WHERE id=? AND '.contactVisibility(),[$cid])->fetch()===$row);
        binCheck(query('SELECT image FROM new_contact_files WHERE contact_id=?',[$cid])->fetchColumn()==='QA');
        binCheck(query('SELECT body FROM new_notes WHERE contact_id=?',[$cid])->fetchColumn()==='QA');
    }
    if(isset($argv[1])){
        $_GET=['page'=>'contacts','bin'=>$argv[1]==='bin'?'1':'0'];
        $method='GET';$_POST=[];
        $_SESSION=['admin'=>$actors['owner'],'version'=>1,'csrf'=>'fixture'];
        require __DIR__.'/../backend/admin.php';
    }else echo "Owner, staff, stages, restore, duplicate, notes and photos OK\n";
} finally{db()->rollBack();}
