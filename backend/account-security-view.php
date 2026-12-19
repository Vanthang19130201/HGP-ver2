<?php
$security=accountState($user['id']);
$enabled=isset($security['nonce']);
$pairing=!$enabled&&($_SESSION['enroll']['until']??0)>time();
?>
<section class="panel">
<h2>Xác thực hai bước · <?=$enabled?'Đang bật':'Đang tắt'?></h2>
<?php if(isset($_SESSION['new_recovery'])): ?>
<p role="status">Lưu mã khôi phục này ở nơi riêng tư. Mã chỉ hiển thị một lần và thay thế mã trước.</p>
<p><code><?=h(implode(' ',str_split($_SESSION['new_recovery'],8)))?></code></p>
<?php unset($_SESSION['new_recovery']);endif ?>
<p>Dùng ứng dụng xác thực tạo mã 6 số, đổi sau 30 giây. Mã khôi phục dùng một lần khi quên mật khẩu hoặc mất thiết bị. Sau khi đổi mật khẩu, hãy tạo lại mã khôi phục.</p>
<form method="post">
<?=csrf()?>
<?php if($pairing): ?>
<p>Nhập khóa này vào ứng dụng, chọn mã theo thời gian (SHA-1). Xác nhận trong 10 phút.</p>
<p><code><?=h(implode(' ',str_split(base32Seed(accountSeed($user['id'],$_SESSION['enroll']['nonce'])),8)))?></code></p>
<?php endif ?>
<label>Mật khẩu hiện tại<input required type="password" name="current_password" autocomplete="current-password"></label>
<?php if($enabled||$pairing): ?>
<label>Mã từ ứng dụng<input required name="otp" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code"></label>
<?php endif ?>
<p>Bật, tắt xác thực hoặc tạo mã khôi phục mới sẽ đăng xuất các phiên khác.</p>
<button name="action" value="<?=$enabled?'disable':($pairing?'enable':'enroll')?>"><?=$enabled?'Tắt xác thực':($pairing?'Xác nhận bật':'Kết nối ứng dụng')?></button>
<?php if(!$pairing): ?><button class="secondary" name="action" value="recovery_code">Tạo mã khôi phục mới</button><?php endif ?>
</form></section>
<section class="panel"><h2>Phiên quản trị</h2>
<?php foreach($security['sessions'] as $key=>$grant):
if($grant['version']!==$_SESSION['version']||$grant['seen']<time()-1800)continue; ?>
<form method="post" class="entry"><?=csrf()?>
<span><?=h($grant['device'])?> · <?=date('d/m H:i',$grant['start'])?><small>Hoạt động lúc <?=date('H:i',$grant['seen'])?></small></span>
<?php if($key===currentGrant()): ?>Phiên này<?php else: ?>
<input type="hidden" name="session" value="<?=h($key)?>"><button class="secondary" name="action" value="revoke">Đăng xuất</button>
<?php endif ?>
</form>
<?php endforeach ?>
</section>
