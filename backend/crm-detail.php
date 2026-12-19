<?php
$retry=$error!=='' && $action==='follow';
$selectedStatus=$retry?post('status'):$item['status'];
$assignee=$item['assigned_to']?($staff[$item['assigned_to']]??crmStaffName($item['assigned_to'])):'Chưa phân công';
?>
<?php if($user['role']==='owner')binButton($item); ?>
<div class="editor crm-detail"><div>
<section class="panel"><small><?=h($item['created_at'])?> · <?=h($assignee)?></small>
<h2><?=h($item['name'])?></h2><?=contactCall($item['phone'])?>
<span class="badge crm-<?=h($crm['priority'])?>"><?=CRM_PRIORITY[$crm['priority']]?></span>
<p class="copy"><?=h($item['message'])?></p>
<?php for($i=1;$i<=($planCount??(!empty($hasPlan)?1:0));$i++): ?><a class="secondary" download href="<?=h(contactLink($item))?>&amp;plan=<?=$i?>">Tải ảnh mặt bằng của khách<?=($planCount??1)>1?" $i":""?></a><?php endfor ?>
<?php if ($item['title']): ?><b>Nội dung quan tâm</b><?=contactPicture($pictures[$item['context_code']]??null)?><?php endif ?>
<?php if ($item['brief']!==''): ?><h3>Nhu cầu khách gửi</h3><p class="copy"><?=h($item['brief'])?></p><?php endif ?></section>
<?php require __DIR__.'/crm-quotes.php'; ?>
<section class="panel related-contacts"><h2>Hồ sơ theo số điện thoại</h2>
<small>Trong phạm vi bạn phụ trách</small>
<dl class="crm-stats">
<div><dt>Yêu cầu</dt><dd><?=$profile['count']?></dd></div>
<div><dt>Đã chốt</dt><dd><?=$profile['won']?></dd></div>
<div><dt>Lần đầu</dt><dd><?=h(substr($profile['first'],0,10))?></dd></div>
<div><dt>Gần nhất</dt><dd><?=h(substr($profile['latest'],0,10))?></dd></div>
</dl>
<?php if ($profile['next']): ?><p>Hẹn tiếp theo · <?=h($profile['next'])?></p><?php endif ?>
<?php if ($related): ?>
<details><summary>Ghi chú gần đây ở yêu cầu khác</summary>
<?php $timeline=crmPhoneTimeline($item,$contactScope);if(!$timeline)emptyBox('Chưa có ghi chú liên quan.');
foreach($timeline as $record): ?>
<a class="entry" href="<?=h(contactLink($record))?>"><span class="copy"><small>#<?=$record['id']?> · <?=h($record['created_at'])?></small><?=h($record['body'])?></span></a>
<?php endforeach ?></details>
<b>Yêu cầu khác cùng số điện thoại</b><?php endif ?>
<?php foreach ($related as $other): ?><a class="entry" href="<?=h(contactLink($other))?>"><span>#<?=$other['id']?> · <?=CATEGORIES[$other['category']]?>
<small><?=h($other['created_at'])?> · <?=h($staff[$other['assigned_to']]??($other['assigned_to']?'Tài khoản đã khóa':'Chưa phân công'))?></small>
<?=contactPicture($pictures[$other['context_code']]??null)?></span><?=badge($other['status'])?></a><?php endforeach ?></section>
<section class="panel crm-log"><h2>Lịch sử chăm sóc</h2>
<?php if (!$notes) emptyBox('Chưa có cập nhật.');
foreach ($notes as $note): $file=crmFileMeta($note['body']); ?>
<article><small><?=h($note['created_at'])?> · <?=h($note['author'])?> #<?=$note['admin_id']?></small>
<?php if (str_starts_with($note['body'],QUOTE_PREFIX)): ?><a href="#quotes">Đã lập báo giá #<?=$note['id']?></a>
<?php elseif ($file): ?>
<a class="secondary" download href="<?=h(contactLink($item))?>&amp;document=<?=(int)$note['id']?>">Tải tài liệu <?=strtoupper($file[2])?> · <?=ceil($file[3]/1024)?> KB</a>
<?php else: ?><p class="copy"><?=h($note['body'])?></p><?php endif ?></article><?php endforeach ?></section></div>
<form method="post" class="panel" id="crm-follow" enctype="multipart/form-data"><?=csrf()?>
<input type="hidden" name="previous" value="<?=formValue('previous',contactStamp($item))?>">
<input type="hidden" name="crm_version" value="<?=formValue('crm_version',$crm['version'])?>">
<h2>Chăm sóc khách hàng</h2>
<label>Trạng thái<select name="status"><?php options(STATUS+array_intersect_key(LEGACY_STATUS,[$item['status']=>true]),$selectedStatus); ?></select></label>
<div data-loss>
<label>Lý do không chốt<select name="loss_reason"><?php options([''=>'Chọn lý do']+CRM_LOSS,$retry?post('loss_reason'):$crm['reason']); ?></select></label>
<label>Chi tiết lý do<textarea rows="2" maxlength="500" name="loss_detail"><?=formValue('loss_detail',$crm['detail'])?></textarea></label>
</div>
<label>Mức ưu tiên<select name="priority"><?php options(CRM_PRIORITY,$retry?post('priority'):$crm['priority']); ?></select></label>
<?php if ($salesOnly): ?><input type="hidden" name="assigned_to" value="<?=(int)$user['id']?>">
<?php else: ?><label>Người phụ trách<select name="assigned_to"><?php options([''=>'Chưa phân công']+$staff,$retry?post('assigned_to'):$item['assigned_to']); ?></select></label><?php endif ?>
<label>Lịch hẹn đã xác nhận<input type="datetime-local" name="appointment_at" value="<?=formValue('appointment_at',str_replace(' ','T',substr($item['appointment_at']??'',0,16)))?>"></label>
<label>Ghi chú chăm sóc<textarea rows="5" name="note" maxlength="3000"><?=formValue('note')?></textarea></label>
<label>Tài liệu nội bộ<input type="file" name="document" accept=".txt,.jpg,.jpeg,.png,.webp">
<small>TXT UTF-8, JPG, PNG hoặc WebP · tối đa 4 MB. Ảnh được chuyển sang WebP.</small></label>
<?php if (!empty($conflict)): ?><p>Sao chép nội dung cần giữ trước khi mở phiên bản mới.</p><a class="secondary" href="<?=h(contactLink($item))?>">Mở phiên bản mới</a>
<?php else: ?><button name="action" value="follow">Lưu cập nhật</button><?php endif ?>
</form></div>
