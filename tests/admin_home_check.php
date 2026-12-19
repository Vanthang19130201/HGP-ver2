<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../backend/bootstrap.php';
require __DIR__.'/../backend/content.php';
require __DIR__.'/../backend/admin-model.php';
require __DIR__.'/../backend/admin-home.php';
require __DIR__.'/../backend/admin-operations.php';
require_once __DIR__.'/../backend/home.php';
function passed(bool $ok,string $label):void {
    if (!$ok) throw new RuntimeException($label);
}
function refuse(callable $fn):void {
    try {$fn();} catch (DomainException) {return;}
    throw new RuntimeException('Expected validation error');
}
$created=[];
db()->beginTransaction();
try {
    $original=homeState(true);
    $revision=$original['revision'];
    $schema=homeLayout(file_get_contents(SITE.'/index.html'));
    $order=array_keys($schema);
    [$order[1],$order[2]]=[$order[2],$order[1]];
    $enabled=array_values(array_diff($order,[$order[3]]));
    $fields=[];
    foreach ($schema as $id=>$block) {
        foreach ($block['fields'] as $key=>$field) {
            $fields[$id][$key]=(string)$field['default'];
            $types[$field['type']]=[$id,$key];
        }
    }
    foreach (['image','video'] as $type) {
        $mime=$type==='image'?'image/webp':'video/mp4';
        query('INSERT INTO new_media(filename,original_name,mime,bytes) VALUES(?,?,?,?)',[bin2hex(random_bytes(12)).($type==='image'?'.webp':'.mp4'),'test',$mime,10]);
        [$id,$key]=$types[$type];
        $ids[$type]=$fields[$id][$key]=db()->lastInsertId();
    }
    [$id,$key]=$types['percent'];
    $fields[$id][$key]='52.75';
    $payload=compact('order','enabled','fields');
    $payload['fields']['extra']=array_fill(0,1200,'abc');
    $_POST=['revision'=>(string)$revision,'home_payload'=>json_encode($payload)];
    passed(count(adminHomeInput()[2]['extra'])===1200,'packed fields');
    adminHomeSave('home_draft');
    $editor=homeEditor();
    passed($editor['draft'] && !$editor['sections'][$order[3]]['enabled'] && array_keys($editor['sections'])===$order,'draft');
    passed($editor['sections'][$id]['fields'][$key]['value']==='52.75','hotspot');
    refuse(fn()=>adminHomeSave('home_draft'));
    $_POST['revision']=(string)++$revision;
    refuse(fn()=>adminHomeSave('home_publish'));
    $_POST['confirmed']='yes';
    adminHomeSave('home_publish');
    passed(!homeEditor()['draft'] && homeEditor()['previous'],'publish');
    $_POST=['revision'=>(string)++$revision]; adminHomeSave('home_restore');
    passed(homeEditor()['draft'],'restore');
    $_POST=['revision'=>(string)++$revision]; adminHomeSave('home_reset');
    passed(homeState()['draft']===[],'reset');
    $_POST=['media_id'=>$ids['image'],'hidden'=>'1'];
    refuse(fn()=>adminMedia());
    $_POST=['revision'=>(string)++$revision,'order'=>$order,'enabled'=>$enabled,'fields'=>$fields];
    $_POST['fields'][$id][$key]='101';
    refuse(fn()=>adminHomeSave('home_draft'));
    $_POST['fields']=$fields;
    $_POST['order']=array_reverse($order);
    refuse(fn()=>adminHomeSave('home_draft'));
    echo "Homepage draft, publish, reset, restore, revision, hero, percent and media guards OK\n";
    foreach (['armchairs.jpg','logo-5191.png','design21/hero-can-ho.webp'] as $source) {
        $file=SITE.'/assets/images/'.$source;
        [$mime]=inspectMedia($file);
        $files=adminWebp($file,$mime,bin2hex(random_bytes(20)).'.webp',$created);
        foreach ($files as $name=>$size) {
            $info=getimagesize(MEDIA_DIR.$name);
            passed($info['mime']==='image/webp' && max($info[0],$info[1])<=(str_starts_with($name,'tn-')?400:2400),'image size');
        }
    }
    foreach (['=1+1',"\ttext",' +42','@test','-1',"\n=1"] as $v) passed(csvSafe($v)==="'".$v,'CSV');
    passed(csvSafe('Bàn, ghế')==='Bàn, ghế','CSV normal');
    echo "GD WebP, thumbnail, CSV OK\n";
} finally {
    db()->rollBack();
    foreach ($created as $path) if (is_file($path)) unlink($path);
}
passed(homeState()===$original,'Unexpected data change');
echo "Rollback OK\n";
