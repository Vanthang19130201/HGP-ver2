<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../backend/bootstrap.php';
require __DIR__.'/../backend/content.php';
require __DIR__.'/../backend/admin-model.php';
require __DIR__.'/../backend/admin-operations.php';

function libAssert(bool $ok,string $label):void {
    if (!$ok) throw new RuntimeException($label);
}
function libRow(int $id):array {
    return query('SELECT * FROM new_media WHERE id=?',[$id])->fetch();
}
function libPost(array $params,int $id=0):array {
    global $created;
    $_POST=$params;
    if ($id) {
        $meta=query('SELECT setting_key,setting_value FROM new_settings WHERE setting_key=?',['library_'.$id])->fetchAll(PDO::FETCH_KEY_PAIR);
        $_POST+=['media_id'=>(string)$id,'stamp'=>libraryStamp(libRow($id),libraryMeta($meta,$id))];
    }
    return adminMedia($created);
}
function libReject(array $params,int $id=0):void {
    try {libPost($params,$id);} catch (DomainException $e) {return;}
    throw new RuntimeException('Guard missing');
}
$created=[];
db()->beginTransaction();
try {
    $assets=libraryAssets();
    $src='images/design21/hero-can-ho.webp';
    $videoKey=array_key_first(array_filter($assets,fn($a)=>$a['mime']==='video/mp4'));
    $import=['operation'=>'import','asset'=>$src,'group'=>'QA','caption'=>'Nội thất','source'=>'HGP'];
    libReject(['operation'=>'import','asset'=>'../invalid.jpg']);
    [$imageId]=libPost($import);
    $imageId=(int)$imageId;
    libAssert(count($created)===1 && hash_file('sha256',$created[0])===hash_file('sha256',$assets[$src]['path']),'original');
    libReject($import);
    [$videoId]=libPost(['operation'=>'import','asset'=>$videoKey]);
    $videoId=(int)$videoId;
    libPost(['operation'=>'save','poster'=>(string)$imageId],$videoId);
    $hide=['hidden'=>'1'];
    libReject($hide,$imageId);
    if (($argv[1]??'')==='preview') {
        query('INSERT INTO new_admins(username,role,display_name,password_hash) VALUES(?,?,?,?)',['test_'.bin2hex(random_bytes(10)),'editor','QA','!']);
        $_SESSION=['admin'=>(int)db()->lastInsertId(),'version'=>1,'csrf'=>'fixture'];
        $_GET=['page'=>'media'];
        $_POST=[];
        $method='GET';
        require __DIR__.'/../backend/admin.php';
        return;
    }
    libPost(['operation'=>'save','poster'=>''],$videoId);
    libPost($hide,$imageId);
    libAssert((bool)libRow($imageId)['hidden'],'trash');
    libPost(['hidden'=>'0'],$imageId);
    libAssert(mediaRefs([(string)$imageId],true)===[$imageId],'restore');
    $fields=['x'=>'85','y'=>'25','ratio'=>'1:1','source'=>'HGP','caption'=>'Nội thất','group'=>'QA'];
    libReject(['operation'=>'save','stamp'=>'stale']+$fields,$imageId);
    libPost(['operation'=>'crop']+$fields,$imageId);
    $copyId=(int)query('SELECT id FROM new_media WHERE filename=?',[basename($created[2])])->fetchColumn();
    [$w,$h]=getimagesize($created[2]);
    libAssert($w===$h && $w>0 && $copyId!==$imageId,'crop');
    $_POST=['title'=>'QA','body'=>"QA\nNội dung",'status'=>'draft','sort_order'=>'0'];
    [$article]=adminContent('article','','edit');
    foreach (['media'=>[(string)$imageId],'before'=>$imageId,'after'=>$imageId] as $key=>$val) {
        query('UPDATE new_content SET metadata=? WHERE code=?',[json_encode(['fields'=>['editor'=>[$key=>$val]]]),$article]);
        libReject($hide,$imageId);
    }
    query('UPDATE new_content SET metadata=? WHERE code=?',['{}',$article]);
    query("INSERT INTO new_settings VALUES ('library_qa_setting',?)",[json_encode(['items'=>[['logo_id'=>$imageId]]])]);
    libReject($hide,$imageId);
    query("UPDATE new_settings SET setting_value='{}' WHERE setting_key='library_qa_setting'");
    query("UPDATE new_settings SET setting_value=? WHERE setting_key='home_v1'",[json_encode(['history'=>[['config'=>['media'=>[$imageId]]]]])]);
    libReject($hide,$imageId);
    $replace=['operation'=>'replace','replacement'=>(string)$copyId];
    libReject($replace,$imageId);
    $old=libRow($imageId);
    libPost($replace+['confirm'=>'yes'],$imageId);
    $archive=(int)query('SELECT id FROM new_media WHERE hidden=1 AND filename=?',[$old['filename']])->fetchColumn();
    libAssert($archive>0 && libRow($imageId)['filename']!==$old['filename'],'shared replacement');
    libPost(['hidden'=>'0'],$archive);
    libAssert(libRow($archive)['filename']===$old['filename'],'archive restore');
    echo count($assets)." originals. Import, duplicate, poster, trash, restore, crop, stale edit, nested references, history and replacement OK\n";
} finally {
    db()->rollBack();
    // Only exclusive files created by this isolated fixture.
    foreach ($created as $file) if (is_file($file)) unlink($file);
}
libAssert(!query('SELECT id FROM new_media WHERE id=?',[$imageId])->fetchColumn(),'rollback');
echo "Rollback OK\n";
