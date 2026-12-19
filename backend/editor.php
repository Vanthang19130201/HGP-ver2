<?php
declare(strict_types=1);

const EDITOR_FIELDS=[
    'product'=>['sku'=>'Mã sản phẩm','dimensions'=>'Kích thước','color'=>'Màu sắc','accessories'=>'Phụ kiện','style'=>'Phong cách','notes'=>'Lưu ý'],
    'project'=>['location'=>'Địa điểm','building'=>'Loại công trình','area'=>'Diện tích','duration'=>'Thời gian thực hiện','style'=>'Phong cách','materials'=>'Vật liệu','scope'=>'Hạng mục thực hiện'],
    'service'=>['scope'=>'Phạm vi','process'=>'Quy trình','faq'=>'Câu hỏi thường gặp'],
    'article'=>['category'=>'Danh mục','keywords'=>'Từ khóa']
];
const EDITOR_RELATIONS=[
    'product'=>['product','Mẫu liên quan'],'project'=>['product','Mẫu nội thất sử dụng'],
    'service'=>['project','Công trình liên quan'],'article'=>['article','Bài viết liên quan']
];

function editorOriginals():array {
    static $names;
    if (!isset($names)) {
        $names=[];
        foreach (glob(__DIR__.'/../site/assets/images/design21/*.webp') as $file) {
            $key=basename($file,'.webp');
            if (is_file($file)) $names[$key]=$key;
        }
    }
    return $names;
}

function editorDuplicate(array $old,string $link):array {
    $kind=$old['kind'];
    do {
        $code=PREFIXES[$kind].sprintf('%08d',random_int(0,99999999));
    } while (query('SELECT code FROM new_content WHERE code=?',[$code])->fetchColumn());
    $meta=json_decode($old['metadata'],true,512,JSON_THROW_ON_ERROR);
    unset($meta['slug'],$meta['aliases'],$meta['publish_at']);
    unset($meta['fields']['editor']['sku']);
    query("INSERT INTO new_content(code,kind,title,body,metadata,status,sort_order,cover_id,seo_title,seo_description)
        VALUES(?,?,?,?,?,'draft',?,?,?,?)",[$code,$kind,mb_substr('Bản sao · '.$old['title'],0,200),$old['body'],
        json_encode($meta,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$old['sort_order'],$old['cover_id'],$old['seo_title'],$old['seo_description']]);
    return [$code,$link.'&code='.$code];
}

function editorSave(array &$meta,string $kind,string $code,?int $cover):void {
    if (isset($_POST['original_cover'])) {
        $name=post('original_cover');
        ensureAdmin(is_string($_POST['original_cover']) && ($name==='' || isset(editorOriginals()[$name])),'Ảnh gốc không hợp lệ.');
        if ($name==='') unset($meta['original_cover']);
        else {
            ensureAdmin(!$cover,'Chỉ chọn một ảnh bìa từ thư viện hoặc kho ảnh gốc.');
            $meta['original_cover']=$name;
        }
    }
    if (!isset(EDITOR_FIELDS[$kind])) return;
    $extra=$meta['fields']['editor']??[];
    foreach (EDITOR_FIELDS[$kind] as $key=>$label) {
        if (!isset($_POST['ed_'.$key])) continue;
        ensureAdmin(is_string($_POST['ed_'.$key]));
        $value=adminText('ed_'.$key,editorLimit($key));
        if ($key==='faq' && $value!=='') {
            foreach (preg_split('/\n+/',$value) as $line) {
                $pair=explode('|',$line,2);
                ensureAdmin(count($pair)===2 && trim($pair[0])!=='' && trim($pair[1])!=='','Mỗi dòng hỏi đáp cần có câu hỏi | câu trả lời.');
            }
        }
        if ($value==='') unset($extra[$key]);
        else $extra[$key]=$value;
    }
    if (post('ed_links')==='1') {
        $links=adminList('ed_related',24);
        $target=EDITOR_RELATIONS[$kind][0];
        foreach ($links as $id) {
            if (in_array($id,$extra['related']??[],true) && $id!==$code) continue;
            ensureAdmin($id!==$code && query("SELECT code FROM new_content WHERE kind=? AND code=? AND status='published'",[$target,$id])->fetchColumn()===$id,
                'Liên kết không còn khả dụng.');
        }
        $extra['related']=$links;
    }
    if ($kind==='project') {
        if(isset($_POST['rooms'])){
            ensureAdmin(is_array($_POST['rooms']));
            $extra['rooms']=[];
            foreach($meta['gallery'] as $id){
                $room=$_POST['rooms'][$id]??'';
                ensureAdmin(is_string($room)&&mb_check_encoding($room,'UTF-8')&&mb_strlen($room)<=80,'Tên không gian tối đa 80 ký tự.');
                if(trim($room)!=='')$extra['rooms'][$id]=trim($room);
            }
        }
        foreach (['before','after'] as $key) {
            if (!isset($_POST['ed_'.$key])) continue;
            ensureAdmin(is_string($_POST['ed_'.$key]));
            $ref=post('ed_'.$key);
            if ($ref===(string)($extra[$key]??'')) continue;
            if ($ref==='') unset($extra[$key]);
            elseif (isset(editorOriginals()[$ref])) $extra[$key]=$ref;
            else $extra[$key]=mediaRefs([$ref],true)[0];
        }
    }
    if ($kind==='article' && isset($_POST['ed_media'])) {
        $ids=$_POST['ed_media'];
        ensureAdmin(is_array($ids) && array_is_list($ids) && count($ids)===count($meta['fields']['sections']),'Hãy kiểm tra lại các mục bài viết.');
        $previous=$extra['media']??[];
        $extra['media']=[];
        foreach ($ids as $id) {
            ensureAdmin(is_string($id));
            $extra['media'][]=$id===''?null:(ctype_digit($id) && in_array((int)$id,$previous,true)?(int)$id:mediaRefs([$id])[0]);
        }
    }
    if ($extra) $meta['fields']['editor']=$extra;
}

function editorLimit(string $key):int {
    return in_array($key,['notes','scope','process','faq','accessories'],true)?4000:200;
}

function editorInline(string $text):string {
    $pattern='~\*\*([^*\n]+)\*\*|\*([^*\n]+)\*|\[([^\]\n]+)\]\((https://[^\s()]+|/(?!/)[^\s()]*)\)~u';
    preg_match_all($pattern,$text,$matches,PREG_SET_ORDER|PREG_OFFSET_CAPTURE);
    $out=''; $pos=0;
    foreach ($matches as $m) {
        [$raw,$start]=$m[0];
        $out.=h(substr($text,$pos,$start-$pos));
        $pos=$start+strlen($raw);
        if (isset($m[4])) {
            $url=$m[4][0];
            $valid=!preg_match('/[\x00-\x20\\\\]/',$url) && ($url[0]==='/' || filter_var($url,FILTER_VALIDATE_URL));
            $out.=$valid?'<a class="text-link" href="'.h($url).'">'.h($m[3][0]).'</a>':h($raw);
        } elseif (isset($m[2])) $out.='<em>'.h($m[2][0]).'</em>';
        else $out.='<strong>'.h($m[1][0]).'</strong>';
    }
    return $out.h(substr($text,$pos));
}

function editorAssets(array $extra):array {
    $ids=array_unique(array_filter([$extra['before']??null,$extra['after']??null,...($extra['media']??[])],'is_int'));
    if (!$ids) return [];
    $slots=implode(',',array_fill(0,count($ids),'?'));
    return query("SELECT id,filename,mime,alt FROM new_media WHERE id IN ($slots) AND hidden=0 AND filename NOT LIKE 'tn-%'",
        array_values($ids))->fetchAll(PDO::FETCH_UNIQUE);
}

function editorAsset(array $assets,int|string|null $id,string $label):string {
    if (!$id) return '';
    if (is_int($id)) {
        $file=$assets[$id]??null;
        if (!$file) return '';
        $url='/media/'.rawurlencode($file['filename']);
        if ($file['mime']==='video/mp4') return '<video controls playsinline preload="metadata" width="100%" src="'.$url.'"></video>';
        if (!str_starts_with($file['mime'],'image/')) return '';
        $label=$file['alt']?:$label;
    } elseif (isset(editorOriginals()[$id])) $url='/assets/images/design21/'.rawurlencode($id).'.webp';
    else return '';
    return '<img width="100%" loading="lazy" src="'.$url.'" alt="'.h($label).'">';
}

function editorRender(string $html,array $record):string {
    $kind=$record['kind']??'';
    if (!isset(EDITOR_FIELDS[$kind]) || !preg_match('~<main\b[^>]*>.*?</main>~is',$html,$match,PREG_OFFSET_CAPTURE)) return $html;
    $meta=$record['metadata']??[];
    if (is_string($meta)) $meta=json_decode($meta,true);
    $fields=$meta['fields']??$record['fields']??[];
    $extra=$fields['editor']??[];
    $assets=editorAssets($extra);
    [$main,$offset]=$match[0];
    $out='';
    if ($kind==='article') {
        // DOMDocument may normalize quotes and entities after the article is built.
        $sections=$fields['sections']??[];
        $i=0;
        $main=preg_replace_callback('~(</h2>\s*<p>)([^<]*)</p>~u',static function($m) use (&$i,$sections,$extra,$assets) {
            $part=$sections[$i]??null;
            if (!$part || html_entity_decode($m[2],ENT_QUOTES|ENT_HTML5,'UTF-8')!==$part['text']) return $m[0];
            $asset=editorAsset($assets,$extra['media'][$i]??null,$part['heading']);
            $i++;
            return $m[1].editorInline($part['text']).'</p>'.$asset;
        },$main)??$main;
    }
    foreach (EDITOR_FIELDS[$kind] as $key=>$label) {
        $value=$extra[$key]??'';
        if ($value==='') continue;
        if ($key==='faq') {
            $out.='<h2>'.$label.'</h2>';
            foreach (preg_split('/\n+/',$value) as $line) {
                [$q,$answer]=array_pad(explode('|',$line,2),2,'');
                $out.='<details><summary>'.h(trim($q)).'</summary><p>'.h(trim($answer)).'</p></details>';
            }
        } elseif ($key==='process') {
            $out.='<h2>'.$label.'</h2><ol>';
            foreach (preg_split('/\n+/',$value) as $line) $out.='<li>'.h($line).'</li>';
            $out.='</ol>';
        } else $out.='<p><strong>'.$label.':</strong> '.nl2br(h($value),false).'</p>';
    }
    if ($kind==='project') foreach (['before'=>'Trước thi công','after'=>'Sau thi công'] as $key=>$label) {
        $image=editorAsset($assets,$extra[$key]??null,$label);
        if ($image) $out.='<figure>'.$image.'<figcaption>'.$label.'</figcaption></figure>';
    }
    if (!empty($extra['related']) && preg_match('~<script id="design21-data" type="application/json">(.*?)</script>~s',$html,$data)) {
        $published=array_column(json_decode($data[1],true)?:[],null,'code');
        [$target,$heading]=EDITOR_RELATIONS[$kind];
        $links='';
        foreach ($extra['related'] as $code) {
            $r=$published[$code]??null;
            if (!$r || $r['kind']!==$target || $code===($record['code']??'') || !preg_match('~^/?[\pL\pN_/-]+$~uD',$r['url'])) continue;
            $links.='<li><a class="text-link" href="/'.h(ltrim($r['url'],'/')).'">'.h($r['title']).'</a></li>';
        }
        if ($links) $out.='<h2>'.$heading.'</h2><ul>'.$links.'</ul>';
    }
    if ($out) {
        $at=strpos($main,'<section class="related');
        $main=substr_replace($main,'<section class="prose related" data-editor-detail>'.$out.'</section>',$at===false?-7:$at,0);
    }
    return substr_replace($html,$main,$offset,strlen($match[0][0]));
}
