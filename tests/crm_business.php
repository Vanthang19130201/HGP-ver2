<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') exit;
require __DIR__.'/../backend/bootstrap.php';
require __DIR__.'/../backend/admin-model.php';
require __DIR__.'/../backend/admin-contacts.php';
require __DIR__.'/../backend/admin-ui.php';
function csrf(){return '';}
function checkBusiness(bool $ok):void { if(!$ok)throw new LogicException('Business test failed'); }
function rejectBusiness(callable $f):void {try{$f();}catch(DomainException){return;}throw new LogicException('Expected rejection');}
db()->beginTransaction();
try{
    foreach([1,2] as $n){
        query("INSERT INTO new_admins(username,role,password_hash) VALUES(?,'sales','!')",['test_'.bin2hex(random_bytes(9))]);
        $rep[$n]=(int)db()->lastInsertId();
        query("INSERT INTO new_contacts(request_key,name,phone,message,brief,category,context_code,assigned_to,appointment_at)
            VALUES(?,'QA','0900000000','QA','','consult','',?,NOW())",[bin2hex(random_bytes(32)),$rep[$n]]);
        $cid[$n]=(int)db()->lastInsertId();
        crmNote($cid[$n],$rep[$n],'Care note');
    }
    $scope='assigned_to='.$rep[1];
    $item=query('SELECT * FROM new_contacts WHERE id=?',[$cid[1]])->fetch();
    checkBusiness(crmPhoneTimeline($item,$scope)===[]);
    checkBusiness(count(crmPhoneTimeline($item,'assigned_to='.$rep[2]))===1);
    foreach(['day','week','month'] as $period)checkBusiness((int)crmPerformance($scope,$period)[0]['received']===1);
    $month=new DateTimeImmutable(substr($item['appointment_at'],0,7).'-01');
    checkBusiness(count(array_merge(...array_values(crmMonth($scope,$month))))===1);
    $line=['title'=>'<QA>','unit'=>'m²','qty'=>'1,125','price'=>'1004'];
    checkBusiness(crmQuoteLines([$line])[0]['subtotal']===1130);
    rejectBusiness(fn()=>crmQuoteLines(array_fill(0,21,$line)));
    rejectBusiness(fn()=>crmQuoteLines([['price'=>'-1']+$line]));
    $_POST=['previous'=>contactStamp($item),'last_quote'=>'0','lines'=>[$line],'terms'=>'<text>'];
    rejectBusiness(fn()=>crmCreateQuote($cid[1],'consult',$rep[2],'1=1'));
    crmCreateQuote($cid[1],'consult',$rep[1],$scope);
    rejectBusiness(fn()=>crmCreateQuote($cid[1],'consult',$rep[1],$scope));
    $notes=crmHistory($cid[1]);$error='';$action='';
    ob_start();
    require __DIR__.'/../backend/crm-quotes.php';
    $html=ob_get_clean();
    checkBusiness(str_contains($html,'1.130 ₫') && str_contains($html,'&lt;QA&gt;') && str_contains($html,'&lt;text&gt;'));
    if(($argv[1]??'')==='html'){echo $html;return;}
    echo "Period, calendar, timeline, quote validation, rounding, role and duplicate checks OK\n";
}finally{db()->rollBack();}
