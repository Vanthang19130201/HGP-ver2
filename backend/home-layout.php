<?php
declare(strict_types=1);
require_once __DIR__.'/publish.php';
require_once __DIR__.'/home-plus.php';

function homeLayout(string $html):array {
    return homeWalk($html,[],[]);
}
function renderHomeLayout(string $html,array $config,array $media):string {
    homeWalk($html,$config,$media);
    return $html;
}
function homeWalk(string &$html,array $config,array $media):array {
    if(!preg_match('~<main\b[^>]*>.*?</main>~s',$html,$match)) throw new LogicException('Thiếu trang chủ');
    $doc=new DOMDocument();
    $doc->loadHTML('<meta charset="utf-8">'.$match[0],LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
    $x=new DOMXPath($doc);
    $main=$x->query('//main')[0];
    $labels=['hero'=>'Banner chính','khong-gian'=>'Không gian sống','mau-noi-that'=>'Mẫu nội thất',
        'chi-tiet'=>'Khám phá chi tiết','du-an'=>'Công trình','chat-lieu'=>'Chất liệu',
        'hanh-trinh-thi-cong'=>'Video thi công','gioi-thieu'=>'Giới thiệu','quy-trinh'=>'Quy trình',
        'kien-thuc'=>'Kiến thức','after-sales'=>'Dịch vụ và hậu mãi','bat-dau'=>'Tư vấn','hang-muc'=>'Hạng mục'];
    $data=embeddedRecords($html,'hgp-data');
    $records=embeddedRecords($html,'design21-data');
    $sections=$schema=[];
    // Match legacy text hashes even after customerPage replaces a DB title.
    $aliases=[];
    if($config){
        $source=array_column(json_decode(file_get_contents(SITE.'/assets/data/design21.json'),true),'title','code');
        foreach($records as $row){
            $old=$source[$row['code']]??null;
            if($old && $row['title']!=='' && $old!==$row['title'])$aliases[$row['title']]=$old;
        }
    }
    foreach($x->query('./section',$main) as $node) $sections[$node->getAttribute('id')]=$node;
    $number=0;
    foreach(array_unique(array_merge($config['order']??[],array_keys($sections))) as $id){
        if(!isset($sections[$id])) continue;
        $section=$sections[$id];
        if(in_array($id,$config['hidden']??[],true)){
            $main->removeChild($section);
            continue;
        }
        $main->appendChild($section);
        $fields=[];
        $field=function($key,$label,$type,$default='',$preview='')use(&$fields,$config,$id,$media){
            $fields[$key]=compact('label','type','default','preview');
            $v=$config['fields'][$id][$key]??null;
            if(in_array($type,['image','video'],true)){
                if(!isset($media[$v]))return null;
                return $media[$v]['url']??'/media/'.$media[$v]['filename'];
            }
            return $v;
        };
        if($id==='hero'){
            foreach($data['heroSlides'] as $i=>$slide){
                foreach(['image'=>'Máy tính','mobile'=>'Điện thoại'] as $variant=>$label)
                    $field("slide_{$i}_$variant",'Banner '.($i+1).' · '.$label,'image','', '/assets/images/'.$slide[$variant]);
                $field("slide_{$i}_alt",'Banner '.($i+1).' · Mô tả ảnh','text',$slide['alt']);
            }
            if($config)homeSlideRender($x,$section,$html,$data,$config['fields']['hero']??[],$media);
        }
        $hasLabel=false;
        foreach($x->query('.//p[@class="p-label"]',$section) as $p){
            if(!preg_match('~^\d+ / (.+)$~u',$p->textContent,$m))continue;
            if(!$hasLabel)$number++;
            $hasLabel=true;
            $p->textContent=sprintf('%02d / %s',$number,$field('label','Nhãn mục','text',$m[1])??$m[1]);
        }
        // Keep the field identity tied to source content when cards are reordered.
        foreach($x->query('.//h1/span|.//h2|.//h3|.//p|.//strong|.//dd|.//summary|.//a|.//figcaption|.//a[@class="work-item"]/span',$section) as $el){
            $tag=$el->tagName;
            if($el->getAttribute('class')==='p-label'||$x->query('ancestor::template|ancestor::*[@data-sample or @data-card or @data-hotspot]',$el)->length)continue;
            $link=$tag==='a';
            $href=$el->getAttribute('href');
            if($link && (!$href||!preg_match('~^/?(?:[a-z0-9-]+/)?(?:[?#].*)?$~D',$href)))continue;
            $key=$tag.'_'.substr(sha1(($link?$href.$el->getAttribute('class'):'').$el->textContent),0,12);
            if($aliases && !isset($config['fields'][$id][$key])){
                $original=strtr($el->textContent,$aliases);
                $alias=$tag.'_'.substr(sha1(($link?$href.$el->getAttribute('class'):'').$original),0,12);
                if(isset($config['fields'][$id][$alias])||isset($config['fields'][$id]['url_'.$alias]))$key=$alias;
            }
            if($link){
                $url=$field('url_'.$key,'Liên kết · '.$href,'link',$href);
                if($url)$el->setAttribute('href',$url);
            }
            $partial=$link||($tag==='strong'&&$x->query('./span[@aria-hidden]',$el)->length);
            if(!$partial && $x->query('./*[not(self::br)]',$el)->length) continue;
            $text=$partial?$el->firstChild:$el;
            if(!$text||($partial && !$text instanceof DOMText))continue;
            $value=trim($text->textContent);
            if(!$value||is_numeric($value))continue;
            $label=match($tag){'h2','span'=>'Tiêu đề','a'=>'Nút','h3','summary'=>'Tiêu đề phụ',default=>'Nội dung'};
            $lines=$x->query('./br',$el)->length;
            if($lines)$value=implode("\n",array_map(fn($n)=>$n->textContent,iterator_to_array($el->childNodes)));
            $value=str_replace("\n\n","\n",$value);
            $v=$field($key,$label.' · '.mb_strimwidth($value,0,42,'…'),$lines||mb_strlen($value)>90?'textarea':'text',$value);
            if($v===null)continue;
            if($partial)$text->nodeValue=$v.' ';
            else{
                $el->textContent='';
                foreach(explode("\n",$v) as $n=>$line){
                    if($n)$el->appendChild($doc->createElement('br'));
                    $el->appendChild($doc->createTextNode($line));
                }
            }
            if($tag==='h2' && $id==='chi-tiet')$el->setAttribute('data-custom-heading','1');
        }
        foreach($x->query('.//img[not(@id="hero-image")]',$section) as $img){
            if($id==='mau-noi-that'||($id==='chi-tiet'&&!$img->parentNode->hasAttribute('data-scene')))continue;
            $src=$img->getAttribute('src');
            $album=$x->query('ancestor::*[@data-album]',$img)[0];
            $code=$album?->getAttribute('data-album');
            $index=(int)$album?->getAttribute('data-photo');
            $key='photo_'.substr(sha1($album?"$code-$index":$src),0,12);
            if($id==='chi-tiet')$sceneKeys[$img->parentNode->getAttribute('data-scene')]=$key;
            $url=$field($key,'Ảnh · '.$img->getAttribute('alt'),'image','', '/'.ltrim($src,'/'));
            if(!$url)continue;
            $img->setAttribute('src',$url);
            foreach(['srcset','sizes'] as $attr)$img->removeAttribute($attr);
            $alt=$media[$config['fields'][$id][$key]]['alt'];
            if($alt)$img->setAttribute('alt',$alt);
            $file=str_starts_with($url,'/assets/')?SITE.$url:MEDIA_DIR.basename($url);
            if(is_file($file)&&($size=getimagesize($file))){
                $img->setAttribute('width',(string)$size[0]);
                $img->setAttribute('height',(string)$size[1]);
            }
            if($album){
                foreach($records as &$r)if($r['code']===$code){
                    $r['photos'][$index]=str_starts_with($url,'/assets/')?pathinfo($url,PATHINFO_FILENAME):$url;
                    if($alt)$r['fields']['photoCaptions'][$index]=$alt;
                }
                unset($r);
            }
        }
        foreach($x->query('.//*[@data-film]',$section) as $clip){
            $old=$clip->getAttribute('data-full');
            $key=$clip->getAttribute('data-film');
            $url=$field('video_'.$key,'Phim · '.$key,'video','','/'.$old);
            if(!$url)continue;
            foreach(['data-full','data-preview'] as $attr)$clip->setAttribute($attr,$url);
            foreach($x->query('.//a',$section) as $a)if($a->getAttribute('href')===$old)$a->setAttribute('href',$url);
        }
        foreach($x->query('.//*[@data-hotspot]',$section) as $button){
            $scene=$button->parentNode->getAttribute('data-scene');
            $code=$config['fields'][$id][$button->getAttribute('data-hotspot').'_sample']??'';
            if($code!==''){
                $sample=array_column($data['samples'],null,'code')[$code]??null;
                if($sample)homeRelink($x,$button,$sample);
                else $button->parentNode->removeChild($button);
            }
            $style=$button->getAttribute('style');
            foreach(['x'=>'Ngang','y'=>'Dọc'] as $axis=>$label){
                if(!preg_match("/--$axis:([0-9.]+)%/",$style,$m))continue;
                $v=$field($button->getAttribute('data-hotspot').'_'.$axis,$button->getAttribute('aria-label').' · '.$label.' (%)','percent',$m[1]);
                $fields[$button->getAttribute('data-hotspot').'_'.$axis]['scene']=$sceneKeys[$scene]??'';
                if($v!==null)$style=str_replace($m[0],"--$axis:$v%",$style);
            }
            $button->setAttribute('style',$style);
        }
        if(isset(HOME_LISTS[$id],$config['fields'][$id]['selection']))
            homeSelection($x,$section,$id,$config['fields'][$id]['selection'],$data,$records);
        $schema[$id]=['label'=>$labels[$id]??$id,'fields'=>$fields];
    }
    if($config){
        $markup=str_replace(' viewbox=',' viewBox=',$doc->saveHTML($main));
        $html=str_replace($match[0],$markup,$html);
        $html=storeRecords(storeRecords($html,'hgp-data',$data),'design21-data',$records);
    }
    return $schema;
}
