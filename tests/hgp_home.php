<?php
if(PHP_SAPI!=='cli') exit;
require 'backend/bootstrap.php';
require 'backend/content.php';
require 'backend/storefront.php';
require 'backend/home.php';
set_error_handler(static function($severity,$message){throw new RuntimeException($message);});
function expectHome(bool $ok,string $why):void {if(!$ok)throw new RuntimeException($why);}
db()->beginTransaction();
try{
    $html=file_get_contents(SITE.'/index.html');
    $schema=homeLayout($html);
    $order=array_keys($schema);
    $rev=homeState()['revision'];
    $before=storefront('/',$html,false);
    foreach($schema as $id=>$section)foreach($section['fields'] as $key=>$field){
        $fields[$id][$key]=$field['default'];
    }
    $pick=fn($id,$prefix)=>array_values(array_filter(array_keys($fields[$id]),fn($k)=>str_starts_with($k,$prefix)))[0];
    $file=bin2hex(random_bytes(10)).'.webp';
    query("INSERT INTO new_media(filename,original_name,mime,bytes,alt) VALUES(?,?,'image/webp',100,'Ảnh thử')",[$file,$file]);
    $image=db()->lastInsertId();
    $fields['hero'][$pick('hero','span_')]='Phòng & <b>nhà</b>';
    $fields['hero']['slide_0_image']=$image;
    $fields['hero']['slide_1_image']='original-ban-tra';
    $fields['du-an'][$pick('du-an','photo_')]=$image;
    $fields['chi-tiet']['living-room-sofa_x']='12.25';
    [$order[1],$order[2]]=[$order[2],$order[1]];
    $enabled=array_diff($order,['chat-lieu']);
    foreach([['hero',$pick('hero','url_'),'//outside/'],['chi-tiet','living-room-sofa_x','101'],['hanh-trinh-thi-cong',$pick('hanh-trinh-thi-cong','video_'),$image]] as [$id,$key,$bad]){
        $invalid=$fields;
        $invalid[$id][$key]=$bad;
        try{homeSave('home_draft',$rev,$order,$enabled,$invalid);throw new RuntimeException('Invalid '.$key);}
        catch(DomainException){}
    }
    homeSave('home_draft',$rev++,$order,$enabled,$fields);
    expectHome(homeMediaUsed((int)$image)&&homeEditor()['draft'],'draft');
    expectHome(storefront('/',$html,false)===$before,'draft leak');
    try{homeSave('home_reset',$rev-1,[],[],[]);throw new RuntimeException('stale');}catch(DomainException){}
    homeSave('home_publish',$rev++,$order,$enabled,$fields);
    $live=storefront('/',$html,false);
    expectHome(str_contains($live,'Phòng &amp; &lt;b&gt;nhà&lt;/b&gt;'),'escaped text');
    expectHome(!str_contains($live,'id="chat-lieu"')&&str_contains($live,'--x:12.25%'),'visibility/position');
    expectHome(strpos($live,'id="mau-noi-that"')<strpos($live,'id="khong-gian"'),'order');
    expectHome(embeddedRecords($live,'hgp-data')['heroSlides'][0]['image']==='/media/'.$file,'slide');
    expectHome(embeddedRecords($live,'hgp-data')['heroSlides'][1]['image']==='design21/ban-tra.webp','original');
    expectHome(array_column(embeddedRecords($live,'design21-data'),null,'code')['source-house']['photos'][0]==='/media/'.$file,'album');
    if(in_array($argv[1]??'',['fixture','minimal'],true)){
        if($argv[1]==='minimal'){
            homeSave('home_publish',$rev++,$order,['hero'],$fields);
            $live=storefront('/',$html,false);
        }
        echo $live;
        return;
    }
    homeSave('home_restore',$rev++,[],[],[]);
    expectHome(homeState()['draft']===homeState()['previous'],'restore');
    homeSave('home_reset',$rev++,[],[],[]);
    expectHome(homeState()['draft']===[]&&storefront('/',$html,false)===$live,'reset');
    echo "PASS home draft, revision, media, order, visibility, hotspot, album, restore, reset\n";
}finally{db()->rollBack();}
