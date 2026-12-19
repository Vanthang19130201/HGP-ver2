<?php
declare(strict_types=1);
require_once __DIR__.'/sync.php';

// Reuse the static page shell, stable URLs, anchors and customer-side JSON contracts.
function embeddedRecords(string $html,string $id):array {
    preg_match('~<script id="'.$id.'" type="application/json">(.*?)</script>~s',$html,$m);
    return json_decode($m[1],true,512,JSON_THROW_ON_ERROR);
}
function storeRecords(string $html,string $id,array $data):string {
    $json=json_encode($data,JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    return preg_replace_callback('~(<script id="'.$id.'" type="application/json">).*?</script>~s',fn($m)=>$m[1].$json.'</script>',$html);
}
function photoUrl(string $key):string {
    return str_starts_with($key,'/media/')?$key:'assets/images/design21/'.$key.'.webp';
}
function publishContent(string $html,string $path,array $rows,array $settings,bool $dynamic):array {
    $original=array_column(embeddedRecords($html,'design21-data'),null,'code');
    $home=embeddedRecords($html,'hgp-data');
    $samples=array_column($home['samples'],null,'code');
    $baseline=array_column(json_decode(file_get_contents(SITE.'/assets/data/design21.json'),true),null,'code');
    $titles=array_column($rows,'title','code');
    $media=query('SELECT id,filename,mime,alt FROM new_media WHERE hidden=0')->fetchAll(PDO::FETCH_UNIQUE);
    $current=null;
    $published=$removed=$new=$changed=$order=[];
    foreach($rows as $row){
        $code=$row['code'];
        $kind=$row['kind'];
        $known=isset($baseline[$code]);
        $url=$original[$code]['url']??(isset(LIST_PATHS[$kind])?LIST_PATHS[$kind].'/'.$code.'/':'');
        $match=$url!=='' && trim($path,'/')===trim($url,'/');
        if(!isReleased($row)){
            if ($match) return unavailableContent();
            if($known) $removed[$code]=$original[$code]??$baseline[$code];
            unset($samples[$code]);
            continue;
        }
        $meta=json_decode($row['metadata'],true,512,JSON_THROW_ON_ERROR);
        $r=$original[$code]??$baseline[$code]??['kind'=>$kind,'code'=>$code,'url'=>$url,'fields'=>[],'photos'=>[],'terms'=>[]];
        $r['title']=$row['title'];
        $r['body']=$row['body'];
        $r['terms']=$meta['terms']??[];
        $r['fields']=array_replace($r['fields']??[],$meta['fields']??[]);
        $originalCover=$meta['original_cover']??'';
        if(preg_match('/^[a-z0-9_-]+$/iD',$originalCover)&&is_file(SITE.'/assets/images/design21/'.$originalCover.'.webp')){
            $r['photos'][0]=$originalCover;
            $r['fields']['original_cover']=$originalCover;
        }
        $r['videos']=[];
        $cover=$media[$row['cover_id']]??null;
        if($cover && str_starts_with($cover['mime'],'image/')) $r['photos'][0]='/media/'.$cover['filename'];
        foreach($meta['gallery']??[] as $id) {
            if(!isset($media[$id])) continue;
            $source='/media/'.$media[$id]['filename'];
            if(!empty($meta['fields']['editor']['rooms'][$id]))$r['roomLabels'][$source]=$meta['fields']['editor']['rooms'][$id];
            if($media[$id]['mime']==='video/mp4') $r['videos'][]=$source;
            elseif(!in_array($source,$r['photos'],true)) $r['photos'][]=$source;
        }
        if(!$r['photos'] && isset(LIST_PATHS[$kind])) {
            foreach($meta['gallery']??[] as $id)if(str_starts_with($media[$id]['mime']??'','image/')){
                $r['photos'][]='/media/'.$media[$id]['filename'];
                break;
            }
            if(!$r['photos'])$r['photos'][]='hero-can-ho';
        }
        if($kind==='product'){
            $r['id']??=$code;
            $room=current(preg_grep('/^room/',$r['terms']))?:'';
            $wood=current(preg_grep('/^wood/',$r['terms']))?:'';
            $r['label']=implode(' · ',array_filter([$titles[$room]??'',$titles[$wood]??'']));
            $photo=$r['photos'][0];
            $samples[$code]=array_replace($samples[$code]??['width'=>1200,'height'=>800],[
                'code'=>$code,'id'=>$r['id'],'name'=>$r['title'],'url'=>$url,'image'=>str_starts_with($photo,'/media/')?$photo:"design21/$photo.webp",
                'category'=>$titles[$room]??'','material'=>$titles[$wood]??'',
                'categoryId'=>['room0'=>'living','room1'=>'kitchen','room2'=>'bedroom'][$room]??'other'
            ]);
            if(str_starts_with($photo,'/media/')) unset($samples[$code]['smallWidth']);
        }
        if(!$known) $new[$code]=$r;
        if(!$known || $row['revision']>1) $changed[$code]=$r;
        if($match) $current=$row;
        $order[$code]=(int)$row['sort_order'];
        $published[$code]=$r;
    }
    if ($dynamic && (!$current || !isset($new[$current['code']]))) return unavailableContent();
    $data=[];
    foreach($original+$new as $code=>$_) if(isset($published[$code]) && $published[$code]['kind']!=='faq') $data[]=$published[$code];
    $featured=array_filter(explode(',',$settings['featured']??''));
    if($featured) {
        $home['featured']=array_values(array_map(fn($c)=>$samples[$c]['id'],array_filter($featured,fn($c)=>isset($samples[$c]))));
        $samples=array_replace(array_intersect_key(array_flip($featured),$samples),$samples);
    }
    $home['samples']=array_values($samples);
    $html=storeRecords(storeRecords($html,'design21-data',$data),'hgp-data',$home);
    if ($dynamic) {
        $r=$new[$current['code']];
        $html=str_replace(['<base href="./">','data-page="home"'],['<base href="../../">','data-page="'.$r['kind'].'"'],$html);
        $html=preg_replace_callback('~<title>.*?</title>~s',fn()=>'<title>'.h($r['title']).' — Hoàng Gia Phát</title>',$html);
        $html=preg_replace_callback('~<main\b.*?</main>~s',fn()=>detailMarkup($r),$html);
    }
    $html=syncInfo($html,$path,$changed);
    $html=syncServiceLinks($html,$published,$removed,$new);
    $html=syncMarkup($html,$path,$published,$removed,$new,$changed,$order,$current,$featured);
    if(str_contains($html,'<video ')&&str_contains($html,'/media/')){
        $posters=[];
        foreach($media as $id=>$file){
            if($file['mime']!=='video/mp4')continue;
            $poster=json_decode($settings['library_'.$id]??'{}',true)['poster']??null;
            if(isset($media[$poster]))$posters['/media/'.$file['filename']]='/media/'.$media[$poster]['filename'];
        }
        $html=preg_replace_callback('~<video [^>]*src="(/media/[^"]+)"[^>]*>~',fn($m)=>isset($posters[$m[1]])&&!str_contains($m[0],'poster=')?'<video poster="'.h($posters[$m[1]]).'" '.substr($m[0],7):$m[0],$html);
    }
    if($current && is_file(__DIR__.'/editor.php')){
        require_once __DIR__.'/editor.php';
        if(function_exists('editorRender'))$html=editorRender($html,$published[$current['code']]);
    }
    return [$html,$current];
}
function unavailableContent():array {
    http_response_code(404);
    $html=file_get_contents(SITE.'/404.html');
    $html=preg_replace('~<base href="[^"]*">~','<base href="/">',$html);
    // Render the same published data set as other pages, excluding private drafts.
    return [storefront('/404.html',$html,false),null];
}
function galleryMarkup(array $r):string {
    $out='';
    $groups=[];
    foreach($r['photos'] as $i=>$src){
        if(!$i || !str_starts_with($src,'/media/')) continue;
        $room=$r['roomLabels'][$src]??'';
        $groups[$room]=($groups[$room]??'').'<button class="album-image" data-album="'.$r['code'].'" data-photo="'.$i.'"><img loading="lazy" alt="'.h($r['title']).'" src="'.h($src).'"></button>';
    }
    foreach($groups as $room=>$photos)$out.=($room!==''?'<h3>'.h((string)$room).'</h3>':'').'<div class="editorial-grid">'.$photos.'</div>';
    foreach($r['videos'] as $src) $out.='<video controls playsinline preload="metadata" width="100%" src="'.h($src).'"></video>';
    return $out?'<section class="album"><h2>Hình ảnh và video</h2>'.$out.'</section>':'';
}
function detailMarkup(array $r):string {
    $code=$r['code'];$title=h($r['title']);$kind=$r['kind'];
    $actions='<a class="pill primary" href="tu-van/?context='.$code.'">Nhận tư vấn</a>';
    $back='<nav class="breadcrumb"><a class="pill" href="'.LIST_PATHS[$kind].'/">← '.KINDS[$kind].'</a></nav>';
    $intro='<div class="page-intro"><p class="eyebrow">'.h($r['fields']['editor']['category']??KINDS[$kind]).'</p><h1 tabindex="-1">'.$title.'</h1></div>';
    $photo='<img src="'.h(photoUrl($r['photos'][0])).'" alt="'.$title.'" fetchpriority="high">';
    $frame='<main id="main" class="page-main wrap" data-view="'.$kind.'">'.$back;
    if($kind==='article'){
        $toc=$copy='';
        foreach(articleSections($r['body']) as $i=>$section){
            $n=$i+1;
            $heading=h($section['heading']);
            $toc.='<a href="'.h($r['url']).'#muc-'.$n.'"><span>'.sprintf('%02d',$n).'</span>'.$heading.'</a>';
            $copy.='<section id="muc-'.$n.'" class="article-section" tabindex="-1"><h2>'.$heading.'</h2><p>'.h($section['text']).'</p></section>';
        }
        return $frame.$intro.'<figure class="journal-hero">'.$photo.'</figure><div class="article-reading-layout"><nav class="article-toc" aria-label="Mục lục bài viết"><p>Trong bài viết</p>'.$toc.'</nav><article class="prose article-copy">'.$copy.'<div class="actions">'.$actions.'</div></article></div>'.galleryMarkup($r).'</main>';
    }
    if($kind==='product') $actions.='<button class="pill" data-save="'.$code.'">Lưu mẫu</button><button class="text-link" data-share="'.$code.'">Chia sẻ ↗</button>';
    $copy='';
    foreach(preg_split('/\R+/u',$r['body'],-1,PREG_SPLIT_NO_EMPTY) as $j=>$line){
        $tag=$kind==='article' && $j%2===0?'h2':'p';
        $copy.='<'.$tag.'>'.h($line).'</'.$tag.'>';
    }
    if($kind==='product')$actions.='<a class="pill" href="nhu-cau/?sample='.$code.'">Thêm vào nhu cầu</a>';
    if($kind==='service')$actions.='<a class="pill" href="nhu-cau/?service='.$code.'">Chọn dịch vụ</a>';
    return $frame.($kind==='product'?'':$intro).'<div class="detail-layout"><div class="product-media"><button class="detail-photo" data-album="'.$code.'" data-photo="0">'.$photo.'<span class="photo-hint">Xem ảnh ↗</span></button></div>
    <div class="prose product-copy">'.($kind==='product'?$intro:'').$copy.'<div class="actions">'.$actions.'</div></div></div>'.galleryMarkup($r).
    ($kind==='product'?'<section class="related recent-section" data-recent-section hidden><h2>Mẫu vừa xem</h2><button type="button" class="text-link" data-clear-recent>Xóa lịch sử</button><div class="editorial-grid grid-product" data-recent-grid></div></section>':'').'</main>';
}

function appendMarkup(DOMElement $parent,string $html):void {
    if($html==='') return;
    $fragment=new DOMDocument();
    $fragment->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>',LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
    foreach($fragment->getElementsByTagName('body')->item(0)->childNodes as $child)
        $parent->appendChild($parent->ownerDocument->importNode($child,true));
}
function cardMarkup(array $r):string {
    $title=h($r['title']);$href=h($r['url']);$code=$r['code'];$kind=$r['kind'];
    $save=$kind==='product'?'<button type="button" class="icon-button bookmark" data-save="'.$code.'" aria-label="Lưu '.$title.'" aria-pressed="false"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M6 3h12v18l-6-4-6 4z"/></svg></button>':'';
    return '<article class="editorial-card" data-kind="'.$kind.'" data-code="'.$code.'" data-terms="'.h(implode(' ',$r['terms'])).'"><div class="card-image-wrap"><a class="card-image" href="'.$href.'"><img src="'.h(photoUrl($r['photos'][0])).'" alt="'.$title.'" loading="lazy"></a>'.$save.'</div><p class="card-meta">'.h($r['label']??KINDS[$kind]).'</p><h2><a href="'.$href.'">'.$title.'</a></h2><div class="card-actions"><a class="text-link" href="'.$href.'">Khám phá ↗</a></div></article>';
}
function syncMarkup(string $html,string $path,array $all,array $removed,array $new,array $changed,array $order,?array $current,array $featured):string {
    // Keep the original document (including its JSON, SVG icons and scripts) outside main intact.
    $slug=trim($path,'/');
    if(!preg_match('~<main\b.*?</main>~s',$html,$m)) return $html;
    $main=$m[0];
    $doc=new DOMDocument();
    $doc->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>'.$main.'</body></html>',LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
    $x=new DOMXPath($doc);
    $root=$x->query('//main')->item(0);
    $drop=static function($node){if($node?->parentNode) $node->parentNode->removeChild($node);};
    foreach($removed as $code=>$r) {
        foreach($x->query('//label[.//input[@value="'.$code.'"]]') as $choice)$drop($choice);
        foreach($x->query('//*[@data-code="'.$code.'"]') as $node) $drop($node);
        if(empty($r['url'])) continue;
        foreach($x->query('//a[@href]') as $link) {
            if(!in_array(explode('?',$link->getAttribute('href'))[0],[$r['url'],'tu-van/'],true)) continue;
            if(!str_starts_with($link->getAttribute('href'),$r['url']) && !str_contains($link->getAttribute('href'),'context='.$code)) continue;
            $container=$x->query('ancestor::article[1]',$link)->item(0);
            $drop($container??$link);
        }
        foreach($x->query('//*[@data-save="'.($r['id']??$code).'" or @data-album="'.$code.'" or @value="'.$code.'"]') as $node) $drop($node);
    }
    $grid=null;
    if($slug==='nhu-cau'){
        $choices=$x->query('//*[@id="scope-form"]//input[@name="service"]/parent::label/parent::div')->item(0);
        if(!$choices)$choices=$x->query('//*[@id="scope-form"]//*[contains(@class,"choice-grid")]')->item(2);
        if($choices)foreach($new as $r)if($r['kind']==='service')
            appendMarkup($choices,'<label class="choice"><input type="radio" name="service" value="'.h($r['code']).'"><span>'.h($r['title']).'</span></label>');
    }
    if(in_array($slug,['mau-noi-that','dich-vu','kien-thuc','tim-kiem','da-luu'],true)){
        $grid=$x->query('//div[contains(@class,"editorial-grid")]')->item(0);
    }
    if($slug==='du-an' && array_filter($new,fn($r)=>$r['kind']==='project')){
        $grid=$doc->createElement('div');
        $grid->setAttribute('class','editorial-grid grid-project');
        $root->insertBefore($grid,$x->query('//*[@id="phoi-canh"]')->item(0));
    }
    if($grid) {
        foreach($new as $r){
            if(!isset(LIST_PATHS[$r['kind']]))continue;
            if($slug===LIST_PATHS[$r['kind']] || $slug==='tim-kiem' || ($slug==='da-luu' && $r['kind']==='product')) appendMarkup($grid,cardMarkup($r));
        }
        $cards=iterator_to_array($x->query('./article[@data-code]',$grid));
        usort($cards,fn($a,$b)=>($order[$a->getAttribute('data-code')]??0)<=>($order[$b->getAttribute('data-code')]??0));
        foreach($cards as $card)$grid->appendChild($card);
    }
    if($slug==='cau-hoi' && ($box=$x->query('//*[@class="faq-list"]')->item(0))){
        $existing=[];
        foreach($x->query('./details',$box) as $d) $existing[$d->getElementsByTagName('summary')->item(0)->textContent]=$d;
        while($box->firstChild) $box->removeChild($box->firstChild);
        foreach($all as $r) if($r['kind']==='faq'){
            if(isset($existing[$r['title']])) $box->appendChild($existing[$r['title']]);
            else appendMarkup($box,'<details><summary>'.h($r['title']).'</summary><p>'.h($r['body']).'</p></details>');
        }
    }
    if($slug==='' && ($featured || $removed || array_filter($changed,fn($r)=>$r['kind']==='product'))){
        $box=$x->query('//*[@id="sample-grid"]')->item(0);
        if($box) while($box->firstChild)$box->removeChild($box->firstChild);
    }
    foreach($changed as $code=>$r){
        $detail=($current['code']??'')===$code;
        foreach($x->query('//article[@data-code="'.$code.'"]') as $card){
            $card->setAttribute('data-terms',implode(' ',$r['terms']));
            if(isset($r['label']) && ($label=$x->query('.//*[@class="card-meta"]',$card)->item(0))) $label->textContent=$r['label'];
        }
        if($detail && $r['kind']==='product')syncProductFacts($x,$r,$all);
        if(!empty($r['photos'][0]) && (str_starts_with($r['photos'][0],'/media/') || !empty($r['fields']['original_cover']))){
            $images=iterator_to_array($x->query('//article[@data-code="'.$code.'"]//img | //a[@href="'.$r['url'].'"]//img'));
            if($detail)$images[]=$x->query('//main//img')->item(0);
            foreach($images as $img)if($img){
                if($img->getAttribute('src')===photoUrl($r['photos'][0]))continue;
                $img->setAttribute('src',photoUrl($r['photos'][0]));$img->removeAttribute('srcset');
                $img->setAttribute('alt',$r['title']);
            }
        }
        if($detail && !isset($new[$code])) appendMarkup($root,galleryMarkup($r));
    }
    $body=$doc->saveHTML($root);
    $html=str_replace($main,$body,$html);
    foreach($removed as $code=>$r) if(isset($r['url'])){
        $html=str_replace(['href="'.$r['url'].'"','href="tu-van/?context='.$code.'"'],['href="'.LIST_PATHS[$r['kind']].'/"','href="tu-van/"'],$html);
    }
    return $html;
}
