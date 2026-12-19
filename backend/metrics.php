<?php
declare(strict_types=1);
if(!defined('HGP_HOSTED')||(HGP_CONFIG['metrics']??false)!==true)fail(404);
if($method!=='POST'||!in_array(post('event'),['phone','zalo','project','view'],true))fail(400);
limitAttempts('metrics',150);
query("INSERT INTO new_settings VALUES(?, '1') ON DUPLICATE KEY UPDATE setting_value=CAST(setting_value AS UNSIGNED)+1",
    ['ops:metric:'.date('Y-m-d').':'.post('event')]);
http_response_code(204);
