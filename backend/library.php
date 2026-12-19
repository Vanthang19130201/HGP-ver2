<?php
declare(strict_types=1);
require_once __DIR__.'/library-usage.php';

function libraryAssets():array {
    $root=realpath(SITE.'/assets');
    $assets=[];
    if (!$root) return [];
    $tree=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
    foreach ($tree as $entry) {
        $path=$entry->getRealPath();
        if (!$path || $entry->isLink() || !$entry->isFile() || !str_starts_with($path,$root.DIRECTORY_SEPARATOR)) continue;
        $key=str_replace('\\','/',substr($path,strlen($root)+1));
        if (!preg_match('~^(?:[\w-]+/)*[\w-]+(?:\.[\w-]+)*\.(jpg|jpeg|png|webp|mp4)$~D',$key,$m)) continue;
        $mime=match($m[1]){'mp4'=>'video/mp4','jpg','jpeg'=>'image/jpeg',default=>'image/'.$m[1]};
        $assets[$key]=['path'=>$path,'filename'=>$key,'original_name'=>basename($key),'mime'=>$mime,
            'bytes'=>$entry->getSize(),'group'=>dirname($key),'alt'=>''];
    }
    ksort($assets,SORT_NATURAL);
    return $assets;
}
function libraryStore(int $id,array $meta):void {
    query('INSERT INTO new_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',
        ['library_'.$id,json_encode($meta,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
}
function libraryMeta(array $settings,int $id):array {
    return json_decode($settings['library_'.$id]??'{}',true,512,JSON_THROW_ON_ERROR);
}
function libraryStamp(array $file,array $meta):string {
    return hash('sha256',serialize([$file['filename'],$file['alt'],(int)$file['hidden'],$meta]));
}
function libraryPath(string $name):string {
    ensureAdmin((bool)preg_match('/^[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp|mp4)$/D',$name));
    $path=MEDIA_DIR.$name;
    ensureAdmin(is_file($path) && !is_link($path),'Không tìm thấy tệp trong kho.');
    return $path;
}
function libraryCrop(int $w,int $h,int $x,int $y,string $ratio):array {
    $aspect=match($ratio){'1:1'=>1,'4:3'=>4/3,'16:9'=>16/9,'3:4'=>3/4,default=>throw new DomainException('Chọn tỉ lệ cắt.')};
    $cw=max(1,(int)round(min($w,$h*$aspect)));
    $ch=max(1,(int)round(min($h,$w/$aspect)));
    return [max(0,min($w-$cw,(int)round($w*$x/100-$cw/2))),
        max(0,min($h-$ch,(int)round($h*$y/100-$ch/2))),$cw,$ch];
}
function libraryInsert(string $name,string $original,string $mime,int $bytes,string $alt,int $hidden=0):int {
    query('INSERT INTO new_media(filename,original_name,mime,bytes,alt,hidden) VALUES(?,?,?,?,?,?)',
        [$name,$original,$mime,$bytes,$alt,$hidden]);
    return (int)db()->lastInsertId();
}
function libraryImport(array &$created,array $files,array $settings):array {
    $asset=libraryAssets()[post('asset')]??null;
    ensureAdmin((bool)$asset,'Chọn một tệp trong kho gốc.');
    $path=$asset['path'];
    [$mime,$ext,$bytes]=inspectMedia($path);
    ensureAdmin($mime===$asset['mime']);
    $digest=hash_file('sha256',$path);
    foreach ($files as $id=>$file) {
        if ((int)$file['bytes']!==$bytes && !isset($settings['library_'.$id])) continue;
        $known=libraryMeta($settings,$id)['digest']??null;
        if (!$known && is_file(MEDIA_DIR.$file['filename'])) $known=hash_file('sha256',libraryPath($file['filename']));
        ensureAdmin($known!==$digest,'Đã có tệp trùng #'.$id.($file['hidden']?' trong thùng rác. Hãy khôi phục.':' trong thư viện.'));
    }
    $name=libraryCopy($path,$ext,$bytes,$digest,$created);
    $id=libraryInsert($name,$asset['original_name'],$mime,$bytes,adminText('alt',200));
    libraryStore($id,['origin'=>$asset['filename'],'digest'=>$digest,'group'=>adminText('group',60),
        'source'=>adminText('source',300),'caption'=>adminText('caption',500)]);
    return [(string)$id,'/admin/?page=media'];
}
function libraryCopy(string $path,string $ext,int $bytes,string $digest,array &$created):string {
    $name=bin2hex(random_bytes(20)).'.'.$ext;
    $out=fopen(MEDIA_DIR.$name,'xb');
    ensureAdmin((bool)$out);
    $created[]=MEDIA_DIR.$name;
    try {
        $in=fopen($path,'rb');
        ensureAdmin((bool)$in);
        try {ensureAdmin(stream_copy_to_stream($in,$out)===$bytes);} finally {fclose($in);}
    } finally {fclose($out);}
    ensureAdmin(hash_file('sha256',MEDIA_DIR.$name)===$digest);
    return $name;
}
function libraryChange(array &$created):array {
    ensureAdmin(db()->inTransaction());
    require_once __DIR__.'/home.php';
    $op=post('operation');
    $hidden=$op===''?adminNumber('hidden',0,1):0;
    if ($hidden || $op==='replace') homeState(true);
    $settings=query("SELECT setting_key,setting_value FROM new_settings WHERE setting_key NOT LIKE 'auth:%' AND setting_key NOT LIKE 'ops:%' FOR UPDATE")->fetchAll(PDO::FETCH_KEY_PAIR);
    $files=array_column(query("SELECT * FROM new_media WHERE filename NOT LIKE 'tn-%' ORDER BY id FOR UPDATE")->fetchAll(),null,'id');
    if ($op==='import') return libraryImport($created,$files,$settings);
    $id=adminNumber('media_id',1);
    ensureAdmin(isset($files[$id]));
    $file=$files[$id];
    $meta=libraryMeta($settings,$id);
    if (isset($_POST['stamp']) || $op!=='') ensureAdmin(hash_equals(libraryStamp($file,$meta),post('stamp')),
        'Tệp đã thay đổi. Hãy tải lại trước khi lưu.');
    $name=$file['filename'];
    $alt=isset($_POST['alt'])?adminText('alt',200):$file['alt'];
    if ($file['hidden'] && !$hidden && isset($_POST['stamp'])) libraryPath($name);
    ensureAdmin(!$file['hidden'] || $op==='','Khôi phục tệp trước khi sửa.');
    if ($hidden || $op==='replace') {
        $uses=array_keys(libraryUsage($files,$settings,true)[$id]??[]);
        if ($hidden && $uses) throw new DomainException('Tệp đang dùng tại '.$uses[0].'. Hãy gỡ liên kết trước khi ẩn.');
        foreach ($uses as $use) ensureAdmin(!str_ends_with($use,' · URL tệp'),'Có liên kết trực tiếp tới tệp. Hãy đổi liên kết trước.');
    }
    if ($op==='save' || $op==='crop') {
        foreach (['group'=>60,'caption'=>500,'source'=>300] as $field=>$max) $meta[$field]=adminText($field,$max);
        if ($file['mime']==='video/mp4') {
            $meta['poster']=post('poster')===''?null:mediaRefs([post('poster')],true)[0];
        } else {
            $meta['x']=adminNumber('x',0,100);
            $meta['y']=adminNumber('y',0,100);
        }
        libraryStore($id,$meta);
    }
    if ($op==='replace' || $op==='crop') {
        ensureAdmin(str_starts_with($file['mime'],'image/'));
        $source=$op==='crop'?$id:mediaRefs([post('replacement')],true)[0];
        ensureAdmin($op==='crop' || ($source!==$id && post('confirm')==='yes'),'Chọn ảnh khác và xác nhận thay ảnh dùng chung.');
        $path=libraryPath($files[$source]['filename']);
        [$mime,$ext,$bytes]=inspectMedia($path);
        ensureAdmin(str_starts_with($mime,'image/'));
        $original=$files[$source]['original_name'];
        if ($op==='crop') {
            [$width,$height]=getimagesize($path);
            $crop=libraryCrop($width,$height,$meta['x'],$meta['y'],post('ratio'));
            $new=bin2hex(random_bytes(20)).'.webp';
            $sizes=adminWebp($path,$mime,$new,$created,$crop);
            libraryInsert('tn-'.$new,$original,'image/webp',$sizes['tn-'.$new],$alt);
            $copy=libraryInsert($new,$original,'image/webp',$sizes[$new],$alt);
            libraryStore($copy,['digest'=>hash_file('sha256',MEDIA_DIR.$new),'group'=>$meta['group'],
                'source'=>$meta['source'],'caption'=>$meta['caption'],'parent'=>$id]);
        } else {
            // Keep references by ID. The prior file and thumbnail remain restorable.
            $new=libraryCopy($path,$ext,$bytes,hash_file('sha256',$path),$created);
            query('UPDATE new_media SET filename=?,original_name=?,mime=?,bytes=?,alt=? WHERE id=?',
                [$new,$original,$mime,$bytes,$alt,$id]);
            $archive=libraryInsert($name,$file['original_name'],$file['mime'],$file['bytes'],$file['alt'],1);
            query('UPDATE new_media SET hidden=1 WHERE filename=?',['tn-'.$name]);
            libraryStore($archive,$meta);
            $next=libraryMeta($settings,$source);
            $next['group']=$meta['group']??'';
            $next['digest']??=hash_file('sha256',$path);
            libraryStore($id,$next);
            return [(string)$id,'/admin/?page=media'];
        }
    } else ensureAdmin(in_array($op,['','save'],true));
    query('UPDATE new_media SET hidden=?,alt=? WHERE filename IN (?,?)',[$hidden,$alt,$name,'tn-'.$name]);
    return [(string)$id,'/admin/?page=media'.($hidden?'&hidden=1':'')];
}
