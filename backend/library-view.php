<link rel="stylesheet" href="/admin/library.css">
<script defer src="/admin/library.js"></script>
<section class="lib" aria-label="Quản lý thư viện">
<a data-originals href="/admin/?page=media&amp;originals=1" <?=$originals?'aria-current="page"':''?>>Kho gốc</a>
<div class="lib-summary">
<h2><?=$originals?'Kho gốc · site/assets':($hidden?'Thùng rác':'Tệp trong CMS')?></h2>
<span><?=count($matches)?> / <?=count($collection)?> tệp · <?=librarySize($collectionBytes)?></span>
<small>Kho CMS gồm cả ảnh nhỏ và tệp đã ẩn · <?=librarySize($storage)?></small>
<?php if(!$originals && !$hidden):
$unlinked=array_filter($collection,static fn($id)=>empty($usage[$id]),ARRAY_FILTER_USE_KEY); ?>
<small><?=count($unlinked)?> tệp chưa thấy liên kết · <?=librarySize(array_sum(array_column($unlinked,'bytes')))?></small>
<?php endif ?>
</div>
<?php if ($originals): ?>
<p>Chỉ tệp bạn chọn nhập mới được sao chép vào CMS. Danh sách liên kết dựa trên dữ liệu thiết kế và CMS, không bao gồm mọi trang tĩnh.</p>
<?php elseif ($hidden): ?>
<p>Khôi phục để dùng lại tệp trong CMS. Tệp đã ẩn vẫn còn trên máy.</p>
<?php else: ?>
<form class="panel upload" method="post" enctype="multipart/form-data"><?=csrf()?>
<label>JPG, PNG, WebP, MP4 · tối đa 20 tệp, tổng 32 MB<input type="file" name="file[]" multiple accept="image/jpeg,image/png,image/webp,video/mp4" required><small>Ảnh được chuyển sang WebP, cạnh dài tối đa 2.400 px.</small></label>
<input type="hidden" name="file_count"><div class="upload-preview" aria-live="polite"></div>
<label>Nhóm<input name="group" maxlength="60" list="lib-groups"></label>
<label>Mô tả tệp<input name="alt" maxlength="200"></label><button name="action" value="upload"><?=icon('plus')?>Tải lên</button>
</form>
<?php endif ?>
<datalist id="lib-groups"><?php foreach ($groups as $group): ?><option value="<?=h($group)?>"></option><?php endforeach ?></datalist>
<?php if (!$rows) emptyBox('Chưa có tệp trong nhóm này.'); ?>
<div class="library">
<?php foreach (array_slice($rows,0,20) as $f):
    $mid=(int)($f['id']??0);
    $video=$f['mime']==='video/mp4';
    $url=$originals?'/assets/'.$f['filename']:'/media/'.rawurlencode($f['filename']);
    $poster=$libraryFiles[$f['poster']??0]??null; ?>
<form class="panel" method="post"><?=csrf()?><input type="hidden" name="action" value="media">
<?php if ($originals): ?>
<input type="hidden" name="asset" value="<?=h($f['filename'])?>">
<?php else: ?>
<input type="hidden" name="media_id" value="<?=$mid?>">
<input type="hidden" name="stamp" value="<?=libraryStamp($f,$metaById[$mid])?>">
<?php endif ?>
<small><?=$mid?'#'.$mid.' · ':''?><?=h($f['group']??'')?> · <?=librarySize($f['bytes'])?></small>
<strong><?=h($f['original_name'])?></strong>
<?php if (!$hidden): ?>
<?php if ($video): ?>
<video controls preload="metadata" src="<?=h($url)?>" aria-label="<?=h($f['alt']?:$f['original_name'])?>" <?php if ($poster && !$poster['hidden']): ?>poster="/media/<?=rawurlencode($poster['filename'])?>"<?php endif ?>></video>
<?php else: ?>
<?php $thumb=!$originals && is_file(MEDIA_DIR.'tn-'.$f['filename']); ?>
<img loading="lazy" src="<?=h($thumb?'/media/tn-'.rawurlencode($f['filename']):$url)?>" alt="<?=h($f['alt'])?>">
<?php endif ?>
<a href="<?=h($url)?>" target="_blank" rel="noopener">Xem tệp ↗</a>
<?php endif ?>
<?php if ($f['duplicates']): ?><small class="badge working">Trùng nguồn với <?=h($f['duplicates'])?></small><?php endif ?>
<?php if ($f['uses']): ?><details><summary>Đang dùng tại <?=count($f['uses'])?> vị trí</summary>
<ul><?php foreach ($f['uses'] as $use): ?><li><?=h($use)?></li><?php endforeach ?></ul></details>
<?php elseif (!$originals): ?><small>Chưa có liên kết CMS</small><?php endif ?>
<?php if ($hidden): ?>
<p><?=h($f['alt'])?></p><button name="hidden" value="0">Khôi phục</button>
<?php elseif (!$originals || !$f['duplicates']): ?>
<details><summary><?=$originals?'Thông tin khi nhập':'Mô tả và chỉnh sửa'?></summary>
<label>Mô tả thay thế<input name="alt" maxlength="200" value="<?=h($f['alt'])?>"></label>
<label>Nhóm<input name="group" list="lib-groups" maxlength="60" value="<?=h($f['group']??'')?>"></label>
<label>Nguồn<input name="source" maxlength="300" value="<?=h($f['source']??$f['origin']??($originals?$url:''))?>"></label>
<label>Chú thích<textarea name="caption" maxlength="500"><?=h($f['caption']??'')?></textarea></label>
<?php if (!$originals): ?>
<?php if ($video): ?>
<label>Ảnh đại diện video<select name="poster"><?php options([''=>'Không chọn']+$pictures,$f['poster']??''); ?></select></label>
<?php else: ?>
<fieldset><legend>Điểm lấy nét (%)</legend>
<div class="pair"><?php foreach (['x'=>'Ngang','y'=>'Dọc'] as $axis=>$label): ?>
<label><?=$label?><input name="<?=$axis?>" type="number" min="0" max="100" required value="<?=(int)($f[$axis]??50)?>"></label>
<?php endforeach ?></div>
<label>Tỉ lệ cắt<select name="ratio"><?php foreach (['1:1','4:3','16:9','3:4'] as $ratio): ?><option><?=$ratio?></option><?php endforeach ?></select></label>
<canvas hidden aria-label="Xem trước ảnh cắt"></canvas></fieldset>
<?php endif ?>
<button name="operation" value="save">Lưu mô tả</button>
<?php if (!$video): ?><button class="secondary" name="operation" value="crop">Lưu và tạo bản cắt</button><?php endif ?>
<?php endif ?></details>
<?php if ($originals): ?><button name="operation" value="import">Nhập vào CMS</button>
<?php else: ?>
<?php if (!$video && count($pictures)>1): ?>
<details><summary>Thay ảnh dùng chung</summary>
<label>Ảnh mới<select name="replacement"><?php options([''=>'Chọn ảnh']+array_diff_key($pictures,[$mid=>true]),''); ?></select></label>
<label class="check"><input type="checkbox" name="confirm" value="yes">Thay tại mọi nơi dùng #<?=$mid?> và đưa bản cũ vào thùng rác</label>
<button class="secondary" name="operation" value="replace">Thay ảnh</button></details>
<?php endif ?>
<button class="link" name="hidden" value="1" <?=$f['uses']?'disabled':''?>>Đưa vào thùng rác</button>
<?php endif; endif ?></form>
<?php endforeach ?></div></section>
