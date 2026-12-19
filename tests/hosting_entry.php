<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
if(isset($argv[1])){
    if(!preg_match('/^[0-9a-f]{16}$/D',$argv[1]))exit(2);
    $_SERVER['HTTP_HOST']='web.noithathoanggiaphat.com';
    $_SERVER['HTTPS']='on';
    $_SERVER['REQUEST_URI']='/robots.txt';
    $_SERVER['REQUEST_METHOD']='GET';
    http_response_code(200);
    register_shutdown_function(static fn()=>print "\nSTATUS=".http_response_code());
    require dirname(__DIR__).'/.browser-check/entry-'.$argv[1].'/public/index.php';
    exit;
}
$id=bin2hex(random_bytes(8));
$dir=dirname(__DIR__).'/.browser-check/entry-'.$id;
$app=$dir.'/hgp-app';
$root=dirname(__DIR__);
$files=['hosting/runtime.php','backend/bootstrap.php','backend/router.php','backend/publication.php','backend/content.php','backend/sync.php'];
$paths=['','/public','/hgp-app','/hgp-app/hosting','/hgp-app/backend','/hgp-app/private'];
try{
    foreach($paths as $p)mkdir($dir.$p,0700);
    foreach($files as $file)copy("$root/$file","$app/$file");
    copy("$root/hosting/public/index.php","$dir/public/index.php");
    $config=require "$root/hosting/config.example.php";
    foreach(['missing'=>503,'invalid'=>503,'disabled'=>503,'enabled'=>200] as $mode=>$expected){
        if($mode==='disabled')$config=array_replace($config,['db_name'=>'qa','db_user'=>'qa','db_password'=>'unused','app_key'=>bin2hex(random_bytes(32))]);
        if($mode==='enabled')$config['web_enabled']=true;
        if($mode!=='missing')file_put_contents("$app/private/config.php",'<?php return '.var_export($config,true).';');
        $child=proc_open([PHP_BINARY,__FILE__,$id],[1=>['pipe','w']],$pipes);
        $response=stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        if(proc_close($child)!==0 || !str_ends_with($response,"STATUS=$expected") ||
           ($expected===200&&!str_contains($response,'Disallow: /')))throw new RuntimeException($mode);
        echo "$mode $expected OK\n";
    }
} finally {
    foreach([...$files,'private/config.php','../public/index.php'] as $f)if(is_file("$app/$f"))unlink("$app/$f");
    foreach(array_reverse($paths) as $p)if(is_dir($dir.$p))rmdir($dir.$p);
}
