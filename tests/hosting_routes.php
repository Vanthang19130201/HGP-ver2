<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
if(isset($argv[1])){
    define('HGP_HOSTED',true);
    define('HGP_DOMAIN','web.noithathoanggiaphat.com');
    define('HGP_PRIVATE',dirname(__DIR__).'/.browser-check/');
    define('HGP_CONFIG',['db_host'=>'127.0.0.1','db_port'=>33317,'db_name'=>'hgp_local','db_user'=>'hgp_app',
        'db_password'=>trim(file_get_contents(HGP_PRIVATE.'.env.db')),'app_key'=>bin2hex(random_bytes(32)),
        'allow_indexing'=>$argv[2]==='public']);
    $_SERVER['HTTP_HOST']=$argv[2]==='host'?'example.invalid':HGP_DOMAIN;
    $_SERVER['HTTPS']=$argv[2]==='http'?'off':'on';
    $_SERVER['REQUEST_METHOD']=$argv[2]==='origin'?'POST':'GET';
    $_SERVER['REQUEST_URI']=$argv[1];
    $_SERVER['REMOTE_ADDR']='127.0.0.1';
    http_response_code(200);
    register_shutdown_function(static fn()=>print "\nSTATUS=".http_response_code());
    require dirname(__DIR__).'/backend/router.php';
    exit;
}
$base='https://web.noithathoanggiaphat.com';
foreach([
    ['/','host',403],['/','http',403],['/api/contact','origin',403],
    ['/','private',200,'noindex'],['/','public',200,'rel="canonical" href="'.$base.'/"','noindex'],
    ['/tu-van/','public',200,'data-hosted-contact','trên máy này'],
    ['/bao-mat/','public',200,'hệ thống của Hoàng Gia Phát','Chỉ dùng thông tin giả'],
    ['/tu-van/gui/','public',200,'noindex'],['/da-luu/','public',200,'noindex'],
    ['/admin/','private',200,'csrf'],['/api/contact','private',200,'"csrf"'],
    ['/robots.txt','private',200,'Disallow: /'],['/robots.txt','public',200,"Sitemap: $base/sitemap.xml"],
    ['/sitemap.xml','public',200,"<loc>$base/",'/da-luu/'],['/unknown/','public',404,'noindex']
] as $test){
    [$path,$mode,$status]=$test;
    $process=proc_open([PHP_BINARY,__FILE__,$path,$mode],[1=>['pipe','w']],$pipes);
    $response=stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    if(proc_close($process)!==0||!str_ends_with($response,"STATUS=$status")||
       (isset($test[3])&&!str_contains($response,$test[3]))||(isset($test[4])&&str_contains($response,$test[4]))){
        echo "Failed $path $mode ".substr($response,-11)."\n";
        $failed=true;
    }
}
if(isset($failed))exit(1);
echo "15 hosted routing, consent, domain and indexing checks OK\n";
