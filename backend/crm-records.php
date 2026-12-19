<?php
declare(strict_types=1);

const CRM_PRIORITY=['normal'=>'Bình thường','high'=>'Cao','urgent'=>'Khẩn'];
const CRM_LOSS=['budget'=>'Ngân sách','timing'=>'Chưa đúng thời điểm','alternative'=>'Chọn đơn vị khác',
    'unreachable'=>'Không liên hệ được','cancelled'=>'Không còn nhu cầu','other'=>'Khác'];
// Reserved note records are written only by the CRM. Plain notes cannot impersonate them.
const CRM_PREFIX='@crm1:';
const CRM_META_SQL="(SELECT SUBSTRING(n.body,13) FROM new_notes n WHERE n.contact_id=new_contacts.id AND LEFT(n.body,12)='@crm1:state:' ORDER BY n.id DESC LIMIT 1)";

function crmNote(int $id,int $actor,string $body):void {
    query('INSERT INTO new_notes(contact_id,admin_id,body) VALUES(?,?,?)',[$id,$actor,$body]);
}
function crmState(int $id,bool $lock=false):array {
    $row=query("SELECT id,body FROM new_notes WHERE contact_id=? AND LEFT(body,12)='@crm1:state:' ORDER BY id DESC LIMIT 1".($lock?' FOR UPDATE':''),[$id])->fetch();
    $data=$row?json_decode(substr($row['body'],12),true):[];
    return ['version'=>(int)($row['id']??0),'priority'=>$data['priority']??'normal','reason'=>$data['reason']??'','detail'=>$data['detail']??''];
}
function crmStaffName(?int $id):string {
    if (!$id) return 'Chưa phân công';
    return (query("SELECT COALESCE(NULLIF(display_name,''),username) FROM new_admins WHERE id=?",[$id])->fetchColumn()?:'Tài khoản').' #'.$id;
}
function crmChanges(array $old,string $status,?int $assigned,?string $date):array {
    $state=crmState((int)$old['id'],true);
    if (isset($_POST['crm_version'])) {
        ensureAdmin(post('crm_version')===(string)$state['version'],'Hồ sơ đã thay đổi. Hãy tải lại trước khi lưu.');
    }
    $priority=isset($_POST['priority'])?listed('priority',CRM_PRIORITY):$state['priority'];
    $reason=$detail='';
    if ($status==='lost') {
        $reason=isset($_POST['loss_reason'])?post('loss_reason'):$state['reason'];
        $detail=isset($_POST['loss_detail'])?adminText('loss_detail',500):$state['detail'];
        // Older clients can still update a status without posting the new form controls.
        if (isset($_POST['crm_version']) || isset($_POST['loss_reason'])) {
            ensureAdmin(isset(CRM_LOSS[$reason]),'Chọn lý do không chốt.');
            ensureAdmin($reason!=='other' || $detail!=='','Vui lòng mô tả lý do khác.');
        }
    }
    $events=[];
    if ((int)$old['assigned_to']!==(int)$assigned) {
        $events[]='Phân công · '.crmStaffName((int)$old['assigned_to']).' → '.crmStaffName($assigned);
    }
    if ($old['appointment_at']!==$date) {
        $events[]='Đổi lịch hẹn · '.($old['appointment_at']??'Chưa hẹn').' → '.($date??'Hủy hẹn');
    }
    if ($priority!==$state['priority']) $events[]='Ưu tiên · '.CRM_PRIORITY[$state['priority']].' → '.CRM_PRIORITY[$priority];
    if ($reason!==$state['reason'] || $detail!==$state['detail']) {
        $events[]=$reason?'Lý do không chốt · '.CRM_LOSS[$reason].($detail!==''?' · '.$detail:''):'Đã bỏ lý do không chốt';
    }
    if ($priority!==$state['priority'] || $reason!==$state['reason'] || $detail!==$state['detail']) {
        $events[]=CRM_PREFIX.'state:'.json_encode(compact('priority','reason','detail'),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    }
    return $events;
}
function crmHistory(int $id):array {
    return query("SELECT n.id,n.body,n.created_at,n.admin_id,COALESCE(NULLIF(a.display_name,''),a.username) AS author
        FROM new_notes n JOIN new_admins a ON a.id=n.admin_id WHERE n.contact_id=?
        AND LEFT(n.body,12)<>'@crm1:state:' AND LEFT(n.body,11)<>'@crm1:data:' ORDER BY n.id DESC",[$id])->fetchAll();
}
function crmPrioritySql():string {
    return "COALESCE(JSON_UNQUOTE(JSON_EXTRACT(".CRM_META_SQL.",'$.priority')),'normal')";
}
function crmDate(string $key):string {
    $v=post($key);
    if ($v==='') return '';
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$v);
    ensureAdmin($date && $date->format('Y-m-d')===$v && $v>='1000-01-01' && $v<='9999-12-31','Ngày lọc không hợp lệ.');
    return $v;
}
function crmPulse(string $scope,int $newCount,string $ids):array {
    $counts=query("SELECT COUNT(CASE WHEN appointment_at<NOW() THEN 1 END) late,
        COUNT(CASE WHEN appointment_at BETWEEN NOW() AND DATE_ADD(NOW(),INTERVAL 30 MINUTE) THEN 1 END) upcoming,
        MIN(CASE WHEN appointment_at>=NOW() THEN DATE_FORMAT(appointment_at,'%H:%i') END) next_time
        FROM new_contacts WHERE $scope AND ".CONTACT_OPEN." AND appointment_at<=DATE_ADD(NOW(),INTERVAL 30 MINUTE)")->fetch();
    $priority=[];
    $ids=array_slice(array_filter(explode(',',$ids),'ctype_digit'),0,20);
    if ($ids) {
        $in=implode(',',array_fill(0,count($ids),'?'));
        $priority=query('SELECT id,'.crmPrioritySql()." FROM new_contacts WHERE $scope AND id IN ($in)",array_values($ids))->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return ['fresh'=>$newCount,'priority'=>$priority]+$counts;
}

function crmProfile(array $requests):array {
    $dates=array_column($requests,'created_at');
    $statuses=array_count_values(array_column($requests,'status'));
    $appointments=[];
    foreach ($requests as $row) {
        if (in_array($row['status'],['new','contacted','working','quoted'],true) && $row['appointment_at'] && $row['appointment_at']>=date('Y-m-d H:i:s')) {
            $appointments[]=$row['appointment_at'];
        }
    }
    return ['count'=>count($requests),'won'=>$statuses['won']??0,'first'=>min($dates),'latest'=>max($dates),
        'next'=>$appointments?min($appointments):null];
}
