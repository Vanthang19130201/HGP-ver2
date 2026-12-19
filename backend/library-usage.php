<?php
declare(strict_types=1);

// The same index powers the usage list and the transactional trash guard.
function libraryUsage(array $files,array $settings,bool $lock=false):array {
    $used=$names=[];
    foreach ($files as $id=>$file) {
        $names[$file['filename']]=$id;
        $names['tn-'.$file['filename']]=$id;
    }
    $scan=function($value,string $label,string $field='',bool $media=false) use (&$scan,&$used,$names,$files) {
        $media=$media || preg_match('/media|gallery|image|photo|cover|poster|thumb|avatar|logo|banner|video|icon|picture|asset|attachment|illustration|background|favicon|before|after|^og_|^slide_\d+_(desktop|mobile)$/i',$field);
        if (is_array($value)) {
            if (in_array($value['type']??null,['image','video','media'],true)) $media=true;
            foreach ($value as $k=>$child) $scan($child,$label,(string)$k,$media);
            return;
        }
        if (!is_string($value) && !is_int($value)) return;
        $text=trim((string)$value);
        if (preg_match('~^original-([a-z0-9-]+)$~D',$text,$m)) $used['images/design21/'.$m[1].'.webp'][$label]=true;
        if (in_array($field,['original_cover','before','after'],true) && preg_match('/^[a-z][a-z0-9-]*$/D',$text)) {
            $used['images/design21/'.$text.'.webp'][$label]=true;
        }
        if (preg_match_all('~(?:^|\bmedia/)([a-zA-Z0-9_-]+\.(?:webp|jpg|jpeg|png|mp4))\b~',$text,$m)) {
            foreach ($m[1] as $name) if (isset($names[$name])) $used[$names[$name]][$label.' · URL tệp']=true;
        }
        if ($media || $field==='id') {
            foreach (preg_split('/[\s,;]+/',$text) as $part) {
                if (ctype_digit($part) && isset($files[(int)$part])) $used[(int)$part][$label]=true;
            }
        }
    };
    $suffix=$lock?' FOR UPDATE':'';
    foreach (query('SELECT code,title,cover_id,metadata,body FROM new_content'.$suffix) as $row) {
        $label=$row['title'].' ('.$row['code'].')';
        if ($row['cover_id']) $used[$row['cover_id']][$label.' · ảnh bìa']=true;
        $scan(json_decode($row['metadata'],true,512,JSON_THROW_ON_ERROR),$label.' · nội dung');
        $scan($row['body'],$label.' · bài viết');
    }
    foreach ($settings as $key=>$raw) {
        if (preg_match('/^library_\d+$/D',$key)) {
            $meta=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
            if (!empty($meta['poster'])) $used[$meta['poster']]['Ảnh đại diện video #'.substr($key,8)]=true;
            continue;
        }
        $value=json_decode($raw,true);
        if (json_last_error()!==JSON_ERROR_NONE) $value=$raw;
        if ($key==='home_v1' && is_array($value)) {
            foreach (['draft'=>'bản nháp','live'=>'đang hiển thị','previous'=>'bản trước'] as $part=>$label) {
                $scan($value[$part]??[],'Trang chủ · '.$label);
            }
            foreach ($value['history']??[] as $entry) {
                $scan($entry['config']??[],'Trang chủ · lịch sử #'.(int)($entry['revision']??0));
            }
        } else $scan($value,'Cài đặt · '.$key,$key);
    }
    return $used;
}
