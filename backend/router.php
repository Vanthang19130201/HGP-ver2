<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/bootstrap.php';
set_exception_handler(function(Throwable $e){
    fail(500,'Không thể xử lý yêu cầu. Vui lòng thử lại.');
});
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: '.(($_GET['home_preview']??'')==='1' && in_array(explode('?',$_SERVER['REQUEST_URI'])[0],['/','/index.html'],true)?'SAMEORIGIN':'DENY'));
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
$host=$_SERVER['HTTP_HOST']??'';
if(defined('HGP_HOSTED')){
    if($host!==HGP_DOMAIN || !in_array($_SERVER['HTTPS']??'',['on','1'],true))fail(403);
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
} elseif (!in_array($_SERVER['REMOTE_ADDR'],['127.0.0.1','::1'],true)
    || !in_array($host,['127.0.0.1:8182','localhost:8182','[::1]:8182'],true)) fail(403);
$path=rawurldecode(explode('?',$_SERVER['REQUEST_URI'],2)[0]);
// Permit versioned assets such as frontend.min.css, never empty or dot segments.
if (!preg_match('~^/(?:[a-zA-Z0-9_-]+/)*(?:[a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9_-]+)*)?$~D',$path)) fail(404);
$method=$_SERVER['REQUEST_METHOD'];
if ($method==='POST') {
    if (($_SERVER['HTTP_ORIGIN']??(defined('HGP_HOSTED')?'':siteOrigin()))!==siteOrigin()) fail(403);
    $limit=in_array($path,['/admin/','/admin'],true)?35*1024*1024:($path==='/api/contact'?13000000:150000);
    if (($_SERVER['CONTENT_LENGTH']??0)>$limit) fail(413);
} elseif (!in_array($method,['GET','HEAD'],true)) fail(405);
require_once __DIR__.'/content.php';
if(preg_match('~^/admin/(editor|library|homeplus|crm|settings|studio)\.(css|js)$~D',$path,$asset)){
    $file=__DIR__.'/'.$asset[1].'.'.$asset[2];
    if(!is_file($file))fail(404);
    header('Content-Type: '.($asset[2]==='css'?'text/css':'text/javascript').'; charset=utf-8');
    readfile($file);
    return;
}
if ($path==='/admin/admin.js' && is_file(__DIR__.'/admin.js')) {
    header('Content-Type: text/javascript; charset=utf-8');
    readfile(__DIR__.'/admin.js');
    return;
}
if ($path==='/admin/style.css') {
    header('Content-Type: text/css; charset=utf-8');
    readfile(__DIR__.'/admin.css');
    return;
}
if ($path==='/admin' || $path==='/admin/') {
    header("Content-Security-Policy: default-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
    startSession();
    require __DIR__.'/admin.php';
    return;
}
if ($path==='/api/metric') {
    require __DIR__.'/metrics.php';
    exit;
}
if ($path==='/api/contact') {
    startSession();
    require __DIR__.'/contact.php';
    return;
}
if ($method==='POST') fail(405);
$requestedPath=preg_replace('~/index\.html$~','/',$path);
if($path==='/robots.txt'){
    header('Content-Type: text/plain; charset=utf-8');
    echo indexingEnabled()?"User-agent: *\nDisallow: /admin/\nDisallow: /api/\nSitemap: ".siteOrigin()."/sitemap.xml\n":"User-agent: *\nDisallow: /\n";
    return;
}
if(defined('HGP_HOSTED')){
    $redirects=HGP_CONFIG['legacy_paths']??[];
    $target=$redirects[$path]??'';
    if(is_string($target)&&$target!==$path&&preg_match('~^/(?:[a-z0-9-]+/)*$~D',$target)
        && !isset($redirects[$target]) && is_file(SITE.$target.'index.html')){
        header('Location: '.siteOrigin().$target,true,301);
        exit;
    }
}
servePublication($path);
$media=str_starts_with($path,'/media/');
if ($media) {
    $name=substr($path,7);
    if (!preg_match('/^[a-zA-Z0-9_-]+\.(?:jpg|jpeg|png|webp|mp4)$/D',$name) ||
        !query('SELECT id FROM new_media WHERE filename=? AND hidden=0',[$name])->fetchColumn()) fail(404);
    $file=realpath(MEDIA_DIR.$name);
    $base=realpath(MEDIA_DIR);
} else {
    $file=realpath(SITE.$path);
    $base=realpath(SITE);
}
if ($file && is_dir($file)) {
    if (!str_ends_with($path,'/')) redirect($path.'/'.(isset($_SERVER['QUERY_STRING'])?'?'.$_SERVER['QUERY_STRING']:''));
    $file=realpath($file.'/index.html');
}
$dynamic=!$file && preg_match('~^/(mau-noi-that|du-an|dich-vu|kien-thuc)/([a-z]+\d+)/?$~D',$path);
if ($dynamic) {
    if (!str_ends_with($path,'/')) redirect($path.'/');
    $file=realpath(SITE.'/index.html');
}
if (!$file || !str_starts_with($file,$base.DIRECTORY_SEPARATOR) || !is_file($file)) {
    http_response_code(404);
    $file=SITE.'/404.html';
}
$ext=pathinfo($file,PATHINFO_EXTENSION);
if ($ext==='html') {
    header('Content-Type: text/html; charset=utf-8');
    require_once __DIR__.'/storefront.php';
    $html=file_get_contents($file);
    if(http_response_code()===404) $html=preg_replace('~<base href="[^"]*">~','<base href="/">',$html);
    $html=storefront(preg_replace('~/index\.html$~','/',$path),$html,$dynamic);
    if(defined('HGP_HOSTED') && http_response_code()===200 && publicPage($requestedPath) && !isset($_GET['home_preview'])){
        $html=str_replace('</head>','<link rel="canonical" href="'.h(siteOrigin().$requestedPath).'"></head>',$html);
        if(indexingEnabled()&&!str_contains($html,'data-policy-draft')){
            header_remove('X-Robots-Tag');
            $html=preg_replace('~<meta name="robots"[^>]*>~i','',$html);
        }
    }
    echo $html;
    return;
}
$types=['css'=>'text/css','js'=>'text/javascript','json'=>'application/json','woff2'=>'font/woff2','jpeg'=>'image/jpeg',
    'jpg'=>'image/jpeg','webp'=>'image/webp','png'=>'image/png','svg'=>'image/svg+xml','mp4'=>'video/mp4','txt'=>'text/plain'];
if (!isset($types[$ext])) fail(404);
header('Content-Type: '.$types[$ext]);
if(!$media && str_starts_with($path,'/assets/') && $ext!=='json'){
    $etag='"'.dechex(filemtime($file)).'-'.dechex(filesize($file)).'"';
    header('ETag: '.$etag);
    header('Cache-Control: public, max-age='.(in_array($ext,['js','css'],true)?3600:86400));
    if(($_SERVER['HTTP_IF_NONE_MATCH']??'')===$etag&&!isset($_SERVER['HTTP_RANGE'])){
        http_response_code(304);
        return;
    }
}
$size=filesize($file);
$start=0;
$end=$size-1;
if ($ext==='mp4') {
    header('Accept-Ranges: bytes');
    if (preg_match('/^bytes=(\d+)-(\d*)$/D',$_SERVER['HTTP_RANGE']??'',$m)) {
        $start=(int)$m[1];
        if ($m[2]!=='') $end=min($end,(int)$m[2]);
        if ($start>$end) fail(416);
        header("Content-Range: bytes $start-$end/$size",true,206);
    }
}
header('Content-Length: '.($end-$start+1));
if ($method!=='HEAD') {
    $stream=fopen($file,'rb');
    fseek($stream,$start);
    stream_copy_to_stream($stream,fopen('php://output','wb'),$end-$start+1);
}
