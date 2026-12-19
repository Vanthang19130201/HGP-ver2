<?php
declare(strict_types=1);

// Keep ordinary nested form posts compatible with the editor contract. Large
// submissions use one JSON field so PHP's max_input_vars never truncates a block.
function adminHomeInput():array {
    $data=$_POST;
    if (isset($data['home_payload'])) {
        $data=json_decode(post('home_payload'),true,10);
        ensureAdmin(is_array($data),'Không đọc được dữ liệu trang chủ.');
    }
    foreach (['order','enabled','fields'] as $key) ensureAdmin(is_array($data[$key]??null),'Thiếu dữ liệu trang chủ.');
    foreach (['order','enabled'] as $key) {
        ensureAdmin(array_is_list($data[$key]) && count($data[$key])===count(array_filter($data[$key],'is_string')));
    }
    foreach ($data['fields'] as $values) ensureAdmin(is_array($values) && count($values)===count(array_filter($values,'is_string')));
    return [$data['order'],$data['enabled'],$data['fields']];
}
function adminHomeSave(string $action):array {
    require_once __DIR__.'/home.php';
    $revision=adminNumber('revision');
    if ($action==='home_publish') ensureAdmin(post('confirmed')==='yes','Cần xác nhận trước khi xuất bản.');
    [$order,$enabled,$fields]=in_array($action,['home_draft','home_publish'],true)?adminHomeInput():[[],[],[]];
    $restore=$action==='home_restore' && post('restore_version')!==''?adminNumber('restore_version'):null;
    homeSave($action,$revision,$order,$enabled,$fields,$restore);
    return ['homepage','/admin/?page=homepage'];
}
function adminHomeRefill(array &$editor):void {
    try {[$order,$enabled,$values]=adminHomeInput();} catch (DomainException) {return;}
    $old=$editor['sections'];
    if (reset($order)!=='hero' || array_diff(array_keys($old),$order) || array_diff($order,array_keys($old))) return;
    $editor['sections']=[];
    foreach ($order as $id) {
        $block=$old[$id];
        $block['enabled']=$id==='hero'||in_array($id,$enabled,true);
        foreach ($block['fields'] as $key=>&$field) $field['value']=$values[$id][$key]??$field['value'];
        unset($field);
        $editor['sections'][$id]=$block;
    }
}
function csvSafe(string $text):string {
    // Spreadsheet applications may trim control characters before evaluating formulas.
    return preg_match('/^(?:[\t\r\n]|[\p{Z}\p{C}\s]*[=+\-@＝＋－＠])/u',$text)?"'".$text:$text;
}
function adminContactsCsv(array $where,array $args,string $category,array $staff):never {
    $sql='SELECT id,category,created_at,name,phone,message,brief,context_code,status,assigned_to,appointment_at FROM new_contacts WHERE '.implode(' AND ',$where).' ORDER BY id DESC';
    $rows=query($sql,$args);
    logAction('export',$category);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="hgp-'.$category.'-'.date('Ymd').'.csv"');
    header('Cache-Control: private, no-store');
    $out=fopen('php://output','wb');
    fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,['Mã','Loại','Ngày nhận','Họ tên','Điện thoại','Nội dung','Nhu cầu','Mã quan tâm','Trạng thái','Phụ trách','Lịch hẹn xác nhận'],',','"','',"\r\n");
    foreach ($rows as $row) {
        $row['category']=CATEGORIES[$row['category']];
        $row['status']=STATUS[$row['status']]??LEGACY_STATUS[$row['status']]??$row['status'];
        $row['assigned_to']=$staff[$row['assigned_to']]??'';
        $row['phone']="'".$row['phone'];
        fputcsv($out,array_map(fn($v)=>csvSafe((string)$v),$row),',','"','',"\r\n");
    }
    fclose($out);
    exit;
}
