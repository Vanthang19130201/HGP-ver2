<?php
declare(strict_types=1);
const PREFIXES=['product'=>'item','service'=>'s','project'=>'project','article'=>'post','faq'=>'faq'];
const ADMIN_KINDS=['product'=>'Mẫu nội thất','project'=>'Dự án','service'=>'Dịch vụ','article'=>'Bài viết','faq'=>'Hỏi đáp',
    'category'=>'Phòng','wood'=>'Vật liệu','item'=>'Hạng mục','page'=>'Trang thông tin','policy'=>'Chính sách','reference'=>'Tư liệu','company'=>'Doanh nghiệp'];
const STATES=['published'=>'Đã xuất bản','draft'=>'Bản nháp','hidden'=>'Đã ẩn','trash'=>'Thùng rác'];
const STATUS=['new'=>'Mới nhận','contacted'=>'Đã liên hệ','working'=>'Đang tư vấn','quoted'=>'Đã báo giá','won'=>'Đã chốt','lost'=>'Không thành công'];
const LEGACY_STATUS=['done'=>'Hoàn tất','closed'=>'Đã đóng'];
const CATEGORIES=['consult'=>'Tư vấn','estimate'=>'Dự toán'];
const ROLES=['owner'=>'Chủ quản','editor'=>'Biên tập viên','sales'=>'Nhân viên tư vấn'];
const ACTIONS=['bin_contact'=>'Chuyển yêu cầu vào thùng rác','restore_contact'=>'Khôi phục yêu cầu','login'=>'Đăng nhập','logout'=>'Đăng xuất','edit'=>'Sửa nội dung','create'=>'Tạo nội dung',
    'recover'=>'Khôi phục mật khẩu','lost_device'=>'Khôi phục khi mất thiết bị','revoke'=>'Thu hồi phiên',
    'enroll'=>'Kết nối ứng dụng','enable'=>'Bật xác thực','disable'=>'Tắt xác thực','recovery_code'=>'Tạo mã khôi phục',
    'home_draft'=>'Lưu nháp trang chủ','home_publish'=>'Xuất bản trang chủ','home_restore'=>'Khôi phục trang chủ',
    'home_reset'=>'Đặt lại trang chủ','export'=>'Xuất CSV',
    'follow'=>'Cập nhật chăm sóc','upload'=>'Tải tệp','media'=>'Cập nhật thư viện','settings'=>'Cấu hình website',
    'account'=>'Cập nhật tài khoản','password'=>'Đổi mật khẩu','draft'=>'Lưu nháp','published'=>'Xuất bản',
    'hidden'=>'Ẩn nội dung','trash'=>'Chuyển vào thùng rác','restore'=>'Khôi phục'];
const SETTINGS_LABELS=['brand'=>'Tên thương hiệu','phone'=>'Hotline','email'=>'Email','address'=>'Địa chỉ',
    'facebook'=>'Facebook chính thức','zalo'=>'Zalo chính thức','home_title'=>'Tiêu đề trang chủ',
    'seo_title'=>'Tiêu đề SEO','seo_description'=>'Mô tả SEO'];
function allowedPages(string $role):array {
    $pages=['home'=>'Tổng quan'];
    if (in_array($role,['owner','sales'],true)) $pages['contacts']='Nhu cầu khách hàng';
    if (in_array($role,['owner','editor'],true)) $pages+=['homepage'=>'Trang chủ','content'=>'Nội dung','media'=>'Thư viện'];
    if ($role==='owner') $pages+=['settings'=>'Cấu hình','accounts'=>'Tài khoản','activity'=>'Nhật ký'];
    return $pages+['password'=>'Đổi mật khẩu'];
}
function ensureAdmin(bool $ok,string $error='Dữ liệu không hợp lệ.'):void {
    if (!$ok) throw new DomainException($error);
}
function adminText(string $key,int $limit,bool $required=false):string {
    $v=post($key);
    ensureAdmin(mb_check_encoding($v,'UTF-8') && mb_strlen($v)<=$limit && (!$required || $v!==''),
        'Hãy kiểm tra trường bắt buộc và độ dài nội dung.');
    return str_replace(["\r\n","\r"],"\n",$v);
}
function adminNumber(string $key,int $min=0,int $max=2147483647):int {
    $n=filter_var(post($key),FILTER_VALIDATE_INT);
    ensureAdmin($n!==false && $n>=$min && $n<=$max);
    return $n;
}
function listed(string $key,array $options):string {
    $v=post($key);
    ensureAdmin(isset($options[$v]));
    return $v;
}
function adminList(string $key,int $max=50):array {
    $values=$_POST[$key]??[];
    ensureAdmin(is_array($values) && count($values)<=$max && count(array_filter($values,'is_string'))===count($values));
    return array_values(array_unique($values));
}
function mediaRefs(array $ids,bool $cover=false):array {
    $result=[];
    foreach ($ids as $id) {
        ensureAdmin(ctype_digit($id));
        $mime=query("SELECT mime FROM new_media WHERE id=? AND hidden=0 AND filename NOT LIKE 'tn-%' FOR UPDATE",[$id])->fetchColumn();
        ensureAdmin($mime && (!$cover || str_starts_with($mime,'image/')),'Tệp không còn khả dụng. Hãy chọn lại.');
        $result[]=(int)$id;
    }
    return $result;
}
function adminContent(string $kind,string $code,string $action):array {
    ensureAdmin(isset(ADMIN_KINDS[$kind]));
    $editable=isset(PREFIXES[$kind]);
    $old=$code!==''?query('SELECT * FROM new_content WHERE code=? AND kind=? FOR UPDATE',[$code,$kind])->fetch():null;
    ensureAdmin($code==='' ? $editable : (bool)$old);
    if ($old) {
        $code=$old['code'];
        ensureAdmin((int)$old['revision']===adminNumber('revision',1),'Phiên bản đã thay đổi. Tải lại để xem bản mới trước khi lưu.');
    }
    $link='/admin/?page=content&kind='.$kind;
    if (in_array($action,['trash','restore','hidden','published','draft'],true)) {
        ensureAdmin($editable && $old && (($old['status']==='trash')===($action==='restore')));
        $status=$action==='restore'?'draft':$action;
        if($status==='published' && isset(PUBLIC_SECTIONS[$kind])){
            $info=json_decode($old['metadata'],true);
            ensureAdmin($old['cover_id']||!empty($info['photos'][0])||!empty($info['original_cover']),'Hãy chọn ảnh bìa trước khi xuất bản.');
        }
        query('UPDATE new_content SET status=?,revision=revision+1 WHERE code=?',[$status,$code]);
        return [$code,$link.'&status='.$status];
    }
    ensureAdmin($action==='edit' && ($old['status']??'')!=='trash');
    require_once __DIR__.'/editor.php';
    if (post('duplicate')==='1') {
        ensureAdmin($editable && (bool)$old);
        return editorDuplicate($old,$link);
    }
    $title=adminText('title',200,true);
    $body=adminText('body',20000,$editable);
    if (!$editable) {
        if($kind==='policy'){
            $m=json_decode($old['metadata'],true,512,JSON_THROW_ON_ERROR);
            unset($m['approved_revision']);
            if(post('approve_policy')==='yes'){
                ensureAdmin(query("SELECT role FROM new_admins WHERE id=? AND enabled=1",[$_SESSION['admin']??0])->fetchColumn()==='owner','Chỉ chủ quản được duyệt.');
                ensureAdmin(mb_strlen($body)>=40 && !preg_match('/thử nghiệm|dự thảo|chờ .*xác nhận|frontend|bản trải nghiệm/iu',$body),'Hãy hoàn thiện nội dung chính thức trước khi duyệt.');
                $m['approved_revision']=(int)$old['revision']+1;
            }
            query('UPDATE new_content SET metadata=? WHERE code=?',[json_encode($m,JSON_THROW_ON_ERROR),$code]);
        }
        query('UPDATE new_content SET title=?,body=?,revision=revision+1 WHERE code=?',[$title,$body,$code]);
        return [$code,$link.'&code='.$code];
    }
    $meta=$old?json_decode($old['metadata'],true,512,JSON_THROW_ON_ERROR):['photos'=>[],'terms'=>[],'fields'=>[]];
    if ($kind==='article') {
        $lines=preg_split('/\R+/u',$body,-1,PREG_SPLIT_NO_EMPTY);
        ensureAdmin(count($lines)%2===0 && count($lines)>0,'Mỗi mục cần hai dòng gồm tiêu đề và nội dung.');
        $meta['fields']['sections']=[];
        foreach (array_chunk($lines,2) as [$heading,$text]) {
            ensureAdmin(trim($heading)!=='' && trim($text)!=='','Không để trống tiêu đề hoặc nội dung mục.');
            $meta['fields']['sections'][]=compact('heading','text');
        }
    }
    if ($kind==='product') {
        $terms=array_filter($meta['terms'],fn($t)=>!preg_match('/^(room|wood)\d+$/D',$t));
        foreach (['room'=>'category','wood'=>'wood'] as $key=>$type) {
            $term=post($key);
            ensureAdmin(preg_match('/^'.$key.'\d+$/D',$term) && query('SELECT code FROM new_content WHERE kind=? AND code=?',[$type,$term])->fetchColumn(),'Chọn phòng và vật liệu.');
            $selected[]=$term;
        }
        $meta['terms']=array_merge($selected,array_values($terms));
    }
    $cover=post('cover_id')===''?null:mediaRefs([post('cover_id')],true)[0];
    // A temporarily hidden file should not lose its references on an unrelated text edit.
    $hidden=array_map('intval',query('SELECT id FROM new_media WHERE hidden=1')->fetchAll(PDO::FETCH_COLUMN));
    if (!$cover && !empty($old['cover_id']) && in_array((int)$old['cover_id'],$hidden,true) && !post('clear_hidden')) $cover=$old['cover_id'];
    $keep=post('clear_hidden')?[]:array_intersect($meta['gallery']??[],$hidden);
    $meta['gallery']=array_merge(mediaRefs(adminList('gallery')),array_values($keep));
    editorSave($meta,$kind,$code,$cover);
    publicationFields($meta,$kind,$code);
    if(isset($_POST['og_image']) && isset(PUBLIC_SECTIONS[$kind])){
        unset($meta['og_image']);
        if(post('og_image')!==''){
            $oid=adminNumber('og_image',1);
            ensureAdmin((bool)query("SELECT id FROM new_media WHERE id=? AND hidden=0 AND filename NOT LIKE 'tn-%' AND mime LIKE 'image/%' FOR UPDATE",[$oid])->fetchColumn(),'Ảnh chia sẻ không khả dụng.');
            $meta['og_image']=$oid;
        }
    }
    $state=listed('status',array_diff_key(STATES,['trash'=>1]));
    if($state==='published' && isset(PUBLIC_SECTIONS[$kind])){
        ensureAdmin($cover||!empty($meta['photos'][0])||!empty($meta['original_cover']),'Hãy chọn ảnh bìa trước khi xuất bản.');
    }
    $values=[$title,$body,json_encode($meta,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$state,adminNumber('sort_order',-999999,999999),$cover,adminText('seo_title',200),adminText('seo_description',320)];
    if ($old) {
        query('UPDATE new_content SET title=?,body=?,metadata=?,status=?,sort_order=?,cover_id=?,seo_title=?,seo_description=?,revision=revision+1 WHERE code=?',[...$values,$code]);
    } else {
        do {
            $code=PREFIXES[$kind].sprintf('%08d',random_int(0,99999999));
        } while (query('SELECT code FROM new_content WHERE code=?',[$code])->fetchColumn());
        query('INSERT INTO new_content(title,body,metadata,status,sort_order,cover_id,seo_title,seo_description,code,kind) VALUES(?,?,?,?,?,?,?,?,?,?)',[...$values,$code,$kind]);
    }
    return [$code,$link.'&code='.$code];
}
function adminContact(int $id,string $category,int $admin):array {
    require_once __DIR__.'/crm-records.php';
    require_once __DIR__.'/crm-documents.php';
    $current=query('SELECT * FROM new_contacts WHERE id=? AND category=? FOR UPDATE',[$id,$category])->fetch();
    ensureAdmin($current && hash_equals(contactStamp($current),post('previous')),'Yêu cầu đã thay đổi. Vui lòng tải lại.');
    require_once __DIR__.'/contact-bin.php';
    ensureAdmin((bool)query('SELECT id FROM new_contacts WHERE id=? AND '.contactVisibility(),[$id])->fetchColumn(),'Yêu cầu đã chuyển vào thùng rác.');
    $status=listed('status',STATUS+array_intersect_key(LEGACY_STATUS,[$current['status']=>true]));
    $note=adminText('note',3000);
    $assigned=post('assigned_to')===''?null:adminNumber('assigned_to',1);
    $role=query('SELECT role FROM new_admins WHERE id=? AND enabled=1',[$admin])->fetchColumn();
    ensureAdmin($role==='owner' || ($role==='sales' && (int)$current['assigned_to']===$admin && $assigned===$admin),
        'Chỉ chủ quản được phân công yêu cầu.');
    if ($assigned) ensureAdmin((bool)query("SELECT id FROM new_admins WHERE enabled=1 AND role IN ('owner','sales') AND id=?",[$assigned])->fetchColumn(),'Tài khoản phụ trách không còn hoạt động.');
    $date=post('appointment_at');
    if ($date!=='') {
        $time=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$date);
        ensureAdmin($time && $time->format('Y-m-d\TH:i')===$date && $time->format('Y')>=1000,'Kiểm tra ngày và giờ hẹn.');
        $date=$time->format('Y-m-d H:i:s');
    }
    $events=crmChanges($current,$status,$assigned,$date?:null);
    $document=crmUpload();
    query('UPDATE new_contacts SET status=?,assigned_to=?,appointment_at=? WHERE id=?',[$status,$assigned,$date?:null,$id]);
    foreach ($events as $event) crmNote($id,$admin,$event);
    if ($status!==$current['status']) {
        $labels=STATUS+LEGACY_STATUS;
        $event='Đổi trạng thái · '.($labels[$current['status']]??'Chưa rõ').' → '.$labels[$status];
        query('INSERT INTO new_notes(contact_id,admin_id,body) VALUES (?,?,?)',[$id,$admin,$event]);
    }
    if ($note!=='') crmNote($id,$admin,str_starts_with(strtolower($note),CRM_PREFIX)?'Ghi chú · '.$note:$note);
    if ($document) crmStoreDocument($id,$admin,$document);
    return [(string)$id,'/admin/?page=contacts&category='.$category.'&id='.$id];
}
function contactStamp(array $row):string {
    return hash('sha256',json_encode([$row['status'],$row['assigned_to'],$row['appointment_at']]));
}
