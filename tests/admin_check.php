<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../backend/bootstrap.php';
require __DIR__.'/../backend/admin-model.php';
require __DIR__.'/../backend/admin-operations.php';
function verifyAdmin(bool $ok,string $name):void {
    if (!$ok) throw new RuntimeException($name);
}
function rejectedAdmin(callable $fn):void {
    try {$fn();} catch (DomainException) {return;}
    throw new RuntimeException('Validation expected');
}
db()->beginTransaction();
try {
    $random=bin2hex(random_bytes(18));
    $_POST=['username'=>'test_'.bin2hex(random_bytes(6)),'display_name'=>'Kiểm thử','enabled'=>'1','role'=>'editor','new_password'=>$random,'confirm_password'=>$random];
    [$uid]=adminAccount(0,0);
    $uid=(int)$uid;
    $_POST=['display_name'=>'Kiểm thử','role'=>'sales','enabled'=>'0','version'=>'1'];
    adminAccount($uid,0);
    verifyAdmin((int)query('SELECT session_version FROM new_admins WHERE id=? AND enabled=0',[$uid])->fetchColumn()===2,'session version');
    rejectedAdmin(fn()=>adminAccount($uid,0));
    $_POST['version']='2'; $_POST['enabled']='1';adminAccount($uid,0);
    $_POST=['current_password'=>$random,'new_password'=>strrev($random),'confirm_password'=>strrev($random)];
    adminChangePassword($uid);
    verifyAdmin(password_verify(strrev($random),query('SELECT password_hash FROM new_admins WHERE id=?',[$uid])->fetchColumn()),'password rotation');
    verifyAdmin(!isset(allowedPages('sales')['content']) && !isset(allowedPages('editor')['contacts']) && isset(allowedPages('owner')['accounts']),'roles');
    $owners=[1=>['role'=>'owner','enabled'=>1],2=>['role'=>'owner','enabled'=>0]];
    rejectedAdmin(fn()=>protectOwner($owners,1,'owner',0));
    rejectedAdmin(fn()=>protectOwner($owners,1,'editor',1));
    $owners[2]['enabled']=1;
    protectOwner($owners,1,'sales',1);
    echo "Accounts and roles OK\n";
    query('INSERT INTO new_media(filename,original_name,mime,bytes) VALUES(?,?,?,?)',[bin2hex(random_bytes(12)).'.jpg','test.jpg','image/jpeg',10]);
    $mid=db()->lastInsertId();
    foreach (PREFIXES as $kind=>$prefix) {
        $_POST=['title'=>'Kiểm thử','body'=>"Tiêu đề\nĐoạn 1\nTiếp theo\nĐoạn 2",'status'=>'draft','sort_order'=>'9','room'=>'room1','wood'=>'wood2','cover_id'=>$mid,'gallery'=>[$mid],'seo_title'=>'SEO','seo_description'=>'Mô tả'];
        [$code]=adminContent($kind,'','edit');
        verifyAdmin((bool)preg_match('/^'.$prefix.'[0-9]{8}$/D',$code),'code');
        $_POST['revision']='1';$_POST['title']='Nội dung mới';adminContent($kind,$code,'edit');
        rejectedAdmin(fn()=>adminContent($kind,$code,'edit'));
        $entry=query('SELECT * FROM new_content WHERE code=?',[$code])->fetch();
        verifyAdmin($entry['title']===$_POST['title'] && $entry['cover_id']==$mid && $entry['sort_order']==9 && $entry['seo_title']==='SEO','content');
        $meta=json_decode($entry['metadata'],true);
        if ($kind==='article') verifyAdmin(count($meta['fields']['sections'])===2,'article');
        if ($kind==='product') verifyAdmin($meta['terms']===['room1','wood2'],'terms');
        foreach (['published','hidden','trash','restore'] as $index=>$action) {
            $_POST['revision']=(string)($index+2);
            adminContent($kind,$code,$action);
            verifyAdmin(query('SELECT status FROM new_content WHERE code=?',[$code])->fetchColumn()===($action==='restore'?'draft':$action),'status');
        }
    }
    rejectedAdmin(fn()=>adminContent('company','company','trash'));
    $_POST=['media_id'=>$mid,'hidden'=>'1','alt'=>'Ví dụ'];rejectedAdmin(fn()=>adminMedia());
    query('INSERT INTO new_media(filename,original_name,mime,bytes) VALUES(?,?,?,?)',[bin2hex(random_bytes(12)).'.jpg','unused.jpg','image/jpeg',10]);
    $mid=db()->lastInsertId();
    $_POST['media_id']=$mid;adminMedia();
    rejectedAdmin(fn()=>mediaRefs([$mid]));
    $_POST['hidden']='0';adminMedia();
    verifyAdmin(mediaRefs([$mid])=== [(int)$mid],'restore media');
    foreach (glob(SITE.'/assets/videos/workshop/*.mp4') as $file) {
        if (filesize($file)<=33554432) inspectMedia($file);
    }
    inspectMedia(SITE.'/assets/images/design21/hero-can-ho.webp');
    inspectMedia(SITE.'/assets/images/logo-5191.png');
    inspectMedia(SITE.'/assets/images/armchairs.jpg');
    rejectedAdmin(fn()=>inspectMedia(__FILE__));
    echo "CRUD, revisions, terms, article sections and media OK\n";
    query("INSERT INTO new_contacts(request_key,name,phone,message,brief,category,context_code) VALUES(?,'Test','','Test','','consult','')",[bin2hex(random_bytes(32))]);
    $cid=(int)db()->lastInsertId();
    $contact=query('SELECT * FROM new_contacts WHERE id=?',[$cid])->fetch();
    $_POST=['status'=>'working','assigned_to'=>(string)$uid,'appointment_at'=>'2030-03-20T09:15','previous'=>contactStamp($contact),'note'=>'Kiểm thử'];
    rejectedAdmin(fn()=>adminContact($cid,'consult',$uid));
    $owner=(int)query("SELECT id FROM new_admins WHERE enabled=1 AND role='owner' LIMIT 1")->fetchColumn();
    adminContact($cid,'consult',$owner);
    rejectedAdmin(fn()=>adminContact($cid,'consult',$uid));
    $_POST['previous']=contactStamp(query('SELECT * FROM new_contacts WHERE id=?',[$cid])->fetch());
    $_POST['assigned_to']=(string)$owner;
    rejectedAdmin(fn()=>adminContact($cid,'consult',$uid));
    $_POST['assigned_to']=(string)$uid;
    adminContact($cid,'consult',$uid);
    verifyAdmin((bool)query("SELECT c.id FROM new_contacts c JOIN new_notes n ON c.id=n.contact_id WHERE c.id=? AND assigned_to=? AND appointment_at='2030-03-20 09:15:00'",[$cid,$uid])->fetchColumn(),'appointment');
    $_POST=query('SELECT setting_key,setting_value FROM new_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    $_POST['featured']=array_filter(explode(',',$_POST['featured']??''));
    adminSettings();
    echo "Contacts, schedule and settings validation OK\n";
} finally {db()->rollBack();}
verifyAdmin(!query('SELECT id FROM new_admins WHERE id=?',[$uid])->fetchColumn(),'rollback');
echo "Rollback OK\n";
