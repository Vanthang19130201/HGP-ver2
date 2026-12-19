<?php
declare(strict_types=1);
function icon(string $name):string {
    $path=match($name){
        'filters'=>'M3 7h5m4 0h9M3 17h10m4 0h4M8 5h4v4H8zM13 15h4v4h-4z',
        'external'=>'M14 4h6v6 M20 4L10 14 M10 5H5a1 1 0 0 0-1 1v13a1 1 0 0 0 1 1h13a1 1 0 0 0 1-1v-5',
        'download'=>'M12 3v12m-5-5 5 5 5-5 M4 15v5h16v-5',
        'inbox'=>'M3 13l4-9h10l4 9v7H3z M3 13h5l2 3h4l2-3h5',
        'tick'=>'M21 12a9 9 0 1 1-9-9 9 9 0 0 1 9 9 M8 12l3 3 5-6',
        'bin'=>'M3 6h18 M9 6V3h6v3 M5 6l1 15h12l1-15 M10 10v7 M14 10v7',
        'restore'=>'M3 5v6h6 M3 11a9 9 0 1 1 2 7',
        'phone'=>'M5 3h4l2 5-3 2a15 15 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2A18 18 0 0 1 3 5a2 2 0 0 1 2-2z',
        'homepage'=>'M3 10L12 3l9 7v11H3z M9 21v-8h6v8',
        'home'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
        'contacts'=>'M3 4h18v13H9l-6 4z M7 9h10 M7 13h6',
        'content'=>'M5 3h10l4 4v14H5z M14 3v5h5 M9 12h6 M9 16h5',
        'media'=>'M3 4h18v16H3z M3 17l6-6 4 4 3-3 5 5 M16 8a1 1 0 1 0 2 0 1 1 0 1 0-2 0',
        'settings'=>'M3 7h4m4 0h10M3 17h10m4 0h4M7 5h4v4H7zM13 15h4v4h-4z',
        'accounts'=>'M3 21v-2a6 6 0 0 1 12 0v2 M5 7a4 4 0 1 0 8 0 4 4 0 1 0-8 0 M17 4q6 3 0 7 M18 14q4 1 3 7',
        'activity'=>'M3 12a9 9 0 1 0 3-7L3 8m0-5v5h5 M12 7v5l4 2',
        'password'=>'M5 10h14v11H5z M8 10V7a4 4 0 1 1 8 0v3 M12 14v3',
        'exit'=>'M11 4H4v16h7 M10 12h11l-4-4m4 4-4 4',
        'search'=>'M3 10a7 7 0 1 0 14 0 7 7 0 1 0-14 0 M15 15l6 6',
        'plus'=>'M5 12h14M12 5v14','menu'=>'M3 6h18M3 12h18M3 18h18',
        'calendar'=>'M4 5h16v16H4z M8 3v4m8-4v4M4 10h16M8 15h3',
        default=>'M4 12h16m-6-6 6 6-6 6'
    };
    return '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="'.$path.'"/></svg>';
}
function options(array $choices,mixed $current):void {
    foreach ($choices as $key=>$label) echo '<option value="'.h((string)$key).'" '.((string)$key===(string)$current?'selected':'').'>'.h($label).'</option>';
}
function formValue(string $key,mixed $fallback=''):string {
    global $error;
    return h($error && isset($_POST[$key])?post($key):(string)$fallback);
}
function badge(string $state):string {
    return '<span class="badge '.h($state).'">'.h(STATES[$state]??STATUS[$state]??LEGACY_STATUS[$state]??$state).'</span>';
}
function passwordFields(bool $required=true):void { ?>
<div class="pair">
<label>Mật khẩu mới<input name="new_password" type="password" autocomplete="new-password" minlength="12" maxlength="72" <?=$required?'required':''?>></label>
<label>Nhập lại mật khẩu<input name="confirm_password" type="password" autocomplete="new-password" minlength="12" maxlength="72" <?=$required?'required':''?>></label>
</div><small>Ít nhất 12 ký tự, tối đa 72 byte. Không dùng khoảng trắng ở hai đầu.</small>
<?php }
function mediaPreview(array $file):void {
    $name=$file['filename'];
    if (is_file(MEDIA_DIR.'tn-'.$name)) $name='tn-'.$name;
    $url='/media/'.rawurlencode($name);
    if ($file['mime']==='video/mp4') echo '<video controls preload="metadata" src="'.$url.'" aria-label="'.h($file['alt']).'"></video>';
    else echo '<img loading="lazy" src="'.$url.'" alt="'.h($file['alt']).'">';
}
function emptyBox(string $message='Chưa có dữ liệu'):void {
    echo '<div class="empty">'.icon('search').'<p>'.h($message).'</p></div>';
}
function editLink(array $row):string {
    return '/admin/?page=content&kind='.rawurlencode($row['kind']).'&code='.rawurlencode($row['code']);
}
function contactLink(array $row):string {
    return '/admin/?page=contacts&category='.rawurlencode($row['category']).'&id='.(int)$row['id'];
}
function rowActions(array $row):void {
    if (!isset(PREFIXES[$row['kind']])) return;
    $actions=match($row['status']){
        'trash'=>['restore'=>'Khôi phục về nháp'],
        'published'=>['hidden'=>'Ẩn','draft'=>'Về nháp','trash'=>'Bỏ vào thùng rác'],
        default=>['published'=>'Xuất bản','trash'=>'Bỏ vào thùng rác']
    };
    echo '<form class="quick" method="post" action="'.h(editLink($row)).'">'.csrf().'<input type="hidden" name="revision" value="'.(int)$row['revision'].'">';
    foreach ($actions as $action=>$label) echo '<button class="link" name="action" value="'.$action.'">'.$label.'</button>';
    echo '</form>';
}
