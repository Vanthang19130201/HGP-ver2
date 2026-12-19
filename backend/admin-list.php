<?php
$columns=match($page){
    'content'=>['Tiêu đề','Tình trạng','Thứ tự','Thao tác'],
    'contacts'=>['Khách hàng','Trạng thái','Phụ trách','Lịch hẹn xác nhận'],
    'accounts'=>['Tài khoản','Vai trò','Trạng thái'],
    'activity'=>['Thời gian','Tài khoản','Thao tác','Đối tượng']
};
if (!$rows) {emptyBox('Chưa có dữ liệu phù hợp.');return;}
?>
<div class="panel table"><table><thead><tr>
<?php foreach ($columns as $label): ?><th><?=$label?></th><?php endforeach ?>
</tr></thead><tbody>
<?php foreach (array_slice($rows,0,20) as $r): ?><tr>
<?php if ($page==='content'): ?>
<td><a href="<?=h(editLink($r))?>"><?=h($r['title'])?></a><small><?=h($r['code'])?> · Bản <?=$r['revision']?></small></td>
<td><?=badge($r['status'])?></td><td data-label="Thứ tự"><?=$r['sort_order']?></td>
<td><?php rowActions($r); if (isset(PREFIXES[$r['kind']]) && $r['status']!=='trash'): ?>
<form class="quick" method="post" action="<?=h(editLink($r))?>"><?=csrf()?>
<input type="hidden" name="revision" value="<?=(int)$r['revision']?>">
<input type="hidden" name="action" value="edit">
<button class="link" name="duplicate" value="1">Nhân bản thành nháp</button>
</form><?php endif ?></td>
<?php elseif ($page==='contacts'): ?>
<td class="customer"><a href="<?=h(contactLink($r))?>">#<?=$r['id']?> · <?=h($r['name'])?>
<small><?=CATEGORIES[$r['category']]?> · <?=h($r['created_at'])?></small>
<?=contactPicture($pictures[$r['context_code']]??null)?>
<?php if ($r['requests']>1): ?><small><?=$r['requests']?> yêu cầu cùng số trong kết quả ↗</small><?php endif ?></a>
<?=contactCall($r['phone'])?></td>
<td><?=badge($r['status'])?></td><td data-label="Phụ trách"><?=h($staff[$r['assigned_to']]??($r['assigned_to']?'Đã khóa':'Chưa phân công'))?></td>
<td data-label="Lịch hẹn"><?=h($r['appointment_at']??'Chưa hẹn')?><?php if ($r['overdue']): ?> <span class="badge overdue">Quá hạn</span><?php endif ?></td>
<?php elseif ($page==='accounts'): ?>
<td><a href="/admin/?page=accounts&amp;id=<?=$r['id']?>"><?=h($r['display_name']?:$r['username'])?></a><small><?=h($r['username'])?></small></td>
<td><?=ROLES[$r['role']]?></td><td><?=$r['enabled']?'Hoạt động':'Đã khóa'?></td>
<?php else: ?>
<td><?=h($r['created_at'])?></td><td data-label="Tài khoản">#<?=$r['admin_id']?></td>
<td><?=h(ACTIONS[$r['action']]??'Khác')?></td><td data-label="Đối tượng"><?=h($r['target'])?></td>
<?php endif ?></tr><?php endforeach ?>
</tbody></table></div>
