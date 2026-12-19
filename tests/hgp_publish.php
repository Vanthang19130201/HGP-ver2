<?php
if(PHP_SAPI!=='cli')exit;
require 'backend/bootstrap.php';
require 'backend/content.php';
require 'backend/storefront.php';
require 'backend/publish.php';
function verifyPublish(bool $ok,string $label):void { if(!$ok)throw new RuntimeException($label); }
function renderLocal(string $url,bool $useShell=false):string {
    return storefront('/'.$url,file_get_contents(SITE.'/'.($useShell?'':$url).'index.html'),$useShell);
}
set_error_handler(static function($severity,$message){throw new RuntimeException($message);});
db()->beginTransaction();
try{
    $key=(string)random_int(10000000,99999999);
    $name='Kiểm thử & nội thất '.$key;
    $settings=['brand'=>'Gỗ thử nghiệm','phone'=>'0999999999','featured'=>'item'.$key,'home_title'=>'Thử nghiệm cục bộ'];
    foreach($settings as $k=>$v)query("UPDATE new_settings SET setting_value=? WHERE setting_key=?",[$v,$k]);
    query("INSERT INTO new_media(filename,original_name,mime,bytes) VALUES(?,?,?,?)",[$key.'.webp','qa.webp','image/webp',123]);
    $id=db()->lastInsertId();
    foreach(['product'=>'item','article'=>'post','service'=>'s','project'=>'project','faq'=>'faq'] as $kind=>$prefix){
        $code=$prefix.$key;
        query("INSERT INTO new_content(code,kind,title,body,metadata,cover_id) VALUES (?,?,?,?,?,?)",[$code,$kind,$name,"Giới thiệu\nNội dung thử",json_encode(['fields'=>[],'photos'=>[],'terms'=>['wood0','room0']]),$id]);
        $path=isset(LIST_PATHS[$kind])?LIST_PATHS[$kind].'/':'cau-hoi/';
        $listing=renderLocal($path);
        verifyPublish(str_contains($listing,h($name)), $kind.' title');
        if($kind==='faq')continue;
        verifyPublish(str_contains($listing,'data-code="'.$code.'"'),$kind.' card');
        $detail=renderLocal($path.$code.'/',true);
        verifyPublish(str_contains($detail,'<h1 tabindex="-1">'.h($name).'</h1>') && str_contains($detail,'/media/'.$key.'.webp'),$kind.' detail');
        verifyPublish(str_contains($detail,'tu-van/?context='.$code),$kind.' context');
    }
    $home=renderLocal('');
    verifyPublish(str_contains($home,'Thử nghiệm cục bộ') && str_contains($home,'tel:0999999999') && embeddedRecords($home,'hgp-data')['featured']===['item'.$key],'settings');
    query("UPDATE new_content SET status='hidden',revision=revision+1 WHERE code IN (?,?)",['item0','item'.$key]);
    $hidden=renderLocal('mau-noi-that/');
    verifyPublish(!str_contains($hidden,'data-code="item0"') && !str_contains($hidden,'data-code="item'.$key.'"'),'hidden');
    verifyPublish(!in_array('item0',array_column(embeddedRecords($hidden,'design21-data'),'code')),'hidden data');
    renderLocal('mau-noi-that/item'.$key.'/',true);
    verifyPublish(http_response_code()===404,'hidden route');
    echo "PASS: published content, gallery, settings, hidden records and 404\n";
} finally {db()->rollBack();}
