<?php if($page==='home'):
$period=adminParam('period','month');
$performance=crmPerformance($reportScope??$contactScope,$period);
?>
<section class="panel crm-business" id="performance">
<h2>Hiệu quả chăm sóc</h2>
<nav aria-label="Kỳ báo cáo"><?php foreach(['day'=>'Hôm nay','week'=>'Tuần này','month'=>'Tháng này'] as $key=>$caption): ?>
<a href="/admin/?page=home&amp;period=<?=$key?>#performance" <?=$key===$period?'aria-current="page"':''?>><?=$caption?></a>
<?php endforeach ?></nav>
<small>Theo ngày nhận yêu cầu, người phụ trách và trạng thái hiện tại. Tuần bắt đầu từ thứ Hai.</small>
<?php if(!$performance):emptyBox('Chưa có yêu cầu trong kỳ.');
else: ?>
<div class="crm-totals"><?php foreach(['received'=>'Đã nhận','won'=>'Đã chốt','lost'=>'Không chốt','overdue'=>'Quá hẹn'] as $key=>$caption): ?>
<span><?=$caption?> <b><?=array_sum(array_column($performance,$key))?></b></span>
<?php endforeach ?></div>
<?php foreach($performance as $row): ?>
<div class="crm-result"><strong><?=h($staff[$row['assigned_to']]??crmStaffName($row['assigned_to']))?></strong>
<span><?=$row['received']?> nhận · <?=$row['won']?> chốt · <?=$row['lost']?> không chốt · <?=$row['overdue']?> quá hẹn</span></div>
<?php endforeach;endif ?>
</section>
<?php else:
$selected=adminParam('month',date('Y-m'));
$month=DateTimeImmutable::createFromFormat('!Y-m-d',$selected.'-01');
if(!$month||$month->format('Y-m')!==$selected||$selected<'1001-01'||$selected>'9998-12')$month=new DateTimeImmutable('first day of this month');
$days=crmMonth($contactScope,$month);
$link='/admin/?page=contacts&amp;category=appointments';
?>
<section id="calendar" class="panel crm-business">
<h2>Lịch chăm sóc · <?=$month->format('m/Y')?></h2>
<nav aria-label="Chọn tháng">
<a href="<?=$link?>&amp;month=<?=$month->modify('-1 month')->format('Y-m')?>#calendar">← Tháng trước</a>
<a href="<?=$link?>#calendar">Hôm nay</a>
<a href="<?=$link?>&amp;month=<?=$month->modify('+1 month')->format('Y-m')?>#calendar">Tháng sau →</a></nav>
<small>Lịch đã xác nhận của các yêu cầu đang mở. Chọn ngày có lịch để xem giờ hẹn. Bộ lọc áp dụng cho danh sách bên dưới.</small>
<div class="crm-grid">
<?php foreach(['T2','T3','T4','T5','T6','T7','CN'] as $label): ?><b><?=$label?></b><?php endforeach ?>
<?php for($i=1;$i<(int)$month->format('N');$i++): ?><span></span><?php endfor ?>
<?php for($i=1;$i<=(int)$month->format('t');$i++):
$date=$month->format('Y-m-').sprintf('%02d',$i);
$today=$date===date('Y-m-d')?'aria-current="date"':'';
if(empty($days[$i])): ?><span <?=$today?>><?=$i?></span><?php else: ?>
<a href="#date-<?=$i?>" <?=$today?> aria-label="Ngày <?=$i?> có <?=count($days[$i])?> lịch"><?=$i?><b><?=count($days[$i])?></b></a>
<?php endif;endfor ?>
</div>
<?php if(!$days)emptyBox('Tháng này chưa có lịch đang mở.');
foreach($days as $i=>$events): ?>
<h3 id="date-<?=$i?>" tabindex="-1">Ngày <?=$i?>/<?=$month->format('m')?></h3>
<?php foreach($events as $event): ?><a class="entry" href="<?=h(contactLink($event))?>"><span><?=substr($event['appointment_at'],11,5)?> · <?=CATEGORIES[$event['category']]?> #<?=$event['id']?></span><b><?=$event['late']?'Quá hẹn':'Xem →'?></b></a>
<?php endforeach;endforeach ?>
</section>
<?php endif ?>
