<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../backend/bootstrap.php';
require __DIR__.'/../backend/admin-model.php';
require __DIR__.'/../backend/admin-contacts.php';
function checkNeeds(bool $ok,string $why):void {
    if (!$ok) throw new RuntimeException($why);
}
function denyNeeds(callable $fn):void {
    try {$fn();} catch (DomainException) {return;}
    throw new RuntimeException('Expected access or concurrency rejection.');
}
db()->beginTransaction();
register_shutdown_function(function(){if(db()->inTransaction())db()->rollBack();});
try {
    $actors=[];
    foreach (['sales','owner','editor','sales'] as $role) {
        query("INSERT INTO new_admins(username,role,display_name,password_hash) VALUES(?,?,?,'!')",['qa_'.bin2hex(random_bytes(10)),$role,'Kiểm thử']);
        $actors[]=(int)db()->lastInsertId();
    }
    [$sales,$owner,$editor,$other]=$actors;
    $tail='9'.random_int(10000000,99999999);
    $marker=bin2hex(random_bytes(12));
    $ids=[];
    foreach ([
        [$sales,'consult','new',null,'item0','0'.$tail],
        [$sales,'estimate','working','2000-01-01 11:00:00','item0','+84'.$tail],
        [$sales,'consult','won','2000-01-01 09:00:00','item1','0900000001'],
        [$sales,'consult','quoted','2099-01-01 09:00:00','s0','0900000002'],
        [$other,'estimate','new',null,'item2','0'.$tail],
        [null,'consult','new',null,'item2','+84'.$tail]
    ] as $i=>[$assignee,$kind,$state,$date,$context,$phone]) {
        query("INSERT INTO new_contacts(request_key,name,phone,message,brief,context_code,category,assigned_to,status,appointment_at)
            VALUES(?,?,?,?,?,?,?,?,?,?)",[bin2hex(random_bytes(32)),$i<4?'Khách thử '.$i:'Ngoài quyền',$phone,'Kiểm thử '.$marker,'Mong muốn liên hệ buổi sáng',$context,$kind,$assignee,$state,$date]);
        $ids[]=(int)db()->lastInsertId();
    }
    $getRow=fn($i)=>query('SELECT * FROM new_contacts WHERE id=?',[$ids[$i]])->fetch();
    $scope='assigned_to='.$sales;
    $request=trim(stream_get_contents(STDIN));
    if ($request!=='') {
        [$route,$filter,$role]=json_decode($request,true,512,JSON_THROW_ON_ERROR);
        parse_str($route,$_GET);
        parse_str($filter,$_POST);
        if (!in_array($role,['editor','sales'],true) || ($_POST && post('action')!=='search')) exit(1);
        $method=$_POST?'POST':'GET';
        $_SESSION=['admin'=>$role==='editor'?$editor:$sales,'version'=>1,'csrf'=>'fixture'];
        if (isset($_GET['id'])) $_GET['id']=(string)$ids[(int)$_GET['id']];
        if (isset($_GET['seed'])) {
            $c=$getRow(0);
            $_POST=['previous'=>contactStamp($c),'assigned_to'=>(string)$sales,'status'=>'contacted','note'=>'Ghi chú thử'];
            adminContact($ids[0],'consult',$sales);
            $_POST=[];
        }
        require __DIR__.'/../backend/admin.php';
        exit;
    }
    $stats=contactOverview($scope);
    checkNeeds($stats['total']===4 && $stats['won']===1 && $stats['rate']==='25,0 %' && $stats['overdue']===1 && $stats['unscheduled']===1,'metrics');
    checkNeeds(count($stats['samples'])===2 && $stats['samples'][0]['hits']===2,'sample counts');
    checkNeeds(count(contactRelated($getRow(0),$scope))===1 && count(contactRelated($getRow(0),'1=1'))===3,'same phone');
    foreach (['all'=>4,'consult'=>3,'estimate'=>1,'care'=>2,'appointments'=>3] as $tab=>$count) {
        [$where,$args]=contactWhere($scope,$tab,'%%');
        $rows=contactRows($where,$args,$tab,false,0);
        checkNeeds(count($rows)===$count && !array_diff(array_column($rows,'id'),array_slice($ids,0,4)),'tab '.$tab);
        if ($tab==='care') checkNeeds((int)$rows[0]['overdue']===1,'late priority');
    }
    [$where,$args]=contactWhere($scope,'all','%%');
    $groups=contactRows($where,$args,'all',true,0);
    checkNeeds(count($groups)===3 && max(array_column($groups,'requests'))===2,'group');
    checkNeeds(count(STATUS)===6 && count(CONTACT_TABS)===5,'workflow');
    $previous=contactStamp($getRow(0));
    $_POST=['previous'=>$previous,'assigned_to'=>(string)$sales,'status'=>'contacted','note'=>'Ghi chú'];
    denyNeeds(fn()=>adminContact($ids[0],'consult',$editor));
    denyNeeds(fn()=>adminContact($ids[0],'consult',$other));
    adminContact($ids[0],'consult',$sales);
    denyNeeds(fn()=>adminContact($ids[0],'consult',$sales));
    foreach (['contacted','working','quoted','won','lost'] as $state) {
        $_POST=['previous'=>contactStamp($getRow(0)),'status'=>$state,'assigned_to'=>(string)$sales];
        adminContact($ids[0],'consult',$sales);
    }
    $history=query('SELECT body FROM new_notes WHERE contact_id=? ORDER BY id',[$ids[0]])->fetchAll(PDO::FETCH_COLUMN);
    checkNeeds(count($history)===6 && str_contains($history[0],'Mới nhận → Đã liên hệ') && $history[1]==='Ghi chú','notes');
    checkNeeds($getRow(0)['appointment_at']===null && $getRow(0)['brief']==='Mong muốn liên hệ buổi sáng','preferred time');
    checkNeeds(!isset(allowedPages('editor')['contacts']),'editor role');
    echo "Scoped tabs, phone groups, conversion, sample counts, appointments, states, history and guards OK\n";
} finally {db()->rollBack();}
checkNeeds(!query('SELECT id FROM new_contacts WHERE id=?',[$ids[0]])->fetchColumn(),'rollback');
echo "Rollback OK\n";
