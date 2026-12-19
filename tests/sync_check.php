<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require 'backend/bootstrap.php';
require 'backend/admin-model.php';
require 'backend/content.php';
require 'backend/storefront.php';
require 'backend/home.php';
require 'backend/snapshots.php';
function confirmSync($ok,$name){if(!$ok)throw new RuntimeException($name);}
function samplePage(string $url=''):string{
    return storefront('/'.$url,file_get_contents(SITE.'/'.$url.'index.html'),false);
}
function markup(string $html):string{return preg_replace('~<script.*?</script>~s','',$html);}
set_error_handler(fn($n,$m)=>throw new RuntimeException($m));
db()->beginTransaction();
try{
    $id=snapshotCreate();
    $original=snapshotRead($id);
    confirmSync(count($original['content'])>=60,'snapshot');
    $revision=(int)query("SELECT revision FROM new_content WHERE code='about'")->fetchColumn();
    foreach(INFO_ROUTES as $route=>$key){
        query('UPDATE new_content SET body=?,revision=revision+1 WHERE code=?',["Đề mục $key\nThử & <nội dung> $key",$key]);
        $main=markup(samplePage("$route/"));
        confirmSync(str_contains($main,"Thử &amp; &lt;nội dung&gt; $key"),$route);
    }
    snapshotCopy($id,'about',$revision+1);
    confirmSync(!str_contains(markup(samplePage('gioi-thieu/')),'Đề mục about'),'restore');
    echo "Six information pages and signed restore OK\n";
    $meta=json_decode(query("SELECT metadata FROM new_content WHERE code='item0'")->fetchColumn(),true);
    $meta['terms']=['room2','wood2'];
    $meta['original_cover']='ban-tra';
    $meta['slug']='qa-thu-mau';
    query("UPDATE new_content SET metadata=?,revision=revision+1 WHERE code='item0'",[json_encode($meta)]);
    query("UPDATE new_content SET status='hidden',revision=revision+1 WHERE code='s0'");
    query("UPDATE new_settings SET setting_value='Dia chi QA' WHERE setting_key='address'");
    $config=['hours'=>'Giờ thử','main'=>['du-an/'=>['rank'=>1,'label'=>'Công trình QA']],'more'=>['kien-thuc/'=>['rank'=>1,'label'=>'Tin QA']]];
    query("INSERT INTO new_settings VALUES('appearance',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",[json_encode($config)]);
    $home=markup(samplePage());
    foreach(['query=Dia+chi+QA','Công trình QA','Tin QA','Giờ thử'] as $v)confirmSync(str_contains($home,$v),$v);
    confirmSync(!str_contains($home,'data-mega-preview="s0"')&&!str_contains($home,'href="dich-vu/thiet-ke-noi-that/"'),'hidden menu');
    $list=markup(samplePage('mau-noi-that/'));
    confirmSync(str_contains($list,'mau-noi-that/qa-thu-mau/')&&str_contains($list,'Phòng ngủ · Gỗ công nghiệp'),'catalog');
    $detail=markup(samplePage('mau-noi-that/tu-trang-tri-lien-vach/'));
    confirmSync(str_contains($detail,'<dd>Gỗ công nghiệp</dd>')&&str_contains($detail,'Phòng ngủ / Gỗ công nghiệp'),'facts');
    $meta['publish_at']='2099-12-31T08:00';
    query("UPDATE new_content SET metadata=? WHERE code='item0'",[json_encode($meta)]);
    confirmSync(!str_contains(samplePage('mau-noi-that/'),'data-code="item0"'),'scheduled listing');
    samplePage('mau-noi-that/tu-trang-tri-lien-vach/');
    confirmSync(http_response_code()===404,'scheduled route');
    echo "Menus, Maps, visibility, room, material, aliases and publishing schedule OK\n";
    $article=['kind'=>'article','code'=>'post12345678','url'=>'kien-thuc/post12345678/','title'=>'QA','body'=>"Một\nNội dung\nHai\nĐoạn khác",'photos'=>['ban-tra'],'videos'=>[]];
    confirmSync(str_contains(detailMarkup($article),'#muc-2'),'article toc');
    $album=galleryMarkup([
        'code'=>'qa','title'=>'QA','videos'=>[],
        'photos'=>['cover','/media/a.webp','/media/b.webp','/media/c.webp'],
        'roomLabels'=>['/media/a.webp'=>'Bếp & ăn','/media/c.webp'=>'Bếp & ăn']
    ]);
    confirmSync(substr_count($album,'<h3>Bếp &amp; ăn</h3>')===1
        && substr_count($album,'data-photo=')===3
        && strpos($album,'data-photo="3"')<strpos($album,'data-photo="2"')
        && !str_contains($album,'data-photo="0"'),'grouped gallery and original photo indices');
    $schema=homeLayout(file_get_contents(SITE.'/index.html'));
    homeExtraFields($schema);
    $values=[];
    foreach($schema as $block=>$section)foreach($section['fields'] as $key=>$f)$values[$block][$key]=$f['default'];
    $values['hero']['slide_order']='2,1';
    $values['chi-tiet']['living-room-sofa_x']='41.5';
    $keys=array_keys($schema);
    homeSave('home_publish',homeState()['revision'],$keys,$keys,$values);
    $render=samplePage();
    confirmSync(count(embeddedRecords($render,'hgp-data')['heroSlides'])===2&&str_contains($render,'--x:41.5%'),'slider and point');
    echo "New article TOC, two slides and hotspot OK\n";
}finally{
    db()->rollBack();
    if(!empty($id)&&preg_match('/^\d{8}-\d{6}-[a-f0-9]{8}$/D',$id))unlink(snapshotRoot().$id.'.json');
}
