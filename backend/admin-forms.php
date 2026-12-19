<?php if ($page==='content' && $item['status']==='trash'): ?>
<section class="panel"><h2><?=h($item['title'])?></h2><p class="copy"><?=h($item['body'])?></p><?php rowActions($item); ?></section>
<?php elseif ($page==='content'): ?>
<?php require_once __DIR__.'/editor-form.php'; ?>
<?php if ($mutable): ?><link rel="stylesheet" href="/admin/editor.css"><script defer src="/admin/editor.js"></script><?php endif ?>
<form method="post" class="editor"><?=csrf()?>
<input type="hidden" name="revision" value="<?=formValue('revision',$item['revision'])?>">
<input type="hidden" name="action" value="edit">
<section class="panel">
<h2><?=ADMIN_KINDS[$kind]?></h2>
<small><?=$new?'Mã sẽ được tạo khi lưu.':h($item['code']).' · Phiên bản '.$item['revision']?></small>
<label>Tiêu đề<input name="title" required maxlength="200" value="<?=formValue('title',$item['title'])?>"></label>
<?php if($item['code']==='process'): ?><small>Mỗi bước gồm hai dòng, tên bước và nội dung. Hệ thống tự đánh số.</small>
<?php elseif(in_array($kind,['policy','page'],true)&&$item['code']!=='materials'): ?><small>Dòng đầu là tiêu đề. Dùng ## ở đầu dòng để thêm tiêu đề phụ.</small><?php endif ?>
<?php if($kind==='policy'): ?>
<small><?=($meta['approved_revision']??0)===(int)$item['revision']?'Đã duyệt bản hiện tại.':'Chưa duyệt.'?> Mỗi lần sửa cần duyệt lại. Nội dung lưu sẽ hiển thị ngay với nhãn tham khảo nếu chưa duyệt.</small>
<?php if($user['role']==='owner'): ?><label class="check"><input type="checkbox" name="approve_policy" value="yes">Tôi đã kiểm tra và duyệt nội dung này cho website.</label><?php endif; endif ?>
<?php if ($kind==='article') editorArticleForm($meta,$media); ?>
<label>Nội dung<textarea rows="12" name="body" <?=$mutable?'required':''?> maxlength="20000"><?=formValue('body',$item['body'])?></textarea></label>
<?php if ($kind==='product'): ?><div class="pair">
<?php foreach (['room'=>'Phòng','wood'=>'Vật liệu'] as $prefix=>$label):
$choices=array_filter($terms,fn($k)=>str_starts_with($k,$prefix),ARRAY_FILTER_USE_KEY);
$chosen=array_intersect($meta['terms']??[],array_keys($choices)); ?>
<label><?=$label?><select name="<?=$prefix?>" required><?php options([''=>'Chọn '.mb_strtolower($label)]+$choices,post($prefix)?:reset($chosen)); ?></select></label>
<?php endforeach ?></div><?php endif ?>
<?php if ($mutable): ?>
<?php editorFields($kind,$item['code'],$meta,$media); ?>
<h3>Tối ưu tìm kiếm</h3>
<?php if(isset(PUBLIC_SECTIONS[$kind])): ?>
<label>Ảnh chia sẻ<select name="og_image"><option value="">Tự chọn theo nội dung</option>
<?php foreach($media as $pic): if(!str_starts_with($pic['mime'],'image/'))continue; ?>
<option value="<?=$pic['id']?>" <?=($meta['og_image']??0)==$pic['id']?'selected':''?>><?=h($pic['alt']?:$pic['original_name'])?></option>
<?php endforeach ?></select></label>
<label>Đường dẫn tùy chọn · <?=h(PUBLIC_SECTIONS[$kind])?>/<input name="slug" maxlength="90" pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="Giữ đường dẫn mặc định" value="<?=formValue('slug',$meta['slug']??'')?>"></label>
<label>Hẹn đăng theo giờ Việt Nam<input type="datetime-local" name="publish_at" value="<?=formValue('publish_at',$meta['publish_at']??'')?>"></label>
<small>Chọn trạng thái Đã xuất bản. Để trống thời gian để đăng ngay. Khi hẹn lại, trang sẽ tạm ẩn đến thời điểm đã chọn.</small>
<?php endif ?>
<label>Tiêu đề SEO<input name="seo_title" maxlength="200" value="<?=formValue('seo_title',$item['seo_title'])?>"></label>
<label>Mô tả SEO<textarea rows="3" name="seo_description" maxlength="320"><?=formValue('seo_description',$item['seo_description'])?></textarea></label>
<?php endif ?>
</section>
<div class="publish"><section class="panel"><h2>Xuất bản</h2>
<?php if ($mutable): ?><div data-editor-preview></div><?php endif ?>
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
<?php editorCover($meta); ?>
<?php if ($media): ?>
<label>Ảnh bìa<select name="cover_id"><option value="">Dùng ảnh mặc định</option>
<?php foreach ($media as $f): if (!str_starts_with($f['mime'],'image/')) continue; ?>
<option value="<?=$f['id']?>" <?=($error?post('cover_id'):$item['cover_id'])==$f['id']?'selected':''?>>#<?=$f['id']?> <?=h($f['alt']?:$f['original_name'])?></option>
<?php endforeach ?></select></label>
<?php $media=editorGallery($media,$meta); ?>
<fieldset data-gallery><legend>Bộ sưu tập</legend>
<?php foreach ($media as $f): ?><div class="choice" data-url="/media/<?=rawurlencode($f['filename'])?>" data-type="<?=h($f['mime'])?>"><?php mediaPreview($f); ?>
<label><input type="checkbox" name="gallery[]" value="<?=$f['id']?>" <?=in_array($f['id'],$error?(array)($_POST['gallery']??[]):($meta['gallery']??[]))?'checked':''?>>#<?=$f['id']?> <?=h($f['alt']?:$f['original_name'])?></label>
<?php if($kind==='project'&&$f['mime']!=='video/mp4'): ?><label class="album-room">Nhóm ảnh theo không gian<input maxlength="80" name="rooms[<?=$f['id']?>]" placeholder="Ví dụ Phòng khách" value="<?=h($meta['fields']['editor']['rooms'][$f['id']]??'')?>"></label><?php endif ?>
</div><?php endforeach ?></fieldset>
<?php else: ?><p>Chưa có tệp đang hiển thị.</p><?php endif ?>
<a href="/admin/?page=media" target="_blank" rel="noopener">Mở thư viện ↗</a></section><?php endif ?></div></form>
<?php elseif ($page==='contacts'): require __DIR__.'/crm-detail.php'; ?>
<?php elseif ($page==='media'): require __DIR__.'/library-view.php'; ?>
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
<button name="action" value="settings">Lưu cấu hình</button></section>
<?php require_once __DIR__.'/appearance.php';appearanceForm($settings); ?>
<?php require __DIR__.'/operations-panel.php'; ?>
</form>
<?php require_once __DIR__.'/snapshots.php';snapshotTools(); ?>
<?php endif ?>
