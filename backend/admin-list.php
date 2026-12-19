<?php
$columns=match($page){
    'content'=>['Tiêu đề','Tình trạng','Thứ tự','Thao tác'],
    'contacts'=>['Khách hàng','Trạng thái','Nhu cầu','Phụ trách','Lịch hẹn',''],
    'accounts'=>['Tài khoản','Vai trò','Trạng thái'],
    'activity'=>['Thời gian','Tài khoản','Thao tác','Đối tượng']
};
if (!$rows) {emptyBox($bin && $action!=='search'?'Thùng rác đang trống.':'Chưa có dữ liệu phù hợp.');return;}
?>
<div class="panel table"><table><thead><tr>
<?php foreach ($columns as $label): ?><th><?=$label?></th><?php endforeach ?>
</tr></thead><tbody>
<?php foreach (array_slice($rows,0,20) as $r): ?><tr>
<?php if ($page==='content'): ?>
<td><a class="content-name" href="<?=h(editLink($r))?>">
<?php if(!empty($covers[$r['code']]['url'])): ?><img src="<?=h($covers[$r['code']]['url'])?>" loading="lazy" alt=""><?php endif ?>
<span><?=h($r['title'])?><small><?=ADMIN_KINDS[$r['kind']]?> · Bản <?=$r['revision']?></small></span></a></td>
<td><?=badge($r['status'])?></td><td data-label="Thứ tự"><?=$r['sort_order']?></td>
<td><?php if(isset(PREFIXES[$r['kind']])): ?><details class="row-tools"><summary>Thao tác <span aria-hidden="true">⌄</span></summary><div><?php rowActions($r); if (isset(PREFIXES[$r['kind']]) && $r['status']!=='trash'): ?>
<form class="quick" method="post" action="<?=h(editLink($r))?>"><?=csrf()?>
<input type="hidden" name="revision" value="<?=(int)$r['revision']?>">
<input type="hidden" name="action" value="edit">
<button class="link" name="duplicate" value="1">Nhân bản thành nháp</button>
</form><?php endif ?></div></details><?php endif ?></td>
<?php elseif ($page==='contacts'): ?>
<?php
$initials=preg_split('/\s+/u',trim($r['name']));
$letters=count($initials)>1?mb_substr($initials[0],0,1):'';
$letters.=mb_substr(end($initials),0,1);
$photo=$pictures[$r['context_code']]??null;
?>
<td class="customer"><?php if($bin): ?><strong class="client"><?php else: ?><a class="client" href="<?=h(contactLink($r))?>"><?php endif ?>
<i class="monogram" aria-hidden="true"><?=h(mb_strtoupper($letters))?></i>
<span><?=h($r['name'])?><small>#<?=$r['id']?> · <?=date('d/m/Y',strtotime($r['created_at']))?></small>
<?php if(!$bin&&$r['requests']>1): ?><small><?=$r['requests']?> yêu cầu cùng số trong kết quả ↗</small><?php endif ?></span>
<?php if ($bin): ?></strong><?php else: ?></a>
<span class="client-phone"><?=contactCall($r['phone'])?></span><?php endif ?></td>
<td class="stage-cell"><?=badge($r['status'])?></td>
<td class="request-info"><?=CATEGORIES[$r['category']]?><?=contactPicture($photo)?></td>
<td data-label="Phụ trách"><?=h($staff[$r['assigned_to']]??($r['assigned_to']?'Đã khóa':'Chưa phân công'))?></td>
<td data-label="Lịch hẹn"><?php if($r['appointment_at']): ?><?=date('d/m/Y',strtotime($r['appointment_at']))?><small><?=date('H:i',strtotime($r['appointment_at']))?></small><?php else: ?><span class="unscheduled">Chưa hẹn</span><?php endif ?>
<?php if ($r['overdue']): ?> <span class="badge overdue">Quá hạn</span><?php endif ?></td>
<td class="request-tools"><?php if($user['role']==='owner')binButton($r,$bin); ?>
<?php if(!$bin): ?><a class="open-record" href="<?=h(contactLink($r))?>" aria-label="Xem yêu cầu #<?=$r['id']?>"><?=icon('arrow')?></a><?php endif ?></td>
<?php elseif ($page==='accounts'): ?>
<td><a class="client" href="/admin/?page=accounts&amp;id=<?=$r['id']?>"><i class="monogram"><?=h(mb_strtoupper(mb_substr($r['display_name']?:$r['username'],0,1)))?></i><span><?=h($r['display_name']?:$r['username'])?><small><?=h($r['username'])?></small></span></a></td>
<td><?=ROLES[$r['role']]?></td><td><span class="badge <?=$r['enabled']?'won':'lost'?>"><?=$r['enabled']?'Hoạt động':'Đã khóa'?></span></td>
<?php else: ?>
<td class="log-time"><?=icon('activity')?> <?=date('H:i · d/m/Y',strtotime($r['created_at']))?></td><td data-label="Tài khoản">#<?=$r['admin_id']?></td>
<td><?=h(ACTIONS[$r['action']]??'Khác')?></td><td data-label="Đối tượng"><?=h($r['target'])?></td>
<?php endif ?></tr><?php endforeach ?>
</tbody></table></div>
