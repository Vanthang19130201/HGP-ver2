<?php
declare(strict_types=1);
require_once __DIR__.'/admin-model.php';
require_once __DIR__.'/admin-operations.php';
require_once __DIR__.'/admin-home.php';
require_once __DIR__.'/admin-contacts.php';
require_once __DIR__.'/snapshots.php';
require_once __DIR__.'/account-security.php';
function csrf():string {
    return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
}
function finishSession():never {
    $_SESSION=[];
    session_destroy();
    setcookie(session_name(),'',time()-3600,'/','',defined('HGP_HOSTED'),true);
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
if ($method==='POST' && in_array($action,['login','recover'],true)) {
    limitAttempts('login',10);
    try {
        if(accountAccess($action==='recover')){
            if($action==='recover')finishSession();
            redirect('/admin/');
        }
    }catch(DomainException $e){$error=$e->getMessage();}
    http_response_code(401);
    if(!$error)$error='Kiểm tra thông tin đăng nhập và mã xác thực nếu đã bật.';
}
$user=isset($_SESSION['admin'])?query('SELECT id,display_name,role,session_version FROM new_admins WHERE id=? AND enabled=1',[$_SESSION['admin']])->fetch():false;
if($user && PHP_SAPI!=='cli' && !touchGrant($user['id'],$user['session_version'],$action==='logout'))finishSession();
if (!$user || $user['session_version']!==($_SESSION['version']??null)) {
    if (isset($_SESSION['admin'])) finishSession();
    if ($method==='POST' && !in_array($action,['login','recover'],true)) fail(403);
    $user=false;
    $title='Đăng nhập';
    require __DIR__.'/admin-view.php';
    return;
}
$pages=allowedPages($user['role']);
$salesOnly=$user['role']==='sales';
$contactScope=$salesOnly?'assigned_to='.(int)$user['id']:'1=1';
$page=adminParam('page','home');
$bin=$page==='contacts' && adminParam('bin')==='1';
if($bin && $user['role']!=='owner')fail(403);
$reportScope=$contactScope;
$contactScope.=' AND '.contactVisibility();
if($page==='contacts' && $user['role']==='owner')
    $binCount=(int)query('SELECT COUNT(*) FROM new_contacts WHERE '.contactVisibility(true))->fetchColumn();
if (!isset($pages[$page])) fail(403);
if($user['role']==='owner' && $method==='GET' && PHP_SAPI!=='cli' && !isset($_GET['crm'])){
    try{snapshotCreate(true);}catch(Throwable){$error='Không thể tạo bản sao nội dung hằng ngày. Kiểm tra thư mục backups.';}
}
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
if($bin && ($id||$category!=='all'))fail(400);
if(in_array($action,['bin_contact','restore_contact'],true) && ($user['role']!=='owner'||$page!=='contacts'||$id||$bin!==($action==='restore_contact')))fail(403);
if($bin && $method==='POST' && !in_array($action,['search','restore_contact'],true))fail(405);
$mutable=isset(PREFIXES[$kind]);
if ($page==='content' && $new && !$mutable) fail(403);
$searchPages=['home','content','contacts','media','accounts'];
if ($method==='POST' && $action==='search' && !in_array($page,$searchPages,true)) fail(405);
$export=$method==='POST' && $page==='contacts' && !$id && $action==='export';
if ($method==='POST' && $action!=='search' && !$export) {
    $allowed=match($page){
        'homepage'=>['home_draft','home_publish','home_restore','home_reset'],
        'contacts'=>['follow','quote','bin_contact','restore_contact'],'content'=>['edit','hidden','published','draft','trash','restore'],
        'media'=>['media','upload'],'accounts'=>['account'],'settings'=>['settings','snapshot','restore_record'],'password'=>['password','revoke','enroll','enable','disable','recovery_code'],default=>[]
    };
    if (!in_array($action,$allowed,true)) fail(405);
    if ($page==='password' && $action!=='revoke') limitAttempts('change-password',8);
    $created=[];
    try {
        db()->beginTransaction();
        // Recheck permissions under lock so a disabled session cannot finish a pending write.
        $version=query('SELECT session_version FROM new_admins WHERE id=? AND enabled=1 FOR UPDATE',[$user['id']])->fetchColumn();
        if ($version!==$_SESSION['version'] || (PHP_SAPI!=='cli' && !grantActive(accountState($user['id'],true),$version))) {
            db()->rollBack();
            finishSession();
        }
        [$target,$location]=match($page){
            'homepage'=>adminHomeSave($action),
            'content'=>adminContent($kind,$code,$action),
            'contacts'=>match($action){
                'bin_contact','restore_contact'=>moveContact($user['id'],$action==='restore_contact'),
                'quote'=>crmCreateQuote($id,$category,$user['id'],$contactScope),
                default=>adminContact($id,$category,$user['id'])
            },
            'accounts'=>adminAccount($id,$user['id']),
            'password'=>$action==='password'?adminChangePassword($user['id']):securityAction($user['id'],$action),
            'settings'=>$action==='settings'?adminSettings():snapshotAction(),
            'media'=>$action==='upload'?adminUpload($created):adminMedia($created)
        };
        logAction($action==='edit' && $code===''?'create':$action,$target);
        db()->commit();
        if ($action==='password' || ($action==='account' && $id===$user['id'])) finishSession();
        $_SESSION['notice']=match($action){
            'bin_contact'=>'Đã chuyển yêu cầu vào thùng rác. Lịch sử tư vấn vẫn được giữ.',
            'restore_contact'=>'Đã khôi phục yêu cầu về trạng thái trước đó.',
            'home_draft'=>'Đã lưu bản nháp. Bạn có thể mở bản xem trước.',
            'home_reset','home_restore'=>'Đã tạo bản nháp. Trang đang hiển thị vẫn giữ nguyên.',
            'home_publish'=>defined('HGP_HOSTED')?'Đã xuất bản trang chủ.':'Đã xuất bản trang chủ trên máy cục bộ.',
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
        // Historical conversion counts include customers moved to the bin.
        $history=query("SELECT COUNT(*) total,COUNT(CASE WHEN status='won' THEN 1 END) won FROM new_contacts WHERE $reportScope")->fetch();
        $overview['won']=$history['won'];
        $overview['total']=$history['total'];
        $overview['rate']=$history['total']?number_format(100*$history['won']/$history['total'],1,',','').' %':'—';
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
    if ($method==='GET' && adminParam('crm')==='pulse' && ($_SERVER['HTTP_ACCEPT']??'')==='application/json') {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');
        $ids=$_GET['rows']??'';
        echo json_encode(crmPulse($contactScope,$newCount,is_string($ids)?substr($ids,0,420):''),JSON_THROW_ON_ERROR);
        return;
    }
    $baseLink.='&category='.$category;
    if($bin){
        $baseLink.='&bin=1';
        $contactScope=contactVisibility(true);
        $title='Thùng rác khách hàng';
    }
    if ($id) {
        $item=query("SELECT c.*,t.title FROM new_contacts c LEFT JOIN new_content t ON c.context_code=t.code WHERE $contactScope AND c.id=? AND c.category=?",[$id,$category])->fetch();
        if (!$item) fail(404);
        $title=CATEGORIES[$category].' #'.$id;
        require_once __DIR__.'/plan-images.php';
        $head=query('SELECT LEFT(image,4) FROM new_contact_files WHERE contact_id=?',[$id])->fetchColumn();
        $planCount=match($head){'RIFF'=>1,'HGP2'=>2,'HGP3'=>3,default=>0};
        $hasPlan=$planCount>0;
        if($method==='GET' && isset($_GET['plan'])){
            $index=adminParam('plan');
            if(!$hasPlan||!in_array($index,['1','2','3'],true))fail(404);
            $images=unpackPlanImages(query('SELECT image FROM new_contact_files WHERE contact_id=?',[$id])->fetchColumn());
            if(!isset($images[$index-1]))fail(404);
            header('Content-Type: image/webp');
            header('Content-Disposition: attachment; filename="mat-bang-'.$id.'-'.$index.'.webp"');
            echo $images[$index-1];
            exit;
        }
        if ($method==='GET' && isset($_GET['document'])) crmDownload($id,(int)adminParam('document'),$contactScope);
        $related=contactRelated($item,$contactScope);
        $pictures=contactPictures([$item['context_code'],...array_column($related,'context_code')]);
        $notes=crmHistory($id);
        $crm=crmState($id);
        $profile=crmProfile([$item,...$related]);
    } else {
        if(!$bin){
            $pipeline=query("SELECT status,COUNT(*) FROM new_contacts WHERE $contactScope GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        $filters=['status'=>['Trạng thái',STATUS],'assigned'=>['Phụ trách',[0=>'Chưa phân công']+$staff],'schedule'=>['Lịch hẹn',['today'=>'Hôm nay','next'=>'Sắp tới','late'=>'Quá hạn','past'=>'Đã qua','none'=>'Chưa hẹn']],
            'group'=>['Từng yêu cầu',['phone'=>'Nhóm theo số điện thoại']]];
        if ($salesOnly) unset($filters['assigned']);
        if($bin)unset($filters['group']);
        $filters+=['priority'=>['Mức ưu tiên',CRM_PRIORITY],'loss_reason'=>['Lý do không chốt',CRM_LOSS],
            'date_field'=>['Ngày nhận',['appointment'=>'Ngày hẹn']]];
        foreach (['date_from'=>'Từ ngày','date_to'=>'Đến ngày'] as $key=>$label) {
            $value=post($key);
            $filters[$key]=[$label,preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value)?[$value=>$value]:[]];
        }
        try {
            [$where,$args]=contactWhere($contactScope,$category,$like);
        } catch (DomainException $invalid) {
            $error=$invalid->getMessage();
            $where=['1=0'];$args=[];$export=false;
            http_response_code(422);
        }
        if ($export) adminContactsCsv($where,$args,$category,$staff);
        $rows=contactRows($where,$args,$category,!$bin&&post('group')==='phone',$offset);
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
        $covers=contactPictures(array_column($rows,'code'));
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
    $originals=!$hidden && adminParam('originals')==='1';
    $baseLink.=$originals?'&originals=1':'&hidden='.(int)$hidden;
    require __DIR__.'/library-list.php';
} elseif ($page==='settings') {
    $settings=query("SELECT setting_key,setting_value FROM new_settings WHERE setting_key NOT LIKE 'auth:%' AND setting_key NOT LIKE 'ops:%'")->fetchAll(PDO::FETCH_KEY_PAIR);
    $products=query("SELECT code,title FROM new_content WHERE kind='product' AND status='published' ORDER BY sort_order,code")->fetchAll(PDO::FETCH_KEY_PAIR);
} elseif ($page==='activity') {
    $rows=query("SELECT created_at,admin_id,action,target FROM new_activity ORDER BY id DESC LIMIT 21 OFFSET $offset")->fetchAll();
}
require __DIR__.'/admin-view.php';
