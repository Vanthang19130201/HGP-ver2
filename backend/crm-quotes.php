<?php
$quotes=array_values(array_filter($notes,fn($note)=>str_starts_with($note['body'],QUOTE_PREFIX)));
$retryQuote=$action==='quote' && $error!=='';
$draft=$retryQuote && is_array($_POST['lines']??null)?array_slice(array_values($_POST['lines']),0,20):[[]];
?>
<section class="panel crm-quotes" id="quotes">
<h2>Báo giá</h2>
<small>Đơn giá do người lập nhập. Lưu báo giá nội bộ sẽ không gửi cho khách hoặc thay đổi trạng thái.</small>
<details <?=$retryQuote?'open':''?>>
<summary>Lập báo giá mới</summary>
<form method="post" data-quote><?=csrf()?>
<input type="hidden" name="previous" value="<?=h(contactStamp($item))?>">
<input type="hidden" name="last_quote" value="<?=(int)($quotes[0]['id']??0)?>">
<div data-lines>
<?php foreach($draft as $i=>$line): ?>
<fieldset><legend>Hạng mục <?=$i+1?></legend>
<?php foreach(['title'=>['Tên hạng mục',140],'unit'=>['Đơn vị',16],'qty'=>['Khối lượng',8],'price'=>['Đơn giá (đồng)',10]] as $key=>[$label,$max]): ?>
<label><?=$label?><input required name="lines[<?=$i?>][<?=$key?>]" data-col="<?=$key?>" maxlength="<?=$max?>"
<?=$key==='qty'?'inputmode="decimal"':($key==='price'?'inputmode="numeric"':'')?> value="<?=h(is_string($line[$key]??null)?$line[$key]:'')?>"></label>
<?php endforeach ?>
<button type="button" data-remove class="secondary">Bỏ dòng</button>
</fieldset>
<?php endforeach ?>
</div>
<button type="button" data-add class="secondary">Thêm hạng mục</button>
<label>Ghi chú và điều kiện báo giá<textarea name="terms" maxlength="600"><?=$retryQuote?h(post('terms')):''?></textarea></label>
<output aria-live="polite"></output>
<button name="action" value="quote">Lưu báo giá</button>
</form>
</details>
<?php foreach($quotes as $record):
$quote=json_decode(substr($record['body'],strlen(QUOTE_PREFIX)),true,512,JSON_THROW_ON_ERROR); ?>
<article class="quote-sheet">
<small>Hoàng Gia Phát · <?=h($record['created_at'])?></small>
<h3>Báo giá #<?=$record['id']?></h3>
<p><?=h($item['name'])?> · Yêu cầu #<?=$item['id']?></p>
<?php foreach($quote['lines'] as $line): ?>
<div class="crm-result"><span><?=h($line['title'])?><small><?=h(str_replace('.',',',$line['qty']).' '.$line['unit'])?> × <?=number_format((int)$line['price'],0,',','.')?> ₫</small></span>
<b><?=number_format($line['subtotal'],0,',','.')?> ₫</b></div>
<?php endforeach ?>
<p><strong>Tổng cộng · <?=number_format(array_sum(array_column($quote['lines'],'subtotal')),0,',','.')?> ₫</strong></p>
<p class="copy"><?=h($quote['terms'])?></p>
<small>Người lập · <?=h($record['author'])?></small>
<button data-print type="button" class="secondary">In / Lưu PDF</button>
</article>
<?php endforeach ?>
</section>
