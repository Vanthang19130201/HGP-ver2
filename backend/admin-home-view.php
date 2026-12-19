<?php
$choices=homeChoices();
$pool=[];
$originals=homeOriginals();
foreach ($library as $asset) $pool[$asset['id']]=$asset;
$sections=$editor['sections'];
?>
<link rel="stylesheet" href="/admin/homeplus.css">
<script defer src="/admin/homeplus.js"></script>
<form method="post" id="home-editor">
<?=csrf()?><input type="hidden" name="revision" value="<?=(int)$editor['revision']?>">
<div class="home-info">
<div><span class="badge <?=$editor['draft']?'draft':'published'?>"><?=$editor['draft']?'Bản nháp':'Đang hiển thị'?></span>
<span>Bản <?=(int)$editor['revision']?> · <?=count($sections)?> khối</span></div>
<a href="/admin/?page=media" target="_blank" rel="noopener"><?=icon('media')?> Thư viện ↗</a>
</div>
<div class="hp-toolbar">
<span>Xem trước bản đã lưu</span>
<button type="button" class="secondary" data-preview-width="1440">Máy tính</button>
<button type="button" class="secondary" data-preview-width="390">Điện thoại</button>
</div>
<p class="home-hint">Mở từng khối để chỉnh sửa. Kéo tay nắm hoặc dùng mũi tên để đổi thứ tự. Khối đầu luôn hiển thị.</p>
<div id="blocks">
<?php foreach ($sections as $id=>$block):
$fixed=$id==='hero';$label=h($block['label']); ?>
<section class="block" data-block="<?=h($id)?>">
<input type="hidden" name="order[]" value="<?=h($id)?>">
<div class="block-bar">
<?php if (!$fixed): ?><span class="grip" draggable="true" title="Kéo để đổi thứ tự" aria-hidden="true">⠿</span><?php endif ?>
<button class="block-title link" type="button" aria-controls="fields-<?=h($id)?>" aria-expanded="false"><span class="ordinal"></span><?=$label?></button>
<?php if ($fixed): ?><input type="hidden" name="enabled[]" value="hero"><small>Cố định</small>
<?php else: ?>
<div class="arrows"><button type="button" data-move="-1" aria-label="Đưa <?=$label?> lên">↑</button><button type="button" data-move="1" aria-label="Đưa <?=$label?> xuống">↓</button></div>
<label class="check"><input type="checkbox" name="enabled[]" value="<?=h($id)?>" <?=$block['enabled']?'checked':''?>>Hiện</label>
<?php endif ?>
</div>
<div class="block-fields" id="fields-<?=h($id)?>">
<?php foreach ($block['fields'] as $key=>$field):
$type=$field['type'];$name='fields['.h($id).']['.h((string)$key).']';
$value=(string)$field['value'];$default=(string)$field['default'];
$isFile=in_array($type,['image','video'],true);
$preview=$field['preview']??'';
if ($preview && !str_starts_with($preview,'/')) $preview='/'.$preview;
if (isset($pool[$value]) && $isFile) $preview='/media/'.$pool[$value]['filename'];
$uid='field-'.h($id).'-'.h((string)$key); ?>
<?php if ($type==='slides'): ?>
<div hidden data-key="slide_order"><input type="hidden" name="<?=$name?>" value="<?=h($value)?>" id="hp-order"></div>
<?php continue; endif ?>
<?php if ($type==='selection'): ?>
<div class="hp-selection" data-key="<?=h($key)?>" data-limit="<?=$field['limit']?>">
<input type="hidden" name="<?=$name?>" value="<?=h($value)?>">
<label for="<?=$uid?>"><?=h($field['label'])?></label>
<select id="<?=$uid?>">
<option value=""><?=$field['limit']===1?'Dùng liên kết gốc':'Chọn để thêm · tối đa '.$field['limit']?></option>
<?php foreach($choices[$field['kind']]??[] as $code=>$title): ?>
<option value="<?=h($code)?>"><?=h($title)?> · <?=h($code)?></option>
<?php endforeach ?>
</select>
<?php if($field['limit']>1): ?><div class="hp-items"></div><small>Để trống để dùng bố cục gốc. Khi chọn, thẻ hiển thị nội dung đang xuất bản từ cơ sở dữ liệu.</small><?php endif ?>
</div>
<?php continue; endif ?>
<div data-scene-key="<?=h($field['scene']??'')?>" class="home-field <?=h($type)?>" data-default="<?=h($default)?>" data-key="<?=h((string)$key)?>" data-original="<?=h($defaults[$id]['fields'][$key]['preview']??'')?>">
<div class="field-head"><label for="<?=$uid?>"><?=h($field['label'])?></label><button type="button" class="link" data-default-field>Mặc định</button></div>
<?php if ($isFile): ?>
<input type="hidden" name="<?=$name?>" value="<?=h($value)?>" data-type="<?=$type?>">
<button id="<?=$uid?>" type="button" class="pick" data-pick>
<?php if ($type==='image'): ?><img loading="lazy" alt="" <?=$preview?'src="'.h($preview).'"':'hidden'?>>
<?php else: ?><video muted preload="metadata" <?=$preview?'src="'.h($preview).'"':'hidden'?>></video><?php endif ?>
<span><?=$type==='image'?'Chọn ảnh':'Chọn video'?></span></button>
<small data-picked><?=isset($pool[$value])?h($pool[$value]['alt']?:$pool[$value]['original_name']):h($originals[$value]['alt']??'Dùng bản gốc')?></small>
<?php elseif ($type==='textarea'): ?>
<textarea id="<?=$uid?>" name="<?=$name?>" rows="4" maxlength="1500"><?=h($value)?></textarea>
<?php else: ?>
<input id="<?=$uid?>" name="<?=$name?>" <?=$type==='percent'?'type="number" step="0.01" min="0" max="100"':($type==='link'?'placeholder="mau-noi-that/"':'maxlength="180"')?> value="<?=h($value)?>">
<?php endif ?></div>
<?php endforeach ?>
</div></section>
<?php endforeach ?>
</div>
<div class="home-actions"><small id="home-status" aria-live="polite">Bản <?=(int)$editor['revision']?></small>
<button name="action" value="home_draft" class="secondary">Lưu nháp</button>
<?php if ($editor['draft']): ?><a href="/?home_preview=1" target="_blank" rel="noopener">Xem trước ↗</a><?php endif ?>
<button name="action" value="home_publish">Xuất bản<?=defined('HGP_HOSTED')?'':' cục bộ'?></button></div>
<details class="recovery"><summary>Đặt lại và khôi phục</summary><p>Các thao tác này thay thế bản nháp. Bạn cần xuất bản để thay đổi trang đang hiển thị.</p>
<button class="secondary" formnovalidate name="action" value="home_reset">Đặt lại mặc định</button>
<?php if ($editor['history']): ?>
<label>Phiên bản đã xuất bản<select name="restore_version"><option value="">Bản ngay trước</option>
<?php foreach($editor['history'] as $rev=>$date): ?><option value="<?=(int)$rev?>">Bản <?=(int)$rev?> · <?=h($date)?></option><?php endforeach ?>
</select></label>
<?php endif ?>
<?php if ($editor['previous']): ?><button class="secondary" formnovalidate name="action" value="home_restore">Phục hồi bản trước</button><?php endif ?></details>
</form>
<dialog id="hp-preview" aria-label="Xem trước trang chủ">
<div class="hp-toolbar"><strong>Xem trước bản đã lưu</strong><button type="button" class="secondary" data-preview-width="1440">Máy tính</button>
<button type="button" class="secondary" data-preview-width="390">Điện thoại</button>
<button type="button" data-close-preview>Đóng</button></div>
<div class="hp-viewport"><iframe title="Trang chủ đã lưu" sandbox="allow-scripts allow-same-origin"></iframe></div>
</dialog>
<dialog id="asset-picker" aria-labelledby="pick-title">
<div class="field-head"><h2 id="pick-title">Chọn từ thư viện</h2><button class="link" type="button" data-close aria-label="Đóng">✕</button></div>
<input type="search" aria-label="Tìm trong thư viện" placeholder="Tìm theo tên hoặc mô tả" autofocus>
<div class="asset-grid">
<?php foreach ($library as $asset): ?>
<button type="button" data-asset="<?=$asset['id']?>" data-kind="<?=h(explode('/',$asset['mime'])[0])?>" data-url="/media/<?=rawurlencode($asset['filename'])?>" data-search="<?=h($asset['original_name'])?>">
<?php mediaPreview($asset); ?><span><?=h($asset['alt']?:$asset['original_name'])?></span></button>
<?php endforeach ?>
<?php foreach($originals as $key=>$asset): ?>
<button type="button" data-asset="<?=h($key)?>" data-kind="image" data-url="<?=h($asset['url'])?>" data-search="<?=h($key)?>">
<img loading="lazy" src="<?=h($asset['url'])?>" alt=""><span><?=h($asset['alt'])?> · Ảnh có sẵn</span></button>
<?php endforeach ?></div>
<p data-no-assets>Chưa có tệp phù hợp.</p><a href="/admin/?page=media" target="_blank" rel="noopener">Mở thư viện để tải tệp ↗</a>
<button type="button" class="secondary" data-refresh>Làm mới thư viện</button><small role="status" hidden></small>
</dialog>
