<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../backend/bootstrap.php';
require __DIR__.'/../backend/admin-model.php';
require __DIR__.'/../backend/admin-contacts.php';
function crmAssert(bool $ok,string $msg):void {
    if (!$ok) throw new RuntimeException($msg);
}
function crmReject(callable $f):void {
    try {$f();} catch(DomainException) {return;}
    throw new RuntimeException('Expected rejection.');
}
db()->beginTransaction();
register_shutdown_function(function(){if(db()->inTransaction())db()->rollBack();});
try {
    $actors=[];
    foreach (['owner','sales','sales'] as $i=>$role) {
        query("INSERT INTO new_admins(username,display_name,role,password_hash) VALUES(?,?,?,'!')",
            ['fixture_'.bin2hex(random_bytes(10)),'Nhân viên thử '.$i,$role]);
        $actors[]=(int)db()->lastInsertId();
    }
    [$boss,$rep,$another]=$actors;
    $scope="assigned_to=$rep";
    $keys=[];
    foreach ([$rep,$rep,$another,$rep] as $i=>$agent) {
        $appointment=match($i){0=>'DATE_ADD(NOW(),INTERVAL 10 MINUTE)',1,2=>'DATE_SUB(NOW(),INTERVAL 1 HOUR)',default=>'NULL'};
        query("INSERT INTO new_contacts(request_key,name,phone,message,brief,category,context_code,assigned_to,created_at,appointment_at)
          VALUES(?,?,?,?,?,'consult','item0',?,?,$appointment)",[bin2hex(random_bytes(32)),$i===2?'Outside':'Khách thử '.$i,
            $i===1?'+84900000000':'0900000000','Mẫu thử','Mong muốn liên hệ · 9 giờ',$agent,'2025-03-0'.($i+1).' 23:59:59']);
        $keys[]=(int)db()->lastInsertId();
    }
    $row=fn($id)=>query('SELECT * FROM new_contacts WHERE id=?',[$id])->fetch();
    $set=function($id,$who,$values=[])use($row){
        $r=$row($id);
        $_POST=$values+['previous'=>contactStamp($r),'assigned_to'=>(string)$r['assigned_to'],'status'=>$r['status'],
            'appointment_at'=>str_replace(' ','T',substr($r['appointment_at']??'',0,16)),'crm_version'=>(string)crmState($id)['version']];
        adminContact($id,'consult',$who);
    };
    $cid=$keys[3];
    $set($cid,$boss,['assigned_to'=>(string)$another,'appointment_at'=>'2032-01-03T12:30']);
    crmReject(fn()=>$set($cid,$rep,['priority'=>'urgent']));
    $set($cid,$boss,['assigned_to'=>(string)$rep,'appointment_at'=>'','priority'=>'urgent']);
    $set($cid,$rep,['note'=>'Ghi chú riêng']);
    $history=crmHistory($cid);
    $text=implode("\n",array_column($history,'body'));
    crmAssert(str_contains($text,'Nhân viên thử 2') && str_contains($text,'Đổi lịch hẹn') && str_contains($text,'Hủy hẹn') && $history[0]['author']==='Nhân viên thử 1','history');
    crmAssert(count(contactRelated($row($cid),$scope))===2,'group scope');
    $pulse=crmPulse($scope,3,implode(',',$keys));
    crmAssert((int)$pulse['upcoming']===1 && (int)$pulse['late']===1 && !isset($pulse['priority'][$keys[2]]) && $pulse['priority'][$cid]==='urgent','pulse scope');
    if (isset($argv[1])) {
        $_SESSION=['admin'=>$rep,'version'=>1,'csrf'=>'fixture'];
        $_POST=[];
        $_GET=['page'=>'contacts'];
        $method='GET';
        if ($argv[1]==='detail') $_GET+=['id'=>(string)$cid,'category'=>'consult'];
        if ($argv[1]==='pulse') {
            $_SERVER['HTTP_ACCEPT']='application/json';
            $_GET+=['crm'=>'pulse','rows'=>implode(',',$keys)];
        }
        if ($argv[1]==='csv') {
            $method='POST';$_POST=['action'=>'search','export'=>'csv','date_from'=>'2025-03-04','date_to'=>'2025-03-04','priority'=>'urgent'];
        }
        require __DIR__.'/../backend/admin.php';
        exit;
    }
    crmReject(fn()=>$set($cid,$rep,['status'=>'lost','loss_reason'=>'']));
    crmReject(fn()=>$set($cid,$rep,['status'=>'lost','loss_reason'=>'other']));
    crmReject(fn()=>$set($cid,$rep,['crm_version'=>'0','priority'=>'high']));
    $set($cid,$rep,['status'=>'lost','loss_reason'=>'budget','loss_detail'=>'Thử nghiệm']);
    $filter=function($values)use($scope){
        $_POST=$values;
        [$where,$args]=contactWhere($scope,'all','%%');
        return contactRows($where,$args,'all',false,0);
    };
    crmAssert(count($filter(['priority'=>'urgent','loss_reason'=>'budget']))===1,'priority loss');
    crmAssert(count($filter(['date_from'=>'2025-03-02','date_to'=>'2025-03-02']))===1,'inclusive end of day');
    crmAssert(count($filter(['date_field'=>'appointment','date_from'=>'2000-01-01']))===2,'appointment filter');
    crmReject(fn()=>$filter(['date_from'=>'2025-03-02','date_to'=>'2025-03-01']));
    crmReject(fn()=>$filter(['date_from'=>'2025-02-30']));
    $set($cid,$rep,['status'=>'working','priority'=>'normal','note'=>'@crm1:state:{"priority":"urgent"}']);
    crmAssert(crmState($cid)['reason']==='' && crmState($cid)['priority']==='normal','reopen and note isolation');
    $image=crmPrepareDocument(SITE.'/assets/images/design21/hero-can-ho.webp');
    crmAssert($image[0]==='webp' && strlen($image[1])>45000,'multi chunk image');
    crmReject(fn()=>crmPrepareDocument(__FILE__));
    $doc=crmStoreDocument($cid,$rep,$image);
    crmAssert(crmReadDocument($cid,$doc,$scope)===$image,'document');
    crmAssert(crmReadDocument($cid,$doc,"assigned_to=$another")===[] && crmReadDocument($keys[0],$doc,$scope)===[],'document scope');
    crmAssert(!str_contains(implode('',array_column(crmHistory($cid),'body')),'@crm1:data:'),'private chunks');
    echo "CRM history, priority, dates, loss, pulse, file and permission checks OK\n";
} finally {db()->rollBack();}
crmAssert(!$row($cid),'rollback');
echo "Rollback OK\n";
