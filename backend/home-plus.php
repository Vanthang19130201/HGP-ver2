<?php
declare(strict_types=1);

const HOME_SLIDES=12;
const HOME_LISTS=[
    'mau-noi-that'=>['product',12,'Mẫu nổi bật'],
    'du-an'=>['project',2,'Dự án trong mục Thêm ý tưởng'],
    'kien-thuc'=>['article',3,'Bài viết']
];

function homeChoices():array {
    $choices=[];
    foreach(query("SELECT kind,code,title,status,metadata FROM new_content WHERE status='published' AND kind IN ('product','project','article') ORDER BY sort_order,code") as $row)
        if(isReleased($row))$choices[$row['kind']][$row['code']]=$row['title'];
    return $choices;
}

function homeExtraFields(array &$schema):void {
    $hero=&$schema['hero']['fields'];
    $hero['slide_order']=['type'=>'slides','label'=>'Thứ tự banner','default'=>'0,1,2'];
    for($i=3;$i<HOME_SLIDES;$i++){
        foreach(['image'=>'Máy tính','mobile'=>'Điện thoại (để trống để dùng ảnh máy tính)','alt'=>'Mô tả ảnh'] as $key=>$label)
            $hero["slide_{$i}_$key"]=['type'=>$key==='alt'?'text':'image','label'=>$label,'default'=>'','preview'=>''];
    }
    foreach(HOME_LISTS as $id=>[$kind,$limit,$label])
        $schema[$id]['fields']['selection']=compact('kind','limit','label')+['type'=>'selection','default'=>''];
    $points=&$schema['chi-tiet']['fields'];
    foreach(array_keys($points) as $key){
        if(!str_ends_with($key,'_x'))continue;
        $points[substr($key,0,-2).'_sample']=['type'=>'selection','kind'=>'product','limit'=>1,'default'=>'',
            'label'=>explode(' · ',$points[$key]['label'])[0]];
    }
}

function homeValidList(string $value,array $allowed,int $limit):bool {
    $items=explode(',',$value);
    return count($items)<=$limit && count(array_unique($items))===count($items) && !array_diff($items,$allowed);
}

function homeSlideOrder(string $value):array {
    if(!homeValidList($value,range(0,HOME_SLIDES-1),HOME_SLIDES))throw new DomainException('Thứ tự banner không hợp lệ.');
    return explode(',',$value);
}

function homeSlideRender(DOMXPath $x,DOMElement $section,string &$html,array &$data,array $fields,array $media):void {
    $base=$data['heroSlides'];
    $slides=[];
    foreach(homeSlideOrder($fields['slide_order']??'0,1,2') as $i){
        $slide=$base[$i]??[];
        foreach(['image','mobile'] as $key){
            $asset=$media[$fields["slide_{$i}_$key"]??'']??null;
            if($asset)$slide[$key]=isset($asset['url'])?substr($asset['url'],strlen('/assets/images/')):'/media/'.$asset['filename'];
        }
        if(empty($slide['image']))continue;
        $slide['mobile']??=$slide['image'];
        $slide['alt']=$fields["slide_{$i}_alt"]??$slide['alt']??'';
        $slides[]=$slide;
    }
    if(!$slides)return;
    $data['heroSlides']=$slides;
    $img=$x->query('.//img[@id="hero-image"]',$section)[0];
    foreach(['image','mobile'] as $key){
        if($slides[0][$key]===$base[0][$key])continue;
        $path=$slides[0][$key];
        $url=str_starts_with($path,'/')?$path:'assets/images/'.$path;
        $html=str_replace('href="assets/images/'.$base[0][$key].'" as="image"','href="'.h($url).'" as="image"',$html);
        if($key==='image')$img->setAttribute('src',$url);
        else $x->query('.//picture/source',$section)[0]->setAttribute('srcset',$url);
    }
    if($slides[0]['alt']!==$base[0]['alt']||$slides[0]['image']!==$base[0]['image'])$img->setAttribute('alt',$slides[0]['alt']);
    $x->query('.//*[@id="slide-count"]',$section)[0]->textContent=sprintf('01 / %02d',count($slides));
    if(count($slides)===1)foreach($x->query('.//*[@data-prev or @data-next]',$section) as $button)$button->setAttribute('disabled','');
}

function homeSelection(DOMXPath $x,DOMElement $section,string $id,string $selection,array &$data,array $records):void {
    [$kind]=HOME_LISTS[$id];
    $items=array_column($kind==='product'?$data['samples']:$records,null,'code');
    $chosen=[];
    foreach(explode(',',$selection) as $code){
        if(isset($items[$code]) && ($items[$code]['kind']??'product')===$kind)$chosen[$code]=$items[$code];
    }
    $grid=$x->query('.//*[@id="'.$kind.'-grid"]',$section)[0];
    if($kind==='product')$grid=$x->query('.//*[@id="sample-grid"]',$section)[0];
    if(!$grid)return;
    $grid->textContent='';
    if($kind==='product'){
        $data['featured']=array_column($chosen,'id');
        $data['samples']=array_values($chosen+$items);
        $n=0;
        foreach($chosen as $sample){
            $url=h($sample['url']);
            $name=h($sample['name']);
            $src=h(str_starts_with($sample['image'],'/')?$sample['image']:'assets/images/'.$sample['image']);
            $caption=h(implode(' · ',array_filter([$sample['category'],$sample['material']])));
            appendMarkup($grid,'<article class="sample-card" data-category="'.h($sample['categoryId']).'"><div class="sample-photo">
                <a class="image-button" href="'.$url.'"><img loading="lazy" src="'.$src.'" alt="'.$name.'"></a>
                <button class="icon-button bookmark" data-save="'.h($sample['id']).'" aria-label="Lưu mẫu" aria-pressed="false"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg></button></div>
                <div class="card-caption"><span class="card-index">'.sprintf('%02d',++$n).'</span><div><h3><a href="'.$url.'">'.$name.'</a></h3><p>'.$caption.'</p></div></div></article>');
        }
        $x->query('.//*[@id="collection-count"]',$section)[0]->textContent=$n.' mẫu nội thất · Hình ảnh minh họa';
        return;
    }
    foreach($chosen as $r){
        $title=h($r['title']);
        $href=h($r['url']);
        $img='<a class="image-button" href="'.$href.'"><img loading="lazy" src="'.h(photoUrl($r['photos'][0])).'" alt="'.$title.'"></a>';
        $heading='<h3><a href="'.$href.'">'.$title.'</a></h3>';
        if($kind==='article'){
            $topic=h($r['fields']['topic']??'Kiến thức');
            $summary=h($r['fields']['summary']??mb_strimwidth($r['body'],0,160,'…'));
            $copy='<div class="journal-copy"><p class="p-label">'.$topic.'</p>'.$heading.'<p>'.$summary.'</p><a class="article-link" href="'.$href.'">Đọc bài viết ↗</a></div>';
        }else{
            $copy=$heading.'<p class="meta">Album '.count($r['photos']).' ảnh</p><a class="article-link" href="'.$href.'">Khám phá không gian ↗</a>';
        }
        appendMarkup($grid,'<article>'.$img.$copy.'</article>');
    }
}


function homeRelink(DOMXPath $x,DOMElement $button,array $sample):void {
    $point=$button->getAttribute('data-hotspot');
    $card=$x->query('.//template[@id="hotspot-'.$point.'"]',$button->parentNode)[0];
    if(!$card)return;
    $part=$button->getElementsByTagName('small')[0]->textContent;
    $img=$card->getElementsByTagName('img')[0];
    foreach(['srcset','sizes','width','height'] as $key)$img->removeAttribute($key);
    $img->setAttribute('src',str_starts_with($sample['image'],'/')?$sample['image']:'assets/images/'.$sample['image']);
    $img->setAttribute('alt',$sample['name']);
    $x->query('.//p[@class="p-label"]',$card)[0]->textContent='Mẫu tương tự';
    $x->query('.//h3/span[@class="compact-detail"]',$card)[0]->textContent=$sample['name'];
    $x->query('.//p/span[@class="desktop-detail"]',$card)[0]->textContent=$sample['name'];
    $actions=$x->query('.//*[@class="hotspot-card-actions"]',$card)[0];
    $actions->textContent='';
    appendMarkup($actions,'<a class="text-link" href="'.h($sample['url']).'">Xem chi tiết ↗</a>
        <button type="button" class="pill" data-save="'.h($sample['id']).'" aria-pressed="false">Lưu mẫu</button>
        <a class="pill primary" href="tu-van/?context='.h($sample['code']).'">Nhận tư vấn</a>');
    if($button->parentNode->getAttribute('data-scene')==='living-room'){
        $pos=$x->query('preceding-sibling::*[@data-hotspot]',$button)->length;
        $li=$x->query('//*[@class="hotspot-fallback"]/li')[$pos];
        if($li){
            $li->textContent='';
            appendMarkup($li,'<a href="'.h($sample['url']).'">'.h($part.' · '.$sample['name']).' ↗</a><small>Mẫu tương tự</small>');
        }
    }
}
