<?php
declare(strict_types=1);

function librarySize(int $bytes):string {
    if ($bytes<1024) return $bytes.' B';
    return $bytes<1048576?round($bytes/1024,1).' KB':round($bytes/1048576,2).' MB';
}
$librarySettings=query("SELECT setting_key,setting_value FROM new_settings WHERE setting_key NOT LIKE 'auth:%' AND setting_key NOT LIKE 'ops:%'")->fetchAll(PDO::FETCH_KEY_PAIR);
$libraryFiles=array_column(query("SELECT * FROM new_media WHERE filename NOT LIKE 'tn-%' ORDER BY id DESC")->fetchAll(),null,'id');
$usage=libraryUsage($libraryFiles,$librarySettings);
$storage=(int)query('SELECT COALESCE(SUM(bytes),0) FROM new_media')->fetchColumn();
$digests=$pictures=$groups=$metaById=[];
foreach ($libraryFiles as $mid=>$entry) {
    $info=$metaById[$mid]=libraryMeta($librarySettings,$mid);
    $digest=$info['digest']??null;
    if (!$digest && preg_match('/^[\w-]+\.\w+$/D',$entry['filename']) && is_file(MEDIA_DIR.$entry['filename']) && !is_link(MEDIA_DIR.$entry['filename'])) {
        $digest=hash_file('sha256',MEDIA_DIR.$entry['filename']);
    }
    if ($digest) $digests[$digest][$mid]='#'.$mid.($entry['hidden']?' (đã ẩn)':'');
    if (!$entry['hidden'] && str_starts_with($entry['mime'],'image/')) $pictures[$mid]='#'.$mid.' · '.$entry['original_name'];
    $libraryFiles[$mid]+=$info+['digest'=>$digest];
}
$collection=$originals?libraryAssets():array_filter($libraryFiles,fn($f)=>(bool)$f['hidden']===$hidden);
if ($originals) {
    foreach (json_decode(file_get_contents(SITE.'/assets/data/design21.json'),true,512,JSON_THROW_ON_ERROR) as $record) {
        foreach ($record['photos']??[] as $index=>$photo) {
            $key='images/design21/'.$photo.'.webp';
            if (!isset($collection[$key])) continue;
            $usage[$key]['Dữ liệu gốc · '.$record['title'].' ('.$record['code'].')']=true;
            if ($collection[$key]['alt']==='') {
                $collection[$key]['alt']=mb_substr($record['fields']['photoCaptions'][$index]??$record['title'],0,200);
            }
        }
    }
}
$collectionBytes=array_sum(array_column($collection,'bytes'));
$matches=[];
foreach ($collection as $key=>$entry) {
    $group=$entry['group']??'';
    if ($group!=='') $groups[$group]=$group;
    if (post('folder')!=='' && post('folder')!==$group) continue;
    if (in_array(post('type'),['image','video'],true) && !str_starts_with($entry['mime'],post('type').'/')) continue;
    $haystack=implode(' ',['#'.$key,$entry['original_name'],$entry['alt'],$group,$entry['source']??'',$entry['caption']??'',$entry['origin']??'']);
    if ($search!=='' && mb_stripos($haystack,$search)===false) continue;
    if ($originals) $entry['digest']=hash_file('sha256',$entry['path']);
    $dupes=$digests[$entry['digest']??'']??[];
    unset($dupes[$key]);
    $entry['duplicates']=implode(', ',$dupes);
    $entry['uses']=array_keys($usage[$key]??[]);
    if (post('usage')==='duplicate' && !$dupes) continue;
    if (post('usage')==='used' && !$entry['uses']) continue;
    if (post('usage')==='unused' && $entry['uses']) continue;
    $matches[]=$entry;
}
$rows=array_slice($matches,$offset,21);
$filters=['type'=>['Loại tệp',['image'=>'Hình ảnh','video'=>'Video']]];
if ($groups) $filters['folder']=['Nhóm',$groups];
$filters['usage']=['Trạng thái',['duplicate'=>$originals?'Đã nhập':'Trùng nguồn','used'=>'Có liên kết','unused'=>'Chưa thấy liên kết']];
