<?php
declare(strict_types=1);

function adminPasswordHash():string {
    $value=$_POST['new_password']??null;
    ensureAdmin(is_string($value) && trim($value)===$value && mb_strlen($value)>=12 && strlen($value)<=72 && !str_contains($value,"\0"),
        'Mật khẩu cần ít nhất 12 ký tự, tối đa 72 byte và không có khoảng trắng ở hai đầu.');
    ensureAdmin($value===($_POST['confirm_password']??null),'Hai mật khẩu không khớp.');
    return password_hash($value,PASSWORD_DEFAULT);
}
function adminChangePassword(int $id):array {
    $hash=query('SELECT password_hash FROM new_admins WHERE id=? FOR UPDATE',[$id])->fetchColumn();
    ensureAdmin(password_verify(post('current_password'),$hash),'Mật khẩu hiện tại chưa đúng.');
    query('UPDATE new_admins SET password_hash=?,session_version=session_version+1 WHERE id=?',[adminPasswordHash(),$id]);
    return [(string)$id,'/admin/'];
}
function protectOwner(array $accounts,int $id,string $role,int $enabled):void {
    $old=$accounts[$id];
    if ($old['role']==='owner' && $old['enabled'] && (!$enabled || $role!=='owner')) {
        ensureAdmin(count(array_filter($accounts,fn($a)=>$a['enabled'] && $a['role']==='owner'))>1,'Phải giữ ít nhất một chủ quản hoạt động.');
    }
}
function adminAccount(int $id,int $actor):array {
    $name=adminText('display_name',100,true);
    $role=listed('role',ROLES);
    $enabled=adminNumber('enabled',0,1);
    $link='/admin/?page=accounts';
    if (!$id) {
        $login=post('username');
        ensureAdmin((bool)preg_match('/^[a-zA-Z0-9._-]{3,64}$/D',$login),'Tên đăng nhập cần 3–64 ký tự Latin, số, dấu chấm, gạch ngang hoặc gạch dưới.');
        ensureAdmin(!query('SELECT id FROM new_admins WHERE username=?',[$login])->fetchColumn(),'Tên đăng nhập đã tồn tại.');
        query('INSERT INTO new_admins(username,display_name,role,enabled,password_hash) VALUES (?,?,?,?,?)',[$login,$name,$role,$enabled,adminPasswordHash()]);
        return [db()->lastInsertId(),$link];
    }
    $accounts=query('SELECT id,role,enabled,session_version FROM new_admins ORDER BY id FOR UPDATE')->fetchAll(PDO::FETCH_UNIQUE);
    $old=$accounts[$id]??null;
    ensureAdmin($old && (int)$old['session_version']===adminNumber('version',1),'Tài khoản đã thay đổi. Hãy tải lại.');
    protectOwner($accounts,$id,$role,$enabled);
    $reset=($_POST['new_password']??'')!=='' || ($_POST['confirm_password']??'')!=='';
    ensureAdmin($actor!==$id || !$reset,'Dùng mục Đổi mật khẩu cho tài khoản của bạn.');
    $params=[$name,$role,$enabled];
    $sql='UPDATE new_admins SET display_name=?,role=?,enabled=?,session_version=session_version+1';
    if ($reset) {
        $sql.=',password_hash=?';
        $params[]=adminPasswordHash();
    }
    query($sql.' WHERE id=?',[...$params,$id]);
    return [(string)$id,$link];
}
function adminSettings():array {
    $values=[];
    foreach (SETTINGS_LABELS as $key=>$label) {
        $value=adminText($key,match($key){'seo_description'=>320,'facebook','zalo','address'=>500,default=>200},in_array($key,['brand','phone','address','email'],true));
        if ($key==='email') ensureAdmin((bool)filter_var($value,FILTER_VALIDATE_EMAIL),'Email không hợp lệ.');
        if ($key==='phone') ensureAdmin((bool)preg_match('/^\+?[0-9 ().-]{8,25}$/D',$value) && strlen(preg_replace('/\D/','',$value))>=8,'Hotline không hợp lệ.');
        if ($value!=='' && in_array($key,['facebook','zalo'],true)) {
            $url=parse_url($value);
            $hosts=$key==='facebook'?['facebook.com','www.facebook.com','m.facebook.com','fb.com']:['zalo.me','www.zalo.me','oa.zalo.me'];
            ensureAdmin(filter_var($value,FILTER_VALIDATE_URL) && ($url['scheme']??'')==='https' && in_array(strtolower($url['host']??''),$hosts,true)
                && !isset($url['user']) && !isset($url['port']) && trim($url['path']??'','/')!=='','Kiểm tra đường dẫn HTTPS chính thức của '.$label.'.');
        }
        $values[$key]=$value;
    }
    $codes=adminList('featured',100);
    foreach ($codes as $code) ensureAdmin((bool)query("SELECT code FROM new_content WHERE kind='product' AND status='published' AND code=?",[$code])->fetchColumn(),'Chỉ chọn mẫu đã xuất bản.');
    $values['featured']=implode(',',$codes);
    foreach ($values as $key=>$value) query('INSERT INTO new_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[$key,$value]);
    return ['website','/admin/?page=settings'];
}
function inspectMedia(string $file):array {
    $types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','video/mp4'=>'mp4'];
    $size=filesize($file);
    ensureAdmin($size>0 && $size<=32*1024*1024,'Dung lượng tối đa là 32 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file);
    ensureAdmin(isset($types[$mime]),'Chỉ nhận JPG, PNG, WebP và MP4.');
    if ($mime==='video/mp4') {
        $stream=fopen($file,'rb');
        $atoms=[];
        $count=0;
        while (ftell($stream)+8<=$size) {
            ensureAdmin(++$count<=10000,'Cấu trúc MP4 quá phức tạp.');
            $pos=ftell($stream);
            $box=unpack('Nlen/a4type',fread($stream,8));
            $len=$box['len']?:$size-$pos;
            if ($len===1 && $pos+16<=$size) $len=unpack('J',fread($stream,8))[1];
            ensureAdmin($len>=8 && $len<=$size-$pos,'Cấu trúc MP4 không hợp lệ.');
            $atoms[$box['type']]=true;
            fseek($stream,$pos+$len);
        }
        fclose($stream);
        ensureAdmin(isset($atoms['ftyp'],$atoms['moov'],$atoms['mdat']),'Tệp MP4 thiếu dữ liệu hình ảnh.');
    } else {
        $info=@getimagesize($file);
        ensureAdmin($info && $info['mime']===$mime && $info[0]*$info[1]<=32000000,'Ảnh không hợp lệ hoặc vượt 32 triệu điểm ảnh.');
    }
    return [$mime,$types[$mime],$size];
}
function adminWebp(string $source,string $mime,string $name,array &$created):array {
    [$width,$height]=getimagesize($source);
    $budget=ini_parse_quantity(ini_get('memory_limit'));
    $scale=min(1,2400/max($width,$height));
    $needed=$width*$height*(6+5*$scale*$scale)+12*1024*1024;
    ensureAdmin($budget<0 || memory_get_usage(true)+$needed<$budget,'Ảnh vượt bộ nhớ xử lý. Hãy giảm kích thước trước khi tải lên.');
    $image=match($mime){
        'image/jpeg'=>@imagecreatefromjpeg($source),
        'image/png'=>@imagecreatefrompng($source),
        'image/webp'=>@imagecreatefromwebp($source),
        default=>false
    };
    ensureAdmin($image!==false,'Không giải mã được ảnh. Hãy chọn ảnh tĩnh khác.');
    $files=[];
    foreach ([[$name,2400,86],['tn-'.$name,400,76]] as [$filename,$max,$quality]) {
        $ratio=min(1,$max/max($width,$height));
        $w=max(1,(int)round($width*$ratio));
        $h=max(1,(int)round($height*$ratio));
        $out=imagecreatetruecolor($w,$h);
        imagealphablending($out,false);
        imagesavealpha($out,true);
        imagecopyresampled($out,$image,0,0,0,0,$w,$h,$width,$height);
        $path=MEDIA_DIR.$filename;
        $stream=fopen($path,'xb');
        ensureAdmin((bool)$stream,'Không thể tạo ảnh.');
        $created[]=$path;
        try {$ok=imagewebp($out,$stream,$quality);} finally {fclose($stream);}
        unset($out);
        ensureAdmin($ok && filesize($path)>0 && @getimagesize($path),'Không thể tạo ảnh WebP.');
        $files[$filename]=filesize($path);
    }
    return $files;
}
function adminUpload(array &$created):array {
    $upload=$_FILES['file']??[];
    $batch=is_array($upload['name']??null);
    $count=$batch?count($upload['name']):1;
    ensureAdmin($count>0 && $count<=min(20,(int)ini_get('max_file_uploads')) && (!$batch || !post('file_count') || (int)post('file_count')===$count),'Kiểm tra số lượng tệp. Mỗi lần tối đa 20 tệp.');
    $alt=adminText('alt',200);
    $ids=[];
    $total=0;
    for ($i=0;$i<$count;$i++) {
        $file=$batch?array_map(fn($v)=>$v[$i]??null,$upload):$upload;
        ensureAdmin(($file['error']??null)===UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name']),'Chọn tệp hợp lệ, tối đa 32 MB.');
        [$mime,$ext,$bytes]=inspectMedia($file['tmp_name']);
        $total+=$bytes;
        ensureAdmin($total<=33554432,'Tổng dung lượng tối đa là 32 MB.');
        $name=bin2hex(random_bytes(20));
        $original=mb_substr(basename(str_replace('\\','/',$file['name'])),0,200);
        if ($mime==='video/mp4') {
            $name.='.mp4';
            ensureAdmin(move_uploaded_file($file['tmp_name'],MEDIA_DIR.$name),'Không thể lưu video.');
            $created[]=MEDIA_DIR.$name;
            $files=[$name=>$bytes];
        } else {
            $name.='.webp';
            $files=adminWebp($file['tmp_name'],$mime,$name,$created);
            $mime='image/webp';
        }
        foreach ($files as $filename=>$size) {
            query('INSERT INTO new_media(filename,original_name,mime,bytes,alt) VALUES(?,?,?,?,?)',[$filename,$original,$mime,$size,$alt]);
            if ($filename===$name) $ids[]=db()->lastInsertId();
        }
    }
    return [count($ids)===1?$ids[0]:'batch-'.count($ids),'/admin/?page=media'];
}
function adminMedia():array {
    require_once __DIR__.'/home.php';
    $id=adminNumber('media_id',1);
    $hidden=adminNumber('hidden',0,1);
    // Serialize with homeSave before checking draft/live/previous references.
    if ($hidden) homeState(true);
    $filename=query("SELECT filename FROM new_media WHERE id=? AND filename NOT LIKE 'tn-%' FOR UPDATE",[$id])->fetchColumn();
    ensureAdmin((bool)$filename);
    if ($hidden) {
        ensureAdmin(!homeMediaUsed($id),'Tệp đang dùng ở trang chủ, bản nháp hoặc bản trước. Hãy thay tệp trước khi ẩn.');
        $used=query("SELECT code FROM new_content WHERE cover_id=? OR JSON_CONTAINS(metadata,?, '$.gallery') OR JSON_CONTAINS(metadata,?, '$.gallery') LIMIT 1 FOR UPDATE",[$id,(string)$id,json_encode((string)$id)])->fetchColumn();
        ensureAdmin(!$used,'Tệp đang dùng trong nội dung '.$used.'. Hãy gỡ liên kết trước khi ẩn.');
    }
    query('UPDATE new_media SET hidden=?,alt=? WHERE filename IN (?,?)',[$hidden,adminText('alt',200),$filename,'tn-'.$filename]);
    return [(string)$id,'/admin/?page=media'.($hidden?'&hidden=1':'')];
}
