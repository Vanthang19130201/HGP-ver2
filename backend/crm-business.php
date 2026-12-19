<?php
declare(strict_types=1);
const QUOTE_PREFIX='@crm1:quote:';

function crmQuoteLines(array $lines):array {
    ensureAdmin(count($lines)>0 && count($lines)<=20,'Mỗi báo giá cần từ 1 đến 20 hạng mục.');
    $result=[];
    foreach($lines as $line){
        foreach(['title','unit','qty','price'] as $key)ensureAdmin(is_string($line[$key]??null));
        $title=trim($line['title']);
        $unit=trim($line['unit']);
        $qty=str_replace(',','.',$line['qty']);
        $price=$line['price'];
        ensureAdmin(mb_check_encoding($title.$unit,'UTF-8') && $title!=='' && mb_strlen($title)<=140 &&
            $unit!=='' && mb_strlen($unit)<=16,'Kiểm tra tên và đơn vị từng hạng mục.');
        ensureAdmin(preg_match('/^\d{1,4}(?:\.\d{1,3})?$/D',$qty) && (float)$qty>0 &&
            preg_match('/^[1-9]\d{0,9}$/D',$price),'Nhập khối lượng dương dưới 10.000 và đơn giá nguyên đồng từ 1 đến 9.999.999.999.');
        // Thousandths keep the calculation exact through the final rounding to VND.
        $parts=explode('.',$qty);
        $amount=(int)$parts[0]*1000+(int)str_pad($parts[1]??'',3,'0');
        $subtotal=intdiv($amount*(int)$price+500,1000);
        ensureAdmin($subtotal>0,'Thành tiền phải từ 1 đồng.');
        $result[]=compact('title','unit','qty','price','subtotal');
    }
    return $result;
}
function crmCreateQuote(int $id,string $category,int $admin,string $scope):array {
    $row=query("SELECT * FROM new_contacts WHERE $scope AND id=? AND category=? FOR UPDATE",[$id,$category])->fetch();
    $role=query('SELECT role FROM new_admins WHERE id=? AND enabled=1',[$admin])->fetchColumn();
    ensureAdmin($row && ($role==='owner'||($role==='sales'&&(int)$row['assigned_to']===$admin)),'Bạn không phụ trách yêu cầu này.');
    ensureAdmin(hash_equals(contactStamp($row),post('previous')),'Yêu cầu đã thay đổi. Vui lòng tải lại.');
    $latest=query("SELECT COALESCE(MAX(id),0) FROM new_notes WHERE contact_id=? AND LEFT(body,12)='@crm1:quote:'",[$id])->fetchColumn();
    ensureAdmin((string)$latest===post('last_quote'),'Báo giá đã thay đổi. Hãy tải lại để xem bản mới nhất.');
    $lines=crmQuoteLines(is_array($_POST['lines']??null)?$_POST['lines']:[]);
    $terms=adminText('terms',600);
    crmNote($id,$admin,QUOTE_PREFIX.json_encode(compact('lines','terms'),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
    return ['contact:'.$id,'/admin/?page=contacts&category='.$category.'&id='.$id.'#quotes'];
}
function crmPerformance(string $scope,string $period):array {
    $start=match($period){
        'day'=>'CURRENT_DATE','week'=>'DATE_SUB(CURRENT_DATE,INTERVAL WEEKDAY(CURRENT_DATE) DAY)',
        default=>"DATE_FORMAT(CURRENT_DATE,'%Y-%m-01')"
    };
    return query("SELECT assigned_to,COUNT(*) received,SUM(status='won') won,SUM(status='lost') lost,
        SUM(".CONTACT_LATE.") overdue FROM new_contacts WHERE $scope AND created_at BETWEEN $start AND NOW()
        GROUP BY assigned_to ORDER BY received DESC, assigned_to")->fetchAll();
}
function crmMonth(string $scope,DateTimeImmutable $month):array {
    $rows=query("SELECT id,category,appointment_at,(".CONTACT_LATE.") late FROM new_contacts
        WHERE $scope AND ".CONTACT_OPEN." AND appointment_at>=? AND appointment_at<? ORDER BY appointment_at,id",
        [$month->format('Y-m-01'),$month->modify('+1 month')->format('Y-m-01')]);
    $days=[];
    foreach($rows as $row)$days[(int)substr($row['appointment_at'],8,2)][]=$row;
    return $days;
}
function crmPhoneTimeline(array $item,string $scope):array {
    if(!preg_match('/^(?:0|\+84)([35789]\d{8})$/D',$item['phone'],$m))return [];
    return query("SELECT n.created_at,n.body,c.category,c.id FROM new_notes n JOIN new_contacts c ON c.id=n.contact_id
        WHERE $scope AND c.phone IN (?,?) AND c.id<>? AND LEFT(n.body,6)<>'@crm1:' ORDER BY n.id DESC LIMIT 10",
        ['0'.$m[1],'+84'.$m[1],$item['id']])->fetchAll();
}
