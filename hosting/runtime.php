<?php
declare(strict_types=1);
ini_set('display_errors','0');
umask(0077);
const HGP_HOSTED=true;
const HGP_DOMAIN='web.noithathoanggiaphat.com';
const HGP_PRIVATE=__DIR__.'/../private/';
function hostedSettings(string $file):array {
    if(!is_file($file))throw new RuntimeException('Missing private config');
    $c=require $file;
    foreach(['db_host','db_name','db_user','db_password','app_key'] as $key){
        if(!is_string($c[$key]??null)||trim($c[$key])==='')throw new RuntimeException("Missing $key");
    }
    if(!preg_match('/^[a-zA-Z0-9.-]+$/D',$c['db_host'])||
       !preg_match('/^[a-zA-Z0-9_-]+$/D',$c['db_name'])||
       !is_int($c['db_port']??null)||$c['db_port']<1||$c['db_port']>65535||
       !preg_match('/^[a-f0-9]{64}$/D',$c['app_key'])||strtolower($c['db_user'])==='root')
       throw new RuntimeException('Invalid hosting configuration');
    return $c;
}
define('HGP_CONFIG',hostedSettings(HGP_PRIVATE.'config.php'));
require_once __DIR__.'/../backend/bootstrap.php';
