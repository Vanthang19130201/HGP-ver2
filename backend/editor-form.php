<?php
declare(strict_types=1);
require_once __DIR__.'/editor.php';

function editorCover(array $meta):void {
    global $error;
    $original=$error && isset($_POST['original_cover'])?post('original_cover'):($meta['original_cover']??'');
    $default=$meta['photos'][0]??'';
    $src=$original?:$default;
    echo '<label>Ảnh bìa từ kho gốc<select name="original_cover" data-default="'.h($default).'">';
    options([''=>'Mặc định hoặc dùng thư viện']+editorOriginals(),$original);
    echo '</select></label><img class="preview" data-original alt="Ảnh gốc" '.
        (isset(editorOriginals()[$src])?'src="/assets/images/design21/'.rawurlencode($src).'.webp"':'hidden').'>';
}

function editorGallery(array $media,array $meta):array {
    global $error;
    $ids=$error?($_POST['gallery']??[]):($meta['gallery']??[]);
    $order=array_flip(array_filter((array)$ids,'is_scalar'));
    usort($media,fn($a,$b)=>($order[$a['id']]??PHP_INT_MAX)<=>($order[$b['id']]??PHP_INT_MAX));
    return $media;
}

function editorFields(string $kind,string $code,array $meta,array $media):void {
    global $error;
    if (!isset(EDITOR_FIELDS[$kind])) return;
    $extra=$meta['fields']['editor']??[];
    echo '<h3>Thông tin bổ sung</h3>';
    foreach (EDITOR_FIELDS[$kind] as $key=>$label) {
        $limit=editorLimit($key);
        $name='ed_'.$key;
        $value=formValue($name,$extra[$key]??'');
        echo '<label>'.$label;
        if ($key==='faq') echo '<small>Mỗi dòng ghi một câu hỏi | câu trả lời</small>';
        if ($key==='process') echo '<small>Mỗi dòng ghi một bước</small>';
        echo $limit>200?'<textarea rows="3" maxlength="'.$limit.'" name="'.$name.'">'.$value.'</textarea>':
            '<input maxlength="'.$limit.'" name="'.$name.'" value="'.$value.'">';
        echo '</label>';
    }
    if ($kind==='project') {
        $choices=[''=>'Chưa chọn'];
        foreach ($media as $f) if (str_starts_with($f['mime'],'image/')) $choices[$f['id']]='#'.$f['id'].' '.($f['alt']?:$f['original_name']);
        foreach (['before'=>'Ảnh trước thi công','after'=>'Ảnh sau thi công'] as $key=>$label) {
            echo '<label>'.$label.'<select name="ed_'.$key.'">';
            $current=$extra[$key]??'';
            options($choices+editorOriginals()+[$current=>'Tệp đang ẩn'],$error?post('ed_'.$key):$current);
            echo '</select></label>';
        }
    }
    [$target,$label]=EDITOR_RELATIONS[$kind];
    $rows=query("SELECT code,title FROM new_content WHERE kind=? AND status='published' AND code<>? ORDER BY title",[$target,$code])->fetchAll();
    $ids=$error?(array)($_POST['ed_related']??[]):($extra['related']??[]);
    foreach (array_diff($extra['related']??[],array_column($rows,'code')) as $missing) {
        $rows[]=['code'=>$missing,'title'=>$missing.' · Tạm ẩn'];
    }
    echo '<input type="hidden" name="ed_links" value="1"><fieldset class="ed-links"><legend>'.$label.' (tối đa 24)</legend>';
    if (!$rows) echo '<small>Chưa có nội dung đã xuất bản.</small>';
    foreach ($rows as $row) {
        echo '<label class="check"><input type="checkbox" name="ed_related[]" value="'.h($row['code']).'" '.
            (in_array($row['code'],$ids,true)?'checked':'').'>'.h($row['title']).'</label>';
    }
    echo '</fieldset>';
}

function editorArticleForm(array $meta,array $media):void {
    global $error;
    $ids=$error?(array)($_POST['ed_media']??[]):($meta['fields']['editor']['media']??[]);
    $missing=array_diff(array_filter($meta['fields']['editor']['media']??[]),array_column($media,'id'));
    ?>
    <div data-article-editor data-ids="<?=h(json_encode(array_values($ids),JSON_INVALID_UTF8_SUBSTITUTE))?>">
    <p>Mỗi mục gồm hai dòng, tiêu đề và nội dung. Mục lục sẽ tự cập nhật.</p>
    <small>**Chữ đậm**, *chữ nghiêng*, [tên liên kết](https://…) hoặc [liên hệ](/lien-he/).</small>
    <template>
    <fieldset class="ed-section"><legend>Mục</legend>
    <label>Tiêu đề mục<input required maxlength="20000"></label>
    <label>Nội dung mục<textarea required rows="5" maxlength="20000"></textarea></label>
    <label>Ảnh hoặc video<select name="ed_media[]"><option value="">Không đính kèm</option>
    <?php foreach ($media as $f): ?>
    <option value="<?=(int)$f['id']?>" data-url="/media/<?=rawurlencode($f['filename'])?>" data-type="<?=h($f['mime'])?>">#<?=(int)$f['id']?> <?=h($f['alt']?:$f['original_name'])?></option>
    <?php endforeach ?>
    <?php foreach (array_unique($missing) as $id): ?><option value="<?=(int)$id?>">#<?=(int)$id?> · Tệp đang ẩn</option><?php endforeach ?>
    </select></label>
    </fieldset>
    </template></div>
    <?php
}
