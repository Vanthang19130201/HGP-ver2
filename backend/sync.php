<?php
declare(strict_types=1);
const INFO_ROUTES=['gioi-thieu'=>'about','quy-trinh'=>'process','vat-lieu'=>'materials','bao-hanh'=>'warranty','bao-mat'=>'privacy','dieu-khoan'=>'terms'];
function infoLines(string $text):array {
    return array_values(array_filter(array_map('trim',preg_split('/\R/u',$text)),fn($s)=>$s!==''));
}
function stepsMarkup(array $lines,bool $home):string {
    $out='';
    foreach(array_chunk($lines,2) as $n=>$pair){
        $name=h(preg_replace('/^\d{1,2}[.)]?\s+/u','',$pair[0]));
        $body=isset($pair[1])?'<p>'.h($pair[1]).'</p>':'';
        $out.=$home?'<details class="workflow-step"'.($n?'':' open').'><summary><span class="p-number">'.sprintf('%02d',$n+1).'</span><h3>'.$name.'</h3><span class="workflow-plus" aria-hidden="true">+</span></summary><div>'.$body.'</div></details>':'<li><h2>'.$name.'</h2>'.$body.'</li>';
    }
    return $out;
}
function syncInfo(string $html,string $path,array $changed):string {
    $slug=trim($path,'/');
    $key=INFO_ROUTES[$slug]??'';
    if($slug===''&&isset($changed['process'])){
        $steps=stepsMarkup(infoLines($changed['process']['body']),true);
        if($steps!=='')$html=preg_replace_callback('~(<div class="workflow-steps">)(?:\s*<details\b.*?</details>)+~s',fn($m)=>$m[1].$steps,$html,1);
    }
    if(!isset($changed[$key]))return $html;
    $lines=infoLines($changed[$key]['body']);
    if(!$lines)return $html;
    if($key==='process'){
        return preg_replace_callback('~<ol class="process-list">.*?</ol>~s',fn()=>'<ol class="process-list">'.stepsMarkup($lines,false).'</ol>',$html,1);
    }
    $copy='';
    foreach($lines as $i=>$line){
        $tag=$key!=='materials' && (!$i||str_starts_with($line,'## '))?'h2':'p';
        $copy.='<'.$tag.'>'.h(preg_replace('/^## /','',$line)).'</'.$tag.'>';
    }
    if($key==='materials')return preg_replace_callback('~(<main\b.*?<h1\b.*?</h1>)(?:<p>.*?</p>)?~s',fn($m)=>$m[1].$copy,$html,1);
    $pattern=$key==='about'?'~(<div class="prose">).*?(?=<div class="actions">|</div>)~s':'~(<div class="prose policy-copy">).*?(?=</div>)~s';
    return preg_replace_callback($pattern,fn($m)=>$m[1].$copy,$html,1);
}
function syncTerms(string $html,array $changes,array $base):string {
    $changed=array_filter($changes,fn($v,$k)=>isset($base[$k]) && in_array($base[$k]['kind'],['item','category','wood'],true),ARRAY_FILTER_USE_BOTH);
    if(!$changed)return $html;
    // Apply the item's own title to area/piece controls before replacing room labels.
    $slots=$labels=[];
    foreach($changed as $id=>$row){
        $old=$base[$id];
        if($old['kind']!=='item'){
            $labels[h($old['title'])]=h($row['title']);
            if($old['body']!=='')$labels[h($old['body'])]=h($row['body']);
        }
    }
    $html=preg_replace_callback('~<label\b[^>]*><input [^>]*value="((?:area|piece)\d+)".*?</label>|<a [^>]*href="nhu-cau/\?area=(area\d+)".*?</a>~s',function($m)use(&$slots,$changes,$base){
        $id=$m[1]?:$m[2];
        $old=$base[$id]??null;
        if(!$old)return $m[0];
        $v=$changes[$id]??$old;
        $map=[h($old['title'])=>h($v['title'])];
        if($old['body'])$map[h($old['body'])]=h($v['body']);
        $key='<!--item-slot-'.count($slots).'-->';
        $slots[$key]=strtr($m[0],$map);
        return $key;
    },$html);
    $html=preg_replace_callback('~<script\b[^>]*>.*?</script>(*SKIP)(*F)|(?<=>)[^<]+~s',fn($m)=>strtr($m[0],$labels),$html);
    return strtr($html,$slots);
}
function syncServiceLinks(string $html,array $all,array $removed,array $new):string {
    foreach($removed as $id=>$row){
        if($row['kind']!=='service'||empty($row['url']))continue;
        $html=preg_replace('~<a\b[^>]*href="'.preg_quote($row['url'],'~').'"[^>]*>.*?</a>~s','',$html);
        $html=preg_replace('~<template data-mega-template="'.$id.'">.*?</template>~s','',$html);
    }
    $links=$menu='';
    foreach($new as $row){
        if($row['kind']!=='service')continue;
        $a='<a href="'.h($row['url']).'">';
        $links.=$a.h($row['title']).'</a>';
        $menu.=$a.'<span>'.h($row['title']).'</span><span class="p-arrow" aria-hidden="true">↗</span></a>';
    }
    if($links){
        $html=preg_replace_callback('~(<div class="mega-links mega-service-links">.*?|<div class="drawer-category-links">(?=<a href="dich-vu/").*?)(</div>)~s',fn($m)=>$m[1].$menu.$m[2],$html);
        $html=preg_replace_callback('~(<div class="footer-services">.*?)(</div>)~s',fn($m)=>$m[1].$links.$m[2],$html);
    }
    return $html;
}
function syncProductFacts(DOMXPath $x,array $record,array $all):void {
    $names=[];
    foreach(['room','wood'] as $prefix){
        $code=current(preg_grep('/^'.$prefix.'\d+$/D',$record['terms']));
        $names[]=$all[$code]['title']??'';
    }
    $label=$x->query('//*[@class="page-intro"]/*[@class="eyebrow"]')->item(0);
    if($label)$label->textContent=implode(' / ',array_filter($names));
    $facts=$x->query('//*[@class="sample-facts"]//dd');
    foreach($names as $i=>$name)if($name!==''&&$facts->item($i))$facts->item($i)->textContent=$name;
}
function syncFilms(string $html):string {
    $config=homeState()['live'];
    if(empty($config['fields']['hanh-trinh-thi-cong']))return $html;
    // The same film appears on two pages; use the published media without hiding the project section.
    $config['hidden']=[];
    $config['order']=[];
    $config['fields']=array_intersect_key($config['fields'],['hanh-trinh-thi-cong'=>1]);
    $home=renderHomeLayout(file_get_contents(SITE.'/index.html'),$config,homeMedia());
    preg_match_all('~<article\b[^>]*data-film="([^"]+)".*?</article>~s',$home,$articles,PREG_SET_ORDER);
    foreach($articles as $film){
        $html=preg_replace_callback('~<article\b[^>]*data-film="'.preg_quote($film[1],'~').'".*?</article>~s',function($m)use($film){
            $replace=[];
            foreach(['data-full','data-preview','src'] as $attr){
                $p='~\b'.$attr.'="([^"]+)"~';
                if(preg_match($p,$m[0],$old)&&preg_match($p,$film[0],$new)&&$new[1]!==$old[1])$replace[$old[1]]=$new[1];
            }
            $body=strtr($m[0],$replace);
            return isset($old[1],$replace[$old[1]])?preg_replace('~ srcset="[^"]+"~','',$body):$body;
        },$html);
    }
    return $html;
}
