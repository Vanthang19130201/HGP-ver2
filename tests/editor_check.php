<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require 'backend/bootstrap.php';
require 'backend/content.php';
require 'backend/storefront.php';
require 'backend/publish.php';
require 'backend/admin-model.php';
require_once 'backend/editor-form.php';
function editorAssert(bool $ok,string $why):void {
    if (!$ok) throw new RuntimeException($why);
}
set_error_handler(static function($severity,$message){throw new RuntimeException($message);});
db()->beginTransaction();
try {
    foreach (['webp'=>'image/webp','mp4'=>'video/mp4'] as $ext=>$mime) {
        $filename=bin2hex(random_bytes(16)).'.'.$ext;
        query("INSERT INTO new_media(filename,original_name,mime,bytes,alt) VALUES(?,?,?,?,?)",[$filename,'qa.'.$ext,$mime,20,'QA']);
        $ids[$ext]=(string)db()->lastInsertId();
    }
    $base=['title'=>'QA','body'=>"Mục\nNội dung",'sort_order'=>'9','status'=>'published','room'=>'room1','wood'=>'wood2',
        'original_cover'=>'ban-tra','gallery'=>[$ids['mp4'],$ids['webp']]];
    foreach ([
        'product'=>['ed_sku'=>'A<b>','ed_color'=>'Đỏ'],
        'project'=>['ed_location'=>'Huế','ed_before'=>'ban-tra','ed_after'=>$ids['webp'],'ed_links'=>'1'],
        'service'=>['ed_scope'=>'Tủ','ed_process'=>"Một\nHai",'ed_faq'=>'Hỏi | Đáp'],
        'article'=>['body'=>"Mục\n**Gỗ** & *bếp* \"tủ\" [thử](/abc/) <script> [x](javascript:bad)\nMục 2\nẢnh",'ed_category'=>'Bếp','ed_media'=>[$ids['mp4'],$ids['webp']]]
    ] as $kind=>$values) {
        if ($kind==='project') $values['ed_related']=[$codes['product']];
        $_POST=$values+$base;
        [$code]=adminContent($kind,'','edit');
        $codes[$kind]=$code;
        $row=query('SELECT * FROM new_content WHERE code=?',[$code])->fetch();
        $meta=json_decode($row['metadata'],true);
        editorAssert($meta['original_cover']==='ban-tra' && $meta['gallery']===array_map('intval',$base['gallery']),'cover/gallery');
        $url=LIST_PATHS[$kind].'/'.$code.'/';
        $html=storefront('/'.$url,file_get_contents(SITE.'/index.html'),true);
        preg_match('~<main\b.*?</main>~s',$html,$m);
        $main=$m[0]??'';
        $expected=match($kind){
            'product'=>['A&lt;b&gt;','Đỏ'],
            'project'=>['Huế','Trước thi công','Sau thi công',$codes['product']],
            'service'=>['<li>Hai</li>','<summary>Hỏi</summary>'],
            'article'=>['<strong>Gỗ</strong>','<em>bếp</em>','href="/abc/"','<video','&lt;script&gt;','Danh mục']
        };
        foreach ($expected as $needle) editorAssert(str_contains($main,$needle),$kind.' '.$needle);
        editorAssert(!str_contains($main,'href="javascript:'),'link');
        if ($kind==='article') {
            $records=embeddedRecords(file_get_contents(SITE.'/index.html'),'design21-data');
            $original=current(array_filter($records,fn($r)=>$r['kind']==='article'));
            $source=file_get_contents(SITE.'/'.$original['url'].'index.html');
            $changed=renderChanges($source,[$original['code']=>$row]);
            $edited=editorRender($changed,$row);
            editorAssert(str_contains($edited,'<strong>Gỗ</strong>') && str_contains($edited,'#muc-2') &&
                str_contains($edited,'</p><video controls'),'existing article and TOC');
            query('UPDATE new_media SET hidden=1 WHERE id=?',[$ids['mp4']]);
            editorAssert(!str_contains(editorRender($changed,$row),'</p><video controls'),'hidden attachment');
        }
        $_POST=['revision'=>'1','duplicate'=>'1'];
        [$copy]=adminContent($kind,$code,'edit');
        $draft=query('SELECT status,metadata FROM new_content WHERE code=?',[$copy])->fetch();
        editorAssert($draft['status']==='draft' && !isset(json_decode($draft['metadata'],true)['fields']['editor']['sku']),'clone');
        $_POST=['revision'=>'1']+array_diff_key($base,['original_cover'=>1]);
        if ($kind==='article') $_POST['gallery']=[$ids['webp']];
        adminContent($kind,$code,'edit');
        $updated=json_decode(query('SELECT metadata FROM new_content WHERE code=?',[$code])->fetchColumn(),true);
        editorAssert($updated['original_cover']==='ban-tra' && $updated['fields']['editor']===$meta['fields']['editor'],'legacy save');
        editorAssert(in_array((int)$ids['mp4'],$updated['gallery'],true),'retain hidden gallery reference');
        if ($kind==='article') query('UPDATE new_media SET hidden=0 WHERE id=?',[$ids['mp4']]);
    }
    $error=false;
    $ordered=editorGallery([['id'=>2],['id'=>3],['id'=>4]],['gallery'=>[4,2]]);
    editorAssert(array_column($ordered,'id')===[4,2,3],'gallery form order');
    foreach ([['original_cover'=>'../ban-tra'],['ed_links'=>'1','ed_related'=>[$copy]],['ed_faq'=>'bad']] as $invalid) {
        $_POST=$invalid+['gallery'=>[]]+$base;
        try {adminContent('service','','edit');throw new RuntimeException('expected rejection');}
        catch (DomainException) {}
    }
} finally {db()->rollBack();}
editorAssert(!query('SELECT code FROM new_content WHERE code=?',[$copy])->fetchColumn(),'rollback');
echo "Editor CRUD, render, validation and rollback OK\n";
