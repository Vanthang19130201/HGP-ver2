<?php if ($page==='content' && $item['status']==='trash'): ?>
<section class="panel"><h2><?=h($item['title'])?></h2><p class="copy"><?=h($item['body'])?></p><?php rowActions($item); ?></section>
<?php elseif ($page==='content'): ?>
<form method="post" class="editor"><?=csrf()?>
<input type="hidden" name="revision" value="<?=formValue('revision',$item['revision'])?>">
<input type="hidden" name="action" value="edit">
<section class="panel">
<h2><?=ADMIN_KINDS[$kind]?></h2>
<small><?=$new?'Mã sẽ được tạo khi lưu.':h($item['code']).' · Phiên bản '.$item['revision']?></small>
<label>Tiêu đề<input name="title" required maxlength="200" value="<?=formValue('title',$item['title'])?>"></label>
<?php if ($kind==='article'): ?><p>Mỗi mục gồm hai dòng. Dòng đầu là tiêu đề, dòng sau là nội dung. Mục lục sẽ tự cập nhật.</p><?php endif ?>
<label>Nội dung<textarea rows="12" name="body" <?=$mutable?'required':''?> maxlength="20000"><?=formValue('body',$item['body'])?></textarea></label>
<?php if ($kind==='product'): ?><div class="pair">
<?php foreach (['room'=>'Phòng','wood'=>'Vật liệu'] as $prefix=>$label):
$choices=array_filter($terms,fn($k)=>str_starts_with($k,$prefix),ARRAY_FILTER_USE_KEY);
$chosen=array_intersect($meta['terms']??[],array_keys($choices)); ?>
<label><?=$label?><select name="<?=$prefix?>" required><?php options([''=>'Chọn '.mb_strtolower($label)]+$choices,post($prefix)?:reset($chosen)); ?></select></label>
<?php endforeach ?></div><?php endif ?>
<?php if ($mutable): ?>
<h3>Tối ưu tìm kiếm</h3>
<label>Tiêu đề SEO<input name="seo_title" maxlength="200" value="<?=formValue('seo_title',$item['seo_title'])?>"></label>
<label>Mô tả SEO<textarea rows="3" name="seo_description" maxlength="320"><?=formValue('seo_description',$item['seo_description'])?></textarea></label>
<?php endif ?>
</section>
<div class="publish"><section class="panel"><h2>Xuất bản</h2>
<?php if ($mutable): ?>
<label>Tình trạng<select name="status"><?php options(array_diff_key(STATES,['trash'=>1]),post('status')?:$item['status']); ?></select></label>
<label>Thứ tự hiển thị<input type="number" name="sort_order" min="-999999" max="999999" required value="<?=formValue('sort_order',$item['sort_order'])?>"></label>
<?php else: ?><p>Nội dung nền tảng luôn hiển thị. Chỉ tiêu đề và nội dung được phép chỉnh sửa.</p><?php endif ?>
<?php if (!empty($conflict)): ?><p>Hãy sao chép phần bạn muốn giữ, sau đó mở lại bản mới nhất.</p>
<a class="primary" href="<?=h(editLink($item))?>">Mở bản mới nhất</a>
<?php else: ?><button>Lưu thay đổi</button><?php endif ?></section>
<?php if ($mutable): ?><section class="panel"><h2>Hình ảnh và video</h2>
<?php $linked=array_filter(array_merge([$item['cover_id']],$meta['gallery']??[]));
if (array_diff($linked,array_column($media,'id'))): ?>
<label class="check"><input type="checkbox" name="clear_hidden" value="1">Gỡ liên kết đến các tệp đã ẩn</label>
<?php endif ?>
<?php if (!empty($meta['photos'][0])): ?><img class="preview" src="/assets/images/design21/<?=rawurlencode($meta['photos'][0])?>.webp" alt="Ảnh gốc"><?php endif ?>
<?php if ($media): ?>
<label>Ảnh bìa<select name="cover_id"><option value="">Dùng ảnh mặc định</option>
<?php foreach ($media as $f): if (!str_starts_with($f['mime'],'image/')) continue; ?>
<option value="<?=$f['id']?>" <?=($error?post('cover_id'):$item['cover_id'])==$f['id']?'selected':''?>>#<?=$f['id']?> <?=h($f['alt']?:$f['original_name'])?></option>
<?php endforeach ?></select></label>
<fieldset><legend>Bộ sưu tập</legend>
<?php foreach ($media as $f): ?><div class="choice"><?php mediaPreview($f); ?>
<label><input type="checkbox" name="gallery[]" value="<?=$f['id']?>" <?=in_array($f['id'],$error?(array)($_POST['gallery']??[]):($meta['gallery']??[]))?'checked':''?>>#<?=$f['id']?> <?=h($f['alt']?:$f['original_name'])?></label></div><?php endforeach ?></fieldset>
<?php else: ?><p>Chưa có tệp đang hiển thị.</p><?php endif ?>
<a href="/admin/?page=media" target="_blank" rel="noopener">Mở thư viện ↗</a></section><?php endif ?></div></form>
<?php elseif ($page==='contacts'): ?>
<div class="editor"><div><section class="panel"><small><?=h($item['created_at'])?></small>
<h2><?=h($item['name'])?></h2><?=contactCall($item['phone'])?>
<p class="copy"><?=h($item['message'])?></p>
<?php if ($item['title']): ?><b>Nội dung quan tâm</b><?=contactPicture($pictures[$item['context_code']]??null)?><?php endif ?>
<?php if ($item['brief']!==''): ?><h3>Nhu cầu khách gửi</h3><p class="copy"><?=h($item['brief'])?></p><?php endif ?></section>
<?php if ($related): ?><section class="panel related-contacts"><h2>Yêu cầu khác cùng số điện thoại</h2>
<?php foreach ($related as $other): ?><a class="entry" href="<?=h(contactLink($other))?>"><span>#<?=$other['id']?> · <?=CATEGORIES[$other['category']]?><small><?=h($other['created_at'])?></small></span><?=badge($other['status'])?></a><?php endforeach ?></section><?php endif ?>
<section class="panel"><h2>Lịch sử chăm sóc</h2>
<?php if (!$notes) emptyBox('Chưa có cập nhật.');
foreach ($notes as $note): ?><article><small><?=h($note['created_at'])?> · Tài khoản #<?=$note['admin_id']?></small>
<p class="copy"><?=h($note['body'])?></p></article><?php endforeach ?></section></div>
<form method="post" class="panel"><?=csrf()?>
<input type="hidden" name="previous" value="<?=contactStamp($item)?>">
<label>Trạng thái<select name="status"><?php options(STATUS+array_intersect_key(LEGACY_STATUS,[$item['status']=>true]),$item['status']); ?></select></label>
<?php if ($salesOnly): ?><input type="hidden" name="assigned_to" value="<?=(int)$user['id']?>">
<?php else: ?><label>Người phụ trách<select name="assigned_to"><?php options([''=>'Chưa phân công']+$staff,$item['assigned_to']); ?></select></label><?php endif ?>
<label>Lịch hẹn đã xác nhận<input type="datetime-local" name="appointment_at" value="<?=h(str_replace(' ','T',substr($item['appointment_at']??'',0,16)))?>"></label>
<label>Ghi chú chăm sóc<textarea rows="5" name="note" maxlength="3000"><?=formValue('note')?></textarea></label>
<button name="action" value="follow">Lưu cập nhật</button></form></div>
<?php elseif ($page==='media'): ?>
<form class="panel upload" method="post" enctype="multipart/form-data"><?=csrf()?>
<label>JPG, PNG, WebP, MP4 · tối đa 20 tệp, tổng 32 MB<input type="file" name="file[]" multiple accept="image/jpeg,image/png,image/webp,video/mp4" required><small>Ảnh được chuyển sang WebP, cạnh dài tối đa 2.400 px.</small></label>
<input type="hidden" name="file_count"><div class="upload-preview" aria-live="polite"></div>
<label>Mô tả tệp<input name="alt" maxlength="200"></label><button name="action" value="upload"><?=icon('plus')?>Tải lên</button>
</form>
<?php if (!$rows) emptyBox('Chưa có tệp trong nhóm này.'); ?>
<div class="library"><?php foreach (array_slice($rows,0,20) as $f): ?>
<form class="panel" method="post"><?=csrf()?><input type="hidden" name="action" value="media"><input type="hidden" name="media_id" value="<?=$f['id']?>">
<?php if (!$hidden): mediaPreview($f); ?><a href="/media/<?=rawurlencode($f['filename'])?>" target="_blank" rel="noopener">Xem tệp ↗</a><?php endif ?>
<small>#<?=$f['id']?> · <?=h($f['original_name'])?> · <?=round($f['bytes']/1024)?> KB</small>
<label>Mô tả<input name="alt" maxlength="200" value="<?=h($f['alt'])?>"></label>
<button name="hidden" value="<?=(int)$hidden?>">Lưu mô tả</button>
<button class="link" name="hidden" value="<?=(int)!$hidden?>"><?=$hidden?'Hiện lại':'Ẩn tệp'?></button></form>
<?php endforeach ?></div>
<?php elseif ($page==='accounts'): ?>
<form class="panel narrow" method="post" autocomplete="off"><?=csrf()?>
<input type="hidden" name="version" value="<?=formValue('version',$item['session_version'])?>">
<div class="pair"><label>Tên đăng nhập<input name="username" required <?=$id?'readonly':''?> maxlength="64" value="<?=formValue('username',$item['username'])?>"></label>
<label>Tên hiển thị<input name="display_name" required maxlength="100" value="<?=formValue('display_name',$item['display_name'])?>"></label></div>
<div class="pair"><label>Vai trò<select name="role"><?php options(ROLES,$item['role']); ?></select></label>
<label>Trạng thái<select name="enabled"><?php options([1=>'Hoạt động',0=>'Đã khóa'],$item['enabled']); ?></select></label></div>
<?php if ($id!==$user['id']): if ($id): ?><p>Để trống hai ô bên dưới để giữ mật khẩu hiện tại.</p><?php endif; passwordFields(!$id); endif ?>
<p>Khi lưu, các phiên hiện tại của tài khoản này sẽ kết thúc.</p>
<button name="action" value="account">Lưu tài khoản</button></form>
<?php elseif ($page==='password'): ?>
<form method="post" class="panel narrow"><?=csrf()?>
<label>Mật khẩu hiện tại<input name="current_password" type="password" autocomplete="current-password" required></label>
<?php passwordFields(); ?><p>Bạn cần đăng nhập lại sau khi đổi mật khẩu.</p>
<button name="action" value="password">Đổi mật khẩu</button></form>
<?php elseif ($page==='settings'): ?>
<form method="post" class="editor"><?=csrf()?>
<section class="panel"><h2>Thông tin website</h2>
<?php foreach (SETTINGS_LABELS as $key=>$label): ?>
<label><?=$label?><input type="<?=match($key){'email'=>'email','facebook','zalo'=>'url',default=>'text'}?>" name="<?=$key?>" <?=in_array($key,['brand','phone','address','email'])?'required':''?> maxlength="<?=match($key){'seo_description'=>320,'facebook','zalo','address'=>500,default=>200}?>" value="<?=formValue($key,$settings[$key]??'')?>"></label>
<?php endforeach ?></section>
<section class="panel"><h2>Mẫu nổi bật</h2><p>Chọn trong các mẫu đã xuất bản.</p>
<?php foreach ($products as $key=>$label): ?><label class="check"><input type="checkbox" name="featured[]" value="<?=h($key)?>" <?=in_array($key,explode(',',$settings['featured']??''),true)?'checked':''?>><?=h($label)?></label><?php endforeach ?>
<button name="action" value="settings">Lưu cấu hình</button></section></form>
<?php endif ?>
