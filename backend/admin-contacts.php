<?php
declare(strict_types=1);
require_once __DIR__.'/crm-records.php';
require_once __DIR__.'/contact-bin.php';
require_once __DIR__.'/crm-documents.php';
require_once __DIR__.'/crm-business.php';

const CONTACT_TABS=['all'=>'Tất cả','consult'=>'Tư vấn','estimate'=>'Dự toán','appointments'=>'Lịch hẹn','care'=>'Cần chăm sóc'];
const CONTACT_OPEN="status IN ('new','contacted','working','quoted')";
const CONTACT_LATE=CONTACT_OPEN.' AND appointment_at < NOW()';
// Match the two formats accepted by the consultation endpoint. Never merge empty numbers.
const CONTACT_PHONE="CASE WHEN phone REGEXP '^([+]84|0)[35789][0-9]{8}$' THEN CONCAT('0',RIGHT(phone,9)) ELSE CONCAT('#',id) END";

function contactOverview(string $scope):array {
    $open=CONTACT_OPEN;
    $late=CONTACT_LATE;
    $summary=query("SELECT COUNT(*) total, COUNT(CASE WHEN status='won' THEN 1 END) won,
        COUNT(CASE WHEN DATE(created_at)=CURRENT_DATE THEN 1 END) received_today,
        COUNT(CASE WHEN $open AND DATE(appointment_at)=CURRENT_DATE THEN 1 END) scheduled_today,
        COUNT(CASE WHEN status='working' THEN 1 END) consulting,
        COUNT(CASE WHEN $late THEN 1 END) overdue,
        COUNT(CASE WHEN $open AND appointment_at IS NULL THEN 1 END) unscheduled
        FROM new_contacts WHERE $scope")->fetch();
    $summary['rate']=$summary['total']?number_format(100*$summary['won']/$summary['total'],1,',','').' %':'—';
    $summary['samples']=query("SELECT t.code,t.title,COUNT(*) hits FROM new_contacts c
        JOIN new_content t ON t.code=c.context_code AND t.kind='product'
        WHERE $scope GROUP BY t.code,t.title ORDER BY hits DESC,t.code LIMIT 3")->fetchAll();
    return $summary;
}
function contactWhere(string $scope,string $tab,string $like):array {
    $where=[$scope];
    $args=[];
    if (isset(CATEGORIES[$tab])) {
        $where[]='category=?';
        $args[]=$tab;
    } elseif ($tab==='appointments') $where[]='appointment_at IS NOT NULL';
    elseif ($tab==='care') $where[]=CONTACT_OPEN.' AND (appointment_at IS NULL OR appointment_at<NOW())';
    if ($like!=='%%') {
        $where[]="CONCAT_WS(' ',name,phone,message,brief,id,context_code,".CONTACT_PHONE.") LIKE ? ESCAPE '!'";
        $args[]=$like;
    }
    if (isset(STATUS[post('status')])) {$where[]='status=?';$args[]=post('status');}
    $from=crmDate('date_from');
    $to=crmDate('date_to');
    ensureAdmin(!$from || !$to || $from<=$to,'Ngày bắt đầu phải trước hoặc trùng ngày kết thúc.');
    $column=post('date_field')==='appointment'?'appointment_at':'created_at';
    if ($from!=='') {$where[]="$column>=?";$args[]=$from.' 00:00:00';}
    if ($to!=='') {$where[]="$column<=?";$args[]=$to.' 23:59:59';}
    if (isset(CRM_PRIORITY[post('priority')])) {$where[]=crmPrioritySql().'=?';$args[]=post('priority');}
    if (isset(CRM_LOSS[post('loss_reason')])) {
        $where[]="status='lost' AND JSON_UNQUOTE(JSON_EXTRACT(".CRM_META_SQL.",'$.reason'))=?";
        $args[]=post('loss_reason');
    }
    if (ctype_digit(post('assigned'))) {$where[]='COALESCE(assigned_to,0)=?';$args[]=post('assigned');}
    $where[]=match(post('schedule')){
        'today'=>'DATE(appointment_at)=CURRENT_DATE','next'=>'appointment_at>=NOW()',
        'past'=>'appointment_at<NOW()','late'=>CONTACT_LATE,'none'=>'appointment_at IS NULL',default=>'1'
    };
    return [$where,$args];
}
function contactRows(array $where,array $args,string $tab,bool $group,int $offset):array {
    $order=match($tab){
        'appointments'=>'overdue DESC, (appointment_at>=NOW()) DESC, appointment_at ASC, id DESC',
        'care'=>'overdue DESC, appointment_at ASC, id ASC',default=>'id DESC'
    };
    $sql='SELECT id,category,created_at,name,phone,context_code,status,assigned_to,appointment_at,
        ('.CONTACT_LATE.') AS overdue,'.CONTACT_PHONE.' AS phone_key FROM new_contacts WHERE '.implode(' AND ',$where);
    // Partition only the filtered, authorized rows, before applying pagination.
    $rank=$group?",ROW_NUMBER() OVER (PARTITION BY phone_key ORDER BY $order) AS position_in_group":'';
    $sql="SELECT * FROM (SELECT scoped.*,COUNT(*) OVER (PARTITION BY phone_key) AS requests $rank
        FROM ($sql) scoped) ranked ".($group?'WHERE position_in_group=1 ':'')."ORDER BY $order LIMIT 21 OFFSET $offset";
    return query($sql,$args)->fetchAll();
}
function contactRelated(array $item,string $scope):array {
    if (!preg_match('/^(?:0|\+84)([35789]\d{8})$/D',$item['phone'],$m)) return [];
    return query("SELECT id,category,created_at,status,appointment_at,assigned_to,context_code FROM new_contacts
        WHERE $scope AND phone IN (?,?) AND id<>? ORDER BY id DESC",['0'.$m[1],'+84'.$m[1],$item['id']])->fetchAll();
}
function contactPictures(array $codes):array {
    $codes=array_values(array_unique(array_filter($codes)));
    if (!$codes) return [];
    $params=implode(',',array_fill(0,count($codes),'?'));
    $records=query("SELECT t.code,t.title,t.metadata,m.filename FROM new_content t
        LEFT JOIN new_media m ON m.id=t.cover_id AND m.hidden=0 AND m.mime LIKE 'image/%'
        WHERE t.code IN ($params)",$codes);
    $pictures=[];
    foreach ($records as $row) {
        $meta=json_decode($row['metadata'],true);
        $file=$row['filename'];
        $photo=$meta['original_cover']??$meta['photos'][0]??'';
        $url='';
        if ($file) $url='/media/'.rawurlencode($file);
        elseif (preg_match('/^[a-zA-Z0-9_-]+$/D',$photo) && is_file(SITE.'/assets/images/design21/'.$photo.'.webp')) {
            $url='/assets/images/design21/'.$photo.'.webp';
        } elseif (!empty($meta['gallery'])) {
            $ids=array_map('intval',$meta['gallery']);
            $marks=implode(',',array_fill(0,count($ids),'?'));
            $file=query("SELECT filename FROM new_media WHERE hidden=0 AND mime LIKE 'image/%' AND id IN ($marks) ORDER BY FIELD(id,$marks) LIMIT 1",[...$ids,...$ids])->fetchColumn();
            if ($file) $url='/media/'.rawurlencode($file);
        }
        $pictures[$row['code']]=['title'=>$row['title'],'url'=>$url];
    }
    return $pictures;
}
function contactCall(string $phone):string {
    if (!preg_match('/^(0|\+84)[35789]\d{8}$/D',$phone)) return h($phone);
    return '<a class="call" href="tel:'.h($phone).'" aria-label="Gọi '.h($phone).'">'.icon('phone').h($phone).'</a>';
}
function contactPicture(?array $pic):string {
    if (!$pic) return '';
    $image=$pic['url']?'<img loading="lazy" src="'.h($pic['url']).'" alt="">':'';
    return '<span class="interest">'.$image.'<span>'.h($pic['title']).'</span></span>';
}
