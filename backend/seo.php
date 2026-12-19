<?php
declare(strict_types=1);

function pageHead(string $html,string $path,array $rows,array $settings):string {
    if(http_response_code()===404 || isset($_GET['home_preview']))return $html;
    $slug=trim($path,'/');
    $byCode=array_column($rows,null,'code');
    $record=$byCode[INFO_ROUTES[$slug]??'']??null;
    foreach($rows as $row){
        if(isset(PUBLIC_SECTIONS[$row['kind']]) && isReleased($row) && '/'.publicationUrl($row,true)===$path){
            $record=$row;
            $path='/'.publicationUrl($row);
            break;
        }
    }
    $meta=json_decode($record['metadata']??'{}',true);
    if(($record['kind']??'')==='policy'){
        $approved=($meta['approved_revision']??0)===(int)$record['revision'];
        $html=preg_replace('~<div class="editorial-note">DỰ THẢO[^<]+</div>~u',$approved?'':'<div class="editorial-note">Thông tin tham khảo, đang chờ Hoàng Gia Phát xác nhận.</div>',$html);
        if(!$approved)$html=str_replace('<html ','<html data-policy-draft ',$html);
    }
    $html=strtr($html,[
        'Đọc dự thảo bảo mật'=>'Xem thông tin bảo mật',
        'Dữ liệu trong bản trải nghiệm'=>'Cách website sử dụng thông tin',
        'Phạm vi bản trải nghiệm'=>'Phạm vi thông tin',
    ]);
    $origin=siteOrigin();
    $address=$origin.$path;
    $brand=$settings['brand']??'Hoàng Gia Phát';
    $extract=static function(string $regex,string $input):string{
        return preg_match($regex,$input,$m)?html_entity_decode(trim(strip_tags($m[1])),ENT_QUOTES|ENT_HTML5,'UTF-8'):'';
    };
    $title=$extract('~<title>(.*?)</title>~s',$html);
    $summary=$extract('~<meta name="description" content="([^"]*)"~i',$html);
    $default=$extract('~<meta property="og:image" content="([^"]*)"~i',$html);
    $html=preg_replace('~<meta property="og:image"[^>]*>~i','',$html);
    $pic='';
    if(!empty($meta['og_image'])){
        $file=query("SELECT filename FROM new_media WHERE id=? AND hidden=0 AND mime LIKE 'image/%'",[$meta['og_image']])->fetchColumn();
        if($file)$pic='/media/'.rawurlencode($file);
    }
    $main=explode('</main>',explode('<main',$html,2)[1]??'',2)[0];
    if(!$pic&&($record||!$default)&&preg_match('~(?:src|poster)="(/?assets/[\w./-]+|/media/[\w.-]+)\.(webp|png|jpeg|jpg)"~i',$main,$m))
        $pic='/'.ltrim($m[1],'/').'.'.$m[2];
    $image=$pic?$origin.$pic:($default?:$origin.'/assets/images/design21/hero-can-ho.webp');
    $article=($record['kind']??'')==='article';
    $extra='';
    foreach(['title'=>$title,'description'=>$summary,'type'=>$article?'article':'website','url'=>$address,'site_name'=>$brand,'image'=>$image,'locale'=>'vi_VN'] as $key=>$value)
        $extra.='<meta property="og:'.$key.'" content="'.h($value).'">';
    $org=['@type'=>'Organization','@id'=>$origin.'/#business','name'=>$brand,'url'=>$origin.'/','telephone'=>$settings['phone']??'','address'=>$settings['address']??''];
    $graph=[$org];
    if($article)$graph[]=['@type'=>'Article','headline'=>$record['title'],'image'=>$image,'mainEntityOfPage'=>$address,'publisher'=>['@id'=>$org['@id']]];
    if($slug!==''){
        $links=['/'=>'Trang chủ'];
        if($record && isset(PUBLIC_SECTIONS[$record['kind']]))$links['/'.PUBLIC_SECTIONS[$record['kind']].'/']=['article'=>'Kiến thức','project'=>'Dự án','service'=>'Dịch vụ','product'=>'Mẫu nội thất'][$record['kind']];
        $links[$path]=$record['title']??$title;
        $trail=[];
        foreach($links as $href=>$name)$trail[]=['@type'=>'ListItem','position'=>count($trail)+1,'name'=>$name,'item'=>$origin.$href];
        $graph[]=['@type'=>'BreadcrumbList','itemListElement'=>$trail];
    }
    $extra.='<script type="application/ld+json">'.json_encode(['@context'=>'https://schema.org','@graph'=>$graph],JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).'</script>';
    if(defined('HGP_HOSTED')){
        $token=HGP_CONFIG['search_console']??'';
        if(!$slug&&preg_match('/^[a-zA-Z0-9_-]{10,200}$/D',$token))$extra.='<meta name="google-site-verification" content="'.$token.'">';
        if((HGP_CONFIG['metrics']??false)===true)$extra.='<script src="/assets/js/metrics.js" defer></script>';
    }
    return str_replace('</head>',$extra.'</head>',$html);
}
