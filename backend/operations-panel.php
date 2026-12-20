<?php
if(($user['role']??'')!=='owner')return;
$ops=query("SELECT setting_key,setting_value FROM new_settings WHERE setting_key IN ('ops:recipient','ops:pending','ops:review','ops:mail','ops:backup')")->fetchAll(PDO::FETCH_KEY_PAIR);
$hosted=defined('HGP_HOSTED');
$report=$hosted?($ops['ops:backup']??'Chưa ghi nhận'): (is_file(ROOT_DIR.'/backups/daily/'.date('Ymd').'/complete.txt')?'Đã sao lưu hôm nay':'Chưa có bản sao tự động hôm nay');
?>
<section class="panel">
<h2>Vận hành website</h2>
<p><?=h($hosted?HGP_DOMAIN:'Bản kiểm tra trên máy · không gửi email')?></p>
<label>Email nhận thông báo<input type="email" name="notice_recipient" maxlength="200" autocomplete="off" value="<?=formValue('notice_recipient',$ops['ops:recipient']??'')?>"></label>
<small>Để trống để dùng địa chỉ trong cấu hình máy chủ. Email chỉ thông báo số yêu cầu mới.</small>
<?php if($hosted):
require_once __DIR__.'/notifications.php';
try{$configured=noticeEnabled();}catch(RuntimeException){$configured=false;}
?>
<p>Thông báo qua email · <?=!$configured?'Thiếu hoặc sai địa chỉ gửi / nhận':(empty($ops['ops:mail'])?'Đã cấu hình địa chỉ, chưa ghi nhận lần chạy':'Đã cấu hình địa chỉ')?></p>
<?php endif ?>
<p>Chờ gửi · <?=(int)($ops['ops:pending']??0)?> yêu cầu</p>
<p>Kiểm tra thư · <?=h($ops['ops:mail']??'Chưa chạy')?></p>
<p>Sao lưu · <?=h($report)?></p>
<?php if($hosted && (str_starts_with($ops['ops:mail']??'','error')||((int)($ops['ops:pending']??0)>0 && strtotime(substr($ops['ops:mail']??'',3))<time()-900)||str_starts_with($report,'error')||!str_contains($report,date('Y-m-d')))): ?>
<p role="alert">Kiểm tra lịch sao lưu, gửi thư và dung lượng máy chủ.</p>
<?php endif ?>
<h3>Rà soát dữ liệu khách hàng</h3>
<?php $months=(int)($ops['ops:review']??0); ?>
<label>Số tháng sau lần chăm sóc cuối<input name="review_months" type="number" min="1" max="120" value="<?=$months?:''?>" placeholder="Chưa đặt lịch"></label>
<small>Chỉ nhắc rà soát hồ sơ đã kết thúc. Không tự xóa dữ liệu. Để trống để tắt.</small>
<?php if($months>0):
$review=query("SELECT c.id,c.category FROM new_contacts c WHERE c.status IN ('won','lost') AND
    GREATEST(c.created_at,COALESCE((SELECT MAX(n.created_at) FROM new_notes n WHERE n.contact_id=c.id),c.created_at)) < DATE_SUB(NOW(), INTERVAL ? MONTH) ORDER BY c.id",[$months])->fetchAll(); ?>
<p><?=count($review)?> hồ sơ đến hạn rà soát</p>
<?php foreach(array_slice($review,0,20) as $case): ?>
<a href="/admin/?page=contacts&amp;category=<?=h($case['category'])?>&amp;id=<?=(int)$case['id']?>">Hồ sơ #<?=(int)$case['id']?></a>
<?php endforeach;endif ?>
<h3>30 ngày gần nhất</h3>
<?php
$since=date('Y-m-d',strtotime('-29 days'));
$summary=query("SELECT SUBSTRING_INDEX(setting_key,':',-1) metric,SUM(CAST(setting_value AS UNSIGNED)) total FROM new_settings WHERE setting_key LIKE 'ops:metric:%' AND setting_key>=? GROUP BY metric",['ops:metric:'.$since])->fetchAll(PDO::FETCH_KEY_PAIR);
if($hosted && (HGP_CONFIG['metrics']??false)===true){
    foreach(['view'=>'Lượt xem','project'=>'Xem dự án','phone'=>'Bấm gọi','zalo'=>'Bấm Zalo'] as $k=>$v)echo '<p>'.$v.' · '.(int)($summary[$k]??0).'</p>';
}else echo '<p>Đếm lượt truy cập đang tắt.</p>';
?>
<p>Yêu cầu đã nhận · <?=(int)query('SELECT COUNT(*) FROM new_contacts WHERE created_at>=?',[$since])->fetchColumn()?></p>
<button name="action" value="settings">Lưu cấu hình</button>
</section>
