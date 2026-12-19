<?php
declare(strict_types=1);

// A separate marker keeps the original workflow status, documents and quotes intact.
const BIN_STAGES=['working','quoted','won','lost','done','closed'];
function contactVisibility(bool $bin=false):string {
    return 'request_key '.($bin?'IN':'NOT IN')." (SELECT BINARY setting_value FROM new_settings WHERE setting_key LIKE 'ops:bin:%' AND setting_value<>'')";
}
function moveContact(int $actor,bool $restore):array {
    ensureAdmin(query("SELECT role FROM new_admins WHERE id=? AND enabled=1",[$actor])->fetchColumn()==='owner','Chỉ chủ quản được di chuyển yêu cầu.');
    $id=adminNumber('contact_id',1);
    $row=query('SELECT * FROM new_contacts WHERE id=? FOR UPDATE',[$id])->fetch();
    ensureAdmin($row && hash_equals(contactStamp($row),post('previous')),'Yêu cầu đã thay đổi. Vui lòng tải lại.');
    $key='ops:bin:'.$id;
    $marker=query('SELECT setting_value FROM new_settings WHERE setting_key=? FOR UPDATE',[$key])->fetchColumn();
    ensureAdmin(($marker===$row['request_key'])===$restore,'Yêu cầu đã được di chuyển.');
    ensureAdmin($restore || in_array($row['status'],BIN_STAGES,true),'Chỉ chuyển yêu cầu đã tư vấn hoặc đã kết thúc.');
    query('INSERT INTO new_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[$key,$restore?'':$row['request_key']]);
    return ['contact:'.$id,'/admin/?page=contacts'.($restore?'':'&bin=1')];
}
function binButton(array $row,bool $restore=false):void {
    if(!$restore&&!in_array($row['status'],BIN_STAGES,true))return;
    $label=$restore?'Khôi phục':'Chuyển vào thùng rác';
    $action=$restore?'restore_contact':'bin_contact';
    echo '<form class="contact-move" method="post" action="/admin/?page=contacts'.($restore?'&amp;bin=1':'').'">'.csrf().
        '<input type="hidden" name="contact_id" value="'.(int)$row['id'].'"><input type="hidden" name="previous" value="'.contactStamp($row).'">'.
        '<button type="submit" class="link" name="action" value="'.$action.'" aria-label="'.$label.' yêu cầu #'.(int)$row['id'].'" title="'.$label.'">'.icon($restore?'restore':'bin').'<span>'.$label.'</span></button></form>';
}
