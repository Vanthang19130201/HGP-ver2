<?php
declare(strict_types=1);
const SITE_MENU=['./'=>'Trang chủ','mau-noi-that/'=>'Mẫu nội thất','dich-vu/'=>'Dịch vụ','du-an/'=>'Dự án','du-toan/'=>'Dự toán'];
const EXTRA_MENU=['gioi-thieu/'=>'Về chúng tôi','kien-thuc/'=>'Kiến thức nội thất','cau-hoi/'=>'Hỗ trợ khách hàng','bao-hanh/'=>'Bảo hành','tu-van/'=>'Tư vấn'];
const SITE_COPY=['hours'=>'Giờ làm việc','intro'=>'Giới thiệu cuối trang','footer_button'=>'Nút tư vấn cuối trang','explore'=>'Tên cột khám phá','services'=>'Tên cột dịch vụ','cta'=>'Tiêu đề lời mời tư vấn','maps'=>'Liên kết Google Maps (để trống để lấy theo địa chỉ)'];
const SITE_IMAGES=['logo'=>'Logo','favicon'=>'Biểu tượng website','social'=>'Ảnh chia sẻ mặc định','menu_image'=>'Ảnh xem trước dịch vụ'];
function appearanceForm(array $settings):void {
    $values=json_decode($settings['appearance']??'{}',true);
    $pool=query("SELECT id,COALESCE(NULLIF(alt,''),original_name) FROM new_media WHERE hidden=0 AND filename NOT LIKE 'tn-%' AND mime LIKE 'image/%' ORDER BY id DESC")->fetchAll(PDO::FETCH_KEY_PAIR);
    echo '<section class="panel"><input type="hidden" name="appearance" value="1"><h2>Nhận diện và liên hệ</h2>';
    foreach(SITE_IMAGES as $key=>$label){
        echo '<label>'.$label.'<select name="image_'.$key.'">';
        options([''=>'Mặc định']+$pool,$values['media'][$key]??'');
        echo '</select></label>';
    }
    foreach(SITE_COPY as $key=>$label)echo '<label>'.$label.'<input maxlength="300" name="copy_'.$key.'" value="'.h($values[$key]??'').'"></label>';
    echo '</section><section class="panel"><h2>Điều hướng</h2><small>Chỉnh tên và số thứ tự. Để trống tên để dùng nhãn mặc định.</small>';
    foreach(['main'=>SITE_MENU,'more'=>EXTRA_MENU] as $group=>$links){
        echo '<h3>'.($group==='main'?'Menu chính':'Thêm').'</h3>';
        $i=0;
        foreach($links as $href=>$label){
            $id=$group.$i++;
            $cfg=$values[$group][$href]??[];
            echo '<div class="pair"><label>'.$label.'<input name="nav_'.$id.'" placeholder="'.$label.'" maxlength="32" value="'.h($cfg['label']??'').'"></label><label>Thứ tự<input type="number" min="1" max="99" name="rank_'.$id.'" value="'.($cfg['rank']??$i).'"></label></div>';
            if($group==='more')echo '<label>Mô tả<input maxlength="90" name="desc_'.$id.'" value="'.h($cfg['desc']??'').'"></label>';
        }
    }
    echo '<button name="action" value="settings">Lưu cấu hình</button></section>';
}
function saveAppearance():void {
    if(!post('appearance'))return;
    $cfg=[];
    foreach(SITE_COPY as $key=>$_)if(($v=adminText('copy_'.$key,300))!=='')$cfg[$key]=$v;
    if(isset($cfg['maps']))ensureAdmin(filter_var($cfg['maps'],FILTER_VALIDATE_URL)&&preg_match('~^https://(?:(?:www\.)?google\.com/maps/|maps\.google\.com/|maps\.app\.goo\.gl/)~D',$cfg['maps']),'Kiểm tra liên kết Google Maps.');
    foreach(SITE_IMAGES as $key=>$_)if(post('image_'.$key)!=='')$cfg['media'][$key]=mediaRefs([post('image_'.$key)],true)[0];
    foreach(['main'=>SITE_MENU,'more'=>EXTRA_MENU] as $group=>$links){
        $i=0;
        foreach($links as $href=>$_){
            $id=$group.$i++;
            $label=adminText('nav_'.$id,32);
            $desc=$group==='more'?adminText('desc_'.$id,90):'';
            $rank=adminNumber('rank_'.$id,1,99);
            if($label!==''||$desc!==''||$rank!==$i)$cfg[$group][$href]=compact('rank','label','desc');
        }
    }
    query("INSERT INTO new_settings VALUES ('appearance',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",[json_encode($cfg,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
}
function navigationOrder(string $html,array $cfg):string {
    return preg_replace_callback('~<nav (?:id="navigation"|aria-label="Điều hướng di động").*?</nav>~s',function($match)use($cfg){
        $doc=new DOMDocument();
        $doc->loadHTML('<meta charset="UTF-8">'.$match[0],LIBXML_NOERROR|LIBXML_NOWARNING|LIBXML_NONET);
        $x=new DOMXPath($doc);
        $nav=$x->query('//nav')[0];
        foreach(['main'=>SITE_MENU,'more'=>EXTRA_MENU] as $group=>$links){
            $box=$group==='main'?$nav:$x->query('.//*[@class="more-items"]',$nav)[0];
            if(!$box || empty($cfg[$group]))continue;
            $items=[];$next=null;
            foreach($x->query('./*',$box) as $el){
                $a=$el->tagName==='a'?$el:$x->query('./a',$el)[0];
                $href=$a?->getAttribute('href');
                if(!isset($links[$href]))continue;
                $v=$cfg[$group][$href]??[];
                $label=$group==='main'?$a->firstChild:$x->query('.//*[@class="more-item-title"]',$a)[0];
                if($label&&!empty($v['label']))$label->textContent=$v['label'];
                if(!empty($v['desc'])&&($desc=$x->query('.//*[@class="more-item-description"]',$a)[0]))$desc->textContent=$v['desc'];
                $items[]=[$v['rank']??array_search($href,array_keys($links))+1,$el];
                $next=$el->nextSibling;
            }
            usort($items,fn($a,$b)=>$a[0]<=>$b[0]);
            foreach($items as [,$el])$box->insertBefore($el,$next);
        }
        return str_replace(' viewbox=',' viewBox=',$doc->saveHTML($nav));
    },$html);
}
function applyAppearance(string $html,array $settings):string {
    $cfg=json_decode($settings['appearance']??'{}',true);
    if(!$cfg)return $html;
    if(isset($cfg['main'])||isset($cfg['more']))$html=navigationOrder($html,$cfg);
    foreach(['intro'=>'<div class="footer-identity">.*?<p>','explore'=>'<nav aria-label="Khám phá"><h3>','services'=>'<div class="footer-services"><h3>','cta'=>'<section class="footer-cta"[^>]*>.*?<h2>','footer_button'=>'<a class="text-link footer-consult"[^>]*>'] as $key=>$prefix){
        if(!empty($cfg[$key]))$html=preg_replace_callback('~('.$prefix.')[^<]*~s',fn($m)=>$m[1].h($cfg[$key]),$html,1);
    }
    if(!empty($cfg['hours']))$html=str_replace('<div class="footer-identity">','<div class="footer-identity"><p>'.h($cfg['hours']).'</p>',$html);
    if(!empty($cfg['maps']))$html=preg_replace_callback('~href="https://www.google.com/maps/search/[^"]+"~',fn()=>'href="'.h($cfg['maps']).'"',$html);
    foreach($cfg['media']??[] as $key=>$id){
        $file=query("SELECT filename FROM new_media WHERE id=? AND hidden=0 AND mime LIKE 'image/%'",[$id])->fetchColumn();
        if(!$file)continue;
        $url='/media/'.rawurlencode($file);
        if($key==='logo')$html=str_replace('src="assets/images/hgp-mark.svg"','src="'.$url.'"',$html);
        if($key==='favicon')$html=preg_replace('~<link rel="icon" [^>]+>~','<link rel="icon" href="'.$url.'">',$html);
        if($key==='social')$html=str_replace('</head>','<meta property="og:image" content="http://'.h($_SERVER['HTTP_HOST']??'127.0.0.1:8182').$url.'"></head>',$html);
        if($key==='menu_image')$html=preg_replace('~(id="mega-services".*?<img )[^>]+>~s','$1src="'.$url.'" alt="Dịch vụ nội thất">',$html,1);
    }
    return $html;
}
