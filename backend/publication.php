<?php
declare(strict_types=1);
const PUBLIC_SECTIONS=['product'=>'mau-noi-that','project'=>'du-an','article'=>'kien-thuc','service'=>'dich-vu'];
function isReleased(array $row):bool {
    if($row['status']!=='published')return false;
    $when=json_decode($row['metadata'],true)['publish_at']??'';
    return !$when||$when<=date('Y-m-d\TH:i');
}
function publicationFields(array &$meta,string $kind,string $code):void {
    if(!isset(PUBLIC_SECTIONS[$kind])||!isset($_POST['slug']))return;
    $slug=post('slug');
    $previous=$meta['slug']??'';
    if($slug!==$previous){
        if($slug!==''){
            ensureAdmin(strlen($slug)<=90 && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)
                && !preg_match('/^[a-z]+\d+$/D',$slug) && !is_dir(SITE.'/'.PUBLIC_SECTIONS[$kind].'/'.$slug),'Đường dẫn trùng hoặc không hợp lệ.');
            // Reserve aliases under the same transaction as the editorial write.
            foreach(query('SELECT code,metadata FROM new_content WHERE kind=? FOR UPDATE',[$kind]) as $other){
                if($other['code']===$code)continue;
                $m=json_decode($other['metadata'],true);
                ensureAdmin($slug!==($m['slug']??'')&&!in_array($slug,$m['aliases']??[],true),'Đường dẫn đã có nội dung khác sử dụng.');
            }
        }
        if($previous!=='')$meta['aliases']=array_values(array_unique(array_merge($meta['aliases']??[],[$previous])));
        $meta['slug']=$slug;
    }
    $at=post('publish_at');
    $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$at);
    ensureAdmin($at===''||($date&&$date->format('Y-m-d\TH:i')===$at),'Thời điểm đăng không hợp lệ.');
    $meta['publish_at']=$at;
}
function baseRoutes():array {
    static $routes;
    if(isset($routes))return $routes;
    preg_match('~<script id="design21-data" type="application/json">(.*?)</script>~s',file_get_contents(SITE.'/index.html'),$match);
    return $routes=array_column(json_decode($match[1],true),'url','code');
}
function publicationUrl(array $row,bool $base=false):string {
    $section=PUBLIC_SECTIONS[$row['kind']];
    $slug=json_decode($row['metadata'],true)['slug']??'';
    return !$base&&$slug!==''?"$section/$slug/":(baseRoutes()[$row['code']]??"$section/".$row['code'].'/');
}
function indexingEnabled():bool {
    return defined('HGP_HOSTED') && (HGP_CONFIG['allow_indexing']??false)===true;
}
function publicPage(string $path):bool {
    return !in_array(trim($path,'/'),['404.html','tu-van/gui','da-luu','tim-kiem','nhu-cau/hang-muc','nhu-cau/tai','nhu-cau/tom-tat'],true);
}
function servePublication(string &$path):void {
    if($path==='/sitemap.xml'){
        header('Content-Type: application/xml; charset=UTF-8');
        $routes=array_column(json_decode(file_get_contents(ROOT_DIR.'/docs/frontend-routes.json'),true),'url');
        $routes=array_fill_keys($routes,true);
        $routes=array_filter($routes,'publicPage',ARRAY_FILTER_USE_KEY);
        foreach(query('SELECT code,kind,status,metadata,revision FROM new_content') as $row){
            if($row['kind']==='policy' && defined('HGP_HOSTED')){
                $slug=array_search($row['code'],INFO_ROUTES,true);
                if($slug && (json_decode($row['metadata'],true)['approved_revision']??0)!==(int)$row['revision'])unset($routes[$slug.'/']);
            }
            if(!isset(PUBLIC_SECTIONS[$row['kind']]))continue;
            unset($routes[publicationUrl($row,true)]);
            if(isReleased($row))$routes[publicationUrl($row)]=true;
        }
        echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach(array_keys($routes) as $url)echo '<url><loc>'.h(siteOrigin()).'/'.h(ltrim($url,'/')).'</loc></url>';
        exit('</urlset>');
    }
    if(!preg_match('~^/([^/]+)/([a-z0-9-]+)/(?:index\.html)?$~D',$path,$m)
       && !preg_match('~^/([^/]+)/([a-z0-9-]+)$~D',$path,$m))return;
    $kind=array_search($m[1],PUBLIC_SECTIONS,true);
    if(!$kind)return;
    foreach(query('SELECT code,kind,status,metadata,revision FROM new_content WHERE kind=?',[$kind]) as $row){
        $meta=json_decode($row['metadata'],true);
        if(empty($meta['slug'])&&empty($meta['aliases']))continue;
        $base='/'.publicationUrl($row,true);
        $target='/'.publicationUrl($row);
        if($base!=="/$m[1]/$m[2]/" && $target!=="/$m[1]/$m[2]/" && !in_array($m[2],$meta['aliases']??[],true))continue;
        if(!isReleased($row))return;
        if($path!==$target){
            $photo=filter_input(INPUT_GET,'photo',FILTER_VALIDATE_INT);
            header('Location: '.$target.(is_int($photo)?'?photo='.$photo:''),true,302);
            exit;
        }
        $path=$base;
        return;
    }
}
function aliasMarkup(string $html,array $rows):string {
    $map=[];
    foreach($rows as $r)if(isset(PUBLIC_SECTIONS[$r['kind']]) && !empty(json_decode($r['metadata'],true)['slug']) && isReleased($r)){
        $old=publicationUrl($r,true);$new=publicationUrl($r);
        $map['href="'.$old]='href="'.$new;
        foreach([0,JSON_UNESCAPED_SLASHES] as $flags)$map[json_encode($old,$flags)]=json_encode($new,$flags);
    }
    return strtr($html,$map);
}
