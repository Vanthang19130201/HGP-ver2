<?php
declare(strict_types=1);
require_once __DIR__.'/admin-model.php';
require_once __DIR__.'/admin-operations.php';
require_once __DIR__.'/admin-home.php';
require_once __DIR__.'/admin-contacts.php';
function csrf():string {
    return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
}
function finishSession():never {
    $_SESSION=[];
    session_destroy();
    setcookie(session_name(),'',time()-3600,'/');
    redirect('/admin/');
}
function adminParam(string $key,string $fallback=''):string {
    $v=$_GET[$key]??$fallback;
    if (!is_string($v) || strlen($v)>100) fail(400);
    return $v;
}
$action=post('action');
if ($action==='search' && post('export')==='csv') $action='export';
$error='';
$notice=$_SESSION['notice']??'';
unset($_SESSION['notice']);
if ($method==='POST' && $action==='login') {
    limitAttempts('login',10);
    $account=query('SELECT id,password_hash,session_version FROM new_admins WHERE username=? AND enabled=1',[post('username')])->fetch();
    if ($account && password_verify(post('password'),$account['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION=['admin'=>$account['id'],'version'=>$account['session_version'],'csrf'=>bin2hex(random_bytes(32)),'last'=>time()];
        logAction('login','admin');
        redirect('/admin/');
    }
    http_response_code(401);
    $error='Tên đăng nhập hoặc mật khẩu chưa đúng.';
}
$user=isset($_SESSION['admin'])?query('SELECT id,display_name,role,session_version FROM new_admins WHERE id=? AND enabled=1',[$_SESSION['admin']])->fetch():false;
if (!$user || $user['session_version']!==($_SESSION['version']??null)) {
    if (isset($_SESSION['admin'])) finishSession();
    if ($method==='POST' && $action!=='login') fail(403);
    $user=false;
    $title='Đăng nhập';
    require __DIR__.'/admin-view.php';
    return;
}
$pages=allowedPages($user['role']);
$salesOnly=$user['role']==='sales';
$contactScope=$salesOnly?'assigned_to='.(int)$user['id']:'1=1';
$page=adminParam('page','home');
if (!isset($pages[$page])) fail(403);
$title=$pages[$page];
if ($method==='POST' && $action==='logout') {
    logAction('logout','admin');
    finishSession();
}
$kind=adminParam('kind','product');
$id=filter_var(adminParam('id','0'),FILTER_VALIDATE_INT);
$category=adminParam('category',$id?'consult':'all');
$code=adminParam('code');
$new=adminParam('new')==='1';
if ($new && ($code!=='' || $id)) fail(400);
if (!isset(ADMIN_KINDS[$kind],CONTACT_TABS[$category]) || $id===false || $id<0 || ($code!=='' && !preg_match('/^[a-zA-Z0-9_-]+$/D',$code))) fail(400);
if ($page==='contacts' && $id && !isset(CATEGORIES[$category])) fail(400);
$mutable=isset(PREFIXES[$kind]);
if ($page==='content' && $new && !$mutable) fail(403);
$searchPages=['home','content','contacts','media','accounts'];
if ($method==='POST' && $action==='search' && !in_array($page,$searchPages,true)) fail(405);
$export=$method==='POST' && $page==='contacts' && !$id && $action==='export';
if ($method==='POST' && $action!=='search' && !$export) {
    $allowed=match($page){
        'homepage'=>['home_draft','home_publish','home_restore','home_reset'],
        'contacts'=>['follow'],'content'=>['edit','hidden','published','draft','trash','restore'],
        'media'=>['media','upload'],'accounts'=>['account'],'settings'=>['settings'],'password'=>['password'],default=>[]
    };
    if (!in_array($action,$allowed,true)) fail(405);
    if ($action==='password') limitAttempts('change-password',8);
    $created=[];
    try {
        db()->beginTransaction();
        // Recheck permissions under lock so a disabled session cannot finish a pending write.
        $version=query('SELECT session_version FROM new_admins WHERE id=? AND enabled=1 FOR UPDATE',[$user['id']])->fetchColumn();
        if ($version!==$_SESSION['version']) {
            db()->rollBack();
            finishSession();
        }
        [$target,$location]=match($page){
            'homepage'=>adminHomeSave($action),
            'content'=>adminContent($kind,$code,$action),
            'contacts'=>adminContact($id,$category,$user['id']),
            'accounts'=>adminAccount($id,$user['id']),
            'password'=>adminChangePassword($user['id']),
            'settings'=>adminSettings(),
            'media'=>$action==='upload'?adminUpload($created):adminMedia()
        };
        logAction($action==='edit' && $code===''?'create':$action,$target);
        db()->commit();
        if ($action==='password' || ($action==='account' && $id===$user['id'])) finishSession();
        $_SESSION['notice']=match($action){
            'home_draft'=>'Đã lưu bản nháp. Bạn có thể mở bản xem trước.',
            'home_reset','home_restore'=>'Đã tạo bản nháp. Trang đang hiển thị vẫn giữ nguyên.',
            'home_publish'=>'Đã xuất bản trang chủ trên máy cục bộ.',
            default=>'Đã lưu thay đổi.'
        };
        redirect($location);
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        foreach ($created as $file) if (is_file($file)) unlink($file);
        $error=$e instanceof DomainException?$e->getMessage():'Không thể lưu. Hãy kiểm tra dữ liệu và thử lại.';
        $conflict=str_contains($error,'đã thay đổi');
        http_response_code($conflict?409:422);
    }
}
$search=($action==='search'||$export)?mb_substr(post('q'),0,100):'';
$like='%'.strtr($search,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
$number=max(1,min(100000,(int)($action==='search'?post('n'):adminParam('n','1'))));
$offset=($number-1)*20;
$baseLink='/admin/?page='.$page;
$rows=[];
$item=null;
$staff=[];
$filters=[];
if (isset($pages['contacts'])) {
    $newCount=(int)query("SELECT COUNT(*) FROM new_contacts WHERE $contactScope AND status='new'")->fetchColumn();
    $staff=query("SELECT id,COALESCE(NULLIF(display_name,''),username) FROM new_admins WHERE enabled=1 AND role IN ('sales','owner') ORDER BY id")->fetchAll(PDO::FETCH_KEY_PAIR);
}
if ($page==='home') {
    $metrics=[];
    if (isset($pages['contacts'])) {
        foreach (CATEGORIES as $key=>$label) {
            $counts=query("SELECT COUNT(*) total,COUNT(CASE WHEN status='new' THEN 1 END) fresh FROM new_contacts WHERE $contactScope AND category=?",[$key])->fetch();
            $metrics[]=[$label,$counts['total'],$counts['fresh'].' yêu cầu mới','contacts&category='.$key,'contacts'];
        }
        $overview=contactOverview($contactScope);
        $appointments=query("SELECT id,category,appointment_at FROM new_contacts WHERE $contactScope AND appointment_at>=NOW() AND ".CONTACT_OPEN." ORDER BY appointment_at LIMIT 5")->fetchAll();
        $recentContacts=query("SELECT id,category,status,created_at FROM new_contacts WHERE $contactScope AND CONCAT_WS(' ',name,phone,message,id) LIKE ? ESCAPE '!' ORDER BY id DESC LIMIT 6",[$like])->fetchAll();
    }
    if (isset($pages['content'])) {
        foreach (['published','draft'] as $state) {
            $total=query("SELECT COUNT(*) FROM new_content WHERE kind IN ('product','article','service','project','faq') AND status=?",[$state])->fetchColumn();
            $metrics[]=[STATES[$state],$total,'Nội dung','content&status='.$state.'&all=1','content'];
        }
        $recentContent=query("SELECT title,kind,code,status,updated_at FROM new_content WHERE status<>'trash' AND CONCAT_WS(' ',title,code) LIKE ? ESCAPE '!' ORDER BY updated_at DESC,code LIMIT 6",[$like])->fetchAll();
    }
} elseif ($page==='homepage') {
    require_once __DIR__.'/home.php';
    $editor=homeEditor();
    $defaults=homeLayout(file_get_contents(SITE.'/index.html'));
    if ($error && empty($conflict)) adminHomeRefill($editor);
    $library=query("SELECT id,filename,alt,original_name,mime FROM new_media WHERE hidden=0 AND filename NOT LIKE 'tn-%' ORDER BY id DESC")->fetchAll();
} elseif ($page==='contacts') {
    $baseLink.='&category='.$category;
    if ($id) {
        $item=query("SELECT c.*,t.title FROM new_contacts c LEFT JOIN new_content t ON c.context_code=t.code WHERE $contactScope AND c.id=? AND c.category=?",[$id,$category])->fetch();
        if (!$item) fail(404);
        $title=CATEGORIES[$category].' #'.$id;
        $related=contactRelated($item,$contactScope);
        $pictures=contactPictures([$item['context_code']]);
        $notes=query('SELECT body,created_at,admin_id FROM new_notes WHERE contact_id=? ORDER BY id DESC',[$id])->fetchAll();
    } else {
        $filters=['status'=>['Trạng thái',STATUS],'assigned'=>['Phụ trách',[0=>'Chưa phân công']+$staff],'schedule'=>['Lịch hẹn',['today'=>'Hôm nay','next'=>'Sắp tới','late'=>'Quá hạn','past'=>'Đã qua','none'=>'Chưa hẹn']],
            'group'=>['Từng yêu cầu',['phone'=>'Nhóm theo số điện thoại']]];
        if ($salesOnly) unset($filters['assigned']);
        [$where,$args]=contactWhere($contactScope,$category,$like);
        if ($export) adminContactsCsv($where,$args,$category,$staff);
        $rows=contactRows($where,$args,$category,post('group')==='phone',$offset);
        $pictures=contactPictures(array_column($rows,'context_code'));
    }
} elseif ($page==='content') {
    $baseLink.='&kind='.$kind;
    $all=adminParam('all')==='1';
    $state=adminParam('status');
    if ($state!=='' && !isset(STATES[$state])) fail(400);
    if ($new || $code!=='') {
        $item=$new?['code'=>'','title'=>'','body'=>'','revision'=>0,'metadata'=>'{}','cover_id'=>null,'status'=>'draft','sort_order'=>0,'seo_title'=>'','seo_description'=>'']:
            query('SELECT * FROM new_content WHERE code=? AND kind=?',[$code,$kind])->fetch();
        if (!$item) fail(404);
        $title=($new?'Thêm mới':'Biên tập').' · '.ADMIN_KINDS[$kind];
        $meta=json_decode($item['metadata'],true,512,JSON_THROW_ON_ERROR);
        $media=query("SELECT id,alt,original_name,filename,mime FROM new_media WHERE hidden=0 AND filename NOT LIKE 'tn-%' ORDER BY id DESC")->fetchAll();
        $terms=query("SELECT code,title FROM new_content WHERE kind IN ('category','wood') ORDER BY code")->fetchAll(PDO::FETCH_KEY_PAIR);
    } else {
        $where=[$all?"kind IN ('product','article','service','project','faq')":'kind=?'];
        $args=$all?[]:[$kind];
        if ($all) $baseLink.='&all=1';
        if ($state!=='') {
            $where[]='status=?';$args[]=$state;$baseLink.='&status='.$state;
        } else $where[]="status<>'trash'";
        $where[]="CONCAT_WS(' ',title,code,body) LIKE ? ESCAPE '!'";
        $rows=query('SELECT code,title,kind,revision,status,sort_order,updated_at FROM new_content WHERE '.implode(' AND ',$where)." ORDER BY sort_order,updated_at DESC,code LIMIT 21 OFFSET $offset",[...$args,$like])->fetchAll();
    }
} elseif ($page==='accounts') {
    if ($id || $new) {
        $item=$id?query('SELECT id,username,display_name,role,enabled,session_version FROM new_admins WHERE id=?',[$id])->fetch():
            ['username'=>'','display_name'=>'','role'=>'editor','enabled'=>1,'session_version'=>0];
        if (!$item) fail(404);
        $title=$id?'Sửa tài khoản':'Thêm tài khoản';
    } else $rows=query("SELECT id,username,display_name,role,enabled FROM new_admins WHERE CONCAT_WS(' ',username,display_name) LIKE ? ESCAPE '!' ORDER BY id LIMIT 21 OFFSET $offset",[$like])->fetchAll();
} elseif ($page==='media') {
    $hidden=adminParam('hidden')==='1';
    $baseLink.='&hidden='.(int)$hidden;
    $filters=['type'=>['Loại tệp',['image'=>'Hình ảnh','video'=>'Video']]];
    $type=match(post('type')){'image'=>'image/%','video'=>'video/%',default=>'%'};
    $rows=query("SELECT * FROM new_media WHERE hidden=? AND filename NOT LIKE 'tn-%' AND mime LIKE ? AND CONCAT_WS(' ',original_name,alt) LIKE ? ESCAPE '!' ORDER BY id DESC LIMIT 21 OFFSET $offset",[(int)$hidden,$type,$like])->fetchAll();
} elseif ($page==='settings') {
    $settings=query('SELECT setting_key,setting_value FROM new_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    $products=query("SELECT code,title FROM new_content WHERE kind='product' AND status='published' ORDER BY sort_order,code")->fetchAll(PDO::FETCH_KEY_PAIR);
} elseif ($page==='activity') {
    $rows=query("SELECT created_at,admin_id,action,target FROM new_activity ORDER BY id DESC LIMIT 21 OFFSET $offset")->fetchAll();
}
require __DIR__.'/admin-view.php';
