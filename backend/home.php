<?php
declare(strict_types=1);
require_once __DIR__.'/home-layout.php';

function homeState(bool $lock=false):array {
    if($lock){
        if(!db()->inTransaction()) throw new LogicException('Transaction required');
        query("INSERT INTO new_settings VALUES ('home_v1','{}') ON DUPLICATE KEY UPDATE setting_key=setting_key");
    }
    $raw=query("SELECT setting_value FROM new_settings WHERE setting_key='home_v1'".($lock?' FOR UPDATE':''))->fetchColumn();
    return json_decode($raw?:'{}',true,64,JSON_THROW_ON_ERROR)+['revision'=>0,'live'=>[],'draft'=>null,'previous'=>null];
}
function homeMediaUsed(int $id):bool {
    $state=homeState();
    foreach(['draft','live','previous'] as $key){
        if(in_array($id,$state[$key]['media']??[],true)) return true;
    }
    foreach($state['history']??[] as $entry)if(in_array($id,$entry['config']['media']??[],true))return true;
    return false;
}
function homeOriginals():array {
    static $images;
    if(isset($images))return $images;
    $images=$titles=[];
    foreach(json_decode(file_get_contents(SITE.'/assets/data/design21.json'),true) as $row){
        foreach($row['photos']??[] as $i=>$photo){
            $titles[$photo]??=$row['fields']['photoCaptions'][$i]??$row['title'];
        }
    }
    foreach(glob(SITE.'/assets/images/design21/*.webp') as $file){
        $name=pathinfo($file,PATHINFO_FILENAME);
        if(!preg_match('/^[a-z0-9-]+$/D',$name)||preg_match('/-(768|mobile)$/D',$name))continue;
        $images['original-'.$name]=['url'=>'/assets/images/design21/'.$name.'.webp','mime'=>'image/webp',
            'alt'=>$titles[$name]??ucfirst(str_replace('-',' ',$name))];
    }
    return $images;
}
function homeMedia():array {
    return query("SELECT id,filename,mime,alt FROM new_media WHERE hidden=0 AND filename NOT LIKE 'tn-%'")->fetchAll(PDO::FETCH_UNIQUE)+homeOriginals();
}
function homeEditor():array {
    $state=homeState();
    $config=$state['draft']??$state['live'];
    $schema=homeLayout(file_get_contents(SITE.'/index.html'));
    homeExtraFields($schema);
    $media=homeMedia();
    $sections=[];
    foreach(array_unique(array_merge($config['order']??[],array_keys($schema))) as $id){
        if(!isset($schema[$id])) continue;
        $section=$schema[$id];
        $section['enabled']=!in_array($id,$config['hidden']??[],true);
        foreach($section['fields'] as $key=>&$field){
            $field['value']=$config['fields'][$id][$key]??$field['default'];
            if(in_array($field['type'],['video','image'],true) && isset($media[$field['value']])){
                $file=$media[$field['value']];
                $field['preview']=$file['url']??'/media/'.$file['filename'];
            }
        }
        unset($field);
        $sections[$id]=$section;
    }
    return ['history'=>array_column($state['history']??[],'date','revision'),'revision'=>$state['revision'],'sections'=>$sections,'draft'=>$state['draft']!==null,'previous'=>$state['previous']!==null];
}
function homeValidateLink(string $value):bool {
    if(!preg_match('~^/?(?:[a-z0-9-]+/)*(?:\?[a-zA-Z0-9_=&%-]+)?(?:#[a-z0-9-]+)?$~D',$value))return false;
    $path=trim(explode('?',explode('#',$value)[0])[0],'/');
    if($path===''||is_file(SITE.'/'.$path.'/index.html'))return true;
    if(!preg_match('~^(mau-noi-that|dich-vu|du-an|kien-thuc)/([a-z]+[0-9]{8})$~D',$path,$m))return false;
    $kind=['mau-noi-that'=>'product','dich-vu'=>'service','du-an'=>'project','kien-thuc'=>'article'][$m[1]];
    return (bool)query("SELECT code FROM new_content WHERE kind=? AND code=? AND status='published'",[$kind,$m[2]])->fetchColumn();
}
function homeSave(string $action,int $revision,array $order,array $enabled,array $fields,?int $restore=null):void {
    $state=homeState(true);
    if($state['revision']!==$revision)throw new DomainException('Trang chủ đã thay đổi ở phiên khác. Hãy tải lại.');
    if($action==='home_restore'){
        if($restore!==null){
            $versions=array_column($state['history']??[],'config','revision');
            $state['draft']=$versions[$restore]??throw new DomainException('Phiên bản không còn trong lịch sử.');
        }else $state['draft']=$state['previous']??throw new DomainException('Chưa có phiên bản trước.');
    }elseif($action==='home_reset'){
        $state['draft']=[];
    }elseif(in_array($action,['home_draft','home_publish'],true)){
        $schema=homeLayout(file_get_contents(SITE.'/index.html'));
        if(count($order)!==count($schema)||count(array_filter($order,'is_string'))!==count($schema)||
           array_diff(array_keys($schema),$order)||reset($order)!=='hero') throw new DomainException('Thứ tự trang chủ không hợp lệ.');
        $config=['order'=>array_values($order),'hidden'=>array_values(array_diff($order,$enabled,['hero'])),'media'=>[],'fields'=>[]];
        $media=homeMedia();
        $legacy=!isset($fields['hero']['slide_order']);
        $prior=$state['draft']??$state['live'];
        homeExtraFields($schema);
        $choices=homeChoices();
        $orderValue=$fields['hero']['slide_order']??$prior['fields']['hero']['slide_order']??'0,1,2';
        if(!is_string($orderValue))throw new DomainException('Thứ tự banner không hợp lệ.');
        $slides=homeSlideOrder($orderValue);
        foreach($schema as $id=>$section){
            foreach($section['fields'] as $key=>$field){
                $v=$fields[$id][$key]??null;
                if($id==='hero' && preg_match('/^slide_(\\d+)_(.*)$/',$key,$match)){
                    if(!in_array($match[1],$slides,true))continue;
                    if((int)$match[1]>=3){
                        if($legacy)$v??=$prior['fields'][$id][$key]??'';
                        if($match[2]!=='mobile' && $v==='')throw new DomainException('Cần chọn ảnh và mô tả cho banner mới.');
                    }
                }
                if(in_array($field['type'],['selection','slides'],true) && $legacy)$v??=$prior['fields'][$id][$key]??$field['default'];
                $error=$section['label'].' · '.$field['label'];
                if(!is_string($v)||!mb_check_encoding($v,'UTF-8')) throw new DomainException('Thiếu trường '.$error.'. Tải lại trang và thử lại.');
                $v=trim(str_replace("\r\n","\n",$v));
                if($v===$field['default']) continue;
                $valid=match($field['type']){
                    'slides'=>true,
                    'selection'=>homeValidList($v,array_keys($choices[$field['kind']]??[]),$field['limit']),
                    'image','video'=>isset($media[$v]) && str_starts_with($media[$v]['mime'],$field['type'].'/'),
                    'link'=>homeValidateLink($v),
                    'percent'=>preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D',$v) && (float)$v<=100,
                    'textarea'=>mb_strlen($v)<=1500,
                    default=>mb_strlen($v)<=180
                };
                if(!$valid || $v==='')throw new DomainException('Kiểm tra lại '.$error.'.');
                if(in_array($field['type'],['image','video'],true)&&ctype_digit($v)) $config['media'][]=(int)$v;
                $config['fields'][$id][$key]=$v;
            }
        }
        if($action==='home_publish'){
            $state['history']??=[];
            if($state['previous']!==null){
                array_unshift($state['history'],['revision'=>$state['previousRevision']??0,
                    'date'=>$state['previousDate']??'Bản cũ','config'=>$state['previous']]);
                $state['history']=array_slice($state['history'],0,9);
            }
            $state['previousRevision']=$state['liveRevision']??$revision;
            $state['previousDate']=$state['liveDate']??'Bản ban đầu';
            $state['liveRevision']=$revision+1;
            $state['liveDate']=date('d/m/Y H:i');
            $state['previous']=$state['live'];
            $state['live']=$config;
            $state['draft']=null;
        }else $state['draft']=$config;
    }else throw new DomainException('Thao tác không hợp lệ.');
    $state['revision']++;
    do {
        $encoded=json_encode($state,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        if(strlen($encoded)<=65000 || empty($state['history']))break;
        array_pop($state['history']);
    }while(true);
    if(strlen($encoded)>65000)throw new DomainException('Nội dung quá dài. Hãy rút gọn các đoạn văn.');
    query("UPDATE new_settings SET setting_value=? WHERE setting_key='home_v1'",[$encoded]);
}
function homeRender(string $html,string $legacyTitle=''):string {
    $preview=($_GET['home_preview']??'')==='1';
    if($preview){
        startSession();
        require_once __DIR__.'/account-security.php';
        if(PHP_SAPI!=='cli' && !grantActive(accountState((int)($_SESSION['admin']??0)),(int)($_SESSION['version']??0)))fail(403);
        $user=query('SELECT role,session_version FROM new_admins WHERE id=? AND enabled=1',[$_SESSION['admin']??0])->fetch();
        if(!$user||!in_array($user['role'],['owner','editor'],true)||$user['session_version']!==($_SESSION['version']??null))fail(403,'Đăng nhập quản trị để xem bản nháp.');
        session_write_close();
        if(!headers_sent())header('X-Frame-Options: SAMEORIGIN');
    }
    $state=homeState();
    $config=$preview?($state['draft']??$state['live']):$state['live'];
    if($config) $html=renderHomeLayout($html,$config,homeMedia());
    if($legacyTitle!=='' && !preg_grep('/^span_/',array_keys($config['fields']['hero']??[]))){
        $html=preg_replace_callback('~<h1\b[^>]*>.*?</h1>~s',fn()=>'<h1 tabindex="-1"><span>'.h($legacyTitle).'</span></h1>',$html,1);
    }
    if($preview)$html=str_replace('<title>','<title>[Xem trước] ',$html);
    return $html;
}
