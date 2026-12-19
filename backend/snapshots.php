<?php
declare(strict_types=1);
// Signed editorial snapshots, independent of the customer and account database.
function snapshotRoot():string {return defined('HGP_HOSTED')?PRIVATE_DIR.'snapshots/':ROOT_DIR.'/backups/content/';}
function snapshotCreate(bool $daily=false):string {
    $root=snapshotRoot();
    if(!is_dir($root)&&!mkdir($root,0700,true)&&!is_dir($root))throw new RuntimeException('Archive');
    $id=date('Ymd-His').'-'.bin2hex(random_bytes(4));
    if($daily&&glob($root.date('Ymd').'-*.json'))return '';
    $data=['date'=>date('c'),'content'=>query('SELECT * FROM new_content ORDER BY code')->fetchAll(),
      'settings'=>query("SELECT setting_key,setting_value FROM new_settings WHERE setting_key NOT LIKE 'library_%' AND setting_key NOT LIKE 'auth:%' AND setting_key NOT LIKE 'ops:%'")->fetchAll(PDO::FETCH_KEY_PAIR)];
    $payload=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
    $wrapper=json_encode(['payload'=>$payload,'mac'=>hash_hmac('sha256',$payload,applicationKey())],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
    if(file_put_contents($root.$id.'.tmp',$wrapper,LOCK_EX)!==strlen($wrapper)||!rename($root.$id.'.tmp',$root.$id.'.json'))throw new RuntimeException('Archive');
    return $id;
}
function snapshotRead(string $id):array {
    if(!preg_match('/^\d{8}-\d{6}-[a-f0-9]{8}$/D',$id)||!is_file(snapshotRoot().$id.'.json'))throw new DomainException('Không tìm thấy bản sao.');
    $file=json_decode(file_get_contents(snapshotRoot().$id.'.json'),true,32,JSON_THROW_ON_ERROR);
    if(!hash_equals(hash_hmac('sha256',$file['payload'],applicationKey()),$file['mac']))throw new DomainException('Bản sao không còn nguyên vẹn.');
    return json_decode($file['payload'],true,64,JSON_THROW_ON_ERROR);
}
function snapshotCopy(string $id,string $code,int $revision):void {
    if(!db()->inTransaction())throw new LogicException('Transaction');
    $data=snapshotRead($id);
    $row=array_column($data['content'],null,'code')[$code]??null;
    $target=query('SELECT kind,revision FROM new_content WHERE code=? FOR UPDATE',[$code])->fetch();
    ensureAdmin($row&&$target&&$row['kind']===$target['kind']&&(int)$target['revision']===$revision,'Nội dung đã thay đổi. Vui lòng tải lại.');
    $meta=json_decode($row['metadata'],true);
    foreach(array_filter([$row['cover_id'],...($meta['gallery']??[]),...($meta['fields']['editor']['media']??[])]) as $media)
        ensureAdmin((bool)query('SELECT id FROM new_media WHERE id=? AND hidden=0',[$media])->fetchColumn(),'Khôi phục tệp trong thư viện trước.');
    // Keep current URLs, publication dates and visibility.
    $current=json_decode(query('SELECT metadata FROM new_content WHERE code=?',[$code])->fetchColumn(),true);
    foreach(['slug','aliases','publish_at'] as $key){
        unset($meta[$key]);
        if(isset($current[$key]))$meta[$key]=$current[$key];
    }
    query('UPDATE new_content SET title=?,body=?,metadata=?,cover_id=?,seo_title=?,seo_description=?,sort_order=?,revision=revision+1 WHERE code=?',
        [$row['title'],$row['body'],json_encode($meta,JSON_THROW_ON_ERROR),$row['cover_id'],$row['seo_title'],$row['seo_description'],$row['sort_order'],$code]);
}
function snapshotAction():array {
    if(post('action')==='snapshot'){snapshotCreate();return ['website','/admin/?page=settings'];}
    ensureAdmin(post('confirm_restore')==='yes','Vui lòng xác nhận khôi phục.');
    snapshotCreate();
    snapshotCopy(post('version'),post('record'),adminNumber('current_revision',1));
    return [post('record'),'/admin/?page=settings'];
}
function snapshotTools():void {
    $versions=array_slice(array_reverse(glob(snapshotRoot().'*.json')?:[]),0,40);
    echo '<section class="panel"><h2>Sao lưu nội dung</h2><p>Tự sao lưu lần đầu chủ quản mở trang quản trị mỗi ngày. Bản sao lưu nội dung và cấu hình, không chứa hồ sơ khách, tài khoản hoặc tệp gốc.</p>';
    echo '<form method="post">'.csrf().'<button name="action" value="snapshot">Tạo bản sao</button></form>';
    if($versions){
        echo '<form method="get"><input type="hidden" name="page" value="settings"><label>Chọn bản sao<select name="snapshot">';
        foreach($versions as $path){$id=basename($path,'.json');echo '<option value="'.h($id).'">'.h($id).'</option>';}
        echo '</select></label><button class="secondary">Xem khác biệt</button></form>';
        $id=adminParam('snapshot');
        if($id!==''){
            try{
                $copy=snapshotRead($id);
                $rows=array_column(query('SELECT * FROM new_content')->fetchAll(),null,'code');
                $n=0;
                foreach($copy['content'] as $row){
                    $now=$rows[$row['code']]??null;
                    if(!$now||$row['revision']===$now['revision'])continue;
                    $n++;
                    echo '<details><summary>'.h($row['title']).' · phiên bản '.$row['revision'].'</summary><p class="copy">'.h($row['body']).'</p><form method="post">'.csrf().'<input type="hidden" name="version" value="'.h($id).'"><input type="hidden" name="record" value="'.h($row['code']).'"><input type="hidden" name="current_revision" value="'.$now['revision'].'"><label class="check"><input type="checkbox" name="confirm_restore" value="yes" required>Thay nội dung hiện tại, giữ trạng thái và đường dẫn</label><button name="action" value="restore_record">Khôi phục mục này</button></form></details>';
                }
                if(!$n)echo '<p>Không có mục đã sửa cần khôi phục.</p>';
            }catch(Throwable){echo '<p>Không thể xác minh bản sao.</p>';}
        }
    }
    echo '</section>';
}
